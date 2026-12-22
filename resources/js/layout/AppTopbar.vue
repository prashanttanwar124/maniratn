<script setup>
import { logout } from '@/routes';
import { Link, router, usePage } from '@inertiajs/vue3';
import { computed, ref, onMounted, onUnmounted, watch, nextTick } from 'vue';
import { useLayout } from '@/layout/composables/layout';
import { INDIAN_TIMEZONE } from '@/utils/indiaTime';
import {
    ArrowUpRight,
    BadgeCheck,
    Building2,
    CalendarClock,
    CheckSquare,
    ChevronDown,
    ClipboardCheck,
    ClipboardList,
    Coins,
    ExternalLink,
    FilePlus2,
    Gem,
    Globe,
    Hammer,
    IdCard,
    KeyRound,
    Landmark,
    LayoutDashboard,
    LayoutGrid,
    Loader2,
    Lock,
    LogOut,
    Menu,
    Moon,
    PanelLeft,
    Pencil,
    Plus,
    ReceiptText,
    Search,
    ShieldCheck,
    Sparkles,
    Sun,
    Tag,
    Tags,
    Truck,
    User,
    UserCircle,
    UserCog,
    Users,
    Wallet,
    X,
} from 'lucide-vue-next';

const { toggleMenu, isDarkTheme, toggleDarkMode } = useLayout();
const emit = defineEmits(['openAskAi']);
const page = usePage();

const pageUser = computed(() => page.props.auth?.user);
const role = computed(() => page.props.auth?.role || 'user');
const can = computed(() => page.props.auth?.can || {});
const dayStatus = computed(() => page.props.dayStatus ?? { is_open: true });
const rates = computed(() => page.props.rates ?? { gold_sell: 0, gold_buy: 0, silver_sell: 0 });
const aiSettings = computed(() => page.props.aiSettings ?? { enabled: true, voice_enabled: true });

const isMac = ref(false);
const shortcutHint = computed(() => (isMac.value ? '⌘K' : 'Ctrl K'));

// Quiet live India clock (Asia/Kolkata)
const nowTime = ref('');
let clockTimer = null;

const updateClock = () => {
    nowTime.value = new Intl.DateTimeFormat('en-IN', {
        timeZone: INDIAN_TIMEZONE,
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit',
        hour12: true,
    }).format(new Date());
};

const initials = computed(() => {
    const name = pageUser.value?.name || 'User';
    return name
        .split(' ')
        .filter(Boolean)
        .slice(0, 2)
        .map((part) => part[0]?.toUpperCase())
        .join('');
});

const roleLabel = computed(() => {
    const value = String(role.value || 'user');
    return value.charAt(0).toUpperCase() + value.slice(1);
});

const avatarRoleClass = computed(() => {
    const r = String(role.value || '').toLowerCase();
    if (r === 'admin' || r === 'owner') {
        return 'topbar-avatar--admin';
    }
    if (r === 'manager') {
        return 'topbar-avatar--manager';
    }
    return 'topbar-avatar--staff';
});

// Dropdowns & Modals State
const isUserMenuOpen = ref(false);
const isQuickMenuOpen = ref(false);
const isRatesModalOpen = ref(false);

// Rate Update Form
const rateForm = ref({
    gold_sell: rates.value.gold_sell || '',
    gold_buy: rates.value.gold_buy || '',
    silver_sell: rates.value.silver_sell || '',
});
const rateUpdating = ref(false);

watch(
    rates,
    (newRates) => {
        rateForm.value = {
            gold_sell: newRates.gold_sell || '',
            gold_buy: newRates.gold_buy || '',
            silver_sell: newRates.silver_sell || '',
        };
    },
    { immediate: true },
);

const openRatesModal = () => {
    isQuickMenuOpen.value = false;
    rateForm.value = {
        gold_sell: rates.value.gold_sell || '',
        gold_buy: rates.value.gold_buy || '',
        silver_sell: rates.value.silver_sell || '',
    };
    isRatesModalOpen.value = true;
};

const saveRates = () => {
    rateUpdating.value = true;
    router.post('/dashboard/update-rates', rateForm.value, {
        preserveScroll: true,
        onSuccess: () => {
            isRatesModalOpen.value = false;
        },
        onFinish: () => {
            rateUpdating.value = false;
        },
    });
};

// + Quick Dropdown Items
const quickActions = computed(() => {
    const items = [];
    if (can.value.manage_invoices) {
        items.push({
            label: 'New Invoice',
            hint: 'F2',
            desc: 'Create retail jewellery tax bill',
            icon: FilePlus2,
            action: () => router.visit('/invoices/create'),
        });
    }
    if (can.value.create_order || can.value.manage_orders) {
        items.push({
            label: 'Custom Orders',
            desc: 'Track workshop & karigar jobs',
            icon: ClipboardList,
            action: () => router.visit('/orders'),
        });
    }
    if (can.value.manage_customers) {
        items.push({
            label: 'Customers',
            desc: 'Open khata ledger & directory',
            icon: Users,
            action: () => router.visit('/customers'),
        });
    }
    items.push({
        label: 'Update Bullion Rates',
        desc: `Gold ₹${rates.value?.gold_sell ? Number(rates.value.gold_sell).toLocaleString('en-IN') : '—'} · Silver ₹${rates.value?.silver_sell ? Number(rates.value.silver_sell).toLocaleString('en-IN') : '—'}`,
        icon: Coins,
        action: openRatesModal,
    });
    if (aiSettings.value.enabled) {
        items.push({
            label: 'Karat AI Assistant',
            desc: 'Ask about stock, sales & ledgers',
            icon: Sparkles,
            action: () => {
                isQuickMenuOpen.value = false;
                emit('openAskAi');
            },
        });
    }
    return items;
});

