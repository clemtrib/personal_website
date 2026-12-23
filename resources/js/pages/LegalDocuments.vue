<script setup lang="ts">
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { CirclePlus, Copy, FileDown, FileSignature, Gavel, LoaderCircle, Lock, Pencil, Trash2 } from 'lucide-vue-next';
import { computed, ref } from 'vue';

import DeleteModale from '@/components/DeleteModale.vue';
import InputError from '@/components/InputError.vue';
import Toast from '@/components/Toast.vue';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { formatDate, formatMoney } from '@/composables/useFormat';
import { trans as t } from '@/composables/useTrans';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';

/** Liste des documents juridiques d'un type : contrats de service ou mises en demeure */
interface DocumentRow {
    id: number;
    reference: string;
    title: string;
    status: 'draft' | 'finalized';
    customer_name: string | null;
    amount_due: number | null;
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
    type: 'contract' | 'demand_letter';
    documents: DocumentRow[];
    customers: CustomerOption[];
    default_title: string;
}>();

const isLetter = computed(() => props.type === 'demand_letter');
const prefix = computed(() => (isLetter.value ? 'demand-letters' : 'contracts'));

const labels = computed(() =>
    isLetter.value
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

const breadcrumbs: BreadcrumbItem[] = [{ title: 'CRM' }, { title: labels.value.title, href: `/dashboard/${prefix.value}/list` }];
const page = usePage();

// --- Nouveau document ---
const showCreate = ref(false);
// Lettre : on présélectionne le premier client qui a des factures impayées
const firstWithUnpaid = props.customers.find((c) => (c.unpaid_count ?? 0) > 0)?.id ?? null;
const form = useForm({
    title: props.default_title,
    customer_id: (isLetter.value ? firstWithUnpaid : null) as number | null,
    essentials: isLetter.value,
});
const selectedCustomer = computed(() => props.customers.find((c) => c.id === form.customer_id));

function create() {
    form.post(route(`${prefix.value}.store`), { onSuccess: () => (showCreate.value = false) });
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
                <FileSignature v-else class="h-10 w-10" />
                <p>{{ labels.empty }}</p>
                <Button variant="outline" @click="showCreate = true">{{ labels.first }}</Button>
            </div>

            <div v-else class="overflow-x-auto rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
                <table class="w-full text-sm">
                    <thead class="bg-muted/50 text-left text-xs uppercase text-muted-foreground">
                        <tr>
                            <th class="px-4 py-3">{{ $t('Référence') }}</th>
                            <th class="px-4 py-3">{{ isLetter ? $t('Objet') : $t('Titre') }}</th>
                            <th class="px-4 py-3">{{ $t('Client') }}</th>
                            <th v-if="isLetter" class="px-4 py-3 text-right">{{ $t('Montant réclamé') }}</th>
                            <th class="px-4 py-3">{{ $t('Statut') }}</th>
                            <th class="px-4 py-3">{{ $t('Modifié le') }}</th>
                            <th class="px-4 py-3 text-right">{{ $t('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="d in documents" :key="d.id" class="border-t">
                            <td class="px-4 py-3 font-mono text-xs">{{ d.reference }}</td>
                            <td class="px-4 py-3">
                                <Link :href="route(`${prefix}.edit`, d.id)" class="font-medium hover:underline">{{ d.title }}</Link>
                            </td>
                            <td class="px-4 py-3">{{ d.customer_name || '—' }}</td>
                            <td v-if="isLetter" class="px-4 py-3 text-right font-medium">{{ formatMoney(d.amount_due) }}</td>
                            <td class="px-4 py-3">
                                <span
                                    v-if="d.status === 'finalized'"
                                    class="inline-flex items-center gap-1 rounded-full bg-green-100 px-2 py-0.5 text-xs font-medium text-green-800 dark:bg-green-900/40 dark:text-green-300"
                                >
                                    <Lock class="h-3 w-3" /> {{ $t('Finalisé') }}
                                </span>
                                <span
                                    v-else
                                    class="rounded-full bg-amber-100 px-2 py-0.5 text-xs font-medium text-amber-800 dark:bg-amber-900/40 dark:text-amber-300"
                                >
                                    {{ $t('Brouillon') }}
                                </span>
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

                    <div class="grid gap-2">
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
                        <Button type="submit" :disabled="form.processing">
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
