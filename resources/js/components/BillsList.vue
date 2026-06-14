<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { AlertTriangle, Check, Copy, Download, Eraser, Link, Paperclip } from 'lucide-vue-next';
import { ref } from 'vue';
import Pager from '../components/Pager.vue';

const props = defineProps<{
    customers: Array<{
        id: number;
        name: string;
    }>;
    bills: {
        data: Array<{
            id: number;
            customer_name: string;
            start_date: string;
            end_date: string;
            total: string;
            is_send: boolean;
            is_paid: boolean;
            is_overdue: boolean;
            bill_date_display: string;
            stripe_payment_link: string | null;
        }>;
        current_page: number;
        last_page: number;
        links: Array<any>;
    };
    filters: {
        customer?: number;
        id?: number;
        start_date?: string;
        end_date?: string;
    };
}>();

const emit = defineEmits(['open-delete-modal']);

// Réactifs pour les filtres
const customerFilter = ref(props.filters?.customer || '');
const idFilter = ref(props.filters?.id || '');
const startDate = ref(props.filters?.start_date || '');
const endDate = ref(props.filters?.end_date || '');

const applyFilters = () => {
    router.get(
        route('bills'),
        {
            customer: customerFilter.value,
            id: idFilter.value,
            start_date: startDate.value,
            end_date: endDate.value,
        },
        {
            preserveState: true,
            replace: true,
        },
    );
};

// Délai pour éviter les requêtes excessives
let timeoutId;
const debouncedApply = () => {
    clearTimeout(timeoutId);
    timeoutId = setTimeout(applyFilters, 300);
};

const openDeleteModal = (id: number) => {
    emit('open-delete-modal', id);
};

const copiedId = ref<number | null>(null);
const copyPaymentLink = (billId: number, url: string) => {
    navigator.clipboard.writeText(url);
    copiedId.value = billId;
    setTimeout(() => (copiedId.value = null), 2000);
};

// Toggle du statut de paiement
const togglePaymentStatus = (billId: number, currentStatus: boolean) => {
    router.patch(
        route('bills.togglePayment', billId),
        { is_paid: !currentStatus },
        {
            preserveState: true,
            onSuccess: () => {
                // La page se rechargera automatiquement avec les nouvelles données
            },
        },
    );
};
</script>

<template>
    <div class="relative h-full w-full">
        <div class="relative z-10 p-4">
            <h2 class="mb-4 text-2xl font-bold">Facturation</h2>

            <!-- Filtres -->
            <div class="mb-6 grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-4">
                <select
                    v-model="customerFilter"
                    @change="applyFilters"
                    class="rounded-lg border border-gray-300 p-2 dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                >
                    <option value="">Tous les clients</option>
                    <option v-for="customer in props.customers" :value="customer.id" :key="customer.id">
                        {{ customer.name }}
                    </option>
                </select>

                <input
                    type="number"
                    v-model="idFilter"
                    @input="debouncedApply"
                    placeholder="ID Facture"
                    class="rounded-lg border border-gray-300 p-2 dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                />

                <input
                    type="date"
                    v-model="startDate"
                    @change="applyFilters"
                    class="rounded-lg border border-gray-300 p-2 dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                />

                <input
                    type="date"
                    v-model="endDate"
                    @change="applyFilters"
                    class="rounded-lg border border-gray-300 p-2 dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                />
            </div>

            <!-- Liste des factures -->
            <ul class="space-y-4">
                <li
                    v-for="bill in props.bills.data"
                    :key="bill.id"
                    class="rounded-lg bg-white p-4 shadow dark:bg-gray-800"
                    :class="{ 'border-l-4 border-red-500': bill.is_overdue && !bill.is_paid }"
                >
                    <div class="flex items-start justify-between">
                        <div class="flex-1">
                            <div class="mb-2 flex items-center gap-2">
                                <p>{{ bill.bill_date_display }}</p>
                                <!-- Flag de retard -->
                                <div v-if="bill.is_overdue && !bill.is_paid" class="flex items-center gap-1 text-sm font-medium text-red-600">
                                    <AlertTriangle class="h-4 w-4" />
                                    En retard
                                </div>
                            </div>
                            <h3 class="mb-2 text-2xl">Facture #{{ bill.id }} - {{ bill.customer_name }}</h3>
                            <p class="mb-3">Total : {{ bill.total }} $</p>
                        </div>

                        <!-- Switch Payé/Non payé -->
                        <div class="flex items-center gap-3">
                            <label class="flex items-center gap-2 text-sm">
                                <span class="text-gray-600 dark:text-gray-400">Non payé</span>
                                <button
                                    @click="togglePaymentStatus(bill.id, bill.is_paid)"
                                    class="relative inline-flex h-6 w-11 items-center rounded-full transition-colors"
                                    :class="bill.is_paid ? 'bg-green-600' : 'bg-gray-300 dark:bg-gray-600'"
                                >
                                    <span
                                        class="inline-block h-4 w-4 transform rounded-full bg-white transition-transform"
                                        :class="bill.is_paid ? 'translate-x-6' : 'translate-x-1'"
                                    ></span>
                                </button>
                                <span class="text-gray-600 dark:text-gray-400">Payé</span>
                            </label>
                        </div>
                    </div>

                    <div class="mt-4 flex flex-wrap gap-2">
                        <a
                            :href="route('bills.download', bill.id)"
                            class="flex items-center gap-2 rounded-lg bg-blue-100 px-3 py-2 text-sm transition hover:bg-blue-200 dark:bg-blue-900/30 dark:hover:bg-blue-900/50"
                            target="_blank"
                        >
                            <Download class="h-4 w-4" /> Télécharger
                        </a>
                        <a
                            v-if="!bill.is_send"
                            :href="route('bills.sendByMail', bill.id)"
                            class="flex items-center gap-2 rounded-lg bg-blue-100 px-3 py-2 text-sm transition hover:bg-blue-200 dark:bg-blue-900/30 dark:hover:bg-blue-900/50"
                        >
                            <Paperclip class="h-4 w-4" />Envoyer par email
                        </a>
                        <button
                            v-if="bill.stripe_payment_link"
                            @click="copyPaymentLink(bill.id, bill.stripe_payment_link)"
                            class="flex items-center gap-2 rounded-lg bg-green-100 px-3 py-2 text-sm transition hover:bg-green-200 dark:bg-green-900/30 dark:hover:bg-green-900/50"
                            :title="bill.stripe_payment_link"
                        >
                            <Check v-if="copiedId === bill.id" class="h-4 w-4 text-green-600" />
                            <Copy v-else class="h-4 w-4" />
                            {{ copiedId === bill.id ? 'Copié !' : 'Lien de paiement' }}
                        </button>
                        <a
                            v-if="bill.stripe_payment_link"
                            :href="bill.stripe_payment_link"
                            target="_blank"
                            class="flex items-center gap-2 rounded-lg bg-green-100 px-3 py-2 text-sm transition hover:bg-green-200 dark:bg-green-900/30 dark:hover:bg-green-900/50"
                        >
                            <Link class="h-4 w-4" /> Payer
                        </a>
                        <button
                            @click="openDeleteModal(bill.id)"
                            class="flex items-center gap-2 rounded-lg bg-red-100 px-3 py-2 text-sm transition hover:bg-red-200 dark:bg-red-900/30 dark:hover:bg-red-900/50"
                        >
                            <Eraser class="h-4 w-4" />
                            Annuler
                        </button>
                    </div>
                </li>
            </ul>

            <Pager :links="bills.links" />
        </div>
    </div>
</template>
