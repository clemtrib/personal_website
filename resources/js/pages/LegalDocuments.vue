<script setup lang="ts">
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { Calculator, CirclePlus, Copy, FileDown, FilePlus2, FileSignature, Gavel, LoaderCircle, Pencil, ShieldCheck, Trash2 } from 'lucide-vue-next';
import { computed, ref } from 'vue';

import DeleteModale from '@/components/DeleteModale.vue';
import InputError from '@/components/InputError.vue';
import Toast from '@/components/Toast.vue';
import DocumentStatusBadge from '@/components/legal/DocumentStatusBadge.vue';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { NativeSelect } from '@/components/ui/native-select';
import { formatDate, formatMoney } from '@/composables/useFormat';
import { trans as t } from '@/composables/useTrans';
import AppLayout from '@/layouts/AppLayout.vue';
import { LEGAL_ROUTES, type DocumentStatus, type LegalType } from '@/lib/legalDocuments';
import { type BreadcrumbItem } from '@/types';

/** Liste des documents juridiques d'un type : contrats de service ou mises en demeure */
interface DocumentRow {
    id: number;
    reference: string;
    title: string;
    status: DocumentStatus;
    awaiting_signature?: boolean;
    customer_name: string | null;
    amount_due: number | null;
    related_contract: { id: number; reference: string; title: string } | null;
    updated_at: string;
}
interface CustomerOption {
    id: number;
    name: string;
    company: string | null;
    unpaid_count?: number;
    unpaid_total?: number;
}

const props = defineProps<{
    type: LegalType;
    documents: DocumentRow[];
    customers: CustomerOption[];
    /** Avenant : contrats finalisés ou signés pouvant être modifiés */
    contracts: { id: number; reference: string; title: string; customer_name: string | null }[];
    default_title: string;
}>();

const isLetter = computed(() => props.type === 'demand_letter');
const isAmendment = computed(() => props.type === 'amendment');
const isQuote = computed(() => props.type === 'quote');
const prefix = computed(() => LEGAL_ROUTES[props.type]);

const labels = computed(() =>
    props.type === 'quote'
        ? {
              title: t('Soumissions'),
              intro: t('Soumission chiffrée, acceptée par signature électronique du client, puis convertie en facture en un clic.'),
              create: t('Nouvelle soumission'),
              empty: t("Aucune soumission pour l'instant."),
              first: t('Préparer une soumission'),
              dialog: t('Vos coordonnées et celles du client sont préremplies ; ajoutez ensuite les lignes chiffrées.'),
              essentials: t('Partir des conditions recommandées'),
              essentialsHint: t('Sinon, seules les lignes chiffrées figurent dans la soumission.'),
          }
        : props.type === 'nda'
          ? {
                title: t('Ententes de confidentialité'),
                intro: t('Entente de confidentialité (NDA) préremplie avec vos coordonnées et celles du client, à signer électroniquement.'),
                create: t('Nouvelle entente de confidentialité'),
                empty: t("Aucune entente de confidentialité pour l'instant."),
                first: t('Créer une entente de confidentialité'),
                dialog: t('Vos coordonnées et celles du client sont préremplies ; vous pourrez les ajuster dans le document.'),
                essentials: t('Partir des clauses indispensables'),
                essentialsHint: t('Sinon, le document est vierge : glissez-y les clauses de votre choix.'),
            }
          : isAmendment.value
            ? {
                  title: t('Avenants'),
                  intro: t("Modifiez un contrat finalisé ou signé sans le réécrire : l'avenant reprend ses parties et le cite."),
                  create: t('Nouvel avenant'),
                  empty: t("Aucun avenant pour l'instant."),
                  first: t('Créer un avenant'),
                  dialog: t('Choisissez le contrat à modifier : ses parties sont reprises dans l’avenant.'),
                  essentials: t('Partir des clauses indispensables'),
                  essentialsHint: t('Sinon, le document est vierge : glissez-y les clauses de votre choix.'),
              }
            : isLetter.value
              ? {
                    title: t('Mises en demeure'),
                    intro: t(
                        'Lettre préremplie avec vos coordonnées, celles du client et la liste de ses factures impayées ; complétez-la avec les paragraphes de la bibliothèque.',
                    ),
                    create: t('Nouvelle mise en demeure'),
                    empty: t("Aucune mise en demeure pour l'instant."),
                    first: t('Préparer une mise en demeure'),
                    dialog: t('Les factures envoyées et non payées du client sont reprises automatiquement ; vous pourrez en retirer.'),
                    essentials: t('Partir des paragraphes recommandés'),
                    essentialsHint: t('Sinon, la lettre est vierge : glissez-y les paragraphes de votre choix.'),
                }
              : {
                    title: t('Contrats'),
                    intro: t('Un document prérempli avec vos coordonnées et celles du client ; glissez-y les clauses de la bibliothèque.'),
                    create: t('Nouveau contrat'),
                    empty: t("Aucun contrat pour l'instant."),
                    first: t('Créer mon premier contrat'),
                    dialog: t(
                        'Vos coordonnées (Paramètres › Facturation) et celles du client sont préremplies ; vous pourrez les ajuster dans le document.',
                    ),
                    essentials: t('Partir des clauses indispensables'),
                    essentialsHint: t('Sinon, le document est vierge : glissez-y les clauses de votre choix.'),
                },
);

