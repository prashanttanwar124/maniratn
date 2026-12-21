<script setup lang="ts">
import { todayIndianDate, toIndianDateInput } from '@/utils/indiaTime';
import { Calendar, Download, ExternalLink, FileText, Loader2, RotateCcw } from 'lucide-vue-next';
import Button from 'primevue/button';
import Checkbox from 'primevue/checkbox';
import Dialog from 'primevue/dialog';
import Select from 'primevue/select';
import { computed, reactive, ref, watch } from 'vue';

interface MasterOption {
    id: number;
    name?: string;
    company_name?: string;
}

interface InitialFilters {
    category_id?: number | null;
    supplier_id?: number | null;
    counter_id?: number | null;
    purity_id?: number | null;
    pricing_mode?: string | null;
    stock_status?: string | null;
}

const props = withDefaults(
    defineProps<{
        visible: boolean;
        metalType: 'GOLD' | 'SILVER';
        reportUrl: string;
        categories: MasterOption[];
        suppliers: MasterOption[];
        counters: MasterOption[];
        purities?: MasterOption[];
        initialFilters?: InitialFilters;
    }>(),
    {
        purities: () => [],
        initialFilters: () => ({}),
    },
);

const emit = defineEmits<{
    (e: 'update:visible', value: boolean): void;
}>();

const isSilver = computed(() => props.metalType === 'SILVER');

type PresetKey = 'today' | 'yesterday' | 'last7' | 'month' | 'custom';
const activePreset = ref<PresetKey>('today');
const isDownloading = ref(false);
const downloadError = ref('');

const form = reactive({
    from_date: todayIndianDate(),
    to_date: todayIndianDate(),
    stock_status: 'all' as 'all' | 'available' | 'sold',
    category_id: null as number | null,
    supplier_id: null as number | null,
    counter_id: null as number | null,
    purity_id: null as number | null,
    pricing_mode: null as string | null,
    include_in_stock_list: true,
});

const categoryOptions = computed(() => [{ id: null, name: 'All Categories' }, ...props.categories]);
const supplierOptions = computed(() => [{ id: null, company_name: 'All Suppliers' }, ...props.suppliers]);
const counterOptions = computed(() => [{ id: null, name: 'All Counters' }, ...props.counters]);
const purityOptions = computed(() => [{ id: null, name: 'All Purities' }, ...props.purities]);
const pricingModeOptions = [
    { label: 'All Pricing Modes', value: null },
    { label: 'Weight Based', value: 'WEIGHT' },
    { label: 'Piece Based', value: 'PIECE' },
];

const shiftIndianDate = (daysOffset: number): string => {
    const base = new Date(`${todayIndianDate()}T12:00:00+05:30`);
    base.setDate(base.getDate() + daysOffset);
    return toIndianDateInput(base);
};

const monthStartIndianDate = (): string => {
    const todayStr = todayIndianDate();
    return `${todayStr.slice(0, 7)}-01`;
};

const applyPreset = (preset: PresetKey) => {
    activePreset.value = preset;
    const todayStr = todayIndianDate();

    if (preset === 'today') {
        form.from_date = todayStr;
        form.to_date = todayStr;
    } else if (preset === 'yesterday') {
        const y = shiftIndianDate(-1);
        form.from_date = y;
        form.to_date = y;
    } else if (preset === 'last7') {
        form.from_date = shiftIndianDate(-6);
        form.to_date = todayStr;
    } else if (preset === 'month') {
        form.from_date = monthStartIndianDate();
        form.to_date = todayStr;
    }
};

const onManualDateChange = () => {
    activePreset.value = 'custom';
};

const resetOptionalFilters = () => {
    form.stock_status = 'all';
    form.category_id = null;
    form.supplier_id = null;
    form.counter_id = null;
    form.purity_id = null;
    form.pricing_mode = null;
};