// Command Palette (⌘K) State
const isSpotlightOpen = ref(false);
const searchQuery = ref('');
const searchInputRef = ref(null);
const searchResults = ref({ customers: [], invoices: [], products: [] });
const isSearching = ref(false);
let searchTimeout = null;

const allNavPages = computed(() => {
    const c = can.value;
    const isAdmin = role.value === 'admin';
    return [
        { title: 'Dashboard', url: '/dashboard', icon: LayoutDashboard, group: 'Core Operations', desc: 'Store overview, rates & day register', visible: Boolean(c.view_dashboard) },
        { title: 'New Invoice (F2)', url: '/invoices/create', icon: FilePlus2, group: 'Core Operations', desc: 'Create retail jewellery tax bill', visible: Boolean(c.manage_invoices) },
        { title: 'Invoices', url: '/invoices', icon: ReceiptText, group: 'Core Operations', desc: 'Sales bills, receipts & returns', visible: Boolean(c.manage_invoices) },
        { title: 'Custom Orders', url: '/orders', icon: ClipboardList, group: 'Core Operations', desc: 'Artisan production & due dates', visible: Boolean(c.create_order || c.manage_orders) },
        { title: 'Verification Tags', url: '/verification-tags', icon: BadgeCheck, group: 'Core Operations', desc: 'NFC / QR authenticity tags', visible: Boolean(c.manage_invoices) },
        { title: 'Gold Products', url: '/products', icon: Gem, group: 'Inventory', desc: 'Gold stock & barcode catalog', visible: Boolean(c.manage_products) },
        { title: 'Silver Products', url: '/silver-products', icon: Coins, group: 'Inventory', desc: 'Silver stock catalog', visible: Boolean(c.manage_products) },
        { title: 'Categories', url: '/categories', icon: Tags, group: 'Inventory', desc: 'Product categories & codes', visible: Boolean(c.manage_categories) },
        { title: 'Counters', url: '/counters', icon: LayoutGrid, group: 'Inventory', desc: 'Showroom counters & trays', visible: Boolean(c.manage_categories) },
        { title: 'Purities', url: '/purities', icon: ShieldCheck, group: 'Inventory', desc: 'Gold & silver purity standards', visible: Boolean(c.manage_categories) },
        { title: 'Gold Stock Count', url: '/gold-stock-count', icon: ClipboardCheck, group: 'Inventory', desc: 'Physical barcode audit', visible: Boolean(c.manage_stock_counts) },
        { title: 'Customers', url: '/customers', icon: Users, group: 'Finance & CRM', desc: 'Customer khata, KYC & occasions', visible: Boolean(c.manage_customers) },
        { title: 'Expenses', url: '/expenses', icon: Wallet, group: 'Finance & CRM', desc: 'Daily store & petty cash expenses', visible: Boolean(c.manage_expenses) },
        { title: 'Gold Schemes', url: '/gold-schemes', icon: Sparkles, group: 'Finance & CRM', desc: 'Monthly saving schemes', visible: Boolean(c.manage_gold_schemes) },
        { title: 'Mortgages (Girvi)', url: '/mortgages', icon: Landmark, group: 'Finance & CRM', desc: 'Pledged items & interest', visible: Boolean(c.manage_mortgages) },
        { title: 'Tasks', url: '/tasks', icon: CheckSquare, group: 'Finance & CRM', desc: 'Team reminders & assignments', visible: true },
        { title: 'Karigars', url: '/karigars', icon: Hammer, group: 'Partners & Team', desc: 'Artisan metal ledgers & jobwork', visible: Boolean(c.manage_orders || c.settle_karigar) },
        { title: 'Suppliers', url: '/suppliers', icon: Truck, group: 'Partners & Team', desc: 'Bullion vendors & purchases', visible: Boolean(c.manage_suppliers) },
        { title: 'Staff', url: '/staff', icon: IdCard, group: 'Partners & Team', desc: 'Employee profiles & salaries', visible: Boolean(c.manage_users) },
        { title: 'Attendance', url: '/attendance', icon: CalendarClock, group: 'Partners & Team', desc: 'Daily staff attendance logs', visible: Boolean(c.manage_users) },
        { title: 'Users', url: '/users', icon: UserCog, group: 'Administration', desc: 'Access roles & permissions', visible: Boolean(c.manage_users) },
        { title: 'Website Product Catalog', url: '/website-products', icon: Globe, group: 'Administration', desc: 'Public showcase items', visible: Boolean(c.manage_products) },
        { title: 'Business Profile', url: '/settings/business-profile', icon: Building2, group: 'Administration', desc: 'Store details, GST & bank info', visible: Boolean(c.manage_users) },
        { title: 'My Profile', url: '/settings/profile', icon: UserCircle, group: 'Administration', desc: 'Personal account settings', visible: true },
        { title: 'Password', url: '/settings/password', icon: KeyRound, group: 'Administration', desc: 'Update login password', visible: Boolean(c.manage_users || isAdmin) },
        { title: 'Two-Factor Auth', url: '/settings/two-factor', icon: Lock, group: 'Administration', desc: '2FA account protection', visible: Boolean(c.manage_users || isAdmin) },
    ].filter((item) => item.visible);
});