// Avenants et mises en demeure : filtre par contrat cité
const citesContract = computed(() => isAmendment.value || isLetter.value);
const contractFilter = ref<number | 'none' | ''>('');
const citedContracts = computed(() => {
    const seen = new Map<number, { id: number; reference: string; title: string }>();
    props.documents.forEach((d) => d.related_contract && seen.set(d.related_contract.id, d.related_contract));
    return [...seen.values()].sort((a, b) => a.reference.localeCompare(b.reference));
});
const visibleDocuments = computed(() => {
    if (!citesContract.value || contractFilter.value === '') return props.documents;
    if (contractFilter.value === 'none') return props.documents.filter((d) => !d.related_contract);
    return props.documents.filter((d) => d.related_contract?.id === contractFilter.value);
});

const breadcrumbs: BreadcrumbItem[] = [{ title: 'CRM' }, { title: labels.value.title, href: `/dashboard/${prefix.value}/list` }];
const page = usePage();

// --- Nouveau document ---
const showCreate = ref(false);
// Lettre : on présélectionne le premier client qui a des factures impayées
const firstWithUnpaid = props.customers.find((c) => (c.unpaid_count ?? 0) > 0)?.id ?? null;
const form = useForm({
    title: props.default_title,
    customer_id: (isLetter.value ? firstWithUnpaid : null) as number | null,
    essentials: isLetter.value || isAmendment.value || isQuote.value,
    related_contract_id: (props.contracts[0]?.id ?? null) as number | null,
});
const selectedCustomer = computed(() => props.customers.find((c) => c.id === form.customer_id));

function create() {
    form.transform(({ related_contract_id, customer_id, ...data }) =>
        isAmendment.value ? { ...data, related_contract_id } : { ...data, customer_id },
    ).post(route(`${prefix.value}.store`), { onSuccess: () => (showCreate.value = false) });
}

const deleteId = ref<number | null>(null);
</script>

