<script setup lang="ts">
import { Tooltip, TooltipContent, TooltipProvider, TooltipTrigger } from '@/components/ui/tooltip';
import { LEGAL_ROUTES, type LegalType } from '@/lib/legalDocuments';
import { router } from '@inertiajs/vue3';
import {
    AlertTriangle,
    Bell,
    BellOff,
    Check,
    ChevronDown,
    ChevronRight,
    Copy,
    Download,
    Eraser,
    FileMinus,
    FileSignature,
    Gavel,
    HandCoins,
    History,
    Link,
    Mail,
    Paperclip,
    Receipt,
    Scale,
    Trash2,
} from 'lucide-vue-next';
import { ref } from 'vue';
import CreditNoteDialog from '../components/CreditNoteDialog.vue';
import Pager from '../components/Pager.vue';
import RecordPaymentDialog from '../components/RecordPaymentDialog.vue';
import WriteOffDialog from '../components/WriteOffDialog.vue';

import { formatDate as formatLocalDate, formatMoney } from '@/composables/useFormat';
import { trans as t } from '@/composables/useTrans';
const props = defineProps<{
    customers: Array<{
        id: number;
        name: string;
    }>;
    bills: {
        data: Array<{
            id: number;
            number: string | null;
            customer_name: string;
            start_date: string;
            end_date: string;
            total: string;
            is_send: boolean;
            is_paid: boolean;
            is_cancelled?: boolean;
            payment_status: 'unpaid' | 'partial' | 'paid' | 'credited';
            amount_paid: number;
            amount_due: number;
            amount_credited: number;
            creditable: number;
            taxed: boolean;
            details?: Array<{ product: string; price: string | number; quantity: string | number }>;
            credit_notes: Array<{
                id: number;
                kind: 'credit_note' | 'write_off';
                number: string;
                total: number;
                issued_at: string;
                sent_at: string | null;
                reason: string;
            }>;
            payments: Array<{
                id: number;
                amount: string;
                paid_at: string;
                method: 'stripe' | 'interac' | 'other';
                type: 'full' | 'partial';
                note: string | null;
                stripe_session_id: string | null;
            }>;
            is_overdue: boolean;
            bill_date_display: string;
            stripe_payment_link: string | null;
            stripe_balance_payment_link: string | null;
            stripe_balance_amount: number | null;
            balance_link_sent_at: string | null;
            sent_at: string | null;
            first_reminder_sent_at: string | null;
            second_reminder_sent_at: string | null;
            reminder_status: 'none' | 'first_sent' | 'second_sent';
            customer_auto_reminder: boolean;
            contracts?: Array<{ id: number; type: LegalType; reference: string }>;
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

const copiedId = ref<number | string | null>(null);
const copyPaymentLink = (billId: number | string, url: string) => {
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

const shortDate: Intl.DateTimeFormatOptions = { day: '2-digit', month: '2-digit', year: 'numeric' };

function formatDate(iso: string | Date): string {
    return formatLocalDate(iso, shortDate);
}

function reminderTooltip(bill: (typeof props.bills.data)[0], reminderNumber: 1 | 2): string {
    if (reminderNumber === 1 && bill.first_reminder_sent_at) {
        return t('Envoyée le :date', { date: formatDate(bill.first_reminder_sent_at) });
    }
    if (reminderNumber === 2 && bill.second_reminder_sent_at) {
        return t('Envoyée le :date', { date: formatDate(bill.second_reminder_sent_at) });
    }
    const availableDate = getReminderAvailableDate(bill, reminderNumber);
    if (availableDate) {
        return t('Disponible le :date', { date: formatDate(availableDate) });
    }
    if (!props.reminder_delay_1 || !props.reminder_delay_2) {
        return t('Configurez les délais de relance dans les paramètres');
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
            onFinish: () => {
                sendingReminder.value = null;
            },
        },
    );
}

// Enregistrement / historique des paiements
type BillItem = (typeof props.bills.data)[0];

const paymentDialogOpen = ref(false);
const paymentBill = ref<BillItem | null>(null);
const openPaymentDialog = (bill: BillItem) => {
    paymentBill.value = bill;
    paymentDialogOpen.value = true;
};

// Notes de crédit
const creditDialogOpen = ref(false);
const creditBill = ref<BillItem | null>(null);
const openCreditDialog = (bill: BillItem) => {
    creditBill.value = bill;
    creditDialogOpen.value = true;
};
// Radiations de créance (écritures internes, jamais envoyées au client)
const writeOffDialogOpen = ref(false);
const writeOffBill = ref<BillItem | null>(null);
const openWriteOffDialog = (bill: BillItem) => {
    writeOffBill.value = bill;
    writeOffDialogOpen.value = true;
};
const hasWriteOff = (bill: BillItem) => bill.credit_notes?.some((n) => n.kind === 'write_off');
// Soldée uniquement par des radiations : « Radiée » plutôt que « Créditée »
const statusOf = (bill: BillItem) =>
    bill.payment_status === 'credited' && bill.credit_notes?.length && bill.credit_notes.every((n) => n.kind === 'write_off')
        ? 'written_off'
        : bill.payment_status;

const sendingCreditNote = ref<number | null>(null);
const sendCreditNote = (note: BillItem['credit_notes'][0]) => {
    const message = note.sent_at
        ? t('La note de crédit :number a déjà été envoyée le :date. La renvoyer ?', { number: note.number, date: formatDate(note.sent_at) })
        : t('Envoyer la note de crédit :number au client ?', { number: note.number });
    if (!confirm(message)) return;
    sendingCreditNote.value = note.id;
    router.post(route('creditNotes.send', note.id), {}, { preserveScroll: true, onFinish: () => (sendingCreditNote.value = null) });
};

const expandedHistory = ref<Set<number>>(new Set());
const toggleHistory = (billId: number) => {
    const s = new Set(expandedHistory.value);
    if (s.has(billId)) s.delete(billId);
    else s.add(billId);
    expandedHistory.value = s;
};

const deletePayment = (billId: number, paymentId: number) => {
    if (!confirm(t("Supprimer ce paiement de l'historique ?"))) return;
    router.delete(route('bills.payments.destroy', { bill: billId, payment: paymentId }), { preserveScroll: true });
};

const sendingBalance = ref<number | null>(null);
const sendBalance = (bill: BillItem) => {
    const message = bill.balance_link_sent_at
        ? t('Le lien du solde a déjà été envoyé le :date. Le renvoyer ?', { date: formatDate(bill.balance_link_sent_at) })
        : t('Envoyer au client le lien de paiement du solde (:amount) ?', { amount: formatMoney(bill.stripe_balance_amount) });
    if (!confirm(message)) return;
    sendingBalance.value = bill.id;
    router.post(
        route('bills.sendBalance', bill.id),
        {},
        {
            preserveScroll: true,
            onFinish: () => {
                sendingBalance.value = null;
            },
        },
    );
};

const statusLabels = {
    unpaid: t('Non payée'),
    partial: t('Payée partiellement'),
    paid: t('Payée'),
    credited: t('Créditée'),
    written_off: t('Radiée'),
} as const;
const statusClasses = {
    unpaid: 'bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-200',
    partial: 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-200',
    paid: 'bg-green-100 text-green-800 dark:bg-green-900/40 dark:text-green-200',
    credited: 'bg-violet-100 text-violet-800 dark:bg-violet-900/40 dark:text-violet-200',
    written_off: 'bg-amber-100 text-amber-900 dark:bg-amber-900/40 dark:text-amber-100',
} as const;
const methodLabels = { stripe: 'Stripe', interac: 'Interac', other: 'Autre' } as const;

function formatPaymentDate(date: string): string {
    // paid_at est une date AAAA-MM-JJ : on évite le décalage de fuseau horaire
    const [y, m, d] = date.substring(0, 10).split('-');
    return `${d}/${m}/${y}`;
}
</script>

<template>
    <div class="w-full">
        <div>
            <!-- Filtres -->
            <div class="mb-6 grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-4">
                <select
                    v-model="customerFilter"
                    @change="applyFilters"
                    class="h-10 rounded-md border border-input bg-background px-3 text-sm shadow-sm"
                >
                    <option value="">{{ $t('Tous les clients') }}</option>
                    <option v-for="customer in props.customers" :value="customer.id" :key="customer.id">
                        {{ customer.name }}
                    </option>
                </select>

                <input
                    type="text"
                    v-model="idFilter"
                    @input="debouncedApply"
                    :placeholder="$t('N° de facture')"
                    class="h-10 rounded-md border border-input bg-background px-3 text-sm shadow-sm"
                />

                <input
                    type="date"
                    v-model="startDate"
                    @change="applyFilters"
                    class="h-10 rounded-md border border-input bg-background px-3 text-sm shadow-sm"
                />

                <input
                    type="date"
                    v-model="endDate"
                    @change="applyFilters"
                    class="h-10 rounded-md border border-input bg-background px-3 text-sm shadow-sm"
                />
            </div>

            <!-- Aucune facture (ou aucun résultat pour les filtres) -->
            <div
                v-if="!props.bills.data.length"
                class="flex flex-col items-center gap-3 rounded-xl border border-dashed p-10 text-center text-muted-foreground"
            >
                <Receipt class="h-10 w-10" />
                <p>{{ $t('Aucune facture à afficher.') }}</p>
            </div>

            <!-- Liste des factures -->
            <ul v-else class="space-y-4">
                <li
                    v-for="bill in props.bills.data"
                    :key="bill.id"
                    class="rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border"
                    :class="{ 'border-l-4 border-red-500': bill.is_overdue && !bill.is_paid }"
                >
                    <div class="flex items-start justify-between">
                        <div class="flex-1">
                            <div class="mb-2 flex items-center gap-2">
                                <p>{{ bill.bill_date_display }}</p>
                                <!-- Contrats auxquels la facture est rattachée -->
                                <a
                                    v-for="c in bill.contracts ?? []"
                                    :key="c.id"
                                    :href="route(`${LEGAL_ROUTES[c.type] ?? 'contracts'}.edit`, c.id)"
                                    class="inline-flex items-center gap-1 rounded-full bg-slate-100 px-2 py-0.5 font-mono text-xs text-slate-700 hover:bg-slate-200 dark:bg-slate-700 dark:text-slate-200"
                                    :title="c.type === 'quote' ? $t('Soumission d\'origine') : $t('Contrat rattaché')"
                                >
                                    <FileSignature class="h-3 w-3" /> {{ c.reference }}
                                </a>
                                <!-- Flag de retard -->
                                <div v-if="bill.is_overdue && !bill.is_paid" class="flex items-center gap-1 text-sm font-medium text-red-600">
                                    <AlertTriangle class="h-4 w-4" />
                                    {{ $t('En retard') }}
                                </div>
                                <!-- Indicateur de relance -->
                                <TooltipProvider v-if="bill.is_send && bill.payment_status === 'unpaid' && !bill.is_cancelled">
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
                                                    {{
                                                        bill.reminder_status === 'none'
                                                            ? $t('Aucune relance')
                                                            : bill.reminder_status === 'first_sent'
                                                              ? $t('1re relance envoyée')
                                                              : $t('2e relance envoyée')
                                                    }}
                                                </span>
                                            </span>
                                        </TooltipTrigger>
                                        <TooltipContent>
                                            <span v-if="bill.reminder_status === 'none'">{{ $t('Aucune relance envoyée') }}</span>
                                            <span v-else-if="bill.reminder_status === 'first_sent'">
                                                {{
                                                    $t('1re relance envoyée le :date', {
                                                        date: bill.first_reminder_sent_at ? formatDate(bill.first_reminder_sent_at) : '',
                                                    })
                                                }}
                                            </span>
                                            <span v-else>
                                                {{
                                                    $t('2e relance envoyée le :date', {
                                                        date: bill.second_reminder_sent_at ? formatDate(bill.second_reminder_sent_at) : '',
                                                    })
                                                }}
                                            </span>
                                        </TooltipContent>
                                    </Tooltip>
                                </TooltipProvider>
                            </div>
                            <h3 class="mb-1 text-lg font-semibold">
                                {{ $t('Facture #:id - :customer_name', { id: bill.number ?? bill.id, customer_name: bill.customer_name }) }}
                            </h3>
                            <p class="mb-3">
                                {{ $t('Total : :total $', { total: bill.total }) }}
                                <span v-if="bill.amount_credited > 0" class="text-sm text-violet-700 dark:text-violet-300">
                                    {{
                                        hasWriteOff(bill)
                                            ? $t('· Crédité ou radié : :amount $', { amount: bill.amount_credited.toFixed(2) })
                                            : $t('· Crédité : :amount $', { amount: bill.amount_credited.toFixed(2) })
                                    }}
                                </span>
                                <span v-if="bill.payment_status === 'partial'" class="text-sm text-muted-foreground">
                                    {{
                                        $t('· Reçu : :amount_paid $ · Reste dû : :amount_due $', {
                                            amount_paid: bill.amount_paid.toFixed(2),
                                            amount_due: bill.amount_due.toFixed(2),
                                        })
                                    }}
                                </span>
                            </p>
                        </div>

                        <!-- Statut de paiement -->
                        <div class="flex flex-col items-end gap-2">
                            <span class="rounded-full px-3 py-1 text-sm font-medium" :class="statusClasses[statusOf(bill)]">
                                {{ statusLabels[statusOf(bill)] }}
                            </span>
                            <button
                                v-if="bill.payment_status !== 'paid' && bill.payment_status !== 'credited'"
                                @click="openPaymentDialog(bill)"
                                class="flex items-center gap-2 rounded-md bg-primary px-3 py-1.5 text-sm text-primary-foreground shadow transition hover:bg-primary/90"
                            >
                                <HandCoins class="h-4 w-4" /> {{ $t('Enregistrer un paiement') }}
                            </button>
                        </div>
                    </div>

                    <div class="mt-4 flex flex-wrap gap-2">
                        <a
                            :href="route('bills.download', bill.id)"
                            class="flex items-center gap-2 rounded-md border border-input bg-background px-3 py-1.5 text-sm transition hover:bg-accent disabled:opacity-50"
                            target="_blank"
                        >
                            <Download class="h-4 w-4" /> {{ $t('Télécharger') }}
                        </a>
                        <!-- Historique interne : paiements, notes de crédit, radiations et relances (PDF ou CSV) -->
                        <span
                            v-if="bill.is_send"
                            class="flex items-center overflow-hidden rounded-md border border-input bg-background text-sm"
                            :title="$t('Historique des paiements, notes de crédit et radiations (document interne)')"
                        >
                            <a
                                :href="route('bills.history', bill.id)"
                                target="_blank"
                                class="flex items-center gap-2 px-3 py-1.5 transition hover:bg-accent"
                            >
                                <History class="h-4 w-4" /> {{ $t('Historique') }}
                            </a>
                            <a
                                :href="route('bills.history', { bill: bill.id, format: 'csv' })"
                                class="border-l border-input px-2 py-1.5 text-xs transition hover:bg-accent"
                                >CSV</a
                            >
                        </span>
                        <a
                            v-if="!bill.is_send"
                            :href="route('bills.sendByMail', bill.id)"
                            class="flex items-center gap-2 rounded-md border border-input bg-background px-3 py-1.5 text-sm transition hover:bg-accent disabled:opacity-50"
                        >
                            <Paperclip class="h-4 w-4" />{{ $t('Envoyer par email') }}
                        </a>
                        <button
                            v-if="bill.stripe_payment_link && bill.payment_status === 'unpaid'"
                            @click="copyPaymentLink(bill.id, bill.stripe_payment_link)"
                            class="flex items-center gap-2 rounded-md border border-input bg-background px-3 py-1.5 text-sm transition hover:bg-accent disabled:opacity-50"
                            :title="bill.stripe_payment_link"
                        >
                            <Check v-if="copiedId === bill.id" class="h-4 w-4 text-green-600" />
                            <Copy v-else class="h-4 w-4" />
                            {{ copiedId === bill.id ? $t('Copié !') : $t('Lien de paiement') }}
                        </button>
                        <a
                            v-if="bill.stripe_payment_link && bill.payment_status === 'unpaid'"
                            :href="bill.stripe_payment_link"
                            target="_blank"
                            class="flex items-center gap-2 rounded-md border border-input bg-background px-3 py-1.5 text-sm transition hover:bg-accent disabled:opacity-50"
                        >
                            <Link class="h-4 w-4" /> {{ $t('Payer') }}
                        </a>
                        <!-- Lien Stripe pour le solde restant (après un paiement partiel) -->
                        <template v-if="bill.payment_status === 'partial' && bill.stripe_balance_payment_link">
                            <button
                                @click="copyPaymentLink(`balance-${bill.id}`, bill.stripe_balance_payment_link)"
                                class="flex items-center gap-2 rounded-md border border-input bg-background px-3 py-1.5 text-sm transition hover:bg-accent disabled:opacity-50"
                                :title="bill.stripe_balance_payment_link"
                            >
                                <Check v-if="copiedId === `balance-${bill.id}`" class="h-4 w-4 text-green-600" />
                                <Copy v-else class="h-4 w-4" />
                                {{
                                    copiedId === `balance-${bill.id}`
                                        ? $t('Copié !')
                                        : `Lien du solde (${Number(bill.stripe_balance_amount).toFixed(2)} $)`
                                }}
                            </button>
                            <a
                                :href="bill.stripe_balance_payment_link"
                                target="_blank"
                                class="flex items-center gap-2 rounded-md border border-input bg-background px-3 py-1.5 text-sm transition hover:bg-accent disabled:opacity-50"
                            >
                                <Link class="h-4 w-4" /> {{ $t('Payer le solde') }}
                            </a>
                            <button
                                @click="sendBalance(bill)"
                                :disabled="sendingBalance === bill.id"
                                class="flex items-center gap-2 rounded-md border border-input bg-background px-3 py-1.5 text-sm transition hover:bg-accent disabled:opacity-50"
                            >
                                <Mail class="h-4 w-4" />
                                {{
                                    bill.balance_link_sent_at
                                        ? $t('Solde envoyé le :date', { date: formatDate(bill.balance_link_sent_at) })
                                        : $t('Envoyer le solde par email')
                                }}
                            </button>
                        </template>
                        <!-- Boutons de relance manuelle (uniquement si auto_reminder désactivé) -->
                        <template v-if="!bill.customer_auto_reminder && bill.is_send && bill.payment_status === 'unpaid' && !bill.is_cancelled">
                            <!-- Relance 1 -->
                            <TooltipProvider>
                                <Tooltip>
                                    <TooltipTrigger as-child>
                                        <button
                                            @click="!bill.first_reminder_sent_at && isReminderPeriodReached(bill, 1) && sendManualReminder(bill, 1)"
                                            :disabled="
                                                !!bill.first_reminder_sent_at ||
                                                !isReminderPeriodReached(bill, 1) ||
                                                sendingReminder === `${bill.id}-1`
                                            "
                                            class="flex items-center gap-2 rounded-lg px-3 py-2 text-sm transition"
                                            :class="
                                                !bill.first_reminder_sent_at && isReminderPeriodReached(bill, 1)
                                                    ? 'bg-orange-100 hover:bg-orange-200 dark:bg-orange-900/30 dark:hover:bg-orange-900/50'
                                                    : 'cursor-not-allowed bg-gray-100 text-gray-400 dark:bg-gray-700 dark:text-gray-500'
                                            "
                                        >
                                            <Bell class="h-4 w-4" />
                                            {{
                                                bill.first_reminder_sent_at
                                                    ? `Relance 1 : ${formatDate(bill.first_reminder_sent_at)}`
                                                    : $t('1re relance')
                                            }}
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
                                            @click="
                                                !bill.second_reminder_sent_at &&
                                                !!bill.first_reminder_sent_at &&
                                                isReminderPeriodReached(bill, 2) &&
                                                sendManualReminder(bill, 2)
                                            "
                                            :disabled="
                                                !!bill.second_reminder_sent_at ||
                                                !bill.first_reminder_sent_at ||
                                                !isReminderPeriodReached(bill, 2) ||
                                                sendingReminder === `${bill.id}-2`
                                            "
                                            class="flex items-center gap-2 rounded-lg px-3 py-2 text-sm transition"
                                            :class="
                                                !bill.second_reminder_sent_at && !!bill.first_reminder_sent_at && isReminderPeriodReached(bill, 2)
                                                    ? 'bg-red-100 hover:bg-red-200 dark:bg-red-900/30 dark:hover:bg-red-900/50'
                                                    : 'cursor-not-allowed bg-gray-100 text-gray-400 dark:bg-gray-700 dark:text-gray-500'
                                            "
                                        >
                                            <BellOff class="h-4 w-4" />
                                            {{
                                                bill.second_reminder_sent_at
                                                    ? `Relance 2 : ${formatDate(bill.second_reminder_sent_at)}`
                                                    : $t('2e relance')
                                            }}
                                        </button>
                                    </TooltipTrigger>
                                    <TooltipContent v-if="reminderTooltip(bill, 2)">
                                        {{ reminderTooltip(bill, 2) }}
                                    </TooltipContent>
                                </Tooltip>
                            </TooltipProvider>
                        </template>

                        <!-- Facture en retard : préparer une mise en demeure (client et factures impayées préremplis) -->
                        <button
                            v-if="bill.is_overdue && bill.is_send && !bill.is_paid && !bill.is_cancelled"
                            @click="router.post(route('demand-letters.fromBill', bill.id))"
                            class="flex items-center gap-2 rounded-md border border-input bg-background px-3 py-1.5 text-sm transition hover:bg-accent disabled:opacity-50"
                            :title="$t('Préparer une lettre de mise en demeure pour les factures impayées de ce client')"
                        >
                            <Gavel class="h-4 w-4" />
                            {{ $t('Mise en demeure') }}
                        </button>
                        <!-- Note de crédit : corrige une facture envoyée sans la modifier -->
                        <button
                            v-if="bill.is_send && !bill.is_cancelled && bill.creditable > 0"
                            @click="openCreditDialog(bill)"
                            class="flex items-center gap-2 rounded-md border border-input bg-background px-3 py-1.5 text-sm transition hover:bg-accent disabled:opacity-50"
                            :title="$t('Corriger ou annuler tout ou partie de la facture par une note de crédit')"
                        >
                            <FileMinus class="h-4 w-4" />
                            {{ $t('Note de crédit') }}
                        </button>
                        <!-- Radiation : écriture interne pour la part qui ne sera pas payée (entente, jugement) -->
                        <button
                            v-if="bill.is_send && !bill.is_cancelled && bill.creditable > 0"
                            @click="openWriteOffDialog(bill)"
                            class="flex items-center gap-2 rounded-md border border-input bg-background px-3 py-1.5 text-sm transition hover:bg-accent disabled:opacity-50"
                            :title="
                                $t('Retirer du reste dû la part qui ne sera pas payée (entente, jugement) — écriture interne, non envoyée au client')
                            "
                        >
                            <Scale class="h-4 w-4" />
                            {{ $t('Radier') }}
                        </button>
                        <button
                            v-if="!bill.is_send"
                            @click="openDeleteModal(bill.id)"
                            class="flex items-center gap-2 rounded-md border border-input bg-background px-3 py-1.5 text-sm text-red-600 transition hover:bg-red-50 dark:hover:bg-red-950"
                        >
                            <Eraser class="h-4 w-4" />
                            {{ $t('Annuler') }}
                        </button>
                    </div>

                    <!-- Notes de crédit émises -->
                    <div v-if="bill.credit_notes?.length" class="mt-4 space-y-1 border-t border-gray-200 pt-3 text-sm dark:border-gray-700">
                        <p class="font-medium text-muted-foreground">
                            {{ hasWriteOff(bill) ? $t('Notes de crédit et radiations') : $t('Notes de crédit') }}
                        </p>
                        <div v-for="note in bill.credit_notes" :key="note.id" class="flex flex-wrap items-center gap-x-3 gap-y-1">
                            <span class="font-mono">{{ note.number }}</span>
                            <span
                                v-if="note.kind === 'write_off'"
                                class="rounded bg-amber-100 px-1.5 py-0.5 text-xs text-amber-900 dark:bg-amber-900/40 dark:text-amber-100"
                                :title="$t('Écriture interne, non envoyée au client')"
                                >{{ $t('Radiation · interne') }}</span
                            >
                            <span>{{ formatPaymentDate(note.issued_at) }}</span>
                            <span class="font-medium text-violet-700 dark:text-violet-300">−{{ formatMoney(note.total) }}</span>
                            <span class="max-w-xs truncate text-muted-foreground" :title="note.reason">{{ note.reason }}</span>
                            <a
                                :href="route('creditNotes.download', note.id)"
                                target="_blank"
                                class="inline-flex items-center gap-1 text-blue-600 hover:underline"
                            >
                                <Download class="h-3.5 w-3.5" /> {{ $t('PDF') }}
                            </a>
                            <button
                                v-if="note.kind !== 'write_off'"
                                type="button"
                                class="inline-flex items-center gap-1 text-blue-600 hover:underline disabled:opacity-50"
                                :disabled="sendingCreditNote === note.id"
                                @click="sendCreditNote(note)"
                            >
                                <Mail class="h-3.5 w-3.5" />
                                {{ note.sent_at ? $t('Envoyée le :date', { date: formatDate(note.sent_at) }) : $t('Envoyer au client') }}
                            </button>
                        </div>
                    </div>

                    <!-- Historique des paiements -->
                    <div v-if="bill.payments && bill.payments.length" class="mt-4 border-t border-gray-200 pt-3 dark:border-gray-700">
                        <button
                            @click="toggleHistory(bill.id)"
                            class="flex items-center gap-1 text-sm font-medium text-muted-foreground hover:text-foreground"
                        >
                            <ChevronDown v-if="expandedHistory.has(bill.id)" class="h-4 w-4" />
                            <ChevronRight v-else class="h-4 w-4" />
                            {{ $t('Historique des paiements (:count)', { count: bill.payments.length }) }}
                        </button>
                        <table v-if="expandedHistory.has(bill.id)" class="mt-2 w-full text-left text-sm">
                            <thead class="text-xs text-muted-foreground">
                                <tr>
                                    <th class="py-1 pr-3 font-medium">{{ $t('Date') }}</th>
                                    <th class="py-1 pr-3 font-medium">{{ $t('Somme') }}</th>
                                    <th class="py-1 pr-3 font-medium">{{ $t('Moyen') }}</th>
                                    <th class="py-1 pr-3 font-medium">{{ $t('Type') }}</th>
                                    <th class="py-1 pr-3 font-medium">{{ $t('Note') }}</th>
                                    <th class="py-1"></th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="payment in bill.payments" :key="payment.id" class="border-t border-gray-100 dark:border-gray-700/50">
                                    <td class="py-1 pr-3">{{ formatPaymentDate(payment.paid_at) }}</td>
                                    <td class="py-1 pr-3">{{ Number(payment.amount).toFixed(2) }} $</td>
                                    <td class="py-1 pr-3">{{ methodLabels[payment.method] ?? payment.method }}</td>
                                    <td class="py-1 pr-3">{{ payment.type === 'full' ? $t('Complet') : $t('Partiel') }}</td>
                                    <td class="py-1 pr-3 text-muted-foreground">{{ payment.note }}</td>
                                    <td class="py-1 text-right">
                                        <button
                                            v-if="!payment.stripe_session_id"
                                            @click="deletePayment(bill.id, payment.id)"
                                            class="text-red-500 hover:text-red-700"
                                            :title="$t('Supprimer ce paiement')"
                                        >
                                            <Trash2 class="h-4 w-4" />
                                        </button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </li>
            </ul>

            <RecordPaymentDialog v-model:open="paymentDialogOpen" :bill="paymentBill" />
            <CreditNoteDialog v-model:open="creditDialogOpen" :bill="creditBill" />
            <WriteOffDialog v-model:open="writeOffDialogOpen" :bill="writeOffBill" />

            <Pager :links="bills.links" />
        </div>
    </div>
</template>
