<script setup lang="ts">
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { CalendarClock, Check, FileSignature, Pencil, Receipt, RefreshCw, Table2 } from 'lucide-vue-next';
import { computed, ref } from 'vue';

import InputError from '@/components/InputError.vue';
import Toast from '@/components/Toast.vue';
import ClauseLibrary from '@/components/legal/ClauseLibrary.vue';
import DocumentClauses from '@/components/legal/DocumentClauses.vue';
import DocumentSends from '@/components/legal/DocumentSends.vue';
import DocumentToolbar from '@/components/legal/DocumentToolbar.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { formatDate, formatMoney } from '@/composables/useFormat';
import { useLegalDocumentForm } from '@/composables/useLegalDocumentForm';
import { trans as t } from '@/composables/useTrans';
import AppLayout from '@/layouts/AppLayout.vue';
import { emptyParty, type Clause, type ClauseLibraryData, type DocumentSendRow, type DocumentStatus, type Party } from '@/lib/legalDocuments';
import { type BreadcrumbItem } from '@/types';

interface BillLine {
    id: number;
    number: string;
    date: string;
    sent_at: string | null;
    total: number;
    paid: number;
    balance: number;
}
interface LetterMeta {
    delay_days: number;
    delivery: string | null;
    reserves: boolean;
    place: string | null;
    salutation: string | null;
}

/** Contrat finalisé ou signé du client, citable dans la lettre */
interface CitableContract {
    id: number;
    reference: string;
    title: string;
    date: string | null;
    signed: boolean;
    bill_ids: number[];
}

const props = defineProps<{
    contract: {
        id: number;
        reference: string;
        title: string;
        status: DocumentStatus;
        effective_date: string | null;
        customer_id: number | null;
        provider: Party;
        customer: Party;
        clauses: Clause[];
        bills: BillLine[] | null;
        meta: LetterMeta;
        related_contract_id: number | null;
    };
    library: ClauseLibraryData;
    routePrefix: string;
    customers: { id: number; label: string; snapshot: Party }[];
    /** Factures impayées par client (id client → factures) */
    unpaidBills: Record<string, BillLine[]>;
    providerDefaults: Party;
    sendDefaults: { to: string; cc: string[] };
    customerContracts: Record<string, CitableContract[]>;
    sends: DocumentSendRow[];
}>();

const page = usePage();
const breadcrumbs: BreadcrumbItem[] = [
    { title: 'CRM' },
    { title: t('Mises en demeure'), href: '/dashboard/demand-letters/list' },
    { title: props.contract.reference, href: '#' },
];

const readonly = computed(() => props.contract.status === 'finalized');

const form = useForm({
    title: props.contract.title,
    effective_date: props.contract.effective_date ?? '',
    customer_id: props.contract.customer_id,
    provider: { ...props.contract.provider },
    customer: { ...props.contract.customer },
    clauses: props.contract.clauses.map((c) => ({ ...c })) as Clause[],
    bill_ids: (props.contract.bills ?? []).map((b) => b.id),
    meta: { ...props.contract.meta },
    related_contract_id: props.contract.related_contract_id,
});

const documentClauses = ref<InstanceType<typeof DocumentClauses> | null>(null);
const libraryPanel = ref<InstanceType<typeof ClauseLibrary> | null>(null);

// --- Factures visées ---
/** Brouillon : factures impayées actuelles du client ; finalisé : copie figée */
const availableBills = computed<BillLine[]>(() =>
    readonly.value ? (props.contract.bills ?? []) : (props.unpaidBills[String(form.customer_id)] ?? []),
);
const selectedBills = computed(() => (readonly.value ? availableBills.value : availableBills.value.filter((b) => form.bill_ids.includes(b.id))));
const amountDue = computed(() => Math.round(selectedBills.value.reduce((sum, b) => sum + b.balance, 0) * 100) / 100);

function toggleBill(id: number) {
    form.bill_ids = form.bill_ids.includes(id) ? form.bill_ids.filter((b) => b !== id) : [...form.bill_ids, id];
}