watch(
    () => props.visible,
    (isOpen) => {
        if (isOpen) {
            downloadError.value = '';
            applyPreset('today');
            form.category_id = props.initialFilters?.category_id ?? null;
            form.supplier_id = props.initialFilters?.supplier_id ?? null;
            form.counter_id = props.initialFilters?.counter_id ?? null;
            form.purity_id = props.initialFilters?.purity_id ?? null;
            form.pricing_mode = props.initialFilters?.pricing_mode ?? null;
            form.stock_status =
                props.initialFilters?.stock_status === 'available' || props.initialFilters?.stock_status === 'sold'
                    ? props.initialFilters.stock_status
                    : 'all';
        }
    },
);

const dayCount = computed(() => {
    if (!form.from_date || !form.to_date) return 0;
    const start = new Date(`${form.from_date}T00:00:00`);
    const end = new Date(`${form.to_date}T00:00:00`);
    if (Number.isNaN(start.getTime()) || Number.isNaN(end.getTime())) return 0;
    const diff = Math.round((end.getTime() - start.getTime()) / (1000 * 60 * 60 * 24));
    return diff >= 0 ? diff + 1 : 0;
});

const dateError = computed(() => {
    if (!form.from_date || !form.to_date) return 'Select both start and end dates.';
    if (form.to_date < form.from_date) return 'End date cannot be earlier than start date.';
    if (dayCount.value > 93) return 'Maximum 93 days (1 quarter) per PDF report.';
    return '';
});

const buildPdfUrl = (disposition: 'attachment' | 'inline'): string => {
    const params = new URLSearchParams();
    params.set('from_date', form.from_date);
    params.set('to_date', form.to_date);
    params.set('stock_status', form.stock_status);
    params.set('include_in_stock_list', form.include_in_stock_list ? '1' : '0');
    params.set('disposition', disposition);

    if (form.category_id) params.set('category_id', String(form.category_id));
    if (form.supplier_id) params.set('supplier_id', String(form.supplier_id));
    if (form.counter_id) params.set('counter_id', String(form.counter_id));
    if (!isSilver.value && form.purity_id) params.set('purity_id', String(form.purity_id));
    if (isSilver.value && form.pricing_mode) params.set('pricing_mode', String(form.pricing_mode));

    return `${props.reportUrl}?${params.toString()}`;
};

const previewPdf = () => {
    if (dateError.value || isDownloading.value) return;
    downloadError.value = '';
    window.open(buildPdfUrl('inline'), '_blank', 'noopener');
};

const downloadPdf = async () => {
    if (dateError.value || isDownloading.value) return;

    isDownloading.value = true;
    downloadError.value = '';

    try {
        const response = await fetch(buildPdfUrl('attachment'), {
            method: 'GET',
            credentials: 'same-origin',
            headers: {
                Accept: 'application/pdf',
            },
        });

        const contentType = response.headers.get('content-type') || '';

        if (!response.ok || !contentType.includes('application/pdf')) {
            throw new Error(`Could not generate PDF (HTTP ${response.status}). Try narrowing filters or unchecking the full in-stock list.`);
        }

        const blob = await response.blob();
        const disposition = response.headers.get('content-disposition') || '';
        const match = disposition.match(/filename="?([^";]+)"?/i);
        const fallbackName = `${isSilver.value ? 'silver' : 'gold'}-full-report-${form.from_date}.pdf`;
        const filename = match?.[1] || fallbackName;

        const objectUrl = URL.createObjectURL(blob);
        const link = document.createElement('a');
        link.href = objectUrl;
        link.download = filename;
        document.body.appendChild(link);
        link.click();
        link.remove();
        setTimeout(() => URL.revokeObjectURL(objectUrl), 15000);
    } catch (error: any) {
        downloadError.value = error?.message || 'Failed to generate PDF report. Please try again.';
    } finally {
        isDownloading.value = false;
    }
};
</script>

