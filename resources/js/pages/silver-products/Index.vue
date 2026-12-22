<script setup>
import InventoryReportDialog from '@/components/InventoryReportDialog.vue';
import PageHeader from '@/components/PageHeader.vue';
import SearchInput from '@/components/SearchInput.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { router, useForm } from '@inertiajs/vue3';
import throttle from 'lodash/throttle';
import { Coins, FileText, ScanLine } from 'lucide-vue-next';
import { useToast } from 'primevue/usetoast';
import { computed, ref, watch } from 'vue';
import { route } from 'ziggy-js';

import Button from 'primevue/button';
import Column from 'primevue/column';
import DataTable from 'primevue/datatable';
import Dialog from 'primevue/dialog';
import Drawer from 'primevue/drawer';
import FileUpload from 'primevue/fileupload';
import Image from 'primevue/image';
import InputNumber from 'primevue/inputnumber';
import InputText from 'primevue/inputtext';
import Paginator from 'primevue/paginator';
import Select from 'primevue/select';
import Tag from 'primevue/tag';
import Textarea from 'primevue/textarea';

const props = defineProps({
    silverProducts: Object,
    categories: Array,
    suppliers: Array,
    counters: Array,
    filters: Object,
    summary: Object,
    category_breakdown: Array,
});

const toast = useToast();
const productDialog = ref(false);
const reportDialog = ref(false);
const deleteDialog = ref(false);
const duplicateDialog = ref(false);
const bulkActionDialog = ref(false);
const soldInvoiceDialog = ref(false);
const selectedSoldProduct = ref(null);
const historyDrawerVisible = ref(false);
const historyLoading = ref(false);
const historyProduct = ref(null);
const historyTimeline = ref([]);
const product = ref({});
const isEditing = ref(false);
const previewImage = ref(null);
const batchMode = ref(false);
const batchRows = ref([{ gross_weight: null, net_weight: null }]);
const selectedProductIds = ref([]);
const search = ref(props.filters?.search || '');
const categoryFilter = ref(props.filters?.category_id ? Number(props.filters.category_id) : null);
const supplierFilter = ref(props.filters?.supplier_id ? Number(props.filters.supplier_id) : null);
const counterFilter = ref(props.filters?.counter_id ? Number(props.filters.counter_id) : null);
const stockStatusFilter = ref(props.filters?.stock_status || null);
const pricingModeFilter = ref(props.filters?.pricing_mode || null);
const scanBarcode = ref('');
const isScanning = ref(false);

const categoryOptions = computed(() => [{ id: null, name: 'All Categories' }, ...props.categories]);
const supplierOptions = computed(() => [{ id: null, company_name: 'All Suppliers' }, ...props.suppliers]);
const counterOptions = computed(() => [{ id: null, name: 'All Counters' }, ...props.counters]);
const stockStatusOptions = [
    { label: 'All Stock', value: null },
    { label: 'In Stock', value: 'available' },
    { label: 'Sold', value: 'sold' },
];
const pricingModeFilterOptions = [
    { label: 'All Pricing', value: null },
    { label: 'Per Piece', value: 'PIECE' },
    { label: 'By Weight', value: 'WEIGHT' },
];
const activeFilterCount = computed(() => {
    return [
        Boolean(search.value),
        categoryFilter.value !== null,
        supplierFilter.value !== null,
        counterFilter.value !== null,
        stockStatusFilter.value !== null,
        pricingModeFilter.value !== null,
    ].filter(Boolean).length;
});

const currentPageSelection = computed({
    get: () => {
        const selectedIds = new Set(selectedProductIds.value);

        return props.silverProducts.data.filter((item) => selectedIds.has(item.id));
    },
    set: (pageSelection) => {
        const currentPageIds = new Set(props.silverProducts.data.map((item) => item.id));
        const preservedSelections = selectedProductIds.value.filter((id) => !currentPageIds.has(id));
        const nextPageSelections = pageSelection.map((item) => item.id);

        selectedProductIds.value = Array.from(new Set([...preservedSelections, ...nextPageSelections]));
    },
});

const perPage = ref(Number(props.silverProducts?.per_page || 10));

const applyFilters = (page = 1, rows = perPage.value) => {
    perPage.value = rows;
    router.get(
        route('silver-products.index'),
        {
            page,
            per_page: rows,
            search: search.value || undefined,
            category_id: categoryFilter.value || undefined,
            supplier_id: supplierFilter.value || undefined,
            counter_id: counterFilter.value || undefined,
            stock_status: stockStatusFilter.value || undefined,
            pricing_mode: pricingModeFilter.value || undefined,
        },
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        },
    );
};

watch(
    search,
    throttle(() => {
        applyFilters();
    }, 300),
);

watch([categoryFilter, supplierFilter, counterFilter, stockStatusFilter, pricingModeFilter], () => {
    applyFilters();
});

const pricingModes = [
    { label: 'Per Piece', value: 'PIECE' },
    { label: 'By Weight', value: 'WEIGHT' },
];

const makingChargeTypeOptions = [
    { label: '% (Percentage)', value: 'percentage' },
    { label: '₹ Flat (Lump sum)', value: 'flat' },
    { label: '₹/g (Per gram)', value: 'per_gram' },
];

const form = useForm({
    id: null,
    name: '',
    category_id: null,
    supplier_id: null,
    counter_id: null,
    pricing_mode: 'PIECE',
    quantity: 1,
    gross_weight: null,
    net_weight: null,
    piece_price: null,
    making_charge: 0,
    making_charge_type: 'per_gram',
    notes: '',
    batch_items: [],
    image: null,
});

const bulkForm = useForm({
    product_ids: [],
    category_id: null,
    supplier_id: null,
    counter_id: null,
    pricing_mode: null,
    piece_price: null,
    making_charge: null,
    making_charge_type: null,
    notes: null,
});

const isWeightMode = computed(() => form.pricing_mode === 'WEIGHT');
const formatWeight = (val) => `${Number(val || 0).toFixed(3)} g`;
const formatCurrency = (val) =>
    new Intl.NumberFormat('en-IN', {
        style: 'currency',
        currency: 'INR',
        maximumFractionDigits: 0,
    }).format(val || 0);
const formatDate = (val) => {
    if (!val) return '—';

    const date = new Date(val);

    if (Number.isNaN(date.getTime())) return '—';

    return new Intl.DateTimeFormat('en-GB', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
    }).format(date);
};
const formatDateTime = (val) => {
    if (!val) return '—';

    const date = new Date(val);

    if (Number.isNaN(date.getTime())) return '—';

    return new Intl.DateTimeFormat('en-GB', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    }).format(date);
};

const onPageChange = (event) => {
    const newRows = event.rows || perPage.value;
    const newPage = newRows !== perPage.value ? 1 : event.page + 1;
    applyFilters(newPage, newRows);
};

const resetFilters = () => {
    search.value = '';
    categoryFilter.value = null;
    supplierFilter.value = null;
    counterFilter.value = null;
    stockStatusFilter.value = null;
    pricingModeFilter.value = null;
    applyFilters();
};

const onFileSelect = (event) => {
    const file = event.files[0];
    form.image = file;
    previewImage.value = URL.createObjectURL(file);
};

