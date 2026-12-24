<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { Receipt } from 'lucide-vue-next';

import { Button } from '@/components/ui/button';
import { formatDate, formatMoney } from '@/composables/useFormat';

/** Soumission finalisée : conversion en facture et factures déjà générées */
const props = defineProps<{
    contractId: number;
    hasCustomer: boolean;
    bills: { id: number; number: string; date: string; total: number; is_send: boolean }[];
}>();

function convert() {
    router.post(route('quotes.toBill', props.contractId));
}
</script>

<template>
    <section class="rounded-xl border bg-card p-4 text-sm">
        <h2 class="flex items-center gap-2 font-semibold"><Receipt class="h-4 w-4" /> {{ $t('Facturation') }}</h2>
        <p class="mt-1 text-xs text-muted-foreground">
            {{
                $t(
                    'Ouvre le formulaire de facture prérempli avec le client et les lignes de la soumission : vérifiez la période, puis créez la facture.',
                )
            }}
        </p>
        <Button size="sm" class="mt-3 w-full" :disabled="!hasCustomer" @click="convert">
            <Receipt class="h-4 w-4" /> {{ $t('Convertir en facture') }}
        </Button>
        <p v-if="!hasCustomer" class="mt-1 text-xs text-amber-700 dark:text-amber-400">{{ $t('Aucun client associé à la soumission.') }}</p>
        <ul v-if="bills.length" class="mt-3 grid gap-1 border-t pt-3">
            <li v-for="b in bills" :key="b.id" class="flex items-center gap-2 text-xs">
                <a :href="route('bills', { id: b.number.replace(/^#/, '') })" class="font-mono hover:underline">{{ b.number }}</a>
                <span class="text-muted-foreground">{{ formatDate(b.date) }}</span>
                <span v-if="!b.is_send" class="text-muted-foreground">· {{ $t('non envoyée') }}</span>
                <span class="ml-auto font-medium">{{ formatMoney(b.total) }}</span>
            </li>
        </ul>
    </section>
</template>