<template>
    <Toast :flash="page.props.flash" />
    <Head :title="labels.title" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-col gap-4 p-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 class="text-xl font-bold">{{ labels.title }}</h1>
                    <p class="text-sm text-muted-foreground">{{ labels.intro }}</p>
                </div>
                <Button @click="showCreate = true"><CirclePlus class="h-4 w-4" /> {{ labels.create }}</Button>
            </div>

            <div
                v-if="!documents.length"
                class="flex flex-col items-center gap-3 rounded-xl border border-dashed p-10 text-center text-muted-foreground"
            >
                <Gavel v-if="isLetter" class="h-10 w-10" />
                <ShieldCheck v-else-if="type === 'nda'" class="h-10 w-10" />
                <FilePlus2 v-else-if="isAmendment" class="h-10 w-10" />
                <Calculator v-else-if="isQuote" class="h-10 w-10" />
                <FileSignature v-else class="h-10 w-10" />
                <p>{{ labels.empty }}</p>
                <Button variant="outline" @click="showCreate = true">{{ labels.first }}</Button>
            </div>

            <div v-if="documents.length && citesContract" class="flex flex-wrap items-center gap-2">
                <Label for="contract-filter" class="text-sm text-muted-foreground">{{ $t('Contrat') }}</Label>
                <NativeSelect id="contract-filter" v-model="contractFilter" class="w-auto min-w-64">
                    <option value="">{{ $t('Tous les contrats') }}</option>
                    <option v-for="c in citedContracts" :key="c.id" :value="c.id">{{ c.reference }} — {{ c.title }}</option>
                    <option value="none">{{ $t('Sans contrat cité') }}</option>
                </NativeSelect>
                <span class="text-sm text-muted-foreground">{{ $tc(':count document|:count documents', visibleDocuments.length) }}</span>
            </div>

            <div v-if="documents.length && !visibleDocuments.length" class="rounded-xl border border-dashed p-10 text-center text-muted-foreground">
                {{ $t('Aucun document pour ce contrat.') }}
            </div>

            <div v-else-if="documents.length" class="overflow-x-auto rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
                <table class="w-full text-sm">
                    <thead class="bg-muted/50 text-left text-xs uppercase text-muted-foreground">
                        <tr>
                            <th class="px-4 py-3">{{ $t('Référence') }}</th>
                            <th class="px-4 py-3">{{ isLetter ? $t('Objet') : $t('Titre') }}</th>
                            <th class="px-4 py-3">{{ $t('Client') }}</th>
                            <th v-if="citesContract" class="px-4 py-3">{{ $t('Contrat') }}</th>
                            <th v-if="isLetter || isQuote" class="px-4 py-3 text-right">{{ isLetter ? $t('Montant réclamé') : $t('Montant') }}</th>
                            <th class="px-4 py-3">{{ $t('Statut') }}</th>
                            <th class="px-4 py-3">{{ $t('Modifié le') }}</th>
                            <th class="px-4 py-3 text-right">{{ $t('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="d in visibleDocuments" :key="d.id" class="border-t">
                            <td class="px-4 py-3 font-mono text-xs">{{ d.reference }}</td>
                            <td class="px-4 py-3">
                                <Link :href="route(`${prefix}.edit`, d.id)" class="font-medium hover:underline">{{ d.title }}</Link>
                            </td>
                            <td class="px-4 py-3">{{ d.customer_name || '—' }}</td>
                            <td v-if="citesContract" class="px-4 py-3">
                                <Link
                                    v-if="d.related_contract"
                                    :href="route('contracts.edit', d.related_contract.id)"
                                    class="font-mono text-xs hover:underline"
                                    :title="d.related_contract.title"
                                    >{{ d.related_contract.reference }}</Link
                                >
                                <span v-else class="text-muted-foreground">—</span>
                            </td>
                            <td v-if="isLetter || isQuote" class="px-4 py-3 text-right font-medium">{{ formatMoney(d.amount_due) }}</td>
                            <td class="px-4 py-3">
                                <DocumentStatusBadge :status="d.status" :awaiting-signature="d.awaiting_signature" />
                            </td>
                            <td class="px-4 py-3 text-muted-foreground">{{ formatDate(d.updated_at) }}</td>
                            <td class="px-4 py-3">
                                <div class="flex justify-end gap-1">
                                    <Link
                                        :href="route(`${prefix}.edit`, d.id)"
                                        class="rounded p-2 hover:bg-accent"
                                        :title="d.status === 'draft' ? $t('Modifier') : $t('Consulter')"
                                    >
                                        <Pencil class="h-4 w-4" />
                                    </Link>
                                    <a :href="route(`${prefix}.pdf`, d.id)" class="rounded p-2 hover:bg-accent" :title="$t('Télécharger le PDF')">
                                        <FileDown class="h-4 w-4" />
                                    </a>
                                    <button
                                        type="button"
                                        class="rounded p-2 hover:bg-accent"
                                        :title="$t('Dupliquer')"
                                        @click="router.post(route(`${prefix}.duplicate`, d.id))"
                                    >
                                        <Copy class="h-4 w-4" />
                                    </button>
                                    <button
                                        v-if="d.status === 'draft'"
                                        type="button"
                                        class="rounded p-2 text-red-600 hover:bg-red-50 dark:hover:bg-red-950"
                                        :title="$t('Supprimer')"
                                        @click="deleteId = d.id"
                                    >
                                        <Trash2 class="h-4 w-4" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <Dialog v-model:open="showCreate">
            <DialogContent>
                <form class="grid gap-4" @submit.prevent="create">
                    <DialogHeader>
                        <DialogTitle>{{ labels.create }}</DialogTitle>
                        <DialogDescription>{{ labels.dialog }}</DialogDescription>
                    </DialogHeader>

                    <div class="grid gap-2">
                        <Label for="document_title">{{ isLetter ? $t('Objet') : $t('Titre') }}</Label>
                        <Input id="document_title" v-model="form.title" required maxlength="255" />
                        <InputError :message="form.errors.title" />
                    </div>

                    <div v-if="isAmendment" class="grid gap-2">
                        <Label for="document_contract">{{ $t('Contrat modifié') }}</Label>
                        <select
                            id="document_contract"
                            v-model="form.related_contract_id"
                            required
                            class="h-10 rounded-md border border-input bg-background px-3 text-sm shadow-sm"
                        >
                            <option v-for="c in contracts" :key="c.id" :value="c.id">
                                {{ c.reference }} — {{ c.title }}{{ c.customer_name ? ` (${c.customer_name})` : '' }}
                            </option>
                        </select>
                        <p v-if="!contracts.length" class="text-xs text-amber-700 dark:text-amber-400">
                            {{ $t('Finalisez d’abord un contrat : seul un contrat finalisé ou signé peut être modifié par avenant.') }}
                        </p>
                        <InputError :message="form.errors.related_contract_id" />
                    </div>

                    <div v-else class="grid gap-2">
                        <Label for="document_customer">{{ $t('Client') }}</Label>
                        <select
                            id="document_customer"
                            v-model="form.customer_id"
                            :required="isLetter"
                            class="h-10 rounded-md border border-input bg-background px-3 text-sm shadow-sm"
                        >
                            <option :value="null">{{ isLetter ? $t('— Choisir un client —') : $t('— Aucun (à compléter) —') }}</option>
                            <option v-for="c in customers" :key="c.id" :value="c.id">
                                {{ c.company ? `${c.name} (${c.company})` : c.name
                                }}{{ isLetter && c.unpaid_count ? ` — ${formatMoney(c.unpaid_total)}` : '' }}
                            </option>
                        </select>
                        <p
                            v-if="isLetter && selectedCustomer"
                            class="text-xs"
                            :class="selectedCustomer.unpaid_count ? 'text-muted-foreground' : 'text-amber-700 dark:text-amber-400'"
                        >
                            {{
                                selectedCustomer.unpaid_count
                                    ? $t(':count facture(s) impayée(s), solde de :total', {
                                          count: selectedCustomer.unpaid_count,
                                          total: formatMoney(selectedCustomer.unpaid_total),
                                      })
                                    : $t("Ce client n'a aucune facture envoyée et impayée.")
                            }}
                        </p>
                        <InputError :message="form.errors.customer_id" />
                    </div>

                    <label class="flex items-start gap-3 text-sm">
                        <input v-model="form.essentials" type="checkbox" class="mt-0.5 h-4 w-4 rounded border-gray-300" />
                        <span>
                            {{ labels.essentials }}
                            <span class="block text-xs text-muted-foreground">{{ labels.essentialsHint }}</span>
                        </span>
                    </label>

                    <DialogFooter>
                        <Button type="button" variant="outline" @click="showCreate = false">{{ $t('Annuler') }}</Button>
                        <Button type="submit" :disabled="form.processing || (isAmendment && !contracts.length)">
                            <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin" />
                            {{ $t('Créer') }}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <DeleteModale :show="deleteId !== null" :object-id="deleteId ?? undefined" :action-form="`${prefix}.destroy`" @close="deleteId = null" />
    </AppLayout>
</template>