const quickLinks = computed(() => allNavPages.value.slice(0, 6));

const matchedPages = computed(() => {
    const q = searchQuery.value.trim().toLowerCase();
    if (!q) return [];
    return allNavPages.value
        .filter(
            (p) =>
                p.title.toLowerCase().includes(q) ||
                p.desc.toLowerCase().includes(q) ||
                p.group.toLowerCase().includes(q),
        )
        .slice(0, 5);
});

const openSpotlight = () => {
    isUserMenuOpen.value = false;
    isQuickMenuOpen.value = false;
    isSpotlightOpen.value = true;
    searchQuery.value = '';
    searchResults.value = { customers: [], invoices: [], products: [] };
    nextTick(() => {
        searchInputRef.value?.focus();
    });
};

const closeSpotlight = () => {
    isSpotlightOpen.value = false;
};

const clearSpotlightQuery = () => {
    searchQuery.value = '';
    searchResults.value = { customers: [], invoices: [], products: [] };
    isSearching.value = false;
    nextTick(() => {
        searchInputRef.value?.focus();
    });
};

const performSearch = () => {
    if (searchTimeout) clearTimeout(searchTimeout);
    const q = searchQuery.value.trim();
    if (!q) {
        searchResults.value = { customers: [], invoices: [], products: [] };
        isSearching.value = false;
        return;
    }

    isSearching.value = true;
    searchTimeout = setTimeout(async () => {
        try {
            const res = await fetch(`/api/omnisearch?q=${encodeURIComponent(q)}`);
            if (res.ok) {
                searchResults.value = await res.json();
            }
        } catch (e) {
            console.error(e);
        } finally {
            isSearching.value = false;
        }
    }, 200);
};

const handleKeyDown = (e) => {
    const activeEl = document.activeElement;
    const isEditing = activeEl && ['INPUT', 'TEXTAREA', 'SELECT'].includes(activeEl.tagName);

    // ⌘K or Ctrl+K for Command Palette
    if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'k') {
        e.preventDefault();
        if (isSpotlightOpen.value) {
            closeSpotlight();
        } else {
            openSpotlight();
        }
        return;
    }

    // F2 for New Invoice - only when NOT actively typing in an input
    if (e.key === 'F2' && !isEditing) {
        e.preventDefault();
        router.visit('/invoices/create');
        return;
    }

    // ESC to close modals/menus
    if (e.key === 'Escape') {
        isSpotlightOpen.value = false;
        isRatesModalOpen.value = false;
        isUserMenuOpen.value = false;
        isQuickMenuOpen.value = false;
    }
};

const closeAllDropdowns = (e) => {
    if (!e.target.closest('.user-menu-wrapper')) isUserMenuOpen.value = false;
    if (!e.target.closest('.quick-menu-wrapper')) isQuickMenuOpen.value = false;
};

onMounted(() => {
    isMac.value = /Mac|iPhone|iPad|iPod/i.test(navigator.platform || navigator.userAgent);
    updateClock();
    clockTimer = window.setInterval(updateClock, 1000);
    window.addEventListener('keydown', handleKeyDown);
    window.addEventListener('click', closeAllDropdowns);
});

onUnmounted(() => {
    if (clockTimer) window.clearInterval(clockTimer);
    if (searchTimeout) clearTimeout(searchTimeout);
    window.removeEventListener('keydown', handleKeyDown);
    window.removeEventListener('click', closeAllDropdowns);
});

const submitLogout = () => {
    router.post(logout.url());
};
</script>

