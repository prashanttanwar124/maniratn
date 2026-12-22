<script setup>
import CustomerSelector from '@/components/CustomerSelector.vue';
import PageHeader from '@/components/PageHeader.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { router, useForm } from '@inertiajs/vue3';
import { Landmark } from 'lucide-vue-next';
import Button from 'primevue/button';
import Column from 'primevue/column';
import DataTable from 'primevue/datatable';
import Dialog from 'primevue/dialog';
import Dropdown from 'primevue/dropdown';
import Image from 'primevue/image';
import InputNumber from 'primevue/inputnumber';
import InputText from 'primevue/inputtext';
import Paginator from 'primevue/paginator';
import Tag from 'primevue/tag';
import Textarea from 'primevue/textarea';
import { computed, ref } from 'vue';
import { route } from 'ziggy-js';
import { formatIndianDate } from '@/utils/indiaTime';
// Props from Laravel Controller
const props = defineProps({
    mortgages: Object,
    customers: Array, // Pass simple list {id, name, mobile} for dropdown
});

// --- STATE MANAGEMENT ---
const showCreateModal = ref(false);
const showViewModal = ref(false);
const selectedMortgage = ref(null);

// --- FORMS ---
const form = useForm({
    customer_id: null,
    item_name: '',
    gross_weight: null,
    loan_amount: null,
    interest_rate: 2.0,
    start_date: new Date(),
    item_image: null,
    notes: '',
    type: '',
});

// --- ACTIONS ---

import FileUpload from 'primevue/fileupload';

// ... inside script setup ...

// Create a variable to hold the preview URL
const previewImage = ref(null);

// Update your file selection function
const onFileSelect = (event) => {
    // 1. PrimeVue sends the file in 'event.files' (different from native input)
    const file = event.files[0];
    form.item_image = file;

    // 2. Create a fake URL to show the image instantly
    previewImage.value = URL.createObjectURL(file);
};

const paymentForm = useForm({
    amount: null,
    type: 'INTEREST',
    date: new Date().toISOString().substr(0, 10),
    note: '',
});

const submitPayment = () => {
    paymentForm.post(route('mortgages.payment', selectedMortgage.value.id), {
        onSuccess: () => {
            paymentForm.reset();
            // Close modal or keep it open to see the new row?
            // Better to keep it open, but we need to refresh data.
            // Inertia auto-refreshes props, so just re-select the mortgage from the new list
            // NOTE: You might need to handle re-selecting the updated mortgage item here.
            showViewModal.value = false;
        },
    });
};

// 1. Open Create Modal
const openCreate = () => {
    form.reset();
    showCreateModal.value = true;
};

// 2. Submit New Loan
const submitCreate = () => {
    form.post(route('mortgages.store'), {
        forceFormData: true, // Critical for Image Upload
        onSuccess: () => {
            showCreateModal.value = false;
            form.reset();
        },
    });
};

// 4. View Details / Release Loan
const openView = (mortgage) => {
    selectedMortgage.value = mortgage;
    showViewModal.value = true;
};

// 5. Release (Close) Loan
const releaseLoan = () => {
    if (!confirm('Are you sure the customer paid back the money?')) return;

    router.post(
        route('mortgages.update', selectedMortgage.value.id),
        {
            action: 'RELEASE',
            _method: 'PUT',
        },
        {
            onSuccess: () => (showViewModal.value = false),
        },
    );
};

// Helper: Format Money

const paymentTypes = [
    { label: 'Interest Only', value: 'INTEREST' },
    { label: 'Principal Cut', value: 'PRINCIPAL' },
];

const onPageChange = (event) => {
    const newRows = event.rows || props.mortgages.per_page;
    const newPage = newRows !== props.mortgages.per_page ? 1 : event.page + 1;

    router.get(
        route('mortgages.index'),
        { page: newPage, per_page: newRows },
        {
            preserveScroll: true,
            preserveState: true,
        },
    );
};

const tableData = computed(() => props.customers.data);
</script>

