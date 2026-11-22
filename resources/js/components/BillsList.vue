<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { AlertTriangle, Bell, BellOff, Check, Copy, Download, Eraser, Link, Paperclip } from 'lucide-vue-next';
import { ref } from 'vue';
import Pager from '../components/Pager.vue';
import { Tooltip, TooltipContent, TooltipProvider, TooltipTrigger } from '@/components/ui/tooltip';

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
            sent_at: string | null;
            first_reminder_sent_at: string | null;
            second_reminder_sent_at: string | null;
            reminder_status: 'none' | 'first_sent' | 'second_sent';
            customer_auto_reminder: boolean;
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
    reminder_delay_1?: number | null;
    reminder_delay_2?: number | null;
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

// Calcule la date à partir de laquelle une relance devient disponible
function getReminderAvailableDate(bill: (typeof props.bills.data)[0], reminderNumber: 1 | 2): Date | null {
    if (reminderNumber === 1) {
        if (!bill.sent_at || !props.reminder_delay_1) return null;
        const d = new Date(bill.sent_at);
        d.setDate(d.getDate() + props.reminder_delay_1);
        return d;
    } else {
        if (!bill.first_reminder_sent_at || !props.reminder_delay_2) return null;
        const d = new Date(bill.first_reminder_sent_at);
        d.setDate(d.getDate() + props.reminder_delay_2);
        return d;
    }
}

function isReminderPeriodReached(bill: (typeof props.bills.data)[0], reminderNumber: 1 | 2): boolean {
    const availableDate = getReminderAvailableDate(bill, reminderNumber);
    return availableDate !== null && new Date() >= availableDate;
}

function formatDate(iso: string): string {
    return new Date(iso).toLocaleDateString('fr-CA', { day: '2-digit', month: '2-digit', year: 'numeric' });
}

function reminderTooltip(bill: (typeof props.bills.data)[0], reminderNumber: 1 | 2): string {
    if (reminderNumber === 1 && bill.first_reminder_sent_at) {
        return `Envoyée le ${formatDate(bill.first_reminder_sent_at)}`;
    }
    if (reminderNumber === 2 && bill.second_reminder_sent_at) {
        return `Envoyée le ${formatDate(bill.second_reminder_sent_at)}`;
    }
    const availableDate = getReminderAvailableDate(bill, reminderNumber);
    if (availableDate) {
        return `Disponible le ${availableDate.toLocaleDateString('fr-CA', { day: '2-digit', month: '2-digit', year: 'numeric' })}`;
    }
    if (!props.reminder_delay_1 || !props.reminder_delay_2) {
        return 'Configurez les délais de relance dans les paramètres';
    }
    return '';
}

const sendingReminder = ref<string | null>(null);

