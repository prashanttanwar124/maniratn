<script setup>
import PageHeader from '@/components/PageHeader.vue';
import DashboardTrendChart from '@/components/charts/DashboardTrendChart.vue';
import TopCategoriesChart from '@/components/charts/TopCategoriesChart.vue';
import VaultAllocationChart from '@/components/charts/VaultAllocationChart.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatIndianDate } from '@/utils/indiaTime';
import { Link, useForm, usePage } from '@inertiajs/vue3';
import {
    AlertTriangle,
    ArrowLeftRight,
    ArrowRight,
    ArrowUpRight,
    BarChart3,
    Cake,
    ClipboardList,
    Clock,
    Coins,
    FilePlus2,
    Gem,
    Hammer,
    History,
    Inbox,
    LayoutDashboard,
    MessageCircle,
    Pencil,
    Printer,
    ReceiptText,
    TrendingDown,
    TrendingUp,
    Users,
    Vault,
    Wallet,
} from 'lucide-vue-next';
import Button from 'primevue/button';
import Dialog from 'primevue/dialog';
import InputNumber from 'primevue/inputnumber';
import InputText from 'primevue/inputtext';
import Select from 'primevue/select';
import Tag from 'primevue/tag';
import Textarea from 'primevue/textarea';
import { computed, ref } from 'vue';
import { route } from 'ziggy-js';

const props = defineProps({
    rates: Object,
    vaults: Object,
    isDayOpen: Boolean,
    metrics: Object,
    analytics: Object,
    karigars: Array,
    activities: Array,
    recent_vault_movements: Array,
    recent_invoices: Array,
    recent_expenses: Array,
    opening_expectation: Object,
    customer_reminders: Array,
});

const page = usePage();
const can = computed(() => page.props.auth?.can || {});
const openingExpectation = computed(() => props.opening_expectation || { cash: 0, gold: 0, silver: 0, date: null });

const getInitials = (name) => {
    if (!name) return 'CU';
    const parts = name.trim().split(' ').filter(Boolean);
    if (parts.length === 1) return parts[0].substring(0, 2).toUpperCase();
    return (parts[0][0] + parts[parts.length - 1][0]).toUpperCase();
};

const quickLinks = computed(() => [
    {
        label: 'New Invoice',
        href: route('invoices.create'),
        icon: FilePlus2,
        badge: 'F2',
        primary: true,
    },
    {
        label: 'Invoices',
        href: route('invoices.index'),
        icon: ReceiptText,
        badge: `${props.recent_invoices?.length || 0}`,
    },
    {
        label: 'Orders',
        href: route('orders.index'),
        icon: ClipboardList,
        badge: `${(props.metrics?.new_orders || 0) + (props.metrics?.in_production || 0)} active`,
    },
    {
        label: 'Customers',
        href: route('customers.index'),
        icon: Users,
        badge: 'Khata',
    },
    {
        label: 'Gold Stock',
        href: route('products.index'),
        icon: Gem,
        badge: 'Catalog',
    },
    {
        label: 'Karigars',
        href: route('karigars.index'),
        icon: Hammer,
        badge: `${props.karigars?.length || 0} holding`,
    },
]);

// Forms
const rateForm = useForm({
    gold_sell: parseFloat(props.rates?.gold_sell || 0),
    gold_buy: parseFloat(props.rates?.gold_buy || 0),
    silver_sell: parseFloat(props.rates?.silver_sell || 0),
});

const dayForm = useForm({
    opening_cash: parseFloat(openingExpectation.value?.cash || 0),
    opening_gold: parseFloat(openingExpectation.value?.gold || 0),
    opening_silver: parseFloat(openingExpectation.value?.silver || 0),
    mismatch_reason: '',
    reopen_reason: '',
});

const dayOpeningMismatch = computed(() => {
    return (
        Boolean(openingExpectation.value?.has_expectation) &&
        (Math.abs(Number(dayForm.opening_cash || 0) - Number(openingExpectation.value?.cash || 0)) > 0.0001 ||
            Math.abs(Number(dayForm.opening_gold || 0) - Number(openingExpectation.value?.gold || 0)) > 0.0001 ||
            Math.abs(Number(dayForm.opening_silver || 0) - Number(openingExpectation.value?.silver || 0)) > 0.0001)
    );
});

const closeForm = useForm({
    closing_cash: null,
    closing_gold: null,
    closing_silver: null,
});

const expenseForm = useForm({
    title: '',
    category: 'Food',
    amount: null,
    payment_method: 'CASH',
    date: new Date(),
});

const vaultTransferForm = useForm({
    from_vault: 'CASH',
    to_vault: 'BANK',
    amount: null,
    note: '',
    date: new Date(),
});

// Dialogs
const showRateDialog = ref(false);
const showDayDialog = ref(false);
const showCloseDialog = ref(false);
const showExpenseDialog = ref(false);
const showVaultTransferDialog = ref(false);

// Interactive Analytics State
const activeChartTab = ref('overview'); // 'overview' | 'sales' | 'collections' | 'bullion'
const chartRange = ref('14D'); // '7D' | '14D' | '30D'
const activeFeedTab = ref('movements'); // 'movements' | 'celebrations' | 'expenses'

const activeAlerts = computed(() => Number(props.metrics?.overdue_items || 0) + (props.isDayOpen ? 0 : 1));
const hasAlerts = computed(() => (props.metrics?.overdue_items || 0) > 0 || (props.metrics?.new_orders || 0) > 0 || (props.karigars?.length || 0) > 0);

const expenseCategories = ['Food', 'Travel', 'Utility', 'Salary', 'Repair', 'Other'];
const expenseMethods = ['CASH', 'UPI', 'BANK'];
const vaultTransferOptions = [
    { label: 'Cash in Hand', value: 'CASH' },
    { label: 'Bank', value: 'BANK' },
];
const vaultLabels = {
    CASH: 'Cash in Hand',
    BANK: 'Bank',
    SILVER: 'Silver Vault',
    GOLD: 'Gold Vault',
};

const formatCurrency = (val) =>
    new Intl.NumberFormat('en-IN', {
        style: 'currency',
        currency: 'INR',
        maximumFractionDigits: 0,
    }).format(val || 0);

const formatWeight = (val) => `${Number(val || 0).toFixed(3)} g`;

const formatReminderDate = (val) =>
    formatIndianDate(val, {
        day: 'numeric',
        month: 'short',
    });

const formatVaultMovementAmount = (movement) => {
    return ['GOLD', 'SILVER'].includes(movement.vault_type) ? formatWeight(movement.amount) : formatCurrency(movement.amount);
};

// Rates & Valuations
const goldSellRate = computed(() => Number(props.rates?.gold_sell || 0));
const goldBuyRate = computed(() => Number(props.rates?.gold_buy || 0));
const silverSellRate = computed(() => Number(props.rates?.silver_sell || 0));
const gold22kRate = computed(() => Math.round(goldSellRate.value * 0.916));

const goldValuation = computed(() => props.analytics?.valuations?.gold_value ?? Number(props.vaults?.gold || 0) * goldSellRate.value);
const silverValuation = computed(() => props.analytics?.valuations?.silver_value ?? Number(props.vaults?.silver || 0) * silverSellRate.value);
const liquidTotal = computed(() => Number(props.vaults?.cash || 0) + Number(props.vaults?.bank || 0));
const totalAssetsValuation = computed(() => liquidTotal.value + goldValuation.value + silverValuation.value);

// Chart Data Slices
const filteredSalesData = computed(() => {
    const raw = props.analytics?.sales_trend || [];
    const count = chartRange.value === '7D' ? 7 : chartRange.value === '14D' ? 14 : 30;
    return raw.slice(-count);
});