const resetForm = () => {
    form.reset();
    form.clearErrors();
    form.pricing_mode = 'PIECE';
    form.quantity = 1;
    form.making_charge = 0;
    form.making_charge_type = 'per_gram';
    form.batch_items = [];
    batchMode.value = false;
    batchRows.value = [{ gross_weight: null, net_weight: null }];
    if (props.categories.length) form.category_id = props.categories[0].id;
    if (props.suppliers.length) form.supplier_id = props.suppliers[0].id;
    if (props.counters.length) form.counter_id = props.counters[0].id;
    previewImage.value = null;
};

const openNew = () => {
    product.value = {};
    isEditing.value = false;
    resetForm();
    productDialog.value = true;
};

const editProduct = (item) => {
    if (item?.is_sold) {
        toast.add({
            severity: 'warn',
            summary: 'Sold Product',
            detail: 'Sold silver products cannot be edited to preserve accounting and invoice records.',
            life: 4000,
        });
        return;
    }

    product.value = { ...item };
    isEditing.value = true;
    batchMode.value = false;
    batchRows.value = [{ gross_weight: null, net_weight: null }];
    form.clearErrors();
    form.id = item.id;
    form.name = item.name;
    form.category_id = item.category_id;
    form.supplier_id = item.supplier_id;
    form.counter_id = item.counter_id;
    form.pricing_mode = item.pricing_mode;
    form.quantity = Number(item.quantity);
    form.gross_weight = item.gross_weight ? Number(item.gross_weight) : null;
    form.net_weight = item.net_weight ? Number(item.net_weight) : null;
    form.piece_price = item.piece_price ? Number(item.piece_price) : null;
    form.making_charge = Number(item.making_charge || 0);
    form.making_charge_type = item.making_charge_type || 'per_gram';
    form.notes = item.notes || '';
    form.image = null;
    previewImage.value = item.image_path ? `/storage/${item.image_path}` : null;
    productDialog.value = true;
};

const confirmDuplicateProduct = (item) => {
    product.value = item;
    duplicateDialog.value = true;
};

const duplicateProduct = () => {
    router.post(route('silver-products.duplicate', product.value.id), {}, {
        preserveScroll: true,
        onSuccess: () => {
            duplicateDialog.value = false;
            toast.add({ severity: 'success', summary: 'Duplicated', detail: 'Silver product duplicated successfully', life: 3000 });
        },
    });
};

const addBatchRow = () => {
    if (batchRows.value.length >= 10) return;
    batchRows.value.push({ gross_weight: null, net_weight: null });
};

const removeBatchRow = (index) => {
    if (batchRows.value.length === 1) return;
    batchRows.value.splice(index, 1);
};

const batchItemsPayload = () => {
    return batchRows.value
        .filter((row) => Number(row.gross_weight || 0) > 0 || Number(row.net_weight || 0) > 0)
        .map((row) => ({
            gross_weight: row.gross_weight,
            net_weight: row.net_weight,
        }));
};

const saveProduct = () => {
    const options = {
        forceFormData: true,
        onSuccess: () => {
            productDialog.value = false;
            resetForm();
            toast.add({ severity: 'success', summary: 'Saved', detail: 'Silver product saved successfully', life: 3000 });
        },
        onError: () => {
            toast.add({ severity: 'error', summary: 'Error', detail: 'Please check the silver product form', life: 3000 });
        },
    };

    if (isEditing.value) {
        form.transform((data) => ({ ...data, batch_items: [], _method: 'put' })).post(route('silver-products.update', form.id), options);
        return;
    }

    form.transform((data) => ({
        ...data,
        batch_items: batchMode.value ? batchItemsPayload() : null,
    })).post(route('silver-products.store'), options);
};

const confirmDeleteProduct = (item) => {
    product.value = item;
    deleteDialog.value = true;
};

const deleteProduct = () => {
    if (product.value.is_sold) {
        toast.add({
            severity: 'warn',
            summary: 'Action Blocked',
            detail: 'Sold silver products cannot be deleted because they are linked to invoice accounting history.',
            life: 4000,
        });
        deleteDialog.value = false;
        return;
    }

    router.delete(route('silver-products.destroy', product.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            deleteDialog.value = false;
            product.value = {};
            toast.add({ severity: 'success', summary: 'Deleted', detail: 'Silver product deleted successfully', life: 3000 });
        },
        onError: (errors) => {
            toast.add({
                severity: 'error',
                summary: 'Delete Failed',
                detail: errors.silver_product || errors.message || 'Unable to delete silver product.',
                life: 4000,
            });
        },
    });
};

const viewSoldInvoice = (item) => {
    selectedSoldProduct.value = item;
    soldInvoiceDialog.value = true;
};

const printSoldInvoice = (invoiceId) => {
    if (invoiceId) {
        window.open(route('invoices.print', invoiceId), '_blank');
    }
};

const printSelected = () => {
    if (selectedProductIds.value.length === 0) return;
    const ids = selectedProductIds.value.join(',');
    window.open(route('silver-products.print_barcodes') + '?ids=' + ids, '_blank');
};

const openBulkActionDialog = () => {
    bulkForm.reset();
    bulkForm.clearErrors();
    bulkForm.product_ids = [...selectedProductIds.value];
    bulkActionDialog.value = true;
};

const applyBulkUpdate = () => {
    bulkForm.transform((data) => ({
        ...data,
        product_ids: [...selectedProductIds.value],
    })).post(route('silver-products.bulk-update'), {
        preserveScroll: true,
        onSuccess: () => {
            bulkActionDialog.value = false;
            selectedProductIds.value = [];
            toast.add({ severity: 'success', summary: 'Updated', detail: 'Selected silver products updated successfully', life: 3000 });
            bulkForm.reset();
        },
        onError: () => {
            toast.add({ severity: 'error', summary: 'Bulk Update Failed', detail: 'Please choose at least one field to update.', life: 3000 });
        },
    });
};

const runQuickScan = async () => {
    const barcode = scanBarcode.value.trim();

    if (!barcode || isScanning.value) return;

    isScanning.value = true;

    try {
        const response = await fetch(route('silver-products.scan', { barcode }), {
            headers: {
                Accept: 'application/json',
            },
        });

        if (!response.ok) {
            throw new Error('Not found');
        }

        const payload = await response.json();
        if (payload.product?.is_sold) {
            viewSoldInvoice(payload.product);
            scanBarcode.value = '';
            toast.add({
                severity: 'info',
                summary: 'Sold Product',
                detail: `Product ${payload.product.barcode} has already been sold. Opened sale bill details.`,
                life: 3500,
            });
            return;
        }
        editProduct(payload.product);
        scanBarcode.value = '';

        toast.add({ severity: 'success', summary: 'Product Found', detail: 'Opened silver product from barcode scan', life: 2500 });
    } catch {
        toast.add({ severity: 'warn', summary: 'Not Found', detail: 'No silver product found for this barcode.', life: 3000 });
    } finally {
        isScanning.value = false;
    }
};

const openHistoryDrawer = async (item) => {
    historyDrawerVisible.value = true;
    historyLoading.value = true;
    historyProduct.value = null;
    historyTimeline.value = [];

    try {
        const response = await fetch(route('silver-products.history', item.id), {
            headers: {
                Accept: 'application/json',
            },
        });

        if (!response.ok) {
            throw new Error('Unable to load history');
        }

        const payload = await response.json();
        historyProduct.value = payload.product;
        historyTimeline.value = payload.timeline || [];
    } catch {
        toast.add({ severity: 'error', summary: 'History Unavailable', detail: 'Unable to load silver product history right now.', life: 3000 });
        historyDrawerVisible.value = false;
    } finally {
        historyLoading.value = false;
    }
};

