<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { Download, FileMinus, FileSpreadsheet, Landmark, Receipt, Users, Wallet } from 'lucide-vue-next';
import { computed, ref, watch, type Component } from 'vue';

import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { formatDate, formatMoney } from '@/composables/useFormat';
import { trans as t } from '@/composables/useTrans';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';

/** Exports comptables CSV sur une période (factures, paiements, taxes, clients) */
const props = defineProps<{
    from: string;
    to: string;
    years: number[];
    summary: {
        bills: { count: number; amount: number };
        credit_notes: { count: number; amount: number };
        payments: { count: number; amount: number };
        taxes: { tps: number; tvq: number };
        customers: { count: number };
    };
}>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'CRM' }, { title: t('Exports comptables'), href: route('exports') }];

const from = ref(props.from);
const to = ref(props.to);
const valid = computed(() => !!from.value && !!to.value && from.value <= to.value);

// --- Raccourcis de période (dates locales) ---
const iso = (d: Date) => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
const today = new Date();
const quarterStart = (offset: number) => new Date(today.getFullYear(), Math.floor(today.getMonth() / 3) * 3 + offset * 3, 1);

const presets = computed(() =>
    [
        { label: t('Ce mois-ci'), from: new Date(today.getFullYear(), today.getMonth(), 1), to: today },
        {
            label: t('Mois précédent'),
            from: new Date(today.getFullYear(), today.getMonth() - 1, 1),
            to: new Date(today.getFullYear(), today.getMonth(), 0),
        },
        { label: t('Ce trimestre'), from: quarterStart(0), to: today },
        { label: t('Trimestre précédent'), from: quarterStart(-1), to: new Date(quarterStart(0).getTime() - 86400000) },
        ...props.years.map((year) => ({ label: String(year), from: new Date(year, 0, 1), to: new Date(year, 11, 31) })),
    ].map((p) => ({ ...p, from: iso(p.from), to: iso(p.to) })),
);

function applyPreset(preset: { from: string; to: string }) {
    from.value = preset.from;
    to.value = preset.to;
}

// Aperçu recalculé côté serveur quand la période change
let timer: ReturnType<typeof setTimeout> | undefined;
watch([from, to], () => {
    clearTimeout(timer);
    if (!valid.value) return;
    timer = setTimeout(() => {
        router.get(
            route('exports'),
            { from: from.value, to: to.value },
            { only: ['summary'], preserveState: true, preserveScroll: true, replace: true },
        );
    }, 300);
});

interface ExportCard {
    type: string;
    title: string;
    description: string;
    icon: Component;
    stat: string;
    periodic: boolean;
}

const cards = computed<ExportCard[]>(() => [
    {
        type: 'bills',
        title: t('Factures'),
        description: t('Une ligne par facture émise (hors annulées) : montants, taxes, montant reçu, solde et statut.'),
        icon: Receipt,
        stat: t(':count facture(s) · :amount HT', { count: props.summary.bills.count, amount: formatMoney(props.summary.bills.amount) }),
        periodic: true,
    },
    {
        type: 'credit_notes',
        title: t('Notes de crédit et radiations'),
        description: t('Notes de crédit et radiations de créance de la période : type, facture d’origine, montants, taxes et motif.'),
        icon: FileMinus,
        stat: t(':count note(s) · :amount', { count: props.summary.credit_notes.count, amount: formatMoney(props.summary.credit_notes.amount) }),
        periodic: true,
    },
    {
        type: 'payments',
        title: t('Paiements reçus'),
        description: t('Encaissements à leur date de paiement : facture, client, montant, mode (Stripe, Interac…).'),
        icon: Wallet,
        stat: t(':count paiement(s) · :amount', { count: props.summary.payments.count, amount: formatMoney(props.summary.payments.amount) }),
        periodic: true,
    },
    {
        type: 'taxes',
        title: t('Récapitulatif TPS/TVQ'),
        description: t(
            'Taxes nettes par mois : factures (date de facture) moins notes de crédit et radiations (date d’émission), avec le total de la période.',
        ),
        icon: Landmark,
        stat: t('TPS :tps · TVQ :tvq', { tps: formatMoney(props.summary.taxes.tps), tvq: formatMoney(props.summary.taxes.tvq) }),
        periodic: true,
    },
    {
        type: 'customers',
        title: t('Clients'),
        description: t('Liste complète de vos clients avec leurs coordonnées (non filtrée par période).'),
        icon: Users,
        stat: t(':count client(s)', { count: props.summary.customers.count }),
        periodic: false,
    },
]);

const downloadUrl = (card: ExportCard) =>
    route('exports.download', card.periodic ? { type: card.type, from: from.value, to: to.value } : { type: card.type });
</script>

<template>
    <Head :title="$t('Exports comptables')" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="mx-auto w-full max-w-5xl space-y-6 p-4">
            <div>
                <h1 class="flex items-center gap-2 text-xl font-semibold"><FileSpreadsheet class="h-5 w-5" /> {{ $t('Exports comptables') }}</h1>
                <p class="mt-1 text-sm text-muted-foreground">
                    {{ $t('Fichiers CSV à ouvrir dans Excel ou à transmettre à votre comptable.') }}
                </p>
            </div>

            <!-- Période -->
            <section class="space-y-4 rounded-xl border p-5">
                <div class="flex flex-wrap items-end gap-4">
                    <div class="grid gap-1.5">
                        <Label for="from">{{ $t('Du') }}</Label>
                        <Input id="from" v-model="from" type="date" class="w-44" />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="to">{{ $t('Au') }}</Label>
                        <Input id="to" v-model="to" type="date" class="w-44" :min="from" />
                    </div>
                    <p v-if="!valid" class="pb-2 text-sm text-red-600">{{ $t('La date de fin doit suivre la date de début.') }}</p>
                    <p v-else class="pb-2 text-sm text-muted-foreground">{{ formatDate(from) }} → {{ formatDate(to) }}</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <button
                        v-for="preset in presets"
                        :key="preset.label"
                        type="button"
                        class="rounded-full border px-3 py-1 text-xs font-medium transition"
                        :class="
                            preset.from === from && preset.to === to
                                ? 'border-primary bg-primary text-primary-foreground'
                                : 'text-muted-foreground hover:border-foreground hover:text-foreground'
                        "
                        @click="applyPreset(preset)"
                    >
                        {{ preset.label }}
                    </button>
                </div>
            </section>

            <!-- Fichiers -->
            <div class="grid gap-4 md:grid-cols-2">
                <section v-for="card in cards" :key="card.type" class="flex flex-col rounded-xl border p-5">
                    <h2 class="flex items-center gap-2 font-semibold">
                        <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#4ade80]/15">
                            <component :is="card.icon" class="h-4 w-4 text-[#4ade80]" />
                        </span>
                        {{ card.title }}
                    </h2>
                    <p class="mt-2 flex-1 text-sm text-muted-foreground">{{ card.description }}</p>
                    <div class="mt-4 flex items-center justify-between gap-3">
                        <span class="text-sm font-medium">{{ card.stat }}</span>
                        <Button v-if="!card.periodic || valid" as="a" :href="downloadUrl(card)" variant="outline" size="sm">
                            <Download class="h-4 w-4" /> {{ $t('CSV') }}
                        </Button>
                        <Button v-else variant="outline" size="sm" disabled><Download class="h-4 w-4" /> {{ $t('CSV') }}</Button>
                    </div>
                </section>
            </div>
        </div>
    </AppLayout>
</template>
