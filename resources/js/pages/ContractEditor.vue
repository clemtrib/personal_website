<script setup lang="ts">
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { Check, Pencil, RefreshCw } from 'lucide-vue-next';
import { computed, ref } from 'vue';

import InputError from '@/components/InputError.vue';
import Toast from '@/components/Toast.vue';
import ClauseLibrary from '@/components/legal/ClauseLibrary.vue';
import DocumentClauses from '@/components/legal/DocumentClauses.vue';
import DocumentSends from '@/components/legal/DocumentSends.vue';
import DocumentToolbar from '@/components/legal/DocumentToolbar.vue';
import LinkedBillsPanel from '@/components/legal/LinkedBillsPanel.vue';
import QuoteLines from '@/components/legal/QuoteLines.vue';
import QuotePanel from '@/components/legal/QuotePanel.vue';
import SigningPanel from '@/components/legal/SigningPanel.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { formatDate, formatMoney } from '@/composables/useFormat';
import { useLegalDocumentForm } from '@/composables/useLegalDocumentForm';
import { trans as t } from '@/composables/useTrans';
import AppLayout from '@/layouts/AppLayout.vue';
import {
    emptyParty,
    LEGAL_ROUTES,
    partyLines,
    quoteTotals,
    type Clause,
    type ClauseLibraryData,
    type DocumentSendRow,
    type DocumentStatus,
    type LegalType,
    type Party,
    type QuoteLine,
    type SigningState,
} from '@/lib/legalDocuments';
import { type BreadcrumbItem } from '@/types';

const props = defineProps<{
    contract: {
        id: number;
        reference: string;
        title: string;
        type: LegalType;
        status: DocumentStatus;
        /** Valeurs des variables {{…}} (avenant : contrat modifié) */
        variables: Record<string, string> | null;
        related_contract: { id: number; reference: string; title: string } | null;
        meta: { lines: QuoteLine[]; valid_days: number } | null;
        effective_date: string | null;
        customer_id: number | null;
        provider: Party;
        customer: Party;
        clauses: Clause[];
    };
    library: ClauseLibraryData;
    routePrefix: string;
    customers: { id: number; label: string; snapshot: Party }[];
    providerDefaults: Party;
    sendDefaults: { to: string; cc: string[] };
    signing: SigningState;
    sends: DocumentSendRow[];
    customerBills: { id: number; number: string; date: string; total: number; is_send: boolean; is_paid: boolean }[];
    linkedBillIds: number[];
    /** Soumission : factures générées */
    quoteBills: { id: number; number: string; date: string; total: number; is_send: boolean }[];
}>();

const page = usePage();
const listTitles: Record<LegalType, string> = {
    contract: t('Contrats'),
    nda: t('Ententes de confidentialité'),
    amendment: t('Avenants'),
    demand_letter: t('Mises en demeure'),
    quote: t('Soumissions'),
};
const breadcrumbs: BreadcrumbItem[] = [
    { title: 'CRM' },
    { title: listTitles[props.contract.type], href: route(LEGAL_ROUTES[props.contract.type]) },
    { title: props.contract.reference, href: '#' },
];

const readonly = computed(() => props.contract.status !== 'draft');

// Signatures apposées (affichées dans le bloc de signature du document)
const signedBy = (role: 'provider' | 'customer') => props.signing.signatures.find((s) => s.role === role && s.status === 'signed') ?? null;
const awaitingSignature = computed(() => props.signing.signatures.some((s) => s.status === 'pending'));

const form = useForm({
    title: props.contract.title,
    effective_date: props.contract.effective_date ?? '',
    customer_id: props.contract.customer_id,
    provider: { ...props.contract.provider },
    customer: { ...props.contract.customer },
    clauses: props.contract.clauses.map((c) => ({ ...c })) as Clause[],
    // Soumission : lignes chiffrées et validité (ignoré pour les autres types)
    meta: props.contract.meta ? { valid_days: props.contract.meta.valid_days, lines: props.contract.meta.lines.map((l) => ({ ...l })) } : null,
});

// --- Soumission ---
const isQuote = computed(() => props.contract.type === 'quote');
const taxed = computed(() => !!form.provider.tps && !!form.provider.tvq);
const validUntil = computed(() => {
    if (!form.meta || !form.effective_date) return '—';
    const d = new Date(`${form.effective_date}T12:00:00`);
    d.setDate(d.getDate() + (Number(form.meta.valid_days) || 0));
    return formatDate(d, { dateStyle: 'long' });
});
/** Variables {{…}} : valeurs serveur, recalculées en direct pour la soumission */
const variables = computed(() =>
    isQuote.value && form.meta
        ? {
              ...(props.contract.variables ?? {}),
              total: formatMoney(quoteTotals(form.meta.lines, taxed.value).total),
              date_validite: validUntil.value,
          }
        : (props.contract.variables ?? undefined),
);

