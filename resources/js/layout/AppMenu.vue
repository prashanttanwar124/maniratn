<script setup>
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import AppMenuItem from './AppMenuItem.vue';
import {
    BadgeCheck,
    Building2,
    CalendarClock,
    CheckSquare,
    ClipboardCheck,
    ClipboardList,
    Coins,
    FilePlus2,
    Gem,
    Globe,
    Hammer,
    IdCard,
    KeyRound,
    Landmark,
    LayoutDashboard,
    LayoutGrid,
    Lock,
    ReceiptText,
    ShieldCheck,
    Sparkles,
    Tags,
    Truck,
    UserCircle,
    UserCog,
    Users,
    Wallet,
} from 'lucide-vue-next';

const page = usePage();
const can = computed(() => page.props.auth?.can || {});
const role = computed(() => page.props.auth?.role || 'user');

const visibleModel = computed(() => {
    const c = can.value;
    const isAdmin = role.value === 'admin';

    const sections = [
        {
            label: 'Core Operations',
            items: [
                { label: 'Dashboard', icon: LayoutDashboard, to: '/dashboard', visible: Boolean(c.view_dashboard) },
                { label: 'New Invoice', icon: FilePlus2, to: '/invoices/create', exact: true, visible: Boolean(c.manage_invoices) },
                { label: 'Invoices', icon: ReceiptText, to: '/invoices', exact: true, visible: Boolean(c.manage_invoices) },
                { label: 'Orders', icon: ClipboardList, to: '/orders', visible: Boolean(c.create_order || c.manage_orders) },
                { label: 'Verification Tags', icon: BadgeCheck, to: '/verification-tags', visible: Boolean(c.manage_invoices) },
            ],
        },
        {
            label: 'Inventory & Stock',
            items: [
                { label: 'Gold Products', icon: Gem, to: '/products', visible: Boolean(c.manage_products) },
                { label: 'Silver Products', icon: Coins, to: '/silver-products', visible: Boolean(c.manage_products) },
                { label: 'Categories', icon: Tags, to: '/categories', visible: Boolean(c.manage_categories) },
                { label: 'Counters', icon: LayoutGrid, to: '/counters', visible: Boolean(c.manage_categories) },
                { label: 'Purities', icon: ShieldCheck, to: '/purities', visible: Boolean(c.manage_categories) },
                { label: 'Gold Stock Count', icon: ClipboardCheck, to: '/gold-stock-count', visible: Boolean(c.manage_stock_counts) },
            ],
        },
        {
            label: 'Finance & CRM',
            items: [
                { label: 'Customers', icon: Users, to: '/customers', visible: Boolean(c.manage_customers) },
                { label: 'Expenses', icon: Wallet, to: '/expenses', visible: Boolean(c.manage_expenses) },
                { label: 'Gold Schemes', icon: Sparkles, to: '/gold-schemes', visible: Boolean(c.manage_gold_schemes) },
                { label: 'Mortgages (Girvi)', icon: Landmark, to: '/mortgages', visible: Boolean(c.manage_mortgages) },
                { label: 'Tasks', icon: CheckSquare, to: '/tasks' },
            ],
        },
        {
            label: 'Partners & Team',
            items: [
                { label: 'Karigars', icon: Hammer, to: '/karigars', visible: Boolean(c.manage_orders || c.settle_karigar) },
                { label: 'Suppliers', icon: Truck, to: '/suppliers', visible: Boolean(c.manage_suppliers) },
                { label: 'Staff', icon: IdCard, to: '/staff', visible: Boolean(c.manage_users) },
                { label: 'Attendance', icon: CalendarClock, to: '/attendance', visible: Boolean(c.manage_users) },
                { label: 'Users', icon: UserCog, to: '/users', visible: Boolean(c.manage_users) },
            ],
        },
        {
            label: 'Administration',
            items: [
                { label: 'Website Catalog', icon: Globe, to: '/website-products', visible: Boolean(c.manage_products) },
                { label: 'Business Profile', icon: Building2, to: '/settings/business-profile', visible: Boolean(c.manage_users) },
                { label: 'Profile', icon: UserCircle, to: '/settings/profile' },
                { label: 'Password', icon: KeyRound, to: '/settings/password', visible: Boolean(c.manage_users || isAdmin) },
                { label: 'Two-Factor Auth', icon: Lock, to: '/settings/two-factor', visible: Boolean(c.manage_users || isAdmin) },
            ],
        },
    ];

    return sections
        .map((section) => ({
            ...section,
            items: (section.items || []).filter((item) => item.visible !== false),
        }))
        .filter((section) => (section.items || []).length > 0);
});
</script>

<template>
    <ul class="layout-menu">
        <template v-for="(item, i) in visibleModel" :key="item.label">
            <AppMenuItem :item="item" :index="i" />
        </template>
    </ul>
</template>