<template>
    <AppLayout>
        <div class="space-y-5">
            <PageHeader
                title="Active Mortgages (Girvi)"
                subtitle="Track mortgaged gold items, principal loan amounts, and customer collateral safely."
                :icon="Landmark"
                :breadcrumbs="[{ label: 'Dashboard', href: '/dashboard' }, { label: 'Finance & CRM' }, { label: 'Mortgages' }]"
            >
                <template #meta>
                    <Tag value="Loan & Collateral" severity="secondary" />
                </template>
                <template #actions>
                    <Button label="New Mortgage" icon="pi pi-plus" size="small" @click="openCreate" />
                </template>
            </PageHeader>

            <div class="erp-panel overflow-hidden !p-0">
                <div class="p-4">
                    <DataTable :value="mortgages.data" rowHover tableStyle="min-width: 50rem">
                        <template #empty>
                            <div class="py-12 text-center text-surface-500">No active mortgages found.</div>
                        </template>
                        <Column header="Customer">
                            <template #body="slotProps">
                                <div class="font-bold text-surface-900">{{ slotProps.data.customer?.name || 'Walk-in' }}</div>
                                <div class="text-xs text-surface-500 font-mono">{{ slotProps.data.customer?.mobile || 'No Mobile' }}</div>
                            </template>
                        </Column>

                        <Column field="item_name" header="Item">
                            <template #body="slotProps">
                                <span class="font-medium text-surface-800">{{ slotProps.data.item_name }}</span>
                            </template>
                        </Column>

                        <Column header="Weight">
                            <template #body="slotProps">
                                <span class="font-mono text-sm">{{ slotProps.data.gross_weight }} g</span>
                            </template>
                        </Column>

                        <Column header="Loan Amount">
                            <template #body="slotProps">
                                <span class="font-mono font-bold text-red-600">{{ $formatMoney(slotProps.data.loan_amount) }}</span>
                            </template>
                        </Column>

                        <Column header="Date">
                            <template #body="slotProps">
                                <span class="font-mono text-xs text-surface-600">{{ formatIndianDate(slotProps.data.start_date) }}</span>
                            </template>
                        </Column>

                        <Column header="Action" style="width: 5rem">
                            <template #body="slotProps">
                                <Button icon="pi pi-eye" size="small" outlined @click="openView(slotProps.data)" />
                            </template>
                        </Column>
                    </DataTable>
                </div>

                <Paginator
                    :rows="mortgages.per_page"
                    :totalRecords="mortgages.total"
                    :first="(mortgages.current_page - 1) * mortgages.per_page"
                    :rowsPerPageOptions="[10, 20, 50, 100]"
                    template="FirstPageLink PrevPageLink PageLinks NextPageLink LastPageLink RowsPerPageDropdown CurrentPageReport"
                    currentPageReportTemplate="Showing {first}–{last} of {totalRecords}"
                    @page="onPageChange"
                />
            </div>

            <Dialog v-model:visible="showCreateModal" header="Add New Girvi" :modal="true" :style="{ width: '500px' }">
                <form @submit.prevent="submitCreate" class="mt-2 flex flex-col gap-4">
                    <div class="flex flex-col gap-1">
                        <label class="text-sm font-bold">Select Customer</label>

                        <CustomerSelector v-model="form.customer_id" :errorMessage="form.errors.customer_id" />
                    </div>

                    <div class="flex flex-col gap-1">
                        <label class="text-sm font-bold">Item Name</label>
                        <InputText v-model="form.item_name" placeholder="e.g. Gold Chain" />
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div class="flex flex-col gap-1">
                            <label class="text-sm font-bold">Gross Weight (g)</label>
                            <InputNumber v-model="form.gross_weight" :minFractionDigits="3" suffix=" g" />
                        </div>
                        <div class="flex flex-col gap-1">
                            <label class="text-sm font-bold">Loan Amount (₹)</label>
                            <InputNumber v-model="form.loan_amount" mode="currency" currency="INR" locale="en-IN" />
                        </div>
                    </div>

                    <div class="flex flex-col gap-1">
                        <div class="flex items-center gap-4">
                            <div class="flex flex-col gap-2">
                                <label class="text-sm font-bold text-gray-600">Item Photo</label>
                                <FileUpload
                                    mode="basic"
                                    name="demo[]"
                                    accept="image/*"
                                    :maxFileSize="2000000"
                                    @select="onFileSelect"
                                    :auto="false"
                                    chooseLabel="Choose Photo"
                                    class="p-button-outlined"
                                />
                                <small class="text-xs text-gray-400">Max size: 2MB</small>
                            </div>

                            <div v-if="previewImage" class="relative">
                                <img :src="previewImage" class="h-16 w-16 rounded-lg border border-surface-200 object-cover shadow-sm" />
                            </div>

                            <div v-else class="erp-media-placeholder flex h-16 w-16 items-center justify-center rounded-lg border border-dashed border-surface-300 bg-surface-50 text-xs text-surface-400">No Img</div>
                        </div>
                    </div>

                    <div class="flex flex-col gap-1">
                        <label class="text-sm font-bold text-surface-700">Notes / Bag No</label>
                        <Textarea v-model="form.notes" rows="2" />
                    </div>

                    <div class="mt-4 flex justify-end gap-2 border-t border-surface-200 pt-4">
                        <Button label="Cancel" text severity="secondary" @click="showCreateModal = false" />
                        <Button label="Save Mortgage" type="submit" :loading="form.processing" />
                    </div>
                </form>
            </Dialog>

            <Dialog v-model:visible="showViewModal" header="Loan Details" :modal="true" :style="{ width: '600px' }">
                <div v-if="selectedMortgage" class="flex flex-col gap-6 pt-2">
                    <div class="rounded-lg border border-surface-200 bg-surface-50 p-4">
                        <div class="flex flex-col gap-4 sm:flex-row">
                            <div v-if="selectedMortgage.image_url" class="shrink-0">
                                <Image :src="selectedMortgage.image_url" alt="Item" width="120" imageClass="rounded-lg border border-surface-200 object-cover" preview />
                            </div>

                            <div class="grid flex-1 grid-cols-2 gap-y-2 text-sm">
                                <span class="text-surface-500">Item:</span>
                                <span class="font-semibold text-surface-900">{{ selectedMortgage.item_name }}</span>

                                <span class="text-surface-500">Original Loan:</span>
                                <span class="font-semibold text-surface-900">{{ $formatMoney(selectedMortgage.loan_amount) }}</span>

                                <span class="text-surface-500">Current Balance:</span>
                                <span class="text-lg font-bold text-red-600">
                                    {{ $formatMoney(selectedMortgage.pending_amount) }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <div>
                        <h3 class="mb-2 text-sm font-bold text-surface-700">Payment History</h3>
                        <div v-if="selectedMortgage.payments.length === 0" class="rounded-lg border border-dashed border-surface-300 bg-surface-50 p-4 text-center text-xs text-surface-500 italic">No payments made yet.</div>
                        <table v-else class="w-full overflow-hidden rounded-lg border border-surface-200 text-sm">
                            <thead class="bg-surface-50">
                                <tr>
                                    <th class="p-2.5 text-left text-xs font-semibold uppercase tracking-wider text-surface-500">Date</th>
                                    <th class="p-2.5 text-left text-xs font-semibold uppercase tracking-wider text-surface-500">Type</th>
                                    <th class="p-2.5 text-right text-xs font-semibold uppercase tracking-wider text-surface-500">Amount</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="pay in selectedMortgage.payments" :key="pay.id" class="border-t border-surface-200">
                                    <td class="p-2.5 text-surface-700">{{ formatIndianDate(pay.date) }}</td>
                                    <td class="p-2.5">
                                        <Tag :severity="pay.type === 'INTEREST' ? 'warning' : 'success'" :value="pay.type" />
                                    </td>
                                    <td class="p-2.5 text-right font-mono font-medium text-surface-900">{{ $formatMoney(pay.amount) }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-2 rounded-lg border border-surface-200 bg-surface-50 p-5">
                        <h3 class="mb-3 flex items-center gap-2 text-sm font-bold text-surface-800">
                            <i class="pi pi-wallet text-indigo-600"></i>
                            Receive Payment
                        </h3>

                        <div class="grid grid-cols-1 items-end gap-3 sm:grid-cols-12">
                            <div class="sm:col-span-5">
                                <label class="mb-1 ml-1 block text-xs font-semibold text-surface-600">Amount</label>
                                <InputNumber v-model="paymentForm.amount" mode="currency" currency="INR" locale="en-IN" placeholder="₹ 0.00" class="w-full" inputClass="w-full" />
                            </div>

                            <div class="sm:col-span-4">
                                <label class="mb-1 ml-1 block text-xs font-semibold text-surface-600">Payment Type</label>
                                <Dropdown v-model="paymentForm.type" :options="paymentTypes" optionLabel="label" optionValue="value" placeholder="Select Type" class="w-full" />
                            </div>

                            <div class="sm:col-span-3">
                                <Button label="Add" icon="pi pi-check" class="w-full" @click="submitPayment" :disabled="!paymentForm.amount" />
                            </div>
                        </div>
                    </div>
                </div>
            </Dialog>
        </div>
    </AppLayout>
</template>