const documentClauses = ref<InstanceType<typeof DocumentClauses> | null>(null);
const libraryPanel = ref<InstanceType<typeof ClauseLibrary> | null>(null);

const { save, append, insertEssentials, usedSources, blanks } = useLegalDocumentForm(form, {
    contractId: props.contract.id,
    routePrefix: props.routePrefix,
    readonly,
    library: () => props.library,
    beforeSave: () => documentClauses.value?.stopEditing(),
    flash: (uid) => documentClauses.value?.flash(uid),
});

// --- Parties ---
type PartyKey = 'provider' | 'customer';
const editingParty = ref<PartyKey | null>(null);
const partyFields: { key: keyof Party; label: string; provider?: boolean }[] = [
    { key: 'company', label: t('Raison sociale') },
    { key: 'person_name', label: t('Nom du représentant') },
    { key: 'neq', label: t('NEQ') },
    { key: 'address_line_1', label: t('Adresse (ligne 1)') },
    { key: 'address_line_2', label: t('Adresse (ligne 2)') },
    { key: 'city', label: t('Ville') },
    { key: 'province', label: t('Province') },
    { key: 'zip_code', label: t('Code postal') },
    { key: 'email', label: t('Courriel') },
    { key: 'phone', label: t('Téléphone'), provider: true },
];
const lineLabels = { representedBy: (name: string) => t('représentée par :name', { name }), neq: (neq: string) => t('NEQ : :neq', { neq }) };