<template>
    <Dialog
        :visible="visible"
        modal
        :header="isSilver ? 'Generate Silver Day-Wise Report' : 'Generate Gold Day-Wise Report'"
        :style="{ width: '36rem' }"
        :breakpoints="{ '640px': '95vw' }"
        @update:visible="emit('update:visible', $event)"
    >
        <div class="space-y-5 pt-1">
            <!-- Banner Summary -->
            <div class="flex items-start gap-3 rounded-[10px] border border-[var(--maniratn-border)] bg-[var(--maniratn-panel-muted)] p-3.5">
                <span class="kpi-icon-box !h-9 !w-9">
                    <FileText class="h-[18px] w-[18px]" :stroke-width="1.65" />
                </span>
                <div class="min-w-0 text-xs">
                    <p class="font-bold text-[var(--maniratn-ink)]">
                        Full {{ isSilver ? 'Silver' : 'Gold' }} Stock &amp; Day-Wise Sales PDF
                    </p>
                    <p class="mt-0.5 text-[var(--text-color-secondary)] leading-relaxed">
                        Shows how many items you currently have in stock, how many were sold day-wise with sales values, category totals, and full itemized registers.
                    </p>
                </div>
            </div>

            <!-- 1. Date Presets -->
            <div class="space-y-2.5">
                <div class="flex items-center justify-between">
                    <label class="text-xs font-bold uppercase tracking-[0.05em] text-[var(--text-color-secondary)]">
                        Report Period
                    </label>
                    <span
                        v-if="dayCount > 0 && !dateError"
                        class="rounded-full bg-[var(--maniratn-panel-muted)] border border-[var(--maniratn-border)] px-2.5 py-0.5 text-[11px] font-semibold tabular-nums text-[var(--maniratn-ink)]"
                    >
                        {{ dayCount }} {{ dayCount === 1 ? 'Day' : 'Days' }}
                    </span>
                </div>

                <div class="erp-segmented-control w-full justify-between" role="group" aria-label="Quick date range">
                    <button type="button" class="flex-1" :class="{ active: activePreset === 'today' }" @click="applyPreset('today')">
                        Today
                    </button>
                    <button type="button" class="flex-1" :class="{ active: activePreset === 'yesterday' }" @click="applyPreset('yesterday')">
                        Yesterday
                    </button>
                    <button type="button" class="flex-1" :class="{ active: activePreset === 'last7' }" @click="applyPreset('last7')">
                        7 Days
                    </button>
                    <button type="button" class="flex-1" :class="{ active: activePreset === 'month' }" @click="applyPreset('month')">
                        This Month
                    </button>
                    <button type="button" class="flex-1" :class="{ active: activePreset === 'custom' }" @click="activePreset = 'custom'">
                        Custom
                    </button>
                </div>

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div>
                        <label class="mb-1.5 flex items-center gap-1.5 text-xs font-semibold text-surface-700">
                            <Calendar class="h-3.5 w-3.5 text-[var(--text-color-secondary)]" :stroke-width="1.65" />
                            <span>From Date <span class="text-red-500">*</span></span>
                        </label>
                        <input
                            v-model="form.from_date"
                            type="date"
                            class="erp-form-control tabular-nums w-full px-3 text-sm text-[var(--maniratn-ink)] outline-none"
                            @change="onManualDateChange"
                        />
                    </div>
                    <div>
                        <label class="mb-1.5 flex items-center gap-1.5 text-xs font-semibold text-surface-700">
                            <Calendar class="h-3.5 w-3.5 text-[var(--text-color-secondary)]" :stroke-width="1.65" />
                            <span>To Date <span class="text-red-500">*</span></span>
                        </label>
                        <input
                            v-model="form.to_date"
                            type="date"
                            class="erp-form-control tabular-nums w-full px-3 text-sm text-[var(--maniratn-ink)] outline-none"
                            @change="onManualDateChange"
                        />
                    </div>
                </div>

                <p v-if="dateError" class="text-xs font-medium text-red-600">{{ dateError }}</p>
            </div>

            <!-- 2. Activity Scope -->
            <div class="space-y-2">
                <label class="block text-xs font-bold uppercase tracking-[0.05em] text-[var(--text-color-secondary)]">
                    Report Scope
                </label>
                <div class="erp-segmented-control w-full justify-between" role="group" aria-label="Report activity scope">
                    <button type="button" class="flex-1" :class="{ active: form.stock_status === 'all' }" @click="form.stock_status = 'all'">
                        Added &amp; Sold
                    </button>
                    <button type="button" class="flex-1" :class="{ active: form.stock_status === 'available' }" @click="form.stock_status = 'available'">
                        Stock Added Only
                    </button>
                    <button type="button" class="flex-1" :class="{ active: form.stock_status === 'sold' }" @click="form.stock_status = 'sold'">
                        Sold Items Only
                    </button>
                </div>
            </div>

            <!-- 3. Optional Filters -->
            <div class="space-y-2.5 border-t border-[var(--maniratn-border)] pt-4">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-[0.05em] text-[var(--text-color-secondary)]">
                        Optional Filters
                    </span>
                    <button
                        type="button"
                        class="inline-flex items-center gap-1 text-xs font-semibold text-[var(--primary-color)] hover:underline cursor-pointer border-0 bg-transparent p-0"
                        @click="resetOptionalFilters"
                    >
                        <RotateCcw class="h-3 w-3" :stroke-width="1.8" />
                        Reset
                    </button>
                </div>

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-xs font-medium text-surface-700">Category</label>
                        <Select v-model="form.category_id" :options="categoryOptions" optionLabel="name" optionValue="id" class="w-full" />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-surface-700">Counter</label>
                        <Select v-model="form.counter_id" :options="counterOptions" optionLabel="name" optionValue="id" class="w-full" />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-surface-700">Supplier</label>
                        <Select v-model="form.supplier_id" :options="supplierOptions" optionLabel="company_name" optionValue="id" class="w-full" />
                    </div>
                    <div v-if="!isSilver">
                        <label class="mb-1 block text-xs font-medium text-surface-700">Purity</label>
                        <Select v-model="form.purity_id" :options="purityOptions" optionLabel="name" optionValue="id" class="w-full" />
                    </div>
                    <div v-else>
                        <label class="mb-1 block text-xs font-medium text-surface-700">Pricing Mode</label>
                        <Select v-model="form.pricing_mode" :options="pricingModeOptions" optionLabel="label" optionValue="value" class="w-full" />
                    </div>
                </div>

                <label class="mt-1 flex cursor-pointer items-center gap-2.5 rounded-[10px] border border-[var(--maniratn-border)] bg-[var(--maniratn-panel-muted)] px-3.5 py-2.5">
                    <Checkbox v-model="form.include_in_stock_list" binary />
                    <div class="text-xs">
                        <span class="font-semibold text-[var(--maniratn-ink)]">Include full current in-stock item list</span>
                        <p class="text-[11px] text-[var(--text-color-secondary)]">Lists every unsold item currently in hand along with barcode, counter, and weights.</p>
                    </div>
                </label>

                <p
                    v-if="downloadError"
                    class="rounded-[10px] border border-red-200 bg-red-50 px-3 py-2 text-xs font-medium text-red-700"
                >
                    {{ downloadError }}
                </p>
            </div>
        </div>

        <template #footer>
            <div class="flex flex-wrap items-center justify-between gap-2 w-full">
                <Button label="Cancel" text severity="secondary" size="small" :disabled="isDownloading" @click="emit('update:visible', false)" />
                <div class="flex items-center gap-2">
                    <Button
                        severity="secondary"
                        outlined
                        size="small"
                        :disabled="Boolean(dateError) || isDownloading"
                        @click="previewPdf"
                    >
                        <ExternalLink class="h-3.5 w-3.5 mr-1.5" :stroke-width="1.65" />
                        Preview PDF
                    </Button>
                    <Button
                        size="small"
                        :disabled="Boolean(dateError) || isDownloading"
                        @click="downloadPdf"
                    >
                        <Loader2 v-if="isDownloading" class="h-3.5 w-3.5 mr-1.5 animate-spin" :stroke-width="1.8" />
                        <Download v-else class="h-3.5 w-3.5 mr-1.5" :stroke-width="1.65" />
                        {{ isDownloading ? 'Generating...' : 'Download PDF' }}
                    </Button>
                </div>
            </div>
        </template>
    </Dialog>
</template>