const filteredBullionData = computed(() => {
    const raw = props.analytics?.bullion_trend || [];
    const count = chartRange.value === '7D' ? 7 : 14;
    return raw.slice(-count);
});

const rangeTotals = computed(() => {
    const list = filteredSalesData.value;
    return {
        sales: list.reduce((acc, i) => acc + Number(i.sales || 0), 0),
        collections: list.reduce((acc, i) => acc + Number(i.collections || 0), 0),
        expenses: list.reduce((acc, i) => acc + Number(i.expenses || 0), 0),
        invoices: list.reduce((acc, i) => acc + Number(i.invoices_count || 0), 0),
    };
});

const monthGrowth = computed(() => Number(props.analytics?.month_metrics?.growth_pct || 0));
const thisMonthSales = computed(() => Number(props.analytics?.month_metrics?.this_month_sales || 0));

const topCategories = computed(() => props.analytics?.metal_mix?.top_categories || []);
const goldSoldWeight30d = computed(() => Number(props.analytics?.metal_mix?.gold_weight || 0));
const silverSoldWeight30d = computed(() => Number(props.analytics?.metal_mix?.silver_weight || 0));

const paymentModesList = computed(() => {
    const pm = props.analytics?.payment_modes || { CASH: 0, UPI: 0, CARD: 0, BANK: 0 };
    const entries = [
        { key: 'CASH', label: 'Cash', value: Number(pm.CASH || 0), color: 'bg-[#1c3633] dark:bg-[#4a8b80]' },
        { key: 'UPI', label: 'UPI', value: Number(pm.UPI || 0), color: 'bg-emerald-500' },
        { key: 'CARD', label: 'Card', value: Number(pm.CARD || 0), color: 'bg-[#c08f34]' },
        { key: 'BANK', label: 'Bank', value: Number(pm.BANK || 0), color: 'bg-sky-500' },
    ];
    const total = entries.reduce((sum, e) => sum + e.value, 0);
    return entries.map((e) => ({
        ...e,
        pct: total > 0 ? Math.round((e.value / total) * 100) : 0,
    }));
});

// Day Close Variance & Validation
const closingCashDifference = computed(() => {
    if (closeForm.closing_cash === null || closeForm.closing_cash === undefined) return null;
    return Number(closeForm.closing_cash || 0) - Number(props.vaults?.cash || 0);
});

const closingGoldDifference = computed(() => {
    if (closeForm.closing_gold === null || closeForm.closing_gold === undefined) return null;
    return Number(closeForm.closing_gold || 0) - Number(props.vaults?.gold || 0);
});

const closingSilverDifference = computed(() => {
    if (closeForm.closing_silver === null || closeForm.closing_silver === undefined) return null;
    return Number(closeForm.closing_silver || 0) - Number(props.vaults?.silver || 0);
});

const transferSourceBalance = computed(() => {
    const source = vaultTransferForm.from_vault?.toLowerCase();
    return Number(props.vaults?.[source] || 0);
});

const transferAmountExceedsBalance = computed(() => {
    if (vaultTransferForm.amount === null || vaultTransferForm.amount === undefined) return false;
    return Number(vaultTransferForm.amount || 0) > transferSourceBalance.value;
});

const transferCanSubmit = computed(() => {
    return (
        vaultTransferForm.from_vault &&
        vaultTransferForm.to_vault &&
        vaultTransferForm.from_vault !== vaultTransferForm.to_vault &&
        Number(vaultTransferForm.amount || 0) > 0 &&
        !transferAmountExceedsBalance.value &&
        String(vaultTransferForm.note || '').trim().length > 0
    );
});

const expenseSourceVaultLabel = computed(() => (expenseForm.payment_method === 'CASH' ? 'Cash in Hand' : 'Bank'));
const expenseSourceBalance = computed(() => {
    return expenseForm.payment_method === 'CASH' ? Number(props.vaults?.cash || 0) : Number(props.vaults?.bank || 0);
});
const expenseAmountExceedsBalance = computed(() => {
    if (expenseForm.amount === null || expenseForm.amount === undefined) return false;
    return Number(expenseForm.amount || 0) > expenseSourceBalance.value;
});
const expenseCanSubmit = computed(() => {
    return (
        String(expenseForm.title || '').trim().length > 0 &&
        String(expenseForm.category || '').trim().length > 0 &&
        expenseForm.payment_method &&
        Number(expenseForm.amount || 0) > 0 &&
        !expenseAmountExceedsBalance.value &&
        Boolean(expenseForm.date)
    );
});

const saveRates = () => {
    rateForm.post(route('dashboard.update-rates'), {
        onSuccess: () => (showRateDialog.value = false),
    });
};

const openShop = () => {
    dayForm.post(route('dashboard.open-day'), {
        onSuccess: () => (showDayDialog.value = false),
    });
};

const closeShop = () => {
    closeForm.post(route('dashboard.close-day'), {
        onSuccess: () => (showCloseDialog.value = false),
    });
};

const openCloseDialog = () => {
    closeForm.clearErrors();
    showCloseDialog.value = true;
};

const saveExpense = () => {
    expenseForm.post(route('expenses.store'), {
        preserveScroll: true,
        onSuccess: () => {
            showExpenseDialog.value = false;
            expenseForm.reset();
            expenseForm.category = 'Food';
            expenseForm.payment_method = 'CASH';
            expenseForm.date = new Date();
        },
    });
};

const openExpenseDialog = () => {
    expenseForm.clearErrors();
    showExpenseDialog.value = true;
};

const saveVaultTransfer = () => {
    vaultTransferForm.post(route('dashboard.add-funds'), {
        preserveScroll: true,
        onSuccess: () => {
            showVaultTransferDialog.value = false;
            vaultTransferForm.reset();
            vaultTransferForm.from_vault = 'CASH';
            vaultTransferForm.to_vault = 'BANK';
            vaultTransferForm.date = new Date();
        },
    });
};

const openVaultTransferDialog = () => {
    vaultTransferForm.clearErrors();
    showVaultTransferDialog.value = true;
};

const sendWhatsAppWish = (reminder) => {
    const cleanMobile = String(reminder.mobile || '').replace(/\D/g, '');
    const phone = cleanMobile.startsWith('91') ? cleanMobile : `91${cleanMobile}`;
    const greeting = reminder.type === 'Birthday' ? 'Happy Birthday' : 'Happy Anniversary';
    const text = encodeURIComponent(
        `Dear ${reminder.customer_name},\n\nWarmest wishes on your ${greeting} from all of us at Maniratn Jewellers!\n\nVisit us to explore our latest fine jewellery collection!\n\nWarm regards,\nManiratn Jewellers`,
    );
    window.open(`https://wa.me/${phone}?text=${text}`, '_blank', 'noopener');
};
</script>