<template>
    <header class="layout-topbar">
        <!-- 1. LEFT ZONE: Borderless Sidebar Toggle + Two-Tone Brand Wordmark -->
        <div class="layout-topbar-start">
            <button
                type="button"
                class="layout-menu-button"
                @click="toggleMenu"
                aria-label="Toggle navigation"
                title="Toggle sidebar"
            >
                <PanelLeft class="topbar-desktop-only h-[17px] w-[17px]" :stroke-width="1.65" />
                <Menu class="topbar-mobile-only h-[17px] w-[17px]" :stroke-width="1.65" />
            </button>

            <Link href="/dashboard" class="layout-topbar-brand group">
                <img
                    src="/logo-mark.png"
                    alt="KaratSetu"
                    class="h-7.5 w-auto flex-shrink-0 object-contain transition-transform duration-150 group-hover:scale-105"
                />
                <div class="flex flex-col leading-none">
                    <span class="text-[1.02rem] sm:text-[1.15rem] font-extrabold tracking-tight text-[var(--maniratn-ink)]">
                        Karat<span class="text-[var(--maniratn-gold)]">Setu</span>
                    </span>
                    <span class="mt-0.5 hidden text-[9.5px] font-bold tracking-[0.14em] text-[var(--text-color-secondary)] uppercase sm:block">
                        Jewellery ERP
                    </span>
                </div>
            </Link>
        </div>

        <!-- 2. CENTER ZONE: Global Command Palette Trigger -->
        <div class="layout-topbar-center">
            <button
                type="button"
                @click="openSpotlight"
                class="topbar-search-trigger group"
                title="Command Palette & Global Search"
            >
                <Search class="h-[15px] w-[15px] flex-shrink-0 text-[var(--text-color-secondary)] transition-colors group-hover:text-[var(--primary-color)]" :stroke-width="1.65" />
                <span class="flex-1 truncate text-left">Search pages, customers, bills, barcodes...</span>
                <kbd>{{ shortcutHint }}</kbd>
            </button>
        </div>

        <!-- 3. RIGHT ACTION RAIL: Borderless controls with subtle vertical dividers -->
        <div class="layout-topbar-actions">
            <!-- Mobile Search Button (< 768px only; tablet >= 768px uses center trigger) -->
            <button
                type="button"
                @click="openSpotlight"
                class="layout-topbar-action inline-flex md:hidden"
                aria-label="Open command search"
                title="Search"
            >
                <Search class="h-[17px] w-[17px]" :stroke-width="1.65" />
            </button>

            <!-- Compact Live Bullion Rates Trigger -->
            <button
                type="button"
                @click="openRatesModal"
                class="topbar-rate-trigger hidden xl:inline-flex items-center gap-2 rounded-[10px] px-2.5 h-9 text-[0.84rem] transition-colors cursor-pointer"
                title="Click to update today's live bullion rates"
            >
                <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                <span class="font-semibold tabular-nums text-[var(--maniratn-ink)]">
                    24K ₹{{ rates?.gold_sell ? Number(rates.gold_sell).toLocaleString('en-IN') : '—' }}
                </span>
                <span class="text-[var(--text-color-secondary)] opacity-50">·</span>
                <span class="tabular-nums text-[var(--text-color-secondary)]">
                    Ag ₹{{ rates?.silver_sell ? Number(rates.silver_sell).toLocaleString('en-IN') : '—' }}
                </span>
                <Pencil class="h-3 w-3 text-[var(--maniratn-gold)] opacity-75" :stroke-width="1.65" />
            </button>

            <div class="topbar-divider hidden xl:block" aria-hidden="true"></div>

            <!-- + Quick Dropdown Primary Action -->
            <div class="quick-menu-wrapper relative">
                <button
                    type="button"
                    @click.stop="isQuickMenuOpen = !isQuickMenuOpen; isUserMenuOpen = false"
                    class="topbar-quick-btn inline-flex items-center gap-1.5 h-9 px-3 rounded-[10px] text-[0.86rem] font-semibold transition-all cursor-pointer"
                    title="Quick actions (F2 for New Invoice)"
                >
                    <Plus class="h-[15px] w-[15px]" :stroke-width="2" />
                    <span class="hidden sm:inline">Quick</span>
                    <ChevronDown
                        class="hidden sm:inline h-3.5 w-3.5 opacity-80 transition-transform duration-150"
                        :class="isQuickMenuOpen ? 'rotate-180' : ''"
                        :stroke-width="1.65"
                    />
                </button>

                <!-- Quick Actions Popover -->
                <div
                    v-if="isQuickMenuOpen"
                    class="erp-menu-popover absolute right-0 mt-2 w-64 max-w-[calc(100vw-1rem)] rounded-[12px] p-1.5 z-50"
                >
                    <div class="px-2.5 py-1.5 text-[10.5px] font-bold uppercase tracking-[0.06em] text-[var(--text-color-secondary)]">
                        Quick Actions
                    </div>
                    <button
                        v-for="item in quickActions"
                        :key="item.label"
                        type="button"
                        @click="isQuickMenuOpen = false; item.action()"
                        class="topbar-popover-item w-full flex items-center gap-2.5 px-2.5 py-2 rounded-[8px] text-left transition-colors cursor-pointer"
                    >
                        <span class="topbar-popover-icon flex h-7.5 w-7.5 flex-shrink-0 items-center justify-center rounded-[8px]">
                            <component :is="item.icon" class="h-[15px] w-[15px]" :stroke-width="1.65" />
                        </span>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-[0.88rem] font-semibold text-[var(--maniratn-ink)] truncate">{{ item.label }}</span>
                                <kbd
                                    v-if="item.hint"
                                    class="rounded px-1.5 py-0.5 text-[11px] font-semibold border border-[var(--maniratn-border)] text-[var(--text-color-secondary)]"
                                >
                                    {{ item.hint }}
                                </kbd>
                            </div>
                            <p class="text-xs text-[var(--text-color-secondary)] truncate">{{ item.desc }}</p>
                        </div>
                    </button>
                </div>
            </div>

            <div class="topbar-divider hidden sm:block" aria-hidden="true"></div>

            <!-- Quiet Live Clock + Pulsing Status Dot (No Heavy Border Box) -->
            <div
                class="topbar-clock hidden sm:inline-flex items-center gap-2 px-1.5 text-xs select-none"
                :title="dayStatus.is_open ? 'Store Register Open · IST' : 'Store Register Closed · IST'"
            >
                <span class="relative flex h-2 w-2 flex-shrink-0">
                    <span
                        class="absolute inline-flex h-full w-full rounded-full opacity-65 animate-ping"
                        :class="dayStatus.is_open ? 'bg-emerald-500' : 'bg-amber-500'"
                    ></span>
                    <span
                        class="relative inline-flex h-2 w-2 rounded-full"
                        :class="dayStatus.is_open ? 'bg-emerald-500' : 'bg-amber-500'"
                    ></span>
                </span>
                <span class="tabular-nums font-semibold text-[var(--maniratn-ink)] text-[0.84rem] whitespace-nowrap">
                    {{ nowTime || '—' }}
                </span>
            </div>

            <div class="topbar-divider hidden sm:block" aria-hidden="true"></div>

            <!-- Sun / Moon Theme Toggle (Bottom-Right Bubble Animation) -->
            <button
                type="button"
                @click="toggleDarkMode"
                class="layout-topbar-action topbar-theme-toggle"
                :aria-label="isDarkTheme ? 'Switch to light mode' : 'Switch to dark mode'"
                :title="isDarkTheme ? 'Switch to Light Mode' : 'Switch to Dark Mode'"
            >
                <Sun
                    v-if="isDarkTheme"
                    class="topbar-theme-icon h-[17px] w-[17px] text-amber-400"
                    :stroke-width="1.65"
                />
                <Moon
                    v-else
                    class="topbar-theme-icon h-[17px] w-[17px]"
                    :stroke-width="1.65"
                />
            </button>

            <div class="topbar-divider" aria-hidden="true"></div>

            <!-- Borderless Account Menu Trigger -->
            <div class="user-menu-wrapper relative">
                <button
                    type="button"
                    @click.stop="isUserMenuOpen = !isUserMenuOpen; isQuickMenuOpen = false"
                    class="topbar-account-trigger flex items-center gap-2.5 h-9 px-1.5 rounded-[10px] transition-colors cursor-pointer group"
                >
                    <div
                        class="flex h-7.5 w-7.5 flex-shrink-0 items-center justify-center rounded-[9px] text-[11px] font-bold tracking-tight"
                        :class="avatarRoleClass"
                    >
                        {{ initials }}
                    </div>
                    <div class="hidden md:flex flex-col text-left leading-tight">
                        <span class="text-[0.86rem] font-semibold text-[var(--maniratn-ink)] max-w-[130px] truncate">
                            {{ pageUser?.name || 'User' }}
                        </span>
                        <span class="text-xs text-[var(--text-color-secondary)] font-medium">
                            {{ roleLabel }}
                        </span>
                    </div>
                    <ChevronDown
                        class="hidden sm:block h-3.5 w-3.5 text-[var(--text-color-secondary)] transition-transform duration-150"
                        :class="isUserMenuOpen ? 'rotate-180' : ''"
                        :stroke-width="1.65"
                    />
                </button>

                <!-- Account Popover Menu -->
                <div
                    v-if="isUserMenuOpen"
                    class="erp-menu-popover absolute right-0 mt-2 w-56 max-w-[calc(100vw-1rem)] rounded-[12px] py-1.5 z-50 divide-y divide-[var(--maniratn-border)]"
                >
                    <div class="px-3.5 py-2.5">
                        <p class="text-[0.88rem] font-bold text-[var(--maniratn-ink)] truncate">{{ pageUser?.name }}</p>
                        <p class="text-xs text-[var(--text-color-secondary)] truncate">{{ pageUser?.email }}</p>
                    </div>

                    <div class="p-1">
                        <Link
                            href="/settings/profile"
                            @click="isUserMenuOpen = false"
                            class="topbar-popover-item flex items-center gap-2.5 px-2.5 py-2 rounded-[8px] text-[0.88rem] text-[var(--maniratn-ink)]"
                        >
                            <User class="h-[15px] w-[15px] text-[var(--text-color-secondary)]" :stroke-width="1.65" />
                            <span>My Profile</span>
                        </Link>
                        <Link
                            v-if="role === 'admin' || can.manage_users"
                            href="/settings/business-profile"
                            @click="isUserMenuOpen = false"
                            class="topbar-popover-item flex items-center gap-2.5 px-2.5 py-2 rounded-[8px] text-[0.88rem] text-[var(--maniratn-ink)]"
                        >
                            <Building2 class="h-[15px] w-[15px] text-[var(--text-color-secondary)]" :stroke-width="1.65" />
                            <span>Store &amp; GST Settings</span>
                        </Link>
                        <Link
                            v-if="role === 'admin' || can.manage_users"
                            href="/settings/password"
                            @click="isUserMenuOpen = false"
                            class="topbar-popover-item flex items-center gap-2.5 px-2.5 py-2 rounded-[8px] text-[0.88rem] text-[var(--maniratn-ink)]"
                        >
                            <ShieldCheck class="h-[15px] w-[15px] text-[var(--text-color-secondary)]" :stroke-width="1.65" />
                            <span>Security &amp; Password</span>
                        </Link>
                        <button
                            v-if="aiSettings.enabled"
                            type="button"
                            @click="isUserMenuOpen = false; emit('openAskAi')"
                            class="topbar-popover-item w-full flex items-center gap-2.5 px-2.5 py-2 rounded-[8px] text-[0.88rem] text-[var(--maniratn-ink)] text-left cursor-pointer"
                        >
                            <Sparkles class="h-[15px] w-[15px] text-[var(--maniratn-gold)]" :stroke-width="1.65" />
                            <span>Karat AI Assistant</span>
                        </button>
                    </div>

                    <div class="p-1">
                        <button
                            type="button"
                            @click="submitLogout"
                            class="topbar-popover-danger w-full flex items-center gap-2.5 px-2.5 py-2 rounded-[8px] text-[0.88rem] font-medium text-left cursor-pointer"
                        >
                            <LogOut class="h-[15px] w-[15px]" :stroke-width="1.65" />
                            <span>Sign Out</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <!-- COMMAND PALETTE MODAL (⌘K / Ctrl K) -->
    <div
        v-if="isSpotlightOpen"
        class="erp-modal-backdrop fixed inset-0 z-[9999] flex items-start justify-center pt-14 sm:pt-20 px-4"
        @click.self="closeSpotlight"
    >
        <div class="erp-overlay-panel w-full max-w-xl rounded-[12px] overflow-hidden flex flex-col max-h-[82vh]">
            <!-- Search Input Header -->
            <div class="erp-overlay-search flex items-center gap-3 px-4 h-14 border-b border-[var(--maniratn-border)]">
                <Search
                    class="h-[17px] w-[17px] flex-shrink-0 transition-colors"
                    :class="searchQuery ? 'text-[var(--primary-color)]' : 'text-[var(--text-color-secondary)]'"
                    :stroke-width="1.65"
                />
                <input
                    ref="searchInputRef"
                    v-model="searchQuery"
                    @input="performSearch"
                    type="text"
                    spellcheck="false"
                    autocomplete="off"
                    placeholder="Jump to a page or search customers, invoices, barcodes..."
                    class="flex-1 text-sm bg-transparent border-none outline-none text-[var(--maniratn-ink)] placeholder:text-[var(--text-color-secondary)] font-medium"
                />
                <button
                    v-if="searchQuery"
                    type="button"
                    @click="clearSpotlightQuery"
                    class="inline-flex h-6 w-6 items-center justify-center rounded-full bg-[var(--surface-hover)] text-[var(--text-color-secondary)] hover:text-[var(--maniratn-ink)] cursor-pointer border-0 transition-colors"
                    title="Clear search"
                >
                    <X class="h-3.5 w-3.5" :stroke-width="1.8" />
                </button>
                <button
                    type="button"
                    @click="closeSpotlight"
                    class="inline-flex h-7 w-7 items-center justify-center rounded-[8px] text-[var(--text-color-secondary)] hover:bg-[var(--surface-hover)] hover:text-[var(--maniratn-ink)] cursor-pointer border-0 transition-colors"
                    title="Close (ESC)"
                >
                    <X class="h-4 w-4" :stroke-width="1.65" />
                </button>
            </div>

            <!-- Results Body -->
            <div class="flex-1 overflow-y-auto p-3 space-y-3 max-h-[26rem]">
                <div v-if="isSearching && !matchedPages.length" class="flex items-center justify-center py-8 text-[var(--text-color-secondary)] text-xs gap-2">
                    <Loader2 class="h-4 w-4 animate-spin" :stroke-width="1.65" />
                    <span>Searching KaratSetu records...</span>
                </div>

                <template v-else-if="searchQuery.trim()">
                    <!-- Instant Page Matches -->
                    <div v-if="matchedPages.length" class="space-y-0.5">
                        <div class="px-2.5 pt-1 pb-1 text-[10.5px] font-bold uppercase tracking-[0.06em] text-[var(--text-color-secondary)]">
                            Pages
                        </div>
                        <Link
                            v-for="item in matchedPages"
                            :key="item.url"
                            :href="item.url"
                            @click="closeSpotlight"
                            class="erp-search-result flex items-center justify-between px-3 py-2 rounded-[10px] text-xs transition-colors group"
                        >
                            <div class="flex items-center gap-2.5 min-w-0">
                                <component :is="item.icon" class="h-[15px] w-[15px] text-[var(--primary-color)] flex-shrink-0" :stroke-width="1.65" />
                                <span class="font-semibold text-[var(--maniratn-ink)] truncate">{{ item.title }}</span>
                                <span class="text-[11px] text-[var(--text-color-secondary)] truncate hidden sm:inline">· {{ item.desc }}</span>
                            </div>
                            <ArrowUpRight class="h-3.5 w-3.5 text-[var(--text-color-secondary)] group-hover:text-[var(--primary-color)] flex-shrink-0" :stroke-width="1.65" />
                        </Link>
                    </div>

                    <!-- Customers -->
                    <div v-if="searchResults.customers?.length" class="space-y-0.5">
                        <div class="px-2.5 pt-1 pb-1 text-[10.5px] font-bold uppercase tracking-[0.06em] text-[var(--text-color-secondary)] flex items-center justify-between">
                            <span>Customers ({{ searchResults.customers.length }})</span>
                            <span class="font-normal normal-case opacity-75">ledger</span>
                        </div>
                        <Link
                            v-for="c in searchResults.customers"
                            :key="c.id"
                            :href="`/customers/${c.id}`"
                            @click="closeSpotlight"
                            class="erp-search-result flex items-center justify-between px-3 py-2 rounded-[10px] text-xs transition-colors group"
                        >
                            <div class="flex items-center gap-2.5 min-w-0">
                                <User class="h-[15px] w-[15px] text-[var(--maniratn-gold)] flex-shrink-0" :stroke-width="1.65" />
                                <span class="font-semibold text-[var(--maniratn-ink)] truncate">{{ c.name }}</span>
                                <span class="text-[11px] text-[var(--text-color-secondary)] tabular-nums truncate">{{ c.mobile || c.phone }}</span>
                            </div>
                            <div class="flex items-center gap-2 flex-shrink-0">
                                <span v-if="c.city" class="text-[10.5px] text-[var(--text-color-secondary)] bg-[var(--surface-hover)] px-2 py-0.5 rounded-full font-medium">{{ c.city }}</span>
                                <ArrowUpRight class="h-3.5 w-3.5 text-[var(--text-color-secondary)] group-hover:text-[var(--primary-color)]" :stroke-width="1.65" />
                            </div>
                        </Link>
                    </div>

                    <!-- Invoices -->
                    <div v-if="searchResults.invoices?.length" class="space-y-0.5">
                        <div class="px-2.5 pt-1 pb-1 text-[10.5px] font-bold uppercase tracking-[0.06em] text-[var(--text-color-secondary)] flex items-center justify-between">
                            <span>Invoices ({{ searchResults.invoices.length }})</span>
                            <span class="font-normal normal-case opacity-75">tax bills</span>
                        </div>
                        <a
                            v-for="inv in searchResults.invoices"
                            :key="inv.id"
                            :href="`/invoices/${inv.id}/print`"
                            target="_blank"
                            rel="noopener noreferrer"
                            @click="closeSpotlight"
                            class="erp-search-result flex items-center justify-between px-3 py-2 rounded-[10px] text-xs transition-colors group"
                        >
                            <div class="flex items-center gap-2.5 min-w-0">
                                <ReceiptText class="h-[15px] w-[15px] text-[var(--maniratn-gold)] flex-shrink-0" :stroke-width="1.65" />
                                <span class="font-semibold tabular-nums text-[var(--maniratn-ink)]">{{ inv.invoice_number }}</span>
                                <span class="text-[11px] text-[var(--text-color-secondary)] truncate">· {{ inv.customer?.name || 'Walk-in' }}</span>
                            </div>
                            <div class="flex items-center gap-2 flex-shrink-0">
                                <span class="font-semibold tabular-nums text-emerald-600 dark:text-emerald-400">₹{{ Number(inv.total_amount).toLocaleString('en-IN') }}</span>
                                <ExternalLink class="h-3.5 w-3.5 text-[var(--text-color-secondary)] group-hover:text-[var(--primary-color)]" :stroke-width="1.65" />
                            </div>
                        </a>
                    </div>

                    <!-- Products -->
                    <div v-if="searchResults.products?.length" class="space-y-0.5">
                        <div class="px-2.5 pt-1 pb-1 text-[10.5px] font-bold uppercase tracking-[0.06em] text-[var(--text-color-secondary)] flex items-center justify-between">
                            <span>Inventory &amp; Barcodes ({{ searchResults.products.length }})</span>
                            <span class="font-normal normal-case opacity-75">products</span>
                        </div>
                        <Link
                            v-for="p in searchResults.products"
                            :key="p.id"
                            href="/products"
                            @click="closeSpotlight"
                            class="erp-search-result flex items-center justify-between px-3 py-2 rounded-[10px] text-xs transition-colors group"
                        >
                            <div class="flex items-center gap-2.5 min-w-0">
                                <Tag class="h-[15px] w-[15px] text-[var(--maniratn-gold)] flex-shrink-0" :stroke-width="1.65" />
                                <span class="font-semibold text-[var(--maniratn-ink)] truncate">{{ p.name }}</span>
                                <span class="text-[11px] tabular-nums text-[var(--text-color-secondary)]">{{ p.barcode }}</span>
                            </div>
                            <div class="flex items-center gap-2 flex-shrink-0">
                                <span class="text-[11px] font-semibold tabular-nums text-[var(--text-color-secondary)]">{{ p.gross_weight }}g</span>
                                <ArrowUpRight class="h-3.5 w-3.5 text-[var(--text-color-secondary)] group-hover:text-[var(--primary-color)]" :stroke-width="1.65" />
                            </div>
                        </Link>
                    </div>

                    <!-- Empty Results -->
                    <div
                        v-if="!isSearching && !matchedPages.length && !searchResults.customers?.length && !searchResults.invoices?.length && !searchResults.products?.length"
                        class="py-8 text-center text-[var(--text-color-secondary)] text-xs"
                    >
                        <Search class="h-6 w-6 mx-auto mb-2 opacity-40" :stroke-width="1.5" />
                        No matching pages, customers, invoices, or products for "{{ searchQuery }}"
                    </div>
                </template>

                <!-- Default Quick Jump Pages -->
                <div v-else class="space-y-2">
                    <div class="px-1 text-[10.5px] font-bold uppercase tracking-[0.06em] text-[var(--text-color-secondary)]">
                        Quick Navigation
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                        <Link
                            v-for="item in quickLinks"
                            :key="item.url"
                            :href="item.url"
                            @click="closeSpotlight"
                            class="erp-overlay-action flex items-start gap-3 p-3 rounded-[10px] border border-[var(--maniratn-border)] transition-all group"
                        >
                            <span class="flex h-8 w-8 flex-shrink-0 items-center justify-center rounded-[8px] bg-[var(--surface-hover)] text-[var(--primary-color)]">
                                <component :is="item.icon" class="h-4 w-4" :stroke-width="1.65" />
                            </span>
                            <div class="min-w-0">
                                <p class="text-xs font-bold text-[var(--maniratn-ink)] truncate">{{ item.title }}</p>
                                <p class="text-[11px] text-[var(--text-color-secondary)] leading-snug mt-0.5 line-clamp-1">{{ item.desc }}</p>
                            </div>
                        </Link>
                    </div>
                </div>
            </div>

            <!-- Modal Footer -->
            <div class="erp-overlay-footer px-4 py-2.5 border-t border-[var(--maniratn-border)] flex items-center justify-between text-[11px] text-[var(--text-color-secondary)]">
                <div class="flex items-center gap-3">
                    <span><kbd class="rounded px-1.5 py-0.5 text-[10px] font-semibold">F2</kbd> New Invoice</span>
                    <span><kbd class="rounded px-1.5 py-0.5 text-[10px] font-semibold">ESC</kbd> Close</span>
                </div>
                <span class="text-[10.5px] font-semibold opacity-75">KaratSetu Command Palette</span>
            </div>
        </div>
    </div>

    <!-- QUICK UPDATE BULLION RATES MODAL -->
    <div
        v-if="isRatesModalOpen"
        class="erp-modal-backdrop fixed inset-0 z-[9999] flex items-center justify-center p-4"
        @click.self="isRatesModalOpen = false"
    >
        <div class="erp-overlay-panel w-full max-w-lg rounded-[12px] p-6">
            <div class="flex items-start justify-between pb-3.5 mb-4 border-b border-[var(--maniratn-border)]">
                <div>
                    <h3 class="text-base font-bold text-[var(--maniratn-ink)]">Today's Bullion Rates</h3>
                    <p class="text-xs text-[var(--text-color-secondary)] mt-0.5">Live base prices used across sales billing &amp; valuations</p>
                </div>
                <button
                    type="button"
                    @click="isRatesModalOpen = false"
                    class="inline-flex h-8 w-8 items-center justify-center rounded-[10px] text-[var(--text-color-secondary)] hover:bg-[var(--surface-hover)] hover:text-[var(--maniratn-ink)] cursor-pointer border-0 transition-colors"
                    title="Close (ESC)"
                >
                    <X class="h-4 w-4" :stroke-width="1.65" />
                </button>
            </div>

            <form @submit.prevent="saveRates" class="space-y-4">
                <div class="space-y-1.5">
                    <label class="block text-xs font-bold text-[var(--maniratn-ink-soft)] uppercase tracking-[0.05em]">
                        24K Gold Sell Rate <span class="text-red-500">*</span>
                        <span class="text-[var(--text-color-secondary)] font-normal lowercase ml-1">(₹/gram)</span>
                    </label>
                    <div class="relative flex items-center">
                        <span class="absolute left-3.5 text-sm text-[var(--text-color-secondary)] font-semibold pointer-events-none">₹</span>
                        <input
                            v-model="rateForm.gold_sell"
                            type="number"
                            step="0.01"
                            required
                            placeholder="e.g. 7160.00"
                            class="erp-form-control tabular-nums w-full pl-8 pr-4 h-10 text-sm font-bold text-[var(--maniratn-ink)] outline-none [appearance:textfield] [&::-webkit-outer-spin-button]:appearance-none [&::-webkit-inner-spin-button]:appearance-none"
                        />
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div class="space-y-1.5">
                        <label class="block text-xs font-bold text-[var(--maniratn-ink-soft)] uppercase tracking-[0.05em]">
                            Gold Buy Rate <span class="text-red-500">*</span>
                            <span class="text-[var(--text-color-secondary)] font-normal lowercase ml-1">(₹/g)</span>
                        </label>
                        <div class="relative flex items-center">
                            <span class="absolute left-3.5 text-sm text-[var(--text-color-secondary)] font-semibold pointer-events-none">₹</span>
                            <input
                                v-model="rateForm.gold_buy"
                                type="number"
                                step="0.01"
                                required
                                placeholder="e.g. 7010.00"
                                class="erp-form-control tabular-nums w-full pl-8 pr-4 h-10 text-sm font-medium text-[var(--maniratn-ink)] outline-none [appearance:textfield] [&::-webkit-outer-spin-button]:appearance-none [&::-webkit-inner-spin-button]:appearance-none"
                            />
                        </div>
                    </div>

                    <div class="space-y-1.5">
                        <label class="block text-xs font-bold text-[var(--maniratn-ink-soft)] uppercase tracking-[0.05em]">
                            Silver Sell Rate <span class="text-red-500">*</span>
                            <span class="text-[var(--text-color-secondary)] font-normal lowercase ml-1">(₹/g)</span>
                        </label>
                        <div class="relative flex items-center">
                            <span class="absolute left-3.5 text-sm text-[var(--text-color-secondary)] font-semibold pointer-events-none">₹</span>
                            <input
                                v-model="rateForm.silver_sell"
                                type="number"
                                step="0.01"
                                required
                                placeholder="e.g. 88.00"
                                class="erp-form-control tabular-nums w-full pl-8 pr-4 h-10 text-sm font-medium text-[var(--maniratn-ink)] outline-none [appearance:textfield] [&::-webkit-outer-spin-button]:appearance-none [&::-webkit-inner-spin-button]:appearance-none"
                            />
                        </div>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2.5 pt-4 mt-2 border-t border-[var(--maniratn-border)]">
                    <button
                        type="button"
                        @click="isRatesModalOpen = false"
                        class="px-4 h-9.5 rounded-[10px] border border-[var(--maniratn-border-strong)] text-[0.88rem] font-semibold text-[var(--maniratn-ink-soft)] hover:bg-[var(--surface-hover)] cursor-pointer transition-colors"
                    >
                        Cancel
                    </button>
                    <button
                        type="submit"
                        :disabled="rateUpdating"
                        class="topbar-quick-btn px-5 h-9.5 rounded-[10px] text-[0.88rem] font-bold cursor-pointer disabled:opacity-50 transition-colors"
                    >
                        {{ rateUpdating ? 'Saving Rates...' : 'Update Market Rates' }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</template>