// --- Variables {{…}} ---
const deadline = computed(() => {
    if (!form.effective_date) return null;
    const [y, m, d] = form.effective_date.split('-').map(Number);
    return new Date(y, m - 1, d + Number(form.meta.delay_days || 0));
});
// --- Contrat de référence ---
const availableContracts = computed(() => props.customerContracts[String(form.customer_id)] ?? []);
const relatedContract = computed(() => availableContracts.value.find((c) => c.id === form.related_contract_id) ?? null);
/** Par défaut : le contrat rattaché aux factures visées, sinon le plus récent signé */
function defaultContract(): number | null {
    const list = availableContracts.value;
    return (list.find((c) => c.bill_ids.some((id) => form.bill_ids.includes(id))) ?? list.find((c) => c.signed))?.id ?? null;
}

const variables = computed(() => ({
    contrat: relatedContract.value ? `${relatedContract.value.reference} « ${relatedContract.value.title} »` : t('[contrat]'),
    date_contrat: relatedContract.value?.date ? formatDate(relatedContract.value.date, { dateStyle: 'long' }) : t('[date du contrat]'),
    montant_du: formatMoney(amountDue.value),
    nombre_factures: String(selectedBills.value.length),
    delai: String(form.meta.delay_days || 0),
    date_limite: deadline.value ? formatDate(deadline.value, { dateStyle: 'long' }) : t('[date limite]'),
}));

const { save, append, insertEssentials, usedSources, blanks } = useLegalDocumentForm(form, {
    contractId: props.contract.id,
    routePrefix: props.routePrefix,
    readonly,
    library: () => props.library,
    // Seules les factures encore impayées du client sont envoyées (montants relus côté serveur)
    transform: (data) => ({ ...data, bill_ids: data.bill_ids.filter((id: number) => availableBills.value.some((b) => b.id === id)) }),
    beforeSave: () => documentClauses.value?.stopEditing(),
    flash: (uid) => documentClauses.value?.flash(uid),
});

const finalizeBlocked = computed(() => (selectedBills.value.length ? null : t('Sélectionnez au moins une facture impayée.')));

// --- Parties ---
type PartyKey = 'provider' | 'customer';
const editingParty = ref<PartyKey | null>(null);
const partyFields: { key: keyof Party; label: string; provider?: boolean }[] = [
    { key: 'company', label: t('Raison sociale') },
    { key: 'person_name', label: t('Nom') },
    { key: 'address_line_1', label: t('Adresse (ligne 1)') },
    { key: 'address_line_2', label: t('Adresse (ligne 2)') },
    { key: 'city', label: t('Ville') },
    { key: 'province', label: t('Province') },
    { key: 'zip_code', label: t('Code postal') },
    { key: 'email', label: t('Courriel'), provider: true },
    { key: 'phone', label: t('Téléphone'), provider: true },
];
function addressLines(p: Party): string[] {
    return [
        p.company ? p.person_name : null,
        p.address_line_1,
        p.address_line_2,
        [p.city, p.province, p.zip_code].filter(Boolean).join(' ') || null,
    ].filter((l): l is string => !!l);
}

function selectCustomer(id: number | null) {
    form.customer_id = id;
    const found = props.customers.find((c) => c.id === id);
    form.customer = found ? { ...found.snapshot } : emptyParty();
    // Toutes les factures impayées du nouveau client sont visées par défaut
    form.bill_ids = (props.unpaidBills[String(id)] ?? []).map((b) => b.id);
    form.related_contract_id = defaultContract();
}

const deliveryOptions = [
    t('Par courrier recommandé et par courriel'),
    t('Par courrier recommandé'),
    t('Par huissier'),
    t('Par courriel avec accusé de réception'),
];
</script>

