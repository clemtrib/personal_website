<script setup lang="ts">
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { Check, Pencil, RefreshCw } from 'lucide-vue-next';
import { computed, ref } from 'vue';

import InputError from '@/components/InputError.vue';
import Toast from '@/components/Toast.vue';
import ClauseLibrary from '@/components/legal/ClauseLibrary.vue';
import DocumentClauses from '@/components/legal/DocumentClauses.vue';
import DocumentToolbar from '@/components/legal/DocumentToolbar.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useLegalDocumentForm } from '@/composables/useLegalDocumentForm';
import { trans as t } from '@/composables/useTrans';
import AppLayout from '@/layouts/AppLayout.vue';
import { emptyParty, partyLines, type Clause, type ClauseLibraryData, type Party } from '@/lib/legalDocuments';
import { type BreadcrumbItem } from '@/types';

const props = defineProps<{
    contract: {
        id: number;
        reference: string;
        title: string;
        status: 'draft' | 'finalized';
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
}>();

const page = usePage();
const breadcrumbs: BreadcrumbItem[] = [
    { title: 'CRM' },
    { title: t('Contrats'), href: '/dashboard/contracts/list' },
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
});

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
        <DocumentToolbar :form="form" :contract="contract" :route-prefix="routePrefix" :blanks="blanks" :readonly="readonly" @save="save" />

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
                        :placeholder="$t('Titre du contrat')"
                        :aria-label="$t('Titre du contrat')"
                    />
                    <InputError class="text-center" :message="form.errors.title" />
                    <div class="mt-1 flex items-center justify-center gap-2 text-sm text-neutral-500">
                        <span>{{ contract.reference }} ·</span>
                        <label for="effective_date">{{ $t('En vigueur le') }}</label>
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
                        <section v-for="key in ['provider', 'customer'] as PartyKey[]" :key="key" class="rounded-md border p-4">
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

                    <!-- Clauses -->
                    <DocumentClauses
                        ref="documentClauses"
                        v-model="form.clauses"
                        :readonly="readonly"
                        class="mt-8"
                        @save-to-library="(c) => libraryPanel?.newCustomClause(c)"
                    />
                    <InputError :message="form.errors.clauses" />

                    <!-- Signatures -->
                    <div class="mt-12 grid gap-8 text-sm sm:grid-cols-2">
                        <div v-for="label in [$t('Le Prestataire'), $t('Le Client')]" :key="label">
                            <p class="font-semibold">{{ label }}</p>
                            <div class="mt-10 border-b border-neutral-400" />
                            <p class="mt-1 text-xs text-neutral-500">{{ $t('Signature, nom et date') }}</p>
                        </div>
                    </div>
                </article>
            </div>

            <aside v-if="!readonly" class="w-full shrink-0 lg:sticky lg:top-16 lg:max-h-[calc(100vh-5rem)] lg:w-96 lg:overflow-y-auto">
                <ClauseLibrary
                    ref="libraryPanel"
                    :library="library"
                    :used-sources="usedSources"
                    :route-prefix="routePrefix"
                    @append="append"
                    @insert-essentials="insertEssentials"
                />
            </aside>
            <aside v-else class="w-full shrink-0 rounded-xl border bg-card p-4 text-sm lg:w-80">
                <p class="font-medium">{{ $t('Document finalisé') }}</p>
                <p class="mt-2 text-muted-foreground">
                    {{ $t("Ce document n'est plus modifiable. Dupliquez-le pour en préparer une nouvelle version.") }}
                </p>
            </aside>
        </div>
    </AppLayout>
</template>
