<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { LoaderCircle, Receipt } from 'lucide-vue-next';
import { computed } from 'vue';

import { Button } from '@/components/ui/button';
import { formatDate, formatMoney } from '@/composables/useFormat';

/** Factures du client rattachées au contrat (le contrat et les factures ne sont pas modifiés) */
const props = defineProps<{
    contractId: number;
    hasCustomer: boolean;
    bills: { id: number; number: string; date: string; total: number; is_send: boolean; is_paid: boolean }[];
    linkedIds: number[];
}>();

const form = useForm({ bill_ids: [...props.linkedIds] });
const dirty = computed(() => [...form.bill_ids].sort().join() !== [...props.linkedIds].sort().join());

function toggle(id: number) {
    form.bill_ids = form.bill_ids.includes(id) ? form.bill_ids.filter((b) => b !== id) : [...form.bill_ids, id];
}
function save() {
    form.post(route('contracts.bills', props.contractId), { preserveScroll: true });
}
</script>

<template>
    <section class="rounded-xl border bg-card p-4 text-sm">
        <h2 class="flex items-center gap-2 font-semibold"><Receipt class="h-4 w-4" /> {{ $t('Factures rattachées') }}</h2>
        <p v-if="!hasCustomer" class="mt-2 text-xs text-muted-foreground">
            {{ $t('Choisissez un client et enregistrez pour rattacher ses factures.') }}
        </p>
        <p v-else-if="!bills.length" class="mt-2 text-xs text-muted-foreground">{{ $t('Aucune facture pour ce client.') }}</p>
        <template v-else>
            <p class="mt-1 text-xs text-muted-foreground">
                {{ $t('Factures émises dans le cadre de ce contrat : elles affichent le contrat dans la facturation.') }}
            </p>
            <ul class="mt-2 max-h-56 space-y-0.5 overflow-y-auto">
                <li v-for="b in bills" :key="b.id">
                    <label class="flex cursor-pointer items-center gap-2 rounded-md px-2 py-1 hover:bg-accent">
                        <input
                            type="checkbox"
                            class="h-4 w-4 rounded border-gray-300"
                            :checked="form.bill_ids.includes(b.id)"
                            @change="toggle(b.id)"
                        />
                        <span class="font-mono text-xs">{{ b.number }}</span>
                        <span class="text-xs text-muted-foreground">{{ formatDate(b.date) }}</span>
                        <span v-if="b.is_paid" class="text-xs text-green-700 dark:text-green-400">{{ $t('payée') }}</span>
                        <span v-else-if="!b.is_send" class="text-xs text-muted-foreground">{{ $t('brouillon') }}</span>
                        <span class="ml-auto font-medium">{{ formatMoney(b.total) }}</span>
                    </label>
                </li>
            </ul>
            <Button v-if="dirty" size="sm" class="mt-2 w-full" :disabled="form.processing" @click="save">
                <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin" />
                {{ $t('Enregistrer les rattachements') }}
            </Button>
        </template>
    </section>
</template>