function sendManualReminder(bill: (typeof props.bills.data)[0], reminderNumber: 1 | 2) {
    const key = `${bill.id}-${reminderNumber}`;
    sendingReminder.value = key;
    router.post(
        route('bills.sendReminder', { bill: bill.id, reminderNumber }),
        {},
        {
            preserveState: false,
            onFinish: () => { sendingReminder.value = null; },
        },
    );
}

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
                                <!-- Indicateur de relance -->
                                <TooltipProvider v-if="bill.is_send && !bill.is_paid && !bill.is_cancelled">
                                    <Tooltip>
                                        <TooltipTrigger as-child>
                                            <span class="flex items-center gap-1 text-xs">
                                                <span
                                                    class="inline-block h-2.5 w-2.5 rounded-full"
                                                    :class="{
                                                        'bg-gray-300 dark:bg-gray-600': bill.reminder_status === 'none',
                                                        'bg-orange-400': bill.reminder_status === 'first_sent',
                                                        'bg-red-500': bill.reminder_status === 'second_sent',
                                                    }"
                                                ></span>
                                                <span class="text-muted-foreground">
                                                    {{ bill.reminder_status === 'none' ? 'Aucune relance' : bill.reminder_status === 'first_sent' ? '1re relance envoyée' : '2e relance envoyée' }}
                                                </span>
                                            </span>
                                        </TooltipTrigger>
                                        <TooltipContent>
                                            <span v-if="bill.reminder_status === 'none'">Aucune relance envoyée</span>
                                            <span v-else-if="bill.reminder_status === 'first_sent'">
                                                1re relance envoyée le {{ bill.first_reminder_sent_at ? formatDate(bill.first_reminder_sent_at) : '' }}
                                            </span>
                                            <span v-else>
                                                2e relance envoyée le {{ bill.second_reminder_sent_at ? formatDate(bill.second_reminder_sent_at) : '' }}
                                            </span>
                                        </TooltipContent>
                                    </Tooltip>
                                </TooltipProvider>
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
                        <!-- Boutons de relance manuelle (uniquement si auto_reminder désactivé) -->
                        <template v-if="!bill.customer_auto_reminder && bill.is_send && !bill.is_paid && !bill.is_cancelled">
                            <!-- Relance 1 -->
                            <TooltipProvider>
                                <Tooltip>
                                    <TooltipTrigger as-child>
                                        <button
                                            @click="!bill.first_reminder_sent_at && isReminderPeriodReached(bill, 1) && sendManualReminder(bill, 1)"
                                            :disabled="!!bill.first_reminder_sent_at || !isReminderPeriodReached(bill, 1) || sendingReminder === `${bill.id}-1`"
                                            class="flex items-center gap-2 rounded-lg px-3 py-2 text-sm transition"
                                            :class="!bill.first_reminder_sent_at && isReminderPeriodReached(bill, 1)
                                                ? 'bg-orange-100 hover:bg-orange-200 dark:bg-orange-900/30 dark:hover:bg-orange-900/50'
                                                : 'cursor-not-allowed bg-gray-100 text-gray-400 dark:bg-gray-700 dark:text-gray-500'"
                                        >
                                            <Bell class="h-4 w-4" />
                                            {{ bill.first_reminder_sent_at ? `Relance 1 : ${formatDate(bill.first_reminder_sent_at)}` : '1re relance' }}
                                        </button>
                                    </TooltipTrigger>
                                    <TooltipContent v-if="reminderTooltip(bill, 1)">
                                        {{ reminderTooltip(bill, 1) }}
                                    </TooltipContent>
                                </Tooltip>
                            </TooltipProvider>

                            <!-- Relance 2 -->
                            <TooltipProvider>
                                <Tooltip>
                                    <TooltipTrigger as-child>
                                        <button
                                            @click="!bill.second_reminder_sent_at && !!bill.first_reminder_sent_at && isReminderPeriodReached(bill, 2) && sendManualReminder(bill, 2)"
                                            :disabled="!!bill.second_reminder_sent_at || !bill.first_reminder_sent_at || !isReminderPeriodReached(bill, 2) || sendingReminder === `${bill.id}-2`"
                                            class="flex items-center gap-2 rounded-lg px-3 py-2 text-sm transition"
                                            :class="!bill.second_reminder_sent_at && !!bill.first_reminder_sent_at && isReminderPeriodReached(bill, 2)
                                                ? 'bg-red-100 hover:bg-red-200 dark:bg-red-900/30 dark:hover:bg-red-900/50'
                                                : 'cursor-not-allowed bg-gray-100 text-gray-400 dark:bg-gray-700 dark:text-gray-500'"
                                        >
                                            <BellOff class="h-4 w-4" />
                                            {{ bill.second_reminder_sent_at ? `Relance 2 : ${formatDate(bill.second_reminder_sent_at)}` : '2e relance' }}
                                        </button>
                                    </TooltipTrigger>
                                    <TooltipContent v-if="reminderTooltip(bill, 2)">
                                        {{ reminderTooltip(bill, 2) }}
                                    </TooltipContent>
                                </Tooltip>
                            </TooltipProvider>
                        </template>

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