const formatHistoryMeta = (meta) => {
    if (!meta) return [];

    return Object.entries(meta)
        .filter(([, value]) => value !== null && value !== undefined && value !== '')
        .map(([key, value]) => ({
            key: key.replaceAll('_', ' '),
            value,
        }));
};

const copyBarcode = async (barcode) => {
    if (!barcode) {
        toast.add({
            severity: 'warn',
            summary: 'No Barcode',
            detail: 'This silver product does not have a barcode to copy.',
            life: 2500,
        });
        return;
    }

    try {
        await navigator.clipboard.writeText(barcode);
        toast.add({
            severity: 'success',
            summary: 'Barcode Copied',
            detail: `${barcode} copied to clipboard`,
            life: 2500,
        });
    } catch {
        toast.add({
            severity: 'error',
            summary: 'Copy Failed',
            detail: 'Unable to copy barcode from this browser.',
            life: 2500,
        });
    }
};
</script>

<template>
    <AppLayout>
        <div class="space-y-5">
            <PageHeader
                title="Silver Inventory"
                subtitle="Track silver items separately from gold inventory, with per-piece or weight-based pricing."
                :icon="Coins"
                :breadcrumbs="[{ label: 'Dashboard', href: '/dashboard' }, { label: 'Inventory' }, { label: 'Silver Products' }]"
            >
                <template #meta>
                    <Tag value="Silver Stock" severity="secondary" />
                </template>
                <template #actions>
                    <Button severity="secondary" outlined size="small" @click="reportDialog = true">
                        <FileText class="h-3.5 w-3.5 mr-1.5" :stroke-width="1.65" />
                        Generate Report
                    </Button>
                    <Button label="Add Silver Item" icon="pi pi-plus" size="small" @click="openNew" />
                </template>
            </PageHeader>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <div class="inventory-summary-card border border-surface-200 bg-white px-5 py-4">
                    <p class="text-sm text-surface-500">Total Silver SKUs</p>
                    <p class="mt-2 text-2xl font-semibold text-surface-900">{{ summary?.total_items || 0 }}</p>
                    <p class="mt-1 text-xs text-surface-500">Available: {{ summary?.available_items || 0 }}</p>
                </div>
                <div class="inventory-summary-card border border-surface-200 bg-white px-5 py-4">
                    <p class="text-sm text-surface-500">Total Quantity</p>
                    <p class="mt-2 text-2xl font-semibold text-surface-900">{{ summary?.total_quantity || 0 }}</p>
                    <p class="mt-1 text-xs text-surface-500">Piece-based and stock-count view</p>
                </div>
                <div class="inventory-summary-card border border-surface-200 bg-white px-5 py-4">
                    <p class="text-sm text-surface-500">Total Gross Weight</p>
                    <p class="mt-2 text-2xl font-semibold text-surface-900">{{ formatWeight(summary?.gross_weight) }}</p>
                    <p class="mt-1 text-xs text-surface-500">Across filtered silver products</p>
                </div>
                <div class="inventory-summary-card border border-surface-200 bg-white px-5 py-4">
                    <p class="text-sm text-surface-500">Total Net Weight</p>
                    <p class="mt-2 text-2xl font-semibold text-surface-900">{{ formatWeight(summary?.net_weight) }}</p>
                    <p class="mt-1 text-xs text-surface-500">Useful for weight-based silver stock</p>
                </div>
            </div>

            <div class="erp-panel border border-surface-200 bg-white">
                <div class="border-b border-surface-200 px-5 py-4">
                    <h3 class="text-base font-semibold text-surface-900">Silver Category Breakdown</h3>
                    <p class="mt-1 text-sm text-surface-500">Item counts, quantities, and weights grouped by silver category</p>
                </div>

                <div class="grid grid-cols-1 gap-4 p-4 md:grid-cols-2 xl:grid-cols-3">
                    <div v-for="entry in category_breakdown" :key="entry.category" class="inventory-category-card rounded-lg border border-surface-200 bg-surface-50 px-5 py-5 shadow-xs">
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex min-w-0 items-center gap-3">
                                <span class="inventory-category-card__icon"><i class="pi pi-box"></i></span>
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-semibold text-surface-900">{{ entry.category }}</p>
                                    <p class="mt-1 text-xs text-surface-500">{{ entry.items_count }} sku{{ entry.items_count === 1 ? '' : 's' }} · {{ entry.quantity }} qty</p>
                                </div>
                            </div>
                            <Tag class="inventory-category-card__tag" :value="`${entry.sold_count} sold`" severity="warn" />
                        </div>

                        <div class="inventory-category-card__metrics mt-5 space-y-2.5 border-t border-surface-200 pt-4 text-sm">
                            <div class="flex items-center justify-between gap-3">
                                <span class="text-surface-500">Gross Weight</span>
                                <span class="font-medium text-surface-900">{{ formatWeight(entry.gross_weight) }}</span>
                            </div>
                            <div class="flex items-center justify-between gap-3">
                                <span class="text-surface-500">Net Weight</span>
                                <span class="font-medium text-surface-900">{{ formatWeight(entry.net_weight) }}</span>
                            </div>
                        </div>
                    </div>

                    <div v-if="!category_breakdown?.length" class="rounded-lg border border-dashed border-surface-300 bg-white px-4 py-8 text-center text-sm text-surface-500">
                        No silver inventory found for the current filter.
                    </div>
                </div>
            </div>

            <div class="erp-panel overflow-hidden !p-0">
                <div class="border-b border-surface-200 bg-white px-5 py-4">
                    <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                        <div>
                            <h3 class="text-base font-semibold text-surface-900">Silver Product List</h3>
                            <p class="mt-1 text-sm text-surface-500">Search silver products, copy barcodes, and manage stock from one place.</p>
                        </div>

                        <div class="flex w-full flex-col gap-3 sm:flex-row sm:items-center sm:justify-end">
                            <Button label="Print Selected Barcodes" severity="warn" outlined :disabled="selectedProductIds.length === 0" @click="printSelected" class="!w-auto shrink-0 whitespace-nowrap" />
                            <Button label="New Silver Product" @click="openNew" class="!w-auto shrink-0 whitespace-nowrap" />
                        </div>
                    </div>
                </div>

                <div class="border-b border-surface-200 bg-surface-50 px-5 py-4">
                    <div class="flex flex-col gap-4">
                        <div class="grid gap-4 2xl:grid-cols-[minmax(0,1fr)_24rem]">
                            <div class="erp-subpanel border border-surface-200 bg-white px-4 py-4">
                                <div class="flex flex-col gap-3 lg:flex-row lg:items-start lg:justify-between">
                                    <div class="min-w-0">
                                        <p class="text-sm font-medium text-surface-900">Filters</p>
                                        <p class="mt-1 text-xs text-surface-500">Narrow silver inventory by stock, category, supplier, pricing mode, or barcode search.</p>
                                    </div>

                                    <div class="flex flex-col gap-2 sm:flex-row sm:items-center lg:shrink-0">
                                        <Tag :value="`${activeFilterCount} active`" severity="secondary" />
                                        <Button label="Reset" text severity="secondary" :disabled="activeFilterCount === 0" @click="resetFilters" class="!w-full sm:!w-auto shrink-0 whitespace-nowrap" />
                                    </div>
                                </div>

                                <div class="mt-4 grid gap-3 sm:grid-cols-2 xl:grid-cols-[11rem_11rem_11rem_11rem_11rem_minmax(0,1fr)]">
                                    <Select v-model="stockStatusFilter" :options="stockStatusOptions" optionLabel="label" optionValue="value" placeholder="Filter by stock" class="w-full" />
                                    <Select v-model="categoryFilter" :options="categoryOptions" optionLabel="name" optionValue="id" placeholder="Filter by category" class="w-full" />
                                    <Select v-model="supplierFilter" :options="supplierOptions" optionLabel="company_name" optionValue="id" placeholder="Filter by supplier" class="w-full" />
                                    <Select v-model="counterFilter" :options="counterOptions" optionLabel="name" optionValue="id" placeholder="Filter by counter" class="w-full" />
                                    <Select v-model="pricingModeFilter" :options="pricingModeFilterOptions" optionLabel="label" optionValue="value" placeholder="Filter by pricing" class="w-full" />

                                    <SearchInput v-model="search" placeholder="Search silver product by name or barcode..." />
                                </div>
                            </div>

                            <div class="erp-subpanel border border-surface-200 bg-white px-4 py-4">
                                <div class="flex items-start gap-3">
                                    <div class="erp-icon-tile flex h-10 w-10 shrink-0 items-center justify-center rounded-lg border border-surface-200 bg-surface-50 text-surface-600 shadow-xs">
                                        <ScanLine class="h-5 w-5" />
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <p class="text-sm font-medium text-surface-900">Quick Scan</p>
                                            <Tag value="Barcode" severity="contrast" />
                                        </div>
                                        <p class="mt-1 text-xs text-surface-500">Open matching silver product fast by barcode.</p>
                                    </div>
                                </div>

                                <div class="mt-4 space-y-3">
                                    <div class="flex flex-col gap-3 sm:flex-row">
                                        <div class="relative min-w-0 flex-1">
                                            <i class="pi pi-barcode pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-surface-400" />
                                            <InputText
                                                v-model="scanBarcode"
                                                placeholder="Scan barcode or type product code..."
                                                class="w-full !pl-10"
                                                @keydown.enter.prevent="runQuickScan"
                                            />
                                        </div>
                                        <Button label="Open" icon="pi pi-arrow-right" :loading="isScanning" @click="runQuickScan" class="!w-full sm:!w-auto shrink-0 whitespace-nowrap" />
                                    </div>

                                    <div class="flex flex-wrap items-center gap-2 text-xs text-surface-500">
                                        <span class="erp-hint-chip border border-surface-200 bg-surface-50 px-2 py-1">Example: S00025</span>
                                        <span class="erp-hint-chip border border-surface-200 bg-white px-2 py-1">Press Enter after scan</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div v-if="selectedProductIds.length > 0" class="border-b border-amber-200 bg-amber-50 px-5 py-3">
                    <div class="flex flex-col items-center justify-center gap-3 text-center text-sm lg:flex-row lg:justify-between lg:text-left">
                        <p class="font-medium text-amber-800">{{ selectedProductIds.length }} silver product{{ selectedProductIds.length === 1 ? '' : 's' }} selected for barcode printing.</p>
                        <div class="flex flex-wrap items-center justify-center gap-2 lg:justify-end">
                            <Button label="Bulk Update" severity="secondary" outlined @click="openBulkActionDialog" class="!w-auto shrink-0 whitespace-nowrap" />
                            <Button label="Print Selected Barcodes" severity="warn" outlined @click="printSelected" class="!w-auto shrink-0 whitespace-nowrap" />
                        </div>
                    </div>
                </div>

                <div>
                    <DataTable :value="silverProducts.data" v-model:selection="currentPageSelection" dataKey="id" rowHover tableStyle="min-width: 76rem">
                        <template #empty>
                            <div class="py-12 text-center text-surface-500">No silver products found</div>
                        </template>

                        <Column selectionMode="multiple" headerStyle="width: 3rem" />

                        <Column header="Image" style="width: 90px">
                            <template #body="{ data }">
                                <div v-if="data.image_path">
                                    <Image :src="`/storage/${data.image_path}`" alt="Silver product image" width="52" preview />
                                </div>
                                <div v-else class="erp-media-placeholder flex h-12 w-12 items-center justify-center border border-surface-200 bg-surface-50 text-xs text-surface-400">No Img</div>
                            </template>
                        </Column>

                        <Column header="Barcode" style="width: 170px">
                            <template #body="{ data }">
                                <button
                                    type="button"
                                    class="erp-code-pill erp-action-button border border-surface-200 bg-surface-50 px-3 py-2 text-left text-xs font-medium tracking-wide text-surface-700 transition hover:bg-surface-100"
                                    @click.stop="copyBarcode(data.barcode)"
                                >
                                    {{ data.barcode || 'No Barcode' }}
                                </button>
                            </template>
                        </Column>

                        <Column header="Date" sortable style="width: 140px">
                            <template #body="{ data }">
                                <div class="text-sm font-medium text-surface-900">
                                    {{ formatDate(data.created_at) }}
                                </div>
                            </template>
                        </Column>

                        <Column header="Category" sortable style="min-width: 230px">
                            <template #body="{ data }">
                                <div>
                                    <p class="font-medium text-surface-900">{{ data.category?.name || '—' }}</p>
                                    <div class="mt-1 flex flex-wrap items-center gap-2 text-xs text-surface-500">
                                        <span>{{ data.name }}</span>
                                        <template v-if="data.supplier?.company_name">
                                            <span class="text-surface-300">•</span>
                                            <span>{{ data.supplier.company_name }}</span>
                                        </template>
                                    </div>
                                </div>
                            </template>
                        </Column>

                        <Column header="Pricing" style="width: 170px">
                            <template #body="{ data }">
                                <div class="text-sm">
                                    <Tag :value="data.pricing_mode === 'PIECE' ? 'Per Piece' : 'By Weight'" :severity="data.pricing_mode === 'PIECE' ? 'contrast' : 'info'" />
                                    <p class="mt-2 text-xs tracking-wide text-surface-500 uppercase">
                                        {{ data.pricing_mode === 'PIECE' ? 'Piece Price' : 'Weight Rate' }}
                                    </p>
                                    <p class="mt-1 font-semibold text-surface-900">
                                        {{ data.pricing_mode === 'PIECE' ? formatCurrency(data.piece_price) : 'Invoice silver rate' }}
                                    </p>
                                </div>
                            </template>
                        </Column>

                        <Column header="Counter" style="width: 150px">
                            <template #body="{ data }">
                                <span class="font-medium text-surface-900">{{ data.counter?.name || '—' }}</span>
                            </template>
                        </Column>

                        <Column header="Stock Position" style="width: 220px">
                            <template #body="{ data }">
                                <div class="space-y-1 text-sm">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="text-surface-500">Qty</span>
                                        <span class="font-medium text-surface-900">{{ data.quantity }}</span>
                                    </div>
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="text-surface-500">Gross</span>
                                        <span class="font-medium text-surface-900">{{ formatWeight(data.gross_weight) }}</span>
                                    </div>
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="text-surface-500">Net</span>
                                        <span class="font-medium text-surface-900">{{ formatWeight(data.net_weight) }}</span>
                                    </div>
                                </div>
                            </template>
                        </Column>

                        <Column header="Charges" style="width: 170px">
                            <template #body="{ data }">
                                <div class="text-sm">
                                    <p class="text-xs tracking-wide text-surface-500 uppercase">Making</p>
                                    <p class="mt-1 font-semibold text-surface-900">
                                        <span v-if="data.making_charge_type === 'flat'">₹{{ Number(data.making_charge || 0).toLocaleString('en-IN') }}</span>
                                        <span v-else-if="data.making_charge_type === 'percentage'">{{ Number(data.making_charge || 0).toFixed(2) }}%</span>
                                        <span v-else>₹{{ Number(data.making_charge || 0).toLocaleString('en-IN') }}/g</span>
                                    </p>
                                </div>
                            </template>
                        </Column>

                        <Column header="Status" style="width: 140px">
                            <template #body="{ data }">
                                <div
                                    v-if="data.is_sold"
                                    class="inline-flex cursor-pointer items-center gap-1.5 rounded-full border border-red-200 bg-red-50 px-2.5 py-1 text-xs font-semibold text-red-700 transition hover:bg-red-100 hover:border-red-300"
                                    @click="viewSoldInvoice(data)"
                                    title="Sold — Click to view sale invoice details"
                                >
                                    <span class="h-1.5 w-1.5 rounded-full bg-red-600"></span>
                                    <span>Sold</span>
                                    <i class="pi pi-file-check text-[10px] text-red-500"></i>
                                </div>
                                <Tag v-else value="In Stock" severity="success" />
                            </template>
                        </Column>

                        <Column header="Action" style="width: 150px">
                            <template #body="{ data }">
                                <div class="flex justify-end gap-1">
                                    <Button
                                        v-if="data.is_sold"
                                        icon="pi pi-receipt"
                                        size="small"
                                        text
                                        severity="info"
                                        title="View Sale Bill"
                                        @click="viewSoldInvoice(data)"
                                    />
                                    <Button icon="pi pi-clock" size="small" text severity="secondary" title="View Timeline History" @click="openHistoryDrawer(data)" />
                                    <Button icon="pi pi-copy" size="small" text severity="secondary" title="Duplicate" @click="confirmDuplicateProduct(data)" />
                                    <Button
                                        icon="pi pi-pencil"
                                        size="small"
                                        text
                                        severity="secondary"
                                        :disabled="data.is_sold"
                                        :title="data.is_sold ? 'Sold items cannot be edited to protect accounting records' : 'Edit Silver Product'"
                                        @click="editProduct(data)"
                                    />
                                    <Button
                                        icon="pi pi-trash"
                                        size="small"
                                        text
                                        :severity="data.is_sold ? 'secondary' : 'danger'"
                                        :disabled="data.is_sold"
                                        :title="data.is_sold ? 'Sold items cannot be deleted to protect accounting records' : 'Delete Silver Product'"
                                        @click="confirmDeleteProduct(data)"
                                    />
                                </div>
                            </template>
                        </Column>
                    </DataTable>
                </div>

                <Paginator
                    :rows="silverProducts.per_page"
                    :totalRecords="silverProducts.total"
                    :first="(silverProducts.current_page - 1) * silverProducts.per_page"
                    :rowsPerPageOptions="[10, 20, 50, 100]"
                    template="FirstPageLink PrevPageLink PageLinks NextPageLink LastPageLink RowsPerPageDropdown CurrentPageReport"
                    currentPageReportTemplate="Showing {first}–{last} of {totalRecords}"
                    @page="onPageChange"
                />
            </div>

            <Dialog v-model:visible="productDialog" :header="isEditing ? 'Edit Silver Product' : 'Add Silver Product'" modal :style="{ width: '42rem' }">
                <form @submit.prevent="saveProduct" class="space-y-5 pt-2">
                    <div v-if="!isEditing" class="border border-surface-200 bg-surface-50 p-4">
                        <div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
                            <div>
                                <p class="text-sm font-medium text-surface-900">Create Multiple Silver Products</p>
                                <p class="mt-1 text-xs text-surface-500">Use this when the same details have different gross/net weights. Maximum 10 rows.</p>
                            </div>
                            <Button
                                :label="batchMode ? 'Single Product' : 'Multiple Products'"
                                :severity="batchMode ? 'secondary' : 'primary'"
                                outlined
                                type="button"
                                @click="batchMode = !batchMode"
                            />
                        </div>
                    </div>

                    <div class="border border-surface-200 bg-surface-50 p-4">
                        <div class="flex items-start gap-4">
                            <div class="flex-1">
                                <label class="mb-2 block text-sm font-medium text-surface-700">Silver Product Image</label>
                                <FileUpload
                                    mode="basic"
                                    name="image"
                                    accept="image/*"
                                    :maxFileSize="2000000"
                                    @select="onFileSelect"
                                    :auto="false"
                                    chooseLabel="Choose Photo"
                                    class="p-button-outlined"
                                />
                                <small class="mt-2 block text-xs text-surface-400">Max size: 2MB</small>
                                <small v-if="form.errors.image" class="mt-1 block text-xs text-red-500">{{ form.errors.image }}</small>
                            </div>

                            <div v-if="previewImage">
                                <img :src="previewImage" class="h-16 w-16 border border-surface-200 object-cover" />
                            </div>
                            <div v-else class="erp-media-placeholder flex h-16 w-16 items-center justify-center border border-dashed border-surface-300 bg-white text-xs text-surface-400">No Img</div>
                        </div>
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-medium text-surface-700">Silver Product Name</label>
                        <InputText v-model="form.name" class="w-full" :class="{ 'p-invalid': form.errors.name }" />
                        <small v-if="form.errors.name" class="mt-1 block text-xs text-red-500">{{ form.errors.name }}</small>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="mb-2 block text-sm font-medium text-surface-700">Supplier</label>
                            <Select v-model="form.supplier_id" :options="suppliers" optionLabel="company_name" optionValue="id" placeholder="Select supplier" class="w-full" />
                            <small v-if="form.errors.supplier_id" class="mt-1 block text-xs text-red-500">{{ form.errors.supplier_id }}</small>
                        </div>
                        <div>
                            <label class="mb-2 block text-sm font-medium text-surface-700">Category</label>
                            <Select v-model="form.category_id" :options="categories" optionLabel="name" optionValue="id" placeholder="Select category" class="w-full" />
                            <small v-if="form.errors.category_id" class="mt-1 block text-xs text-red-500">{{ form.errors.category_id }}</small>
                        </div>
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-medium text-surface-700">Counter Name</label>
                        <Select v-model="form.counter_id" :options="counters" optionLabel="name" optionValue="id" placeholder="Select counter" showClear class="w-full" />
                        <small v-if="form.errors.counter_id" class="mt-1 block text-xs text-red-500">{{ form.errors.counter_id }}</small>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="mb-2 block text-sm font-medium text-surface-700">Pricing Mode</label>
                            <Select v-model="form.pricing_mode" :options="pricingModes" optionLabel="label" optionValue="value" class="w-full" />
                            <small v-if="form.errors.pricing_mode" class="mt-1 block text-xs text-red-500">{{ form.errors.pricing_mode }}</small>
                        </div>
                        <div>
                            <label class="mb-2 block text-sm font-medium text-surface-700">Quantity</label>
                            <InputNumber v-model="form.quantity" :min="1" class="w-full" />
                            <small v-if="form.errors.quantity" class="mt-1 block text-xs text-red-500">{{ form.errors.quantity }}</small>
                        </div>
                    </div>

                    <div v-if="!batchMode" class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="mb-2 block text-sm font-medium text-surface-700">Gross Weight (g)</label>
                            <InputNumber v-model="form.gross_weight" :min="0" :minFractionDigits="3" suffix=" g" class="w-full" />
                            <small v-if="form.errors.gross_weight" class="mt-1 block text-xs text-red-500">{{ form.errors.gross_weight }}</small>
                        </div>
                        <div>
                            <label class="mb-2 block text-sm font-medium text-surface-700">Net Weight (g)</label>
                            <InputNumber v-model="form.net_weight" :min="0" :minFractionDigits="3" suffix=" g" class="w-full" />
                            <small v-if="form.errors.net_weight" class="mt-1 block text-xs text-red-500">{{ form.errors.net_weight }}</small>
                        </div>
                    </div>

                    <div v-else class="space-y-3 rounded-lg border border-surface-200 bg-surface-50 p-4">
                        <div class="flex items-center justify-between gap-3">
                            <div>
                                <p class="text-sm font-medium text-surface-900">Weight Rows</p>
                                <p class="mt-1 text-xs text-surface-500">Each row creates one silver product and gets its own barcode.</p>
                            </div>
                            <Button label="Add Row" icon="pi pi-plus" size="small" outlined type="button" :disabled="batchRows.length >= 10" @click="addBatchRow" />
                        </div>

                        <div class="space-y-3">
                            <div v-for="(row, index) in batchRows" :key="index" class="grid grid-cols-1 items-end gap-3 rounded-md border border-surface-200 bg-white p-3 shadow-xs sm:grid-cols-[2rem_1fr_1fr_auto]">
                                <div class="pb-3 text-sm font-medium text-surface-500">#{{ index + 1 }}</div>
                                <div>
                                    <label class="mb-2 block text-xs font-medium text-surface-600">Gross Weight</label>
                                    <InputNumber v-model="row.gross_weight" :min="0" :minFractionDigits="3" suffix=" g" class="w-full" />
                                </div>
                                <div>
                                    <label class="mb-2 block text-xs font-medium text-surface-600">Net Weight</label>
                                    <InputNumber v-model="row.net_weight" :min="0" :minFractionDigits="3" suffix=" g" class="w-full" />
                                </div>
                                <Button icon="pi pi-trash" severity="danger" text type="button" :disabled="batchRows.length === 1" @click="removeBatchRow(index)" />
                            </div>
                        </div>

                        <small v-if="form.errors.batch_items" class="block text-xs text-red-500">{{ form.errors.batch_items }}</small>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="mb-2 block text-sm font-medium text-surface-700">Piece Price</label>
                            <InputNumber v-model="form.piece_price" mode="currency" currency="INR" locale="en-IN" class="w-full" />
                            <small class="mt-1 block text-xs text-surface-400">{{ isWeightMode ? 'Optional for weight-based silver items.' : 'Used for per-piece silver billing.' }}</small>
                            <small v-if="form.errors.piece_price" class="mt-1 block text-xs text-red-500">{{ form.errors.piece_price }}</small>
                        </div>
                        <div>
                            <label class="mb-2 block text-sm font-medium text-surface-700">Making Charge</label>
                            <div class="grid grid-cols-1 gap-2 sm:grid-cols-[1fr_150px]">
                                <InputNumber
                                    v-model="form.making_charge"
                                    mode="decimal"
                                    :prefix="form.making_charge_type !== 'percentage' ? '₹ ' : undefined"
                                    :suffix="form.making_charge_type === 'percentage' ? ' %' : (form.making_charge_type === 'per_gram' ? ' /g' : undefined)"
                                    :min="0"
                                    :max="form.making_charge_type === 'percentage' ? 100 : undefined"
                                    :minFractionDigits="form.making_charge_type === 'percentage' ? 2 : 0"
                                    :maxFractionDigits="2"
                                    class="w-full"
                                />
                                <Select
                                    v-model="form.making_charge_type"
                                    :options="makingChargeTypeOptions"
                                    optionLabel="label"
                                    optionValue="value"
                                    class="w-full"
                                />
                            </div>
                            <small v-if="form.errors.making_charge" class="mt-1 block text-xs text-red-500">{{ form.errors.making_charge }}</small>
                            <small v-if="form.errors.making_charge_type" class="mt-1 block text-xs text-red-500">{{ form.errors.making_charge_type }}</small>
                        </div>
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-medium text-surface-700">Notes</label>
                        <Textarea v-model="form.notes" rows="3" class="w-full" />
                        <small v-if="form.errors.notes" class="mt-1 block text-xs text-red-500">{{ form.errors.notes }}</small>
                    </div>

                    <div class="flex justify-end gap-2 border-t border-surface-200 pt-4">
                        <Button label="Cancel" text severity="secondary" type="button" @click="productDialog = false" />
                        <Button :label="isEditing ? 'Update Silver Product' : 'Save Silver Product'" type="submit" :loading="form.processing" />
                    </div>
                </form>
            </Dialog>

            <Dialog v-model:visible="bulkActionDialog" header="Bulk Update Silver Products" modal :style="{ width: '34rem' }">
                <form @submit.prevent="applyBulkUpdate" class="space-y-5 pt-2">
                    <div class="rounded-lg border border-surface-200 bg-surface-50 p-4">
                        <p class="text-sm font-medium text-surface-900">{{ selectedProductIds.length }} silver product{{ selectedProductIds.length === 1 ? '' : 's' }} selected</p>
                        <p class="mt-1 text-xs text-surface-500">Choose only fields you want to change. Empty fields will be ignored.</p>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="mb-2 block text-sm font-medium text-surface-700">Supplier</label>
                            <Select v-model="bulkForm.supplier_id" :options="suppliers" optionLabel="company_name" optionValue="id" placeholder="Leave unchanged" class="w-full" />
                        </div>
                        <div>
                            <label class="mb-2 block text-sm font-medium text-surface-700">Category</label>
                            <Select v-model="bulkForm.category_id" :options="categories" optionLabel="name" optionValue="id" placeholder="Leave unchanged" class="w-full" />
                        </div>
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-medium text-surface-700">Counter</label>
                        <Select v-model="bulkForm.counter_id" :options="counters" optionLabel="name" optionValue="id" placeholder="Leave unchanged" class="w-full" />
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="mb-2 block text-sm font-medium text-surface-700">Pricing Mode</label>
                            <Select v-model="bulkForm.pricing_mode" :options="pricingModes" optionLabel="label" optionValue="value" placeholder="Leave unchanged" class="w-full" />
                        </div>
                        <div>
                            <label class="mb-2 block text-sm font-medium text-surface-700">Piece Price</label>
                            <InputNumber v-model="bulkForm.piece_price" mode="currency" currency="INR" locale="en-IN" class="w-full" />
                        </div>
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-medium text-surface-700">Making Charge</label>
                        <div class="grid grid-cols-1 gap-2 sm:grid-cols-[1fr_160px]">
                            <InputNumber
                                v-model="bulkForm.making_charge"
                                mode="decimal"
                                :prefix="bulkForm.making_charge_type && bulkForm.making_charge_type !== 'percentage' ? '₹ ' : undefined"
                                :suffix="bulkForm.making_charge_type === 'percentage' ? ' %' : (bulkForm.making_charge_type === 'per_gram' ? ' /g' : undefined)"
                                :min="0"
                                :max="bulkForm.making_charge_type === 'percentage' ? 100 : undefined"
                                :minFractionDigits="0"
                                :maxFractionDigits="2"
                                placeholder="Leave unchanged"
                                class="w-full"
                            />
                            <Select
                                v-model="bulkForm.making_charge_type"
                                :options="makingChargeTypeOptions"
                                optionLabel="label"
                                optionValue="value"
                                placeholder="Type"
                                class="w-full"
                            />
                        </div>
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-medium text-surface-700">Notes</label>
                        <InputText v-model="bulkForm.notes" class="w-full" />
                    </div>

                    <small v-if="bulkForm.errors.bulk_update" class="block text-xs text-red-500">{{ bulkForm.errors.bulk_update }}</small>

                    <div class="flex justify-end gap-2 border-t border-surface-200 pt-4">
                        <Button label="Cancel" text severity="secondary" type="button" @click="bulkActionDialog = false" />
                        <Button label="Apply Changes" type="submit" :loading="bulkForm.processing" />
                    </div>
                </form>
            </Dialog>

            <Dialog v-model:visible="duplicateDialog" header="Duplicate Silver Product" modal :style="{ width: '30rem' }">
                <div class="space-y-4 pt-2">
                    <div class="rounded-lg border border-surface-200 bg-surface-50 p-4">
                        <p class="font-medium text-surface-900">Create copy of this silver product?</p>
                        <p class="mt-1 text-sm text-surface-500">
                            This will create new stock item from
                            <span class="font-medium text-surface-900">{{ product.name }}</span>.
                        </p>
                    </div>

                    <div class="space-y-3 rounded-lg border border-surface-200 bg-white p-4 text-sm shadow-xs">
                        <div class="flex items-start gap-3">
                            <i class="pi pi-check-circle mt-0.5 text-emerald-600" />
                            <p class="text-surface-700">New silver product will get its own new barcode.</p>
                        </div>
                        <div class="flex items-start gap-3">
                            <i class="pi pi-check-circle mt-0.5 text-emerald-600" />
                            <p class="text-surface-700">Category, supplier, pricing mode, quantity, weights, rates, and notes will be copied.</p>
                        </div>
                        <div class="flex items-start gap-3">
                            <i class="pi pi-check-circle mt-0.5 text-emerald-600" />
                            <p class="text-surface-700">Image will not be copied. Add fresh photo to duplicate if needed.</p>
                        </div>
                        <div class="flex items-start gap-3">
                            <i class="pi pi-info-circle mt-0.5 text-surface-500" />
                            <p class="text-surface-700">Original silver product will stay unchanged.</p>
                        </div>
                    </div>

                    <div class="flex justify-end gap-2 border-t border-surface-200 pt-4">
                        <Button label="Cancel" text severity="secondary" @click="duplicateDialog = false" />
                        <Button label="Create Duplicate" icon="pi pi-copy" @click="duplicateProduct" />
                    </div>
                </div>
            </Dialog>

            <Drawer v-model:visible="historyDrawerVisible" position="right" class="!w-full md:!w-[34rem]" header="Silver Product History">
                <div class="flex h-full min-h-0 flex-col">
                    <div v-if="historyLoading" class="flex flex-1 items-center justify-center text-sm text-surface-500">
                        Loading history...
                    </div>

                    <template v-else>
                        <div v-if="historyProduct" class="space-y-4">
                            <div class="rounded-lg border border-surface-200 bg-surface-50 px-4 py-4">
                                <div class="flex items-start justify-between gap-3">
                                    <div>
                                        <p class="text-sm font-medium text-surface-900">{{ historyProduct.name }}</p>
                                        <p class="mt-1 text-xs text-surface-500">{{ historyProduct.barcode }} <span class="text-surface-300">•</span> {{ historyProduct.status }}</p>
                                    </div>
                                    <Tag :value="historyProduct.status" :severity="historyProduct.status === 'Sold' ? 'danger' : 'success'" />
                                </div>

                                <div class="mt-4 grid grid-cols-2 gap-3 text-sm">
                                    <div class="erp-subpanel px-3 py-3">
                                        <p class="text-xs uppercase tracking-wide text-surface-500">Quantity</p>
                                        <p class="mt-1 font-medium text-surface-900">{{ historyProduct.quantity }}</p>
                                    </div>
                                    <div class="erp-subpanel px-3 py-3">
                                        <p class="text-xs uppercase tracking-wide text-surface-500">Pricing</p>
                                        <p class="mt-1 font-medium text-surface-900">{{ historyProduct.pricing_mode }}</p>
                                    </div>
                                    <div class="erp-subpanel px-3 py-3">
                                        <p class="text-xs uppercase tracking-wide text-surface-500">Gross</p>
                                        <p class="mt-1 font-medium text-surface-900">{{ formatWeight(historyProduct.gross_weight) }}</p>
                                    </div>
                                    <div class="erp-subpanel px-3 py-3">
                                        <p class="text-xs uppercase tracking-wide text-surface-500">Net</p>
                                        <p class="mt-1 font-medium text-surface-900">{{ formatWeight(historyProduct.net_weight) }}</p>
                                    </div>
                                </div>
                            </div>

                            <div class="space-y-3">
                                <div v-for="(event, index) in historyTimeline" :key="`${event.type}-${event.occurred_at}-${index}`" class="erp-list-item rounded-lg bg-white px-4 py-4 shadow-xs">
                                    <div class="flex items-start justify-between gap-3">
                                        <div>
                                            <p class="text-sm font-medium text-surface-900">{{ event.title }}</p>
                                            <p class="mt-1 text-xs text-surface-500">{{ formatDateTime(event.occurred_at) }}</p>
                                        </div>
                                        <Tag :value="event.type.replaceAll('_', ' ')" severity="secondary" />
                                    </div>

                                    <div v-if="formatHistoryMeta(event.meta).length" class="mt-4 grid gap-2 text-sm">
                                        <div v-for="item in formatHistoryMeta(event.meta)" :key="item.key" class="flex items-center justify-between gap-3 border-t border-surface-100 pt-2 first:border-t-0 first:pt-0">
                                            <span class="capitalize text-surface-500">{{ item.key }}</span>
                                            <span class="text-right font-medium text-surface-900">{{ item.value }}</span>
                                        </div>
                                    </div>
                                </div>

                                <div v-if="!historyTimeline.length" class="rounded-lg border border-dashed border-surface-300 bg-white px-4 py-8 text-center text-sm text-surface-500">
                                    No timeline events found for this silver product.
                                </div>
                            </div>
                        </div>
                    </template>
                </div>
            </Drawer>

            <!-- Delete Dialog -->
            <Dialog v-model:visible="deleteDialog" header="Confirm Delete" modal :style="{ width: '28rem' }">
                <div class="space-y-4 pt-2">
                    <div v-if="product.is_sold" class="rounded-lg border border-amber-200 bg-amber-50 p-4">
                        <div class="flex items-start gap-3">
                            <i class="pi pi-exclamation-circle mt-0.5 text-lg text-amber-600" />
                            <div>
                                <p class="font-semibold text-amber-900">Sold Item Cannot Be Deleted</p>
                                <p class="mt-1 text-xs text-amber-700">
                                    <strong>{{ product.name }}</strong> ({{ product.barcode }}) has already been sold in an invoice. Deleting sold items is restricted to preserve financial and inventory audit records.
                                </p>
                            </div>
                        </div>
                    </div>
                    <div v-else class="flex items-start gap-3 rounded-lg border border-surface-200 bg-surface-50 p-4">
                        <i class="pi pi-exclamation-triangle mt-0.5 text-xl text-red-500" />
                        <div>
                            <p class="font-medium text-surface-900">Delete silver product</p>
                            <p class="mt-1 text-sm text-surface-500">
                                Are you sure you want to delete
                                <span class="font-medium text-surface-900">{{ product.name }}</span> ({{ product.barcode }})?
                            </p>
                        </div>
                    </div>

                    <div class="flex justify-end gap-2 border-t border-surface-200 pt-4">
                        <Button label="Cancel" text severity="secondary" @click="deleteDialog = false" />
                        <Button v-if="!product.is_sold" label="Yes, Delete" severity="danger" @click="deleteProduct" />
                    </div>
                </div>
            </Dialog>

            <!-- Sold Silver Product Sale Invoice Details Dialog -->
            <Dialog v-model:visible="soldInvoiceDialog" header="Sale Invoice Details" modal :style="{ width: '32rem' }">
                <div v-if="selectedSoldProduct" class="space-y-4 pt-2">
                    <!-- Product Snapshot -->
                    <div class="rounded-lg border border-surface-200 bg-surface-50 p-4">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <p class="font-semibold text-surface-900">{{ selectedSoldProduct.name }}</p>
                                <p class="mt-0.5 text-xs text-surface-500">
                                    Barcode: <span class="font-mono font-medium text-surface-700">{{ selectedSoldProduct.barcode }}</span>
                                    <span class="mx-1 text-surface-300">•</span>
                                    {{ selectedSoldProduct.category?.name || 'Silver' }}
                                    <span v-if="selectedSoldProduct.pricing_mode === 'WEIGHT'" class="mx-1 text-surface-300">•</span>
                                    <span v-if="selectedSoldProduct.pricing_mode === 'WEIGHT'">{{ Number(selectedSoldProduct.net_weight || 0).toFixed(3) }} g</span>
                                    <span v-else class="mx-1 text-surface-300">• Piece Item</span>
                                </p>
                            </div>
                            <Tag value="Sold" severity="danger" />
                        </div>
                    </div>

                    <!-- Invoice Info Card -->
                    <div v-if="selectedSoldProduct.sold_invoice" class="space-y-3">
                        <div class="erp-subpanel p-4">
                            <div class="flex items-center justify-between border-b border-surface-100 pb-3">
                                <div>
                                    <p class="text-xs text-surface-500">Invoice Number</p>
                                    <p class="text-base font-bold text-surface-900">{{ selectedSoldProduct.sold_invoice.invoice_number }}</p>
                                </div>
                                <div class="text-right">
                                    <p class="text-xs text-surface-500">Billed Date</p>
                                    <p class="text-sm font-medium text-surface-900">{{ selectedSoldProduct.sold_invoice.date }}</p>
                                </div>
                            </div>

                            <div class="grid grid-cols-2 gap-3 py-3 text-sm border-b border-surface-100">
                                <div>
                                    <p class="text-xs text-surface-500">Customer</p>
                                    <p class="font-medium text-surface-900">{{ selectedSoldProduct.sold_invoice.customer_name }}</p>
                                    <p v-if="selectedSoldProduct.sold_invoice.customer_mobile" class="text-xs text-surface-500">
                                        {{ selectedSoldProduct.sold_invoice.customer_mobile }}
                                    </p>
                                </div>
                                <div class="text-right">
                                    <p class="text-xs text-surface-500">Billed By</p>
                                    <p class="font-medium text-surface-900">{{ selectedSoldProduct.sold_invoice.billed_by || 'Staff' }}</p>
                                </div>
                            </div>

                            <div class="grid grid-cols-3 gap-2 pt-3 text-center text-xs">
                                <div class="border border-surface-100 bg-surface-50 p-2">
                                    <p class="text-surface-500">Silver Rate</p>
                                    <p class="mt-1 font-semibold text-surface-900">₹{{ Number(selectedSoldProduct.sold_invoice.rate || 0).toLocaleString('en-IN') }}</p>
                                </div>
                                <div class="border border-surface-100 bg-surface-50 p-2">
                                    <p class="text-surface-500">Making</p>
                                    <p class="mt-1 font-semibold text-surface-900">
                                        <span v-if="selectedSoldProduct.sold_invoice.making_charge_type === 'flat'">
                                            ₹{{ Number(selectedSoldProduct.sold_invoice.making_charges || 0).toLocaleString('en-IN') }}
                                        </span>
                                        <span v-else-if="selectedSoldProduct.sold_invoice.making_charge_type === 'percentage'">
                                            {{ Number(selectedSoldProduct.sold_invoice.making_charges || 0).toFixed(2) }}%
                                        </span>
                                        <span v-else>
                                            ₹{{ Number(selectedSoldProduct.sold_invoice.making_charges || 0).toLocaleString('en-IN') }}/g
                                        </span>
                                    </p>
                                </div>
                                <div class="border border-surface-100 bg-surface-50 p-2">
                                    <p class="text-surface-500">Item Total</p>
                                    <p class="mt-1 font-bold text-emerald-700">₹{{ Number(selectedSoldProduct.sold_invoice.total_price || 0).toLocaleString('en-IN') }}</p>
                                </div>
                            </div>
                        </div>

                        <div class="flex items-center justify-between border border-surface-200 bg-surface-50 px-4 py-3 text-xs text-surface-600">
                            <span>Full Invoice Total: <strong>₹{{ Number(selectedSoldProduct.sold_invoice.invoice_total || 0).toLocaleString('en-IN') }}</strong></span>
                            <span v-if="selectedSoldProduct.sold_invoice.invoice_status === 'CANCELLED'" class="font-semibold text-red-600">Invoice Voided</span>
                            <span v-else class="font-semibold text-emerald-700">Valid Invoice</span>
                        </div>
                    </div>

                    <div v-else class="border border-dashed border-surface-200 p-6 text-center text-sm text-surface-500">
                        No active invoice details found for this sold item.
                    </div>

                    <div class="flex justify-end gap-2 border-t border-surface-200 pt-4">
                        <Button label="Close" text severity="secondary" @click="soldInvoiceDialog = false" />
                        <Button
                            v-if="selectedSoldProduct.sold_invoice?.invoice_id"
                            label="Print Bill"
                            icon="pi pi-print"
                            @click="printSoldInvoice(selectedSoldProduct.sold_invoice.invoice_id)"
                        />
                    </div>
                </div>
            </Dialog>

            <InventoryReportDialog
                v-model:visible="reportDialog"
                metal-type="SILVER"
                report-url="/silver-products/report/pdf"
                :categories="categories"
                :suppliers="suppliers"
                :counters="counters"
                :initial-filters="{
                    category_id: categoryFilter,
                    supplier_id: supplierFilter,
                    counter_id: counterFilter,
                    pricing_mode: pricingModeFilter,
                    stock_status: stockStatusFilter,
                }"
            />
        </div>
    </AppLayout>
</template>