<template>
    <Toast :flash="page.props.flash" />
    <Head :title="`${contract.reference} — ${form.title}`" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <DocumentToolbar
            :form="form"
            :contract="contract"
            :route-prefix="routePrefix"
            :blanks="blanks"
            :readonly="readonly"
            :send-defaults="sendDefaults"
            :can-finalize="!finalizeBlocked"
            :finalize-blocked="finalizeBlocked"
            @save="save"
        />

        <div class="flex flex-col gap-6 p-4 lg:flex-row lg:items-start">
            <!-- Lettre -->
            <div class="min-w-0 flex-1">
                <article
                    class="mx-auto max-w-[52rem] rounded-lg border bg-white px-6 py-10 text-sm text-neutral-800 shadow-sm dark:bg-neutral-950 dark:text-neutral-200 sm:px-14"
                >
                    <!-- Expéditeur -->
                    <section class="group relative mb-6 max-w-sm">
                        <div
                            v-if="!readonly"
                            class="absolute -right-16 top-0 flex gap-1 opacity-0 transition group-hover:opacity-100"
                            :class="{ 'opacity-100': editingParty === 'provider' }"
                        >
                            <button
                                type="button"
                                class="rounded p-1 text-neutral-500 hover:bg-accent"
                                :title="$t('Recharger depuis Paramètres › Facturation')"
                                @click="form.provider = { ...providerDefaults }"
                            >
                                <RefreshCw class="h-3.5 w-3.5" />
                            </button>
                            <button
                                type="button"
                                class="rounded p-1 text-neutral-500 hover:bg-accent"
                                :title="$t('Modifier')"
                                @click="editingParty = editingParty === 'provider' ? null : 'provider'"
                            >
                                <Check v-if="editingParty === 'provider'" class="h-3.5 w-3.5" />
                                <Pencil v-else class="h-3.5 w-3.5" />
                            </button>
                        </div>
                        <div v-if="editingParty === 'provider'" class="grid gap-2">
                            <div v-for="field in partyFields" :key="field.key" class="grid gap-0.5">
                                <Label class="text-xs" :for="`provider_${field.key}`">{{ field.label }}</Label>
                                <Input :id="`provider_${field.key}`" v-model="form.provider[field.key]" class="h-8 text-sm" />
                            </div>
                        </div>
                        <template v-else>
                            <p class="font-semibold">{{ form.provider.company || form.provider.person_name || $t('[Vos coordonnées]') }}</p>
                            <p v-for="(line, i) in addressLines(form.provider)" :key="i">{{ line }}</p>
                            <p class="text-neutral-500">{{ [form.provider.email, form.provider.phone].filter(Boolean).join(' · ') }}</p>
                        </template>
                    </section>

                    <!-- Lieu et date -->
                    <p class="mb-6 flex flex-wrap items-center justify-end gap-1">
                        <input
                            v-model="form.meta.place"
                            :readonly="readonly"
                            class="w-32 rounded border-none bg-transparent p-0 text-right text-sm focus:ring-1"
                            :placeholder="$t('Ville')"
                            :aria-label="$t('Lieu')"
                        />
                        <span>, {{ $t('le') }}</span>
                        <input
                            v-model="form.effective_date"
                            type="date"
                            :readonly="readonly"
                            class="rounded border-none bg-transparent p-0 text-sm"
                            :aria-label="$t('Date de la lettre')"
                        />
                    </p>

                    <!-- Mode d'envoi et réserves -->
                    <div class="mb-6 space-y-1 font-bold uppercase tracking-wide">
                        <input
                            v-model="form.meta.delivery"
                            :readonly="readonly"
                            list="delivery-options"
                            class="w-full rounded border-none bg-transparent p-0 text-sm font-bold uppercase tracking-wide focus:ring-1"
                            :placeholder="$t('Mode d\'envoi')"
                            :aria-label="$t('Mode d\'envoi')"
                        />
                        <datalist id="delivery-options">
                            <option v-for="o in deliveryOptions" :key="o" :value="o" />
                        </datalist>
                        <label class="flex items-center gap-2" :class="{ 'opacity-40': !form.meta.reserves }">
                            <input v-if="!readonly" v-model="form.meta.reserves" type="checkbox" class="h-4 w-4 rounded border-gray-300" />
                            <span v-if="form.meta.reserves || !readonly">{{ $t('Sous toutes réserves') }}</span>
                        </label>
                    </div>

                    <!-- Destinataire -->
                    <section class="group relative mb-6 max-w-sm">
                        <div
                            v-if="!readonly"
                            class="absolute -right-10 top-0 opacity-0 transition group-hover:opacity-100"
                            :class="{ 'opacity-100': editingParty === 'customer' }"
                        >
                            <button
                                type="button"
                                class="rounded p-1 text-neutral-500 hover:bg-accent"
                                :title="$t('Modifier')"
                                @click="editingParty = editingParty === 'customer' ? null : 'customer'"
                            >
                                <Check v-if="editingParty === 'customer'" class="h-3.5 w-3.5" />
                                <Pencil v-else class="h-3.5 w-3.5" />
                            </button>
                        </div>
                        <select
                            v-if="!readonly"
                            class="mb-2 h-8 w-full rounded border border-input bg-background px-2 text-xs"
                            :value="form.customer_id ?? ''"
                            :aria-label="$t('Client')"
                            @change="
                                selectCustomer(($event.target as HTMLSelectElement).value ? Number(($event.target as HTMLSelectElement).value) : null)
                            "
                        >
                            <option value="">{{ $t('— Choisir un client —') }}</option>
                            <option v-for="c in customers" :key="c.id" :value="c.id">
                                {{ c.label
                                }}{{
                                    unpaidBills[String(c.id)]?.length
                                        ? ` — ${$t(':count facture(s) impayée(s)', { count: unpaidBills[String(c.id)].length })}`
                                        : ''
                                }}
                            </option>
                        </select>
                        <InputError :message="form.errors.customer_id" />
                        <div v-if="editingParty === 'customer'" class="grid gap-2">
                            <template v-for="field in partyFields" :key="field.key">
                                <div v-if="!field.provider" class="grid gap-0.5">
                                    <Label class="text-xs" :for="`customer_${field.key}`">{{ field.label }}</Label>
                                    <Input :id="`customer_${field.key}`" v-model="form.customer[field.key]" class="h-8 text-sm" />
                                </div>
                            </template>
                        </div>
                        <template v-else>
                            <p class="font-semibold">{{ form.customer.company || form.customer.person_name || $t('[Destinataire]') }}</p>
                            <p v-for="(line, i) in addressLines(form.customer)" :key="i">{{ line }}</p>
                        </template>
                    </section>

                    <!-- Objet -->
                    <p class="mb-5 flex items-baseline gap-2 font-semibold">
                        <span>{{ $t('Objet :') }}</span>
                        <input
                            v-model="form.title"
                            :readonly="readonly"
                            class="flex-1 rounded border-none bg-transparent p-0 text-sm font-semibold underline focus:ring-1"
                            :aria-label="$t('Objet')"
                        />
                    </p>
                    <InputError :message="form.errors.title" />

                    <input
                        v-model="form.meta.salutation"
                        :readonly="readonly"
                        class="mb-3 w-full rounded border-none bg-transparent p-0 text-sm focus:ring-1"
                        :placeholder="$t('Madame, Monsieur,')"
                        :aria-label="$t('Formule d\'appel')"
                    />

                    <!-- Corps -->
                    <DocumentClauses
                        ref="documentClauses"
                        v-model="form.clauses"
                        :readonly="readonly"
                        :numbered="false"
                        :variables="variables"
                        :empty-text="$t('Lettre vierge : glissez des paragraphes depuis la bibliothèque, ou cliquez sur + pour les ajouter.')"
                        @save-to-library="(c) => libraryPanel?.newCustomClause(c)"
                    >
                        <template #block>
                            <div class="overflow-x-auto rounded border border-sky-200 dark:border-sky-900">
                                <table class="w-full text-xs">
                                    <thead class="bg-neutral-100 text-left dark:bg-neutral-900">
                                        <tr>
                                            <th class="px-2 py-1.5">{{ $t('Facture') }}</th>
                                            <th class="px-2 py-1.5">{{ $t('Date') }}</th>
                                            <th class="px-2 py-1.5 text-right">{{ $t('Montant') }}</th>
                                            <th class="px-2 py-1.5 text-right">{{ $t('Déjà reçu') }}</th>
                                            <th class="px-2 py-1.5 text-right">{{ $t('Solde dû') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr v-for="b in selectedBills" :key="b.id" class="border-t">
                                            <td class="px-2 py-1.5">{{ b.number }}</td>
                                            <td class="px-2 py-1.5">{{ formatDate(b.date, { dateStyle: 'long' }) }}</td>
                                            <td class="px-2 py-1.5 text-right">{{ formatMoney(b.total) }}</td>
                                            <td class="px-2 py-1.5 text-right">{{ formatMoney(b.paid) }}</td>
                                            <td class="px-2 py-1.5 text-right">{{ formatMoney(b.balance) }}</td>
                                        </tr>
                                        <tr v-if="!selectedBills.length">
                                            <td colspan="5" class="px-2 py-3 text-center text-amber-700 dark:text-amber-400">
                                                {{ $t('Aucune facture sélectionnée.') }}
                                            </td>
                                        </tr>
                                    </tbody>
                                    <tfoot>
                                        <tr class="border-t bg-neutral-50 font-semibold dark:bg-neutral-900">
                                            <td colspan="4" class="px-2 py-1.5">{{ $t('Total dû') }}</td>
                                            <td class="px-2 py-1.5 text-right">{{ formatMoney(amountDue) }}</td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </template>
                    </DocumentClauses>
                    <InputError :message="form.errors.clauses" />

                    <!-- Signature -->
                    <div class="mt-10">
                        <div class="w-60 border-b border-neutral-400 pt-10" />
                        <p class="mt-1 font-semibold">{{ form.provider.person_name }}</p>
                        <p v-if="form.provider.company" class="text-xs text-neutral-500">{{ form.provider.company }}</p>
                    </div>
                </article>
            </div>

            <!-- Panneau latéral -->
            <aside class="w-full shrink-0 space-y-4 lg:sticky lg:top-16 lg:max-h-[calc(100vh-5rem)] lg:w-96 lg:overflow-y-auto">
                <!-- Factures visées -->
                <div class="rounded-xl border bg-card p-4">
                    <h2 class="mb-1 flex items-center gap-2 font-semibold"><Receipt class="h-4 w-4" /> {{ $t('Factures visées') }}</h2>
                    <p class="mb-3 text-xs text-muted-foreground">
                        {{
                            readonly
                                ? $t('Montants figés à la finalisation.')
                                : $t('Factures envoyées et non payées du client, paiements partiels déduits.')
                        }}
                    </p>
                    <p v-if="!availableBills.length" class="rounded-md bg-muted p-3 text-xs text-muted-foreground">
                        {{ form.customer_id ? $t('Aucune facture impayée pour ce client.') : $t('Choisissez un client dans la lettre.') }}
                    </p>
                    <ul v-else class="space-y-1">
                        <li v-for="b in availableBills" :key="b.id">
                            <label
                                class="flex cursor-pointer items-center gap-2 rounded-md px-2 py-1.5 text-sm hover:bg-accent"
                                :class="{ 'cursor-default': readonly }"
                            >
                                <input
                                    v-if="!readonly"
                                    type="checkbox"
                                    class="h-4 w-4 rounded border-gray-300"
                                    :checked="form.bill_ids.includes(b.id)"
                                    @change="toggleBill(b.id)"
                                />
                                <span class="font-mono text-xs">{{ b.number }}</span>
                                <span class="text-xs text-muted-foreground">{{ formatDate(b.date) }}</span>
                                <span class="ml-auto font-medium">{{ formatMoney(b.balance) }}</span>
                            </label>
                        </li>
                    </ul>
                    <div class="mt-3 flex items-center justify-between border-t pt-3 text-sm font-semibold">
                        <span>{{ $t('Total dû') }}</span>
                        <span>{{ formatMoney(amountDue) }}</span>
                    </div>

                    <div class="mt-4 grid gap-1.5 border-t pt-4">
                        <Label for="delay_days" class="flex items-center gap-2"
                            ><CalendarClock class="h-4 w-4" /> {{ $t('Délai accordé (jours)') }}</Label
                        >
                        <Input
                            id="delay_days"
                            v-model.number="form.meta.delay_days"
                            type="number"
                            min="1"
                            max="90"
                            class="h-9 w-28"
                            :readonly="readonly"
                        />
                        <p class="text-xs text-muted-foreground">{{ $t('Date limite : :date', { date: variables.date_limite }) }}</p>
                        <InputError :message="form.errors['meta.delay_days']" />
                    </div>
                    <p v-if="!usedSources.has('generic:bills_table') && !readonly" class="mt-3 flex gap-1 text-xs text-sky-700 dark:text-sky-400">
                        <Table2 class="mt-px h-3.5 w-3.5 shrink-0" />
                        {{ $t('Glissez le « Tableau des factures impayées » dans la lettre pour les lister.') }}
                    </p>
                    <!-- Contrat cité dans la lettre (variables contrat et date_contrat) -->
                    <div class="mt-4 grid gap-1.5 border-t pt-4">
                        <Label for="related_contract" class="flex items-center gap-2"
                            ><FileSignature class="h-4 w-4" /> {{ $t('Contrat de référence') }}</Label
                        >
                        <select
                            v-if="!readonly"
                            id="related_contract"
                            v-model="form.related_contract_id"
                            class="h-9 rounded-md border border-input bg-background px-2 text-sm"
                            :disabled="!availableContracts.length"
                        >
                            <option :value="null">
                                {{ availableContracts.length ? $t('— Aucun —') : $t('Aucun contrat finalisé pour ce client') }}
                            </option>
                            <option v-for="c in availableContracts" :key="c.id" :value="c.id">
                                {{ c.reference }} — {{ c.title }}{{ c.signed ? ` (${$t('signé')})` : '' }}
                            </option>
                        </select>
                        <p v-else class="text-sm">{{ relatedContract ? `${relatedContract.reference} — ${relatedContract.title}` : '—' }}</p>
                        <p
                            v-if="relatedContract && !usedSources.has('generic:contract_reference') && !readonly"
                            class="flex gap-1 text-xs text-sky-700 dark:text-sky-400"
                        >
                            <Table2 class="mt-px h-3.5 w-3.5 shrink-0" />
                            {{ $t('Ajoutez le paragraphe « Contrat de référence » pour le citer dans la lettre.') }}
                        </p>
                    </div>
                    <Link :href="route('bills')" class="mt-3 inline-block text-xs text-primary hover:underline">{{ $t('Voir la facturation') }}</Link>
                </div>

                <ClauseLibrary
                    v-if="!readonly"
                    ref="libraryPanel"
                    :library="library"
                    :used-sources="usedSources"
                    :route-prefix="routePrefix"
                    :title="$t('Bibliothèque de paragraphes')"
                    :watch-title="$t('Bonnes pratiques')"
                    @append="append"
                    @insert-essentials="insertEssentials"
                />
                <template v-else>
                    <DocumentSends :sends="sends" />
                    <div class="rounded-xl border bg-card p-4 text-sm">
                        <p class="font-medium">{{ $t('Document finalisé') }}</p>
                        <p class="mt-2 text-muted-foreground">
                            {{ $t("Ce document n'est plus modifiable. Dupliquez-le pour en préparer une nouvelle version.") }}
                        </p>
                    </div>
                </template>
            </aside>
        </div>
    </AppLayout>
</template>