function selectCustomer(id: number | null) {
    form.customer_id = id;
    const found = props.customers.find((c) => c.id === id);
    form.customer = found ? { ...found.snapshot } : emptyParty();
}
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
            :awaiting-signature="awaitingSignature"
            @save="save"
        />

        <div class="flex flex-col gap-6 p-4 lg:flex-row lg:items-start">
            <!-- Document -->
            <div class="min-w-0 flex-1">
                <article
                    class="mx-auto max-w-[52rem] rounded-lg border bg-white px-6 py-10 text-neutral-800 shadow-sm dark:bg-neutral-950 dark:text-neutral-200 sm:px-12"
                >
                    <input
                        v-model="form.title"
                        :readonly="readonly"
                        class="w-full bg-transparent text-center text-2xl font-bold uppercase tracking-wide outline-none placeholder:text-neutral-400 focus:ring-0"
                        :placeholder="$t('Titre du document')"
                        :aria-label="$t('Titre du document')"
                    />
                    <p v-if="contract.related_contract" class="mt-1 text-center text-sm text-neutral-500">
                        {{ $t('Avenant au contrat') }}
                        <Link :href="route('contracts.edit', contract.related_contract.id)" class="font-medium underline">{{
                            contract.related_contract.reference
                        }}</Link>
                        — {{ contract.related_contract.title }}
                    </p>
                    <InputError class="text-center" :message="form.errors.title" />
                    <div class="mt-1 flex items-center justify-center gap-2 text-sm text-neutral-500">
                        <span>{{ contract.reference }} ·</span>
                        <label for="effective_date">{{ isQuote ? $t('Date') : $t('En vigueur le') }}</label>
                        <input
                            id="effective_date"
                            v-model="form.effective_date"
                            type="date"
                            :readonly="readonly"
                            class="rounded border-none bg-transparent p-0 text-sm"
                        />
                    </div>

                    <!-- Parties -->
                    <div class="mt-8 grid gap-4 sm:grid-cols-2">
                        <section
                            v-for="key in ['provider', 'customer'] as PartyKey[]"
                            :key="key"
                            class="min-w-0 rounded-md border p-4 [overflow-wrap:anywhere]"
                        >
                            <div class="mb-2 flex items-center justify-between">
                                <span class="text-xs font-semibold uppercase tracking-wide text-neutral-500">{{
                                    key === 'provider' ? $t('Entre') : $t('Et')
                                }}</span>
                                <div v-if="!readonly" class="flex gap-1">
                                    <button
                                        v-if="key === 'provider'"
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
                                        @click="editingParty = editingParty === key ? null : key"
                                    >
                                        <Check v-if="editingParty === key" class="h-3.5 w-3.5" />
                                        <Pencil v-else class="h-3.5 w-3.5" />
                                    </button>
                                </div>
                            </div>

                            <select
                                v-if="key === 'customer' && !readonly"
                                class="mb-2 h-8 w-full rounded border border-input bg-background px-2 text-xs"
                                :value="form.customer_id ?? ''"
                                :aria-label="$t('Client')"
                                @change="
                                    selectCustomer(
                                        ($event.target as HTMLSelectElement).value ? Number(($event.target as HTMLSelectElement).value) : null,
                                    )
                                "
                            >
                                <option value="">{{ $t('— Choisir un client —') }}</option>
                                <option v-for="c in customers" :key="c.id" :value="c.id">{{ c.label }}</option>
                            </select>

                            <div v-if="editingParty === key" class="grid gap-2">
                                <template v-for="field in partyFields" :key="field.key">
                                    <div v-if="!field.provider || key === 'provider'" class="grid gap-0.5">
                                        <Label class="text-xs" :for="`${key}_${field.key}`">{{ field.label }}</Label>
                                        <Input :id="`${key}_${field.key}`" v-model="form[key][field.key]" class="h-8 text-sm" />
                                    </div>
                                </template>
                            </div>
                            <div v-else class="text-sm leading-relaxed">
                                <p class="font-semibold">
                                    {{
                                        form[key].company ||
                                        form[key].person_name ||
                                        (key === 'provider' ? $t('[Vos coordonnées]') : $t('[Client à compléter]'))
                                    }}
                                </p>
                                <p v-for="(line, i) in partyLines(form[key], lineLabels)" :key="i" class="text-neutral-600 dark:text-neutral-400">
                                    {{ line }}
                                </p>
                                <p
                                    v-if="key === 'provider' && !form.provider.neq && !readonly"
                                    class="mt-1 text-xs text-amber-700 dark:text-amber-400"
                                >
                                    {{ $t('NEQ absent : ajoutez-le dans Paramètres › Facturation.') }}
                                </p>
                            </div>
                            <p class="mt-2 text-xs italic text-neutral-500">
                                {{ key === 'provider' ? $t('ci-après « le Prestataire »') : $t('ci-après « le Client »') }}
                            </p>
                        </section>
                    </div>

                    <!-- Soumission : tableau des prix -->
                    <QuoteLines
                        v-if="isQuote && form.meta"
                        v-model:lines="form.meta.lines"
                        v-model:valid-days="form.meta.valid_days"
                        :readonly="readonly"
                        :taxed="taxed"
                        :valid-until="validUntil"
                        :errors="form.errors"
                    />

                    <!-- Clauses -->
                    <DocumentClauses
                        ref="documentClauses"
                        v-model="form.clauses"
                        :readonly="readonly"
                        :variables="variables"
                        class="mt-8"
                        @save-to-library="(c) => libraryPanel?.newCustomClause(c)"
                    />
                    <InputError :message="form.errors.clauses" />

                    <!-- Signatures -->
                    <div class="mt-12 grid gap-8 text-sm sm:grid-cols-2">
                        <div v-for="role in ['provider', 'customer'] as const" :key="role">
                            <p class="font-semibold">{{ role === 'provider' ? $t('Le Prestataire') : $t('Le Client') }}</p>
                            <template v-if="signedBy(role)">
                                <p class="mt-4 font-serif text-xl italic">{{ signedBy(role)!.signed_name }}</p>
                                <div class="border-b border-neutral-400" />
                                <p class="mt-1 text-xs text-emerald-700 dark:text-emerald-400">
                                    {{ $t('Signé électroniquement le :date', { date: formatDate(signedBy(role)!.signed_at) }) }}
                                </p>
                            </template>
                            <template v-else>
                                <div class="mt-10 border-b border-neutral-400" />
                                <p class="mt-1 text-xs text-neutral-500">{{ $t('Signature, nom et date') }}</p>
                            </template>
                        </div>
                    </div>
                </article>
            </div>

            <aside v-if="!readonly" class="w-full shrink-0 space-y-4 lg:sticky lg:top-16 lg:max-h-[calc(100vh-5rem)] lg:w-96 lg:overflow-y-auto">
                <ClauseLibrary
                    ref="libraryPanel"
                    :library="library"
                    :used-sources="usedSources"
                    :route-prefix="routePrefix"
                    @append="append"
                    @insert-essentials="insertEssentials"
                />
                <LinkedBillsPanel
                    v-if="contract.type === 'contract'"
                    :contract-id="contract.id"
                    :has-customer="!!contract.customer_id"
                    :bills="customerBills"
                    :linked-ids="linkedBillIds"
                />
            </aside>
            <aside v-else class="grid w-full shrink-0 gap-4 lg:sticky lg:top-16 lg:w-80">
                <QuotePanel v-if="isQuote" :contract-id="contract.id" :has-customer="!!contract.customer_id" :bills="quoteBills" />
                <SigningPanel :contract-id="contract.id" :status="contract.status" :signing="signing" />
                <LinkedBillsPanel
                    v-if="contract.type === 'contract'"
                    :contract-id="contract.id"
                    :has-customer="!!contract.customer_id"
                    :bills="customerBills"
                    :linked-ids="linkedBillIds"
                />
                <DocumentSends :sends="sends" />
                <p class="px-1 text-xs text-muted-foreground">
                    {{ $t("Ce document n'est plus modifiable. Dupliquez-le pour en préparer une nouvelle version.") }}
                </p>
            </aside>
        </div>
    </AppLayout>
</template>