<template>
    <AppLayout>
        <div class="space-y-5 pb-8">
            <!-- 1. STANDARD PAGE HEADER -->
            <PageHeader
                title="Admin Dashboard"
                subtitle="Real-time overview of store sales, cashflow, bullion rates, safe inventory, and workshop pipeline."
                :icon="LayoutDashboard"
                :breadcrumbs="[{ label: 'Core Operations' }, { label: 'Dashboard' }]"
            >
                <template #meta>
                    <span
                        class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-semibold"
                        :class="isDayOpen ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-rose-50 text-rose-700 border border-rose-200'"
                    >
                        <span class="h-1.5 w-1.5 rounded-full" :class="isDayOpen ? 'bg-emerald-500 animate-pulse' : 'bg-rose-500'"></span>
                        {{ isDayOpen ? 'Store Open' : 'Register Closed' }}
                    </span>
                    <span
                        v-if="activeAlerts"
                        class="inline-flex items-center gap-1 rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-semibold text-amber-800 border border-amber-200"
                    >
                        <AlertTriangle class="h-3 w-3" :stroke-width="1.8" />
                        {{ activeAlerts }} Action Required
                    </span>
                </template>
                <template #actions>
                    <Link :href="route('invoices.create')">
                        <Button label="New Bill" icon="pi pi-plus" size="small" />
                    </Link>
                    <Button v-if="can.manage_expenses" label="Expense" icon="pi pi-minus-circle" size="small" outlined severity="secondary" @click="openExpenseDialog" />
                    <Button v-if="can.manage_daily_rates" label="Rates" icon="pi pi-pencil" size="small" outlined severity="secondary" @click="showRateDialog = true" />
                    <Button v-if="can.manage_vault && !isDayOpen" label="Open Day" icon="pi pi-lock-open" size="small" severity="success" @click="showDayDialog = true" />
                    <Button v-if="can.manage_vault && isDayOpen" label="Close Day" icon="pi pi-lock" size="small" severity="danger" outlined @click="openCloseDialog" />
                </template>
            </PageHeader>

            <!-- 2. KPI SUMMARY STRIP (4 UNIFORM CARDS) -->
            <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <!-- KPI 1: Today's Sales -->
                <div class="erp-stat-card">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <span class="erp-stat-card__label">Today's Sales</span>
                            <span class="erp-stat-card__value">{{ formatCurrency(metrics?.today_sales) }}</span>
                        </div>
                        <span class="kpi-icon-box">
                            <ReceiptText class="h-[18px] w-[18px]" :stroke-width="1.65" />
                        </span>
                    </div>
                    <div class="mt-2.5 flex items-center justify-between gap-2 text-xs">
                        <span class="text-[var(--text-color-secondary)]">
                            <strong class="tabular-nums text-[var(--maniratn-ink)]">{{ recent_invoices?.length || 0 }}</strong> recent bills
                        </span>
                        <span
                            v-if="monthGrowth !== 0"
                            class="inline-flex items-center gap-0.5 rounded-full px-2 py-0.5 text-[10.5px] font-bold tabular-nums"
                            :class="monthGrowth > 0 ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700'"
                        >
                            <TrendingUp v-if="monthGrowth > 0" class="h-3 w-3" :stroke-width="2" />
                            <TrendingDown v-else class="h-3 w-3" :stroke-width="2" />
                            {{ monthGrowth > 0 ? '+' : '' }}{{ monthGrowth }}% MoM
                        </span>
                    </div>
                </div>

                <!-- KPI 2: Today's Collections -->
                <div class="erp-stat-card">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <span class="erp-stat-card__label">Today's Collections</span>
                            <span class="erp-stat-card__value !text-emerald-700">{{ formatCurrency(metrics?.today_collections) }}</span>
                        </div>
                        <span
                            class="kpi-icon-box"
                            style="background: color-mix(in srgb, #10b981 12%, var(--maniratn-panel)); color: #059669"
                        >
                            <Wallet class="h-[18px] w-[18px]" :stroke-width="1.65" />
                        </span>
                    </div>
                    <div class="mt-2.5 flex items-center justify-between gap-2 text-xs text-[var(--text-color-secondary)]">
                        <span>Today's Expenses</span>
                        <strong class="tabular-nums text-rose-600">{{ formatCurrency(metrics?.today_expenses) }}</strong>
                    </div>
                </div>

                <!-- KPI 3: Workshop Orders -->
                <div class="erp-stat-card">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <span class="erp-stat-card__label">Active Orders</span>
                            <span class="erp-stat-card__value">{{ (metrics?.new_orders || 0) + (metrics?.in_production || 0) }}</span>
                        </div>
                        <span
                            class="kpi-icon-box"
                            style="background: color-mix(in srgb, #f59e0b 13%, var(--maniratn-panel)); color: #d97706"
                        >
                            <ClipboardList class="h-[18px] w-[18px]" :stroke-width="1.65" />
                        </span>
                    </div>
                    <div class="mt-2.5 flex items-center justify-between gap-2 text-xs">
                        <span class="text-[var(--text-color-secondary)]">
                            <strong class="tabular-nums text-emerald-700">{{ metrics?.ready_items || 0 }}</strong> ready for pickup
                        </span>
                        <span
                            v-if="metrics?.overdue_items > 0"
                            class="rounded-full bg-rose-50 px-2 py-0.5 text-[10.5px] font-bold text-rose-700 tabular-nums"
                        >
                            {{ metrics.overdue_items }} overdue
                        </span>
                    </div>
                </div>

                <!-- KPI 4: Safe Gold & Vault Valuation -->
                <div class="erp-stat-card">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <span class="erp-stat-card__label">Safe Gold Stock</span>
                            <span class="erp-stat-card__value">{{ formatWeight(vaults?.gold) }}</span>
                        </div>
                        <span
                            class="kpi-icon-box"
                            style="background: color-mix(in srgb, #c08f34 14%, var(--maniratn-panel)); color: var(--maniratn-gold)"
                        >
                            <Gem class="h-[18px] w-[18px]" :stroke-width="1.65" />
                        </span>
                    </div>
                    <div class="mt-2.5 flex items-center justify-between gap-2 text-xs text-[var(--text-color-secondary)]">
                        <span>Gold Valuation</span>
                        <strong class="tabular-nums text-[var(--maniratn-ink)]">{{ formatCurrency(goldValuation) }}</strong>
                    </div>
                </div>
            </section>

            <!-- 3. COMPACT QUICK ACCESS STRIP -->
            <section class="grid grid-cols-2 gap-2.5 sm:grid-cols-3 xl:grid-cols-6">
                <Link
                    v-for="item in quickLinks"
                    :key="item.label"
                    :href="item.href"
                    class="group flex items-center justify-between gap-2 rounded-[10px] border border-[var(--maniratn-border)] bg-[var(--maniratn-panel)] px-3.5 py-2.5 transition-all hover:border-[var(--primary-color)]"
                >
                    <div class="flex items-center gap-2.5 min-w-0">
                        <span
                            class="flex h-7.5 w-7.5 shrink-0 items-center justify-center rounded-[8px] transition-colors"
                            :class="item.primary ? 'bg-[var(--maniratn-ink)] text-white dark:bg-[var(--primary-color)]' : 'bg-[var(--surface-hover)] text-[var(--primary-color)]'"
                        >
                            <component :is="item.icon" class="h-[15px] w-[15px]" :stroke-width="1.65" />
                        </span>
                        <span class="truncate text-xs font-semibold text-[var(--maniratn-ink)]">{{ item.label }}</span>
                    </div>
                    <span class="shrink-0 rounded-full bg-[var(--maniratn-panel-muted)] px-2 py-0.5 text-[10px] font-semibold tabular-nums text-[var(--text-color-secondary)]">
                        {{ item.badge }}
                    </span>
                </Link>
            </section>

            <!-- 4. PRIMARY ANALYTICS ROW: TREND CHART (8 COLS) + VAULT DOUGHNUT (4 COLS) -->
            <section class="grid grid-cols-1 gap-5 xl:grid-cols-12">
                <!-- Interactive Chart.js Financial & Bullion Trend -->
                <div class="erp-panel flex flex-col xl:col-span-8">
                    <div class="flex flex-col gap-3 border-b border-[var(--maniratn-border)] px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                        <div class="flex items-center gap-2.5">
                            <span class="kpi-icon-box !h-8.5 !w-8.5">
                                <BarChart3 class="h-4 w-4" :stroke-width="1.65" />
                            </span>
                            <div>
                                <h2 class="text-[0.98rem] font-bold text-[var(--maniratn-ink)]">Revenue, Cashflow &amp; Bullion Analytics</h2>
                                <p class="text-xs text-[var(--text-color-secondary)]">
                                    This Month Sales: <strong class="tabular-nums text-[var(--maniratn-ink)]">{{ formatCurrency(thisMonthSales) }}</strong>
                                </p>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <div class="erp-segmented-control" role="tablist" aria-label="Chart range">
                                <button
                                    v-for="range in ['7D', '14D', '30D']"
                                    :key="range"
                                    type="button"
                                    :class="{ active: chartRange === range }"
                                    @click="chartRange = range"
                                >
                                    {{ range }}
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Mode Switcher & Range KPI Strip -->
                    <div class="flex flex-col gap-3 border-b border-[var(--maniratn-border)] bg-[var(--maniratn-panel-muted)] px-5 py-3 sm:flex-row sm:items-center sm:justify-between">
                        <div class="erp-segmented-control" role="tablist" aria-label="Analytics metric">
                            <button type="button" :class="{ active: activeChartTab === 'overview' }" @click="activeChartTab = 'overview'">
                                Cashflow
                            </button>
                            <button type="button" :class="{ active: activeChartTab === 'sales' }" @click="activeChartTab = 'sales'">
                                Sales
                            </button>
                            <button type="button" :class="{ active: activeChartTab === 'collections' }" @click="activeChartTab = 'collections'">
                                Collections
                            </button>
                            <button type="button" :class="{ active: activeChartTab === 'bullion' }" @click="activeChartTab = 'bullion'">
                                Bullion Rates
                            </button>
                        </div>

                        <div class="flex flex-wrap items-center gap-4 text-xs">
                            <template v-if="activeChartTab !== 'bullion'">
                                <div>
                                    <span class="text-[10.5px] font-semibold uppercase tracking-[0.04em] text-[var(--text-color-secondary)]">{{ chartRange }} Sales</span>
                                    <div class="font-bold tabular-nums text-[var(--maniratn-ink)]">{{ formatCurrency(rangeTotals.sales) }}</div>
                                </div>
                                <div class="h-6 w-px bg-[var(--maniratn-border)]"></div>
                                <div>
                                    <span class="text-[10.5px] font-semibold uppercase tracking-[0.04em] text-[var(--text-color-secondary)]">Collected</span>
                                    <div class="font-bold tabular-nums text-emerald-700">{{ formatCurrency(rangeTotals.collections) }}</div>
                                </div>
                                <div class="hidden h-6 w-px bg-[var(--maniratn-border)] sm:block"></div>
                                <div class="hidden sm:block">
                                    <span class="text-[10.5px] font-semibold uppercase tracking-[0.04em] text-[var(--text-color-secondary)]">Expenses</span>
                                    <div class="font-bold tabular-nums text-rose-600">{{ formatCurrency(rangeTotals.expenses) }}</div>
                                </div>
                            </template>
                            <template v-else>
                                <div>
                                    <span class="text-[10.5px] font-semibold uppercase tracking-[0.04em] text-[var(--text-color-secondary)]">24K Gold</span>
                                    <div class="font-bold tabular-nums text-[var(--maniratn-gold)]">₹{{ goldSellRate.toLocaleString('en-IN') }}/g</div>
                                </div>
                                <div class="h-6 w-px bg-[var(--maniratn-border)]"></div>
                                <div>
                                    <span class="text-[10.5px] font-semibold uppercase tracking-[0.04em] text-[var(--text-color-secondary)]">Silver 925</span>
                                    <div class="font-bold tabular-nums text-[var(--maniratn-ink)]">₹{{ silverSellRate.toLocaleString('en-IN') }}/g</div>
                                </div>
                            </template>
                        </div>
                    </div>

                    <!-- Chart.js Canvas -->
                    <div class="flex-1 p-5">
                        <DashboardTrendChart
                            :mode="activeChartTab"
                            :range="chartRange"
                            :sales-data="filteredSalesData"
                            :bullion-data="filteredBullionData"
                        />
                    </div>
                </div>

                <!-- Vault & Asset Allocation (Chart.js Doughnut) -->
                <div class="erp-panel flex flex-col justify-between xl:col-span-4">
                    <div class="flex items-center justify-between border-b border-[var(--maniratn-border)] px-5 py-4">
                        <div class="flex items-center gap-2.5">
                            <span class="kpi-icon-box !h-8.5 !w-8.5">
                                <Vault class="h-4 w-4" :stroke-width="1.65" />
                            </span>
                            <div>
                                <h2 class="text-[0.98rem] font-bold text-[var(--maniratn-ink)]">Safe &amp; Vault Mix</h2>
                                <p class="text-xs text-[var(--text-color-secondary)]">Live liquid &amp; bullion assets</p>
                            </div>
                        </div>

                        <button
                            v-if="can.manage_vault && isDayOpen"
                            type="button"
                            class="inline-flex items-center gap-1 rounded-[8px] border border-[var(--maniratn-border)] bg-[var(--maniratn-panel-muted)] px-2.5 py-1.5 text-xs font-semibold text-[var(--maniratn-ink)] transition-colors hover:border-[var(--primary-color)] hover:text-[var(--primary-color)] cursor-pointer"
                            @click="openVaultTransferDialog"
                        >
                            <ArrowLeftRight class="h-3.5 w-3.5" :stroke-width="1.65" />
                            Transfer
                        </button>
                    </div>

                    <div class="px-5 py-4">
                        <VaultAllocationChart
                            :cash="Number(vaults?.cash || 0)"
                            :bank="Number(vaults?.bank || 0)"
                            :gold-value="Number(goldValuation || 0)"
                            :silver-value="Number(silverValuation || 0)"
                        />

                        <div class="mt-4 space-y-2.5 text-xs">
                            <div class="flex items-center justify-between rounded-[8px] border border-[var(--maniratn-border)] px-3 py-2">
                                <div class="flex items-center gap-2">
                                    <span class="h-2.5 w-2.5 rounded-full bg-[#1c3633] dark:bg-[#4a8b80]"></span>
                                    <span class="font-medium text-[var(--text-color-secondary)]">Cash in Hand</span>
                                </div>
                                <span class="font-bold tabular-nums text-[var(--maniratn-ink)]">{{ formatCurrency(vaults?.cash) }}</span>
                            </div>

                            <div class="flex items-center justify-between rounded-[8px] border border-[var(--maniratn-border)] px-3 py-2">
                                <div class="flex items-center gap-2">
                                    <span class="h-2.5 w-2.5 rounded-full bg-sky-600"></span>
                                    <span class="font-medium text-[var(--text-color-secondary)]">Bank Account</span>
                                </div>
                                <span class="font-bold tabular-nums text-[var(--maniratn-ink)]">{{ formatCurrency(vaults?.bank) }}</span>
                            </div>

                            <div class="flex items-center justify-between rounded-[8px] border border-[var(--maniratn-border)] px-3 py-2">
                                <div class="flex items-center gap-2">
                                    <span class="h-2.5 w-2.5 rounded-full bg-[#c08f34]"></span>
                                    <span class="font-medium text-[var(--text-color-secondary)]">Gold Safe</span>
                                </div>
                                <div class="text-right">
                                    <span class="font-bold tabular-nums text-[var(--maniratn-gold)]">{{ formatWeight(vaults?.gold) }}</span>
                                    <span class="ml-1.5 text-[10.5px] tabular-nums text-[var(--text-color-secondary)]">({{ formatCurrency(goldValuation) }})</span>
                                </div>
                            </div>

                            <div class="flex items-center justify-between rounded-[8px] border border-[var(--maniratn-border)] px-3 py-2">
                                <div class="flex items-center gap-2">
                                    <span class="h-2.5 w-2.5 rounded-full bg-slate-400"></span>
                                    <span class="font-medium text-[var(--text-color-secondary)]">Silver Drawer</span>
                                </div>
                                <div class="text-right">
                                    <span class="font-bold tabular-nums text-[var(--maniratn-ink)]">{{ formatWeight(vaults?.silver) }}</span>
                                    <span class="ml-1.5 text-[10.5px] tabular-nums text-[var(--text-color-secondary)]">({{ formatCurrency(silverValuation) }})</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- 5. SECONDARY ANALYTICS: CATEGORY MIX (7 COLS) + BULLION RATES & ALERTS (5 COLS) -->
            <section class="grid grid-cols-1 gap-5 xl:grid-cols-12">
                <!-- 30-Day Category Breakdown (Chart.js Bar) + Payment Modes -->
                <div class="erp-panel flex flex-col justify-between xl:col-span-7">
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[var(--maniratn-border)] px-5 py-4">
                        <div>
                            <h2 class="text-[0.98rem] font-bold text-[var(--maniratn-ink)]">Top Jewellery Categories (30 Days)</h2>
                            <p class="text-xs text-[var(--text-color-secondary)]">Sales revenue, item count &amp; net weight sold</p>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 text-xs">
                            <span class="inline-flex items-center gap-1.5 rounded-full border border-amber-200 bg-amber-50 px-2.5 py-1 font-semibold tabular-nums text-amber-800">
                                Gold Sold: {{ formatWeight(goldSoldWeight30d) }}
                            </span>
                            <span class="inline-flex items-center gap-1.5 rounded-full border border-[var(--maniratn-border)] bg-[var(--maniratn-panel-muted)] px-2.5 py-1 font-semibold tabular-nums text-[var(--maniratn-ink-soft)]">
                                Silver Sold: {{ formatWeight(silverSoldWeight30d) }}
                            </span>
                        </div>
                    </div>

                    <div class="p-5">
                        <TopCategoriesChart :categories="topCategories" />
                    </div>

                    <!-- Today's Payment Modes Breakdown -->
                    <div class="border-t border-[var(--maniratn-border)] bg-[var(--maniratn-panel-muted)] px-5 py-3.5">
                        <div class="mb-2 flex items-center justify-between text-[11px] font-bold uppercase tracking-[0.05em] text-[var(--text-color-secondary)]">
                            <span>Today's Collection Channels</span>
                            <span class="tabular-nums text-[var(--maniratn-ink)]">{{ formatCurrency(metrics?.today_collections) }}</span>
                        </div>
                        <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-4">
                            <div
                                v-for="pm in paymentModesList"
                                :key="pm.key"
                                class="rounded-[8px] border border-[var(--maniratn-border)] bg-[var(--maniratn-panel)] px-3 py-2"
                            >
                                <div class="flex items-center justify-between text-[11px] text-[var(--text-color-secondary)]">
                                    <span class="flex items-center gap-1.5 font-semibold">
                                        <span class="h-2 w-2 rounded-full" :class="pm.color"></span>
                                        {{ pm.label }}
                                    </span>
                                    <span class="tabular-nums">{{ pm.pct }}%</span>
                                </div>
                                <div class="mt-1 text-xs font-bold tabular-nums text-[var(--maniratn-ink)]">{{ formatCurrency(pm.value) }}</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right Column: Today's Bullion Rates + Workshop Alerts -->
                <div class="flex flex-col gap-5 xl:col-span-5">
                    <!-- Today's Bullion Rates -->
                    <div class="erp-panel">
                        <div class="flex items-center justify-between border-b border-[var(--maniratn-border)] px-5 py-3.5">
                            <div class="flex items-center gap-2.5">
                                <span
                                    class="kpi-icon-box !h-8 !w-8"
                                    style="background: color-mix(in srgb, #c08f34 14%, var(--maniratn-panel)); color: var(--maniratn-gold)"
                                >
                                    <Coins class="h-4 w-4" :stroke-width="1.65" />
                                </span>
                                <div>
                                    <h2 class="text-[0.95rem] font-bold text-[var(--maniratn-ink)]">Today's Bullion Rates</h2>
                                    <p class="text-[11px] text-[var(--text-color-secondary)]">Live benchmark per gram</p>
                                </div>
                            </div>

                            <button
                                v-if="can.manage_daily_rates"
                                type="button"
                                class="inline-flex items-center gap-1 rounded-[8px] border border-[var(--maniratn-border)] bg-[var(--maniratn-panel-muted)] px-2.5 py-1.5 text-xs font-semibold text-[var(--maniratn-ink)] transition-colors hover:border-[var(--primary-color)] hover:text-[var(--primary-color)] cursor-pointer"
                                @click="showRateDialog = true"
                            >
                                <Pencil class="h-3.5 w-3.5" :stroke-width="1.65" />
                                Edit
                            </button>
                        </div>

                        <div class="grid grid-cols-2 gap-2.5 p-4">
                            <div class="rounded-[10px] border border-[var(--maniratn-border)] bg-[var(--maniratn-panel-muted)] p-3">
                                <span class="text-[10.5px] font-bold uppercase tracking-[0.05em] text-[var(--text-color-secondary)]">Gold 24K (Fine)</span>
                                <div class="mt-1 text-base font-extrabold tabular-nums text-[var(--maniratn-gold)]">
                                    ₹{{ goldSellRate.toLocaleString('en-IN') }}<span class="text-[11px] font-medium text-[var(--text-color-secondary)]">/g</span>
                                </div>
                            </div>

                            <div class="rounded-[10px] border border-[var(--maniratn-border)] bg-[var(--maniratn-panel-muted)] p-3">
                                <span class="text-[10.5px] font-bold uppercase tracking-[0.05em] text-[var(--text-color-secondary)]">Gold 22K (916)</span>
                                <div class="mt-1 text-base font-extrabold tabular-nums text-[var(--maniratn-ink)]">
                                    ₹{{ gold22kRate.toLocaleString('en-IN') }}<span class="text-[11px] font-medium text-[var(--text-color-secondary)]">/g</span>
                                </div>
                            </div>

                            <div class="rounded-[10px] border border-[var(--maniratn-border)] bg-[var(--maniratn-panel-muted)] p-3">
                                <span class="text-[10.5px] font-bold uppercase tracking-[0.05em] text-[var(--text-color-secondary)]">Old Gold Buy</span>
                                <div class="mt-1 text-base font-extrabold tabular-nums text-[var(--maniratn-ink)]">
                                    ₹{{ goldBuyRate.toLocaleString('en-IN') }}<span class="text-[11px] font-medium text-[var(--text-color-secondary)]">/g</span>
                                </div>
                            </div>

                            <div class="rounded-[10px] border border-[var(--maniratn-border)] bg-[var(--maniratn-panel-muted)] p-3">
                                <span class="text-[10.5px] font-bold uppercase tracking-[0.05em] text-[var(--text-color-secondary)]">Silver 925</span>
                                <div class="mt-1 text-base font-extrabold tabular-nums text-[var(--maniratn-ink)]">
                                    ₹{{ silverSellRate.toLocaleString('en-IN') }}<span class="text-[11px] font-medium text-[var(--text-color-secondary)]">/g</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Workshop & Store Alerts -->
                    <div class="erp-panel flex-1">
                        <div class="flex items-center justify-between border-b border-[var(--maniratn-border)] px-5 py-3.5">
                            <div class="flex items-center gap-2">
                                <AlertTriangle class="h-4 w-4 text-amber-600" :stroke-width="1.65" />
                                <h2 class="text-[0.95rem] font-bold text-[var(--maniratn-ink)]">Action Required</h2>
                            </div>
                            <span class="rounded-full bg-[var(--maniratn-panel-muted)] px-2 py-0.5 text-[10.5px] font-semibold text-[var(--text-color-secondary)]">
                                Live Status
                            </span>
                        </div>

                        <div class="space-y-2 p-4 text-xs">
                            <div
                                v-if="metrics?.overdue_items > 0"
                                class="flex items-center justify-between gap-2 rounded-[10px] border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-rose-900"
                            >
                                <div class="flex items-center gap-2 min-w-0">
                                    <Clock class="h-4 w-4 shrink-0 text-rose-600" :stroke-width="1.65" />
                                    <span class="truncate">
                                        <strong>{{ metrics.overdue_items }} Overdue Order{{ metrics.overdue_items > 1 ? 's' : '' }}</strong> past due date
                                    </span>
                                </div>
                                <Link :href="route('orders.index')" class="shrink-0 font-bold text-rose-700 hover:underline inline-flex items-center gap-0.5">
                                    View <ArrowRight class="h-3 w-3" />
                                </Link>
                            </div>

                            <div
                                v-if="metrics?.new_orders > 0"
                                class="flex items-center justify-between gap-2 rounded-[10px] border border-[var(--maniratn-border)] bg-[var(--maniratn-panel-muted)] px-3.5 py-2.5 text-[var(--maniratn-ink)]"
                            >
                                <div class="flex items-center gap-2 min-w-0">
                                    <Inbox class="h-4 w-4 shrink-0 text-[var(--primary-color)]" :stroke-width="1.65" />
                                    <span class="truncate">
                                        <strong>{{ metrics.new_orders }} New Order{{ metrics.new_orders > 1 ? 's' : '' }}</strong> awaiting karigar
                                    </span>
                                </div>
                                <Link :href="route('orders.index')" class="shrink-0 font-bold text-[var(--primary-color)] hover:underline inline-flex items-center gap-0.5">
                                    Assign <ArrowRight class="h-3 w-3" />
                                </Link>
                            </div>

                            <div
                                v-if="karigars?.length > 0"
                                class="flex items-center justify-between gap-2 rounded-[10px] border border-amber-200 bg-amber-50 px-3.5 py-2.5 text-amber-900"
                            >
                                <div class="flex items-center gap-2 min-w-0">
                                    <Hammer class="h-4 w-4 shrink-0 text-amber-700" :stroke-width="1.65" />
                                    <span class="truncate">
                                        <strong>{{ karigars.length }} Karigar{{ karigars.length > 1 ? 's' : '' }}</strong> holding store gold
                                    </span>
                                </div>
                                <Link :href="route('karigars.index')" class="shrink-0 font-bold text-amber-800 hover:underline inline-flex items-center gap-0.5">
                                    Ledger <ArrowRight class="h-3 w-3" />
                                </Link>
                            </div>

                            <div v-if="!hasAlerts" class="py-5 text-center text-xs text-[var(--text-color-secondary)]">
                                All workshop queues and registers are clear.
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- 6. OPERATIONS ROW: RECENT INVOICES (8 COLS) + TABBED LIVE FEED (4 COLS) -->
            <section class="grid grid-cols-1 gap-5 xl:grid-cols-12">
                <!-- Recent Invoices Table -->
                <div class="erp-panel overflow-hidden xl:col-span-8">
                    <div class="flex items-center justify-between border-b border-[var(--maniratn-border)] px-5 py-4">
                        <div class="flex items-center gap-2">
                            <ReceiptText class="h-4 w-4 text-[var(--primary-color)]" :stroke-width="1.65" />
                            <h2 class="text-[0.98rem] font-bold text-[var(--maniratn-ink)]">Recent Invoices</h2>
                        </div>
                        <Link
                            :href="route('invoices.index')"
                            class="inline-flex items-center gap-1 text-xs font-semibold text-[var(--primary-color)] hover:underline"
                        >
                            View all invoices
                            <ArrowUpRight class="h-3.5 w-3.5" :stroke-width="1.65" />
                        </Link>
                    </div>

                    <div class="erp-native-table !rounded-none !border-0 !shadow-none">
                        <table class="w-full text-left text-xs border-collapse">
                            <thead>
                                <tr class="border-b border-[var(--maniratn-border)]">
                                    <th>Invoice #</th>
                                    <th>Customer</th>
                                    <th>Date</th>
                                    <th>Status</th>
                                    <th class="text-right">Total</th>
                                    <th class="text-right">Action</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[var(--maniratn-border)]">
                                <tr v-for="inv in recent_invoices" :key="inv.id">
                                    <td>
                                        <span class="erp-code-pill inline-flex items-center rounded-full border px-2.5 py-0.5 text-[11px] font-semibold text-[var(--maniratn-ink)]">
                                            {{ inv.invoice_number }}
                                        </span>
                                    </td>

                                    <td>
                                        <div class="flex items-center gap-2.5">
                                            <div class="flex h-7.5 w-7.5 shrink-0 items-center justify-center rounded-full bg-[var(--surface-hover)] text-[10.5px] font-bold text-[var(--primary-color)]">
                                                {{ getInitials(inv.customer_name) }}
                                            </div>
                                            <div class="min-w-0">
                                                <div class="truncate font-semibold text-[var(--maniratn-ink)]">{{ inv.customer_name }}</div>
                                                <div class="text-[10.5px] text-[var(--text-color-secondary)]">Retail Bill</div>
                                            </div>
                                        </div>
                                    </td>

                                    <td class="whitespace-nowrap text-[var(--text-color-secondary)]">
                                        {{ formatReminderDate(inv.date) }}
                                    </td>

                                    <td>
                                        <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-[10.5px] font-semibold text-emerald-700">
                                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                            Billed
                                        </span>
                                    </td>

                                    <td class="whitespace-nowrap text-right text-sm font-bold tabular-nums text-[var(--maniratn-ink)]">
                                        {{ formatCurrency(inv.total_amount) }}
                                    </td>

                                    <td class="text-right">
                                        <a
                                            :href="route('invoices.print', inv.id)"
                                            target="_blank"
                                            class="inline-flex items-center gap-1.5 rounded-[8px] border border-[var(--maniratn-border)] bg-[var(--maniratn-panel)] px-2.5 py-1 text-xs font-semibold text-[var(--maniratn-ink)] transition-colors hover:border-[var(--primary-color)] hover:text-[var(--primary-color)]"
                                        >
                                            <Printer class="h-3.5 w-3.5" :stroke-width="1.65" />
                                            <span>Print</span>
                                        </a>
                                    </td>
                                </tr>

                                <tr v-if="!recent_invoices?.length">
                                    <td colspan="6" class="py-10 text-center text-xs text-[var(--text-color-secondary)]">
                                        No invoices created yet.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Tabbed Live Activity, Celebrations & Expenses Card -->
                <div class="erp-panel flex flex-col xl:col-span-4">
                    <div class="border-b border-[var(--maniratn-border)] px-4 py-3.5">
                        <div class="erp-segmented-control w-full justify-between" role="tablist">
                            <button
                                type="button"
                                class="flex-1 inline-flex items-center justify-center gap-1"
                                :class="{ active: activeFeedTab === 'movements' }"
                                @click="activeFeedTab = 'movements'"
                            >
                                <History class="h-3 w-3" :stroke-width="1.8" />
                                <span>Audit</span>
                            </button>
                            <button
                                type="button"
                                class="flex-1 inline-flex items-center justify-center gap-1"
                                :class="{ active: activeFeedTab === 'celebrations' }"
                                @click="activeFeedTab = 'celebrations'"
                            >
                                <Cake class="h-3 w-3" :stroke-width="1.8" />
                                <span>CRM ({{ customer_reminders?.length || 0 }})</span>
                            </button>
                            <button
                                type="button"
                                class="flex-1 inline-flex items-center justify-center gap-1"
                                :class="{ active: activeFeedTab === 'expenses' }"
                                @click="activeFeedTab = 'expenses'"
                            >
                                <Wallet class="h-3 w-3" :stroke-width="1.8" />
                                <span>Expenses</span>
                            </button>
                        </div>
                    </div>

                    <div class="flex-1 p-4">
                        <!-- Tab 1: Vault Audit Movements -->
                        <div v-if="activeFeedTab === 'movements'" class="space-y-2.5">
                            <div
                                v-for="m in (recent_vault_movements || []).slice(0, 6)"
                                :key="m.id"
                                class="flex items-start justify-between gap-2 border-b border-[var(--maniratn-border)] pb-2.5 text-xs last:border-0 last:pb-0"
                            >
                                <div class="min-w-0">
                                    <div class="flex items-center gap-1.5">
                                        <span class="font-semibold text-[var(--maniratn-ink)]">{{ vaultLabels[m.vault_type] || m.vault_type }}</span>
                                        <span
                                            class="rounded-full px-1.5 py-0.5 text-[9.5px] font-bold"
                                            :class="m.direction === 'CREDIT' ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700'"
                                        >
                                            {{ m.direction === 'CREDIT' ? '+IN' : '-OUT' }}
                                        </span>
                                    </div>
                                    <div class="mt-0.5 truncate text-[11px] text-[var(--text-color-secondary)]">
                                        {{ m.note || m.reference || m.time }}
                                    </div>
                                    <div v-if="m.fine_weight !== null" class="mt-0.5 text-[10px] tabular-nums text-[var(--text-color-secondary)]">
                                        Fine {{ formatWeight(m.fine_weight) }}
                                        <span v-if="m.purity_percent !== null">· {{ Number(m.purity_percent).toFixed(2) }}%</span>
                                    </div>
                                </div>
                                <span class="shrink-0 font-bold tabular-nums text-[var(--maniratn-ink)]">{{ formatVaultMovementAmount(m) }}</span>
                            </div>

                            <div v-if="!recent_vault_movements?.length" class="py-8 text-center text-xs text-[var(--text-color-secondary)]">
                                No recent vault movements recorded.
                            </div>
                        </div>

                        <!-- Tab 2: CRM Celebrations -->
                        <div v-else-if="activeFeedTab === 'celebrations'" class="space-y-2.5">
                            <div
                                v-for="r in (customer_reminders || []).slice(0, 5)"
                                :key="`${r.customer_id}-${r.type}`"
                                class="flex items-center justify-between gap-2 rounded-[10px] border p-3 text-xs"
                                :class="r.is_today ? 'border-amber-300 bg-amber-50' : 'border-[var(--maniratn-border)] bg-[var(--maniratn-panel-muted)]'"
                            >
                                <div class="min-w-0">
                                    <div class="flex items-center gap-1.5">
                                        <span class="truncate font-semibold text-[var(--maniratn-ink)]">{{ r.customer_name }}</span>
                                        <Tag :value="r.is_today ? 'Today' : r.type" :severity="r.is_today ? 'warn' : 'secondary'" class="!text-[9.5px]" />
                                    </div>
                                    <div class="mt-0.5 text-[11px] tabular-nums text-[var(--text-color-secondary)]">
                                        {{ formatReminderDate(r.date) }} · {{ r.mobile }}
                                    </div>
                                </div>

                                <button
                                    type="button"
                                    class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-[8px] border border-emerald-200 bg-emerald-50 text-emerald-700 transition-colors hover:bg-emerald-600 hover:text-white cursor-pointer"
                                    title="Send WhatsApp Greeting"
                                    @click="sendWhatsAppWish(r)"
                                >
                                    <MessageCircle class="h-4 w-4" :stroke-width="1.65" />
                                </button>
                            </div>

                            <div v-if="!customer_reminders?.length" class="py-8 text-center text-xs text-[var(--text-color-secondary)]">
                                No upcoming birthdays or anniversaries this week.
                            </div>
                        </div>

                        <!-- Tab 3: Recent Expenses -->
                        <div v-else class="space-y-2.5">
                            <div
                                v-for="exp in (recent_expenses || []).slice(0, 6)"
                                :key="exp.id"
                                class="flex items-center justify-between gap-2 border-b border-[var(--maniratn-border)] pb-2.5 text-xs last:border-0 last:pb-0"
                            >
                                <div class="min-w-0">
                                    <div class="truncate font-semibold text-[var(--maniratn-ink)]">{{ exp.title }}</div>
                                    <div class="mt-0.5 text-[11px] text-[var(--text-color-secondary)]">
                                        {{ exp.category }} · {{ exp.payment_method }} · {{ exp.time }}
                                    </div>
                                </div>
                                <span class="shrink-0 font-bold tabular-nums text-rose-600">-{{ formatCurrency(exp.amount) }}</span>
                            </div>

                            <div v-if="!recent_expenses?.length" class="py-8 text-center text-xs text-[var(--text-color-secondary)]">
                                No recent store expenses recorded.
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        </div>

        <!-- ========================================== -->
        <!-- DIALOGS & MODALS (Business Logic Preserved) -->
        <!-- ========================================== -->

        <!-- 1. Update Daily Rates Dialog -->
        <Dialog v-model:visible="showRateDialog" modal header="Update Daily Market Rates" :style="{ width: '420px' }">
            <div class="space-y-4 pt-1">
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-surface-700">Gold Sell Rate (24K fine per gram) <span class="text-red-500">*</span></label>
                    <InputNumber v-model="rateForm.gold_sell" mode="currency" currency="INR" locale="en-IN" class="w-full" :min="0" />
                </div>
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-surface-700">Gold Buy Rate (Old Gold per gram) <span class="text-red-500">*</span></label>
                    <InputNumber v-model="rateForm.gold_buy" mode="currency" currency="INR" locale="en-IN" class="w-full" :min="0" />
                </div>
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-surface-700">Silver Sell Rate (Per gram) <span class="text-red-500">*</span></label>
                    <InputNumber v-model="rateForm.silver_sell" mode="currency" currency="INR" locale="en-IN" class="w-full" :min="0" />
                </div>
            </div>

            <template #footer>
                <div class="flex justify-end gap-2">
                    <Button label="Cancel" text severity="secondary" size="small" @click="showRateDialog = false" />
                    <Button label="Save Rates" icon="pi pi-check" size="small" :loading="rateForm.processing" @click="saveRates" />
                </div>
            </template>
        </Dialog>

        <!-- 2. Open Day Dialog -->
        <Dialog v-model:visible="showDayDialog" modal header="Open Store Day Register" :style="{ width: '460px' }">
            <div class="space-y-4 pt-1">
                <div class="rounded-[10px] border border-amber-200 bg-amber-50 p-3 text-xs text-amber-900">
                    Verify cash and metal in safe drawers before opening the store for billing. Opening the day records physical verification and does not change vault balance.
                </div>
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-surface-700">Opening Cash in Hand</label>
                    <InputNumber v-model="dayForm.opening_cash" mode="currency" currency="INR" locale="en-IN" class="w-full" />
                    <small v-if="dayForm.errors.opening_cash" class="mt-1 block text-xs text-red-500">{{ dayForm.errors.opening_cash }}</small>
                </div>
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-surface-700">Opening Gold in Safe (g)</label>
                    <InputNumber v-model="dayForm.opening_gold" :minFractionDigits="3" class="w-full" suffix=" g" />
                    <small v-if="dayForm.errors.opening_gold" class="mt-1 block text-xs text-red-500">{{ dayForm.errors.opening_gold }}</small>
                </div>
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-surface-700">Opening Silver in Drawer (g)</label>
                    <InputNumber v-model="dayForm.opening_silver" :minFractionDigits="3" class="w-full" suffix=" g" />
                    <small v-if="dayForm.errors.opening_silver" class="mt-1 block text-xs text-red-500">{{ dayForm.errors.opening_silver }}</small>
                </div>

                <div v-if="dayOpeningMismatch">
                    <label class="mb-1.5 block text-xs font-semibold text-rose-700">Reason for Register Discrepancy <span class="text-red-500">*</span></label>
                    <Textarea v-model="dayForm.mismatch_reason" rows="2" class="w-full" placeholder="Explain why physical count differs from expected closing..." />
                    <small v-if="dayForm.errors.mismatch_reason" class="mt-1 block text-xs text-red-500">{{ dayForm.errors.mismatch_reason }}</small>
                </div>
            </div>

            <template #footer>
                <div class="flex justify-end gap-2">
                    <Button label="Cancel" text severity="secondary" size="small" @click="showDayDialog = false" />
                    <Button label="Confirm & Open Day" icon="pi pi-lock-open" severity="success" size="small" :loading="dayForm.processing" @click="openShop" />
                </div>
            </template>
        </Dialog>

        <!-- 3. Close Day Dialog -->
        <Dialog v-model:visible="showCloseDialog" modal header="Close Daily Register" :style="{ width: '460px' }">
            <div class="space-y-4 pt-1">
                <div class="rounded-[10px] border border-[var(--maniratn-border)] bg-[var(--maniratn-panel-muted)] p-3 text-xs text-[var(--text-color-secondary)]">
                    Physical count will be compared against system balances to record any day-end variance. System vault balances remain untouched.
                </div>
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-surface-700">Physical Closing Cash <span class="text-red-500">*</span></label>
                    <InputNumber v-model="closeForm.closing_cash" mode="currency" currency="INR" locale="en-IN" class="w-full" />
                    <small v-if="closingCashDifference !== null" :class="closingCashDifference === 0 ? 'text-emerald-600' : 'text-rose-600'" class="mt-1 block font-semibold text-xs tabular-nums">
                        Variance: {{ formatCurrency(closingCashDifference) }}
                    </small>
                    <small v-if="closeForm.errors.closing_cash" class="mt-1 block text-xs text-red-500">{{ closeForm.errors.closing_cash }}</small>
                </div>
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-surface-700">Physical Closing Gold (g) <span class="text-red-500">*</span></label>
                    <InputNumber v-model="closeForm.closing_gold" :minFractionDigits="3" class="w-full" suffix=" g" />
                    <small v-if="closingGoldDifference !== null" :class="closingGoldDifference === 0 ? 'text-emerald-600' : 'text-rose-600'" class="mt-1 block font-semibold text-xs tabular-nums">
                        Variance: {{ closingGoldDifference > 0 ? '+' : '' }}{{ Number(closingGoldDifference).toFixed(3) }} g
                    </small>
                    <small v-if="closeForm.errors.closing_gold" class="mt-1 block text-xs text-red-500">{{ closeForm.errors.closing_gold }}</small>
                </div>
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-surface-700">Physical Closing Silver (g) <span class="text-red-500">*</span></label>
                    <InputNumber v-model="closeForm.closing_silver" :minFractionDigits="3" class="w-full" suffix=" g" />
                    <small v-if="closingSilverDifference !== null" :class="closingSilverDifference === 0 ? 'text-emerald-600' : 'text-rose-600'" class="mt-1 block font-semibold text-xs tabular-nums">
                        Variance: {{ closingSilverDifference > 0 ? '+' : '' }}{{ Number(closingSilverDifference).toFixed(3) }} g
                    </small>
                    <small v-if="closeForm.errors.closing_silver" class="mt-1 block text-xs text-red-500">{{ closeForm.errors.closing_silver }}</small>
                </div>
            </div>

            <template #footer>
                <div class="flex justify-end gap-2">
                    <Button label="Cancel" text severity="secondary" size="small" @click="showCloseDialog = false" />
                    <Button label="Finalize & Close Day" icon="pi pi-lock" severity="danger" size="small" :loading="closeForm.processing" @click="closeShop" />
                </div>
            </template>
        </Dialog>

        <!-- 4. Add Expense Dialog -->
        <Dialog v-model:visible="showExpenseDialog" modal header="Record Store Expense" :style="{ width: '440px' }">
            <div class="space-y-4 pt-1">
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-surface-700">Expense Title / Description <span class="text-red-500">*</span></label>
                    <InputText v-model="expenseForm.title" class="w-full" placeholder="e.g. Workshop Snacks, Cleaning, Staff Lunch" />
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-surface-700">Category</label>
                        <Select v-model="expenseForm.category" :options="expenseCategories" class="w-full" />
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-surface-700">Payment Mode</label>
                        <Select v-model="expenseForm.payment_method" :options="expenseMethods" class="w-full" />
                    </div>
                </div>
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-surface-700">Amount <span class="text-red-500">*</span></label>
                    <InputNumber v-model="expenseForm.amount" mode="currency" currency="INR" locale="en-IN" class="w-full" :min="1" />
                    <small v-if="expenseAmountExceedsBalance" class="mt-1 block font-semibold text-xs text-rose-600">
                        Amount exceeds available {{ expenseSourceVaultLabel }} ({{ formatCurrency(expenseSourceBalance) }})
                    </small>
                </div>
            </div>

            <template #footer>
                <div class="flex justify-end gap-2">
                    <Button label="Cancel" text severity="secondary" size="small" @click="showExpenseDialog = false" />
                    <Button label="Save Expense" icon="pi pi-check" severity="danger" size="small" :disabled="!expenseCanSubmit" :loading="expenseForm.processing" @click="saveExpense" />
                </div>
            </template>
        </Dialog>

        <!-- 5. Vault Transfer Dialog -->
        <Dialog v-model:visible="showVaultTransferDialog" modal header="Vault Funds Transfer" :style="{ width: '440px' }">
            <div class="space-y-4 pt-1">
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-surface-700">From Account</label>
                        <Select v-model="vaultTransferForm.from_vault" :options="vaultTransferOptions" optionLabel="label" optionValue="value" class="w-full" />
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-surface-700">To Account</label>
                        <Select v-model="vaultTransferForm.to_vault" :options="vaultTransferOptions" optionLabel="label" optionValue="value" class="w-full" />
                    </div>
                </div>
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-surface-700">Transfer Amount <span class="text-red-500">*</span></label>
                    <InputNumber v-model="vaultTransferForm.amount" mode="currency" currency="INR" locale="en-IN" class="w-full" :min="1" />
                    <small v-if="transferAmountExceedsBalance" class="mt-1 block font-semibold text-xs text-rose-600">
                        Amount exceeds available source balance ({{ formatCurrency(transferSourceBalance) }})
                    </small>
                </div>
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-surface-700">Transfer Note / Reason <span class="text-red-500">*</span></label>
                    <InputText v-model="vaultTransferForm.note" class="w-full" placeholder="e.g. Bank cash deposit, UPI settlement" />
                </div>
            </div>

            <template #footer>
                <div class="flex justify-end gap-2">
                    <Button label="Cancel" text severity="secondary" size="small" @click="showVaultTransferDialog = false" />
                    <Button label="Transfer Funds" icon="pi pi-arrow-right-arrow-left" size="small" :disabled="!transferCanSubmit" :loading="vaultTransferForm.processing" @click="saveVaultTransfer" />
                </div>
            </template>
        </Dialog>
    </AppLayout>
</template>
