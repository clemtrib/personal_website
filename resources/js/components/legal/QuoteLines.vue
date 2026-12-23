<script setup lang="ts">
import { Plus, Trash2 } from 'lucide-vue-next';
import { computed } from 'vue';

import InputError from '@/components/InputError.vue';
import { formatMoney } from '@/composables/useFormat';
import { quoteTotals, type QuoteLine } from '@/lib/legalDocuments';

/** Tableau des prix d'une soumission (édition en brouillon, lecture une fois finalisée) */
const lines = defineModel<QuoteLine[]>('lines', { required: true });
const validDays = defineModel<number>('validDays', { required: true });
const props = defineProps<{ readonly: boolean; taxed: boolean; validUntil: string; errors: Record<string, string> }>();

const totals = computed(() => quoteTotals(lines.value, props.taxed));
const lineError = (i: number) =>
    props.errors[`meta.lines.${i}.label`] || props.errors[`meta.lines.${i}.quantity`] || props.errors[`meta.lines.${i}.rate`];

function add() {
    lines.value.push({ label: '', quantity: 1, rate: lines.value.at(-1)?.rate ?? null });
}
</script>

<template>
    <section class="mt-8">
        <table class="w-full text-sm">
            <thead class="bg-neutral-100 text-left text-xs uppercase text-neutral-600 dark:bg-neutral-900 dark:text-neutral-400">
                <tr>
                    <th class="px-2 py-2">{{ $t('Description') }}</th>
                    <th class="w-24 px-2 py-2 text-right">{{ $t('Quantité') }}</th>
                    <th class="w-32 px-2 py-2 text-right">{{ $t('Prix unitaire') }}</th>
                    <th class="w-32 px-2 py-2 text-right">{{ $t('Montant') }}</th>
                    <th v-if="!readonly" class="w-8" />
                </tr>
            </thead>
            <tbody>
                <tr v-for="(line, i) in lines" :key="i" class="border-b align-top">
                    <td class="px-2 py-1.5">
                        <input
                            v-if="!readonly"
                            v-model="line.label"
                            class="w-full rounded border border-transparent bg-transparent px-1 py-0.5 hover:border-neutral-300 focus:border-neutral-400 focus:outline-none"
                            :placeholder="$t('Description du service')"
                            :aria-label="$t('Description')"
                        />
                        <span v-else>{{ line.label }}</span>
                        <InputError :message="lineError(i)" />
                    </td>
                    <td class="px-2 py-1.5 text-right">
                        <input
                            v-if="!readonly"
                            v-model.number="line.quantity"
                            type="number"
                            min="0.01"
                            step="0.01"
                            class="w-full rounded border border-transparent bg-transparent px-1 py-0.5 text-right hover:border-neutral-300 focus:border-neutral-400 focus:outline-none"
                            :aria-label="$t('Quantité')"
                        />
                        <span v-else>{{ line.quantity }}</span>
                    </td>
                    <td class="px-2 py-1.5 text-right">
                        <input
                            v-if="!readonly"
                            v-model.number="line.rate"
                            type="number"
                            min="0"
                            step="0.01"
                            class="w-full rounded border border-transparent bg-transparent px-1 py-0.5 text-right hover:border-neutral-300 focus:border-neutral-400 focus:outline-none"
                            :aria-label="$t('Prix unitaire')"
                        />
                        <span v-else>{{ formatMoney(line.rate) }}</span>
                    </td>
                    <td class="px-2 py-2 text-right font-medium">{{ formatMoney((Number(line.quantity) || 0) * (Number(line.rate) || 0)) }}</td>
                    <td v-if="!readonly" class="py-1.5">
                        <button
                            type="button"
                            class="rounded p-1 text-neutral-400 hover:text-red-600"
                            :title="$t('Retirer')"
                            @click="lines.splice(i, 1)"
                        >
                            <Trash2 class="h-4 w-4" />
                        </button>
                    </td>
                </tr>
            </tbody>
            <tfoot class="text-right">
                <tr>
                    <td :colspan="3" class="px-2 pt-3 text-neutral-500">{{ $t('Sous-total') }}</td>
                    <td class="px-2 pt-3">{{ formatMoney(totals.subtotal) }}</td>
                </tr>
                <template v-if="totals.tps !== null">
                    <tr>
                        <td :colspan="3" class="px-2 text-neutral-500">{{ $t('TPS (5 %)') }}</td>
                        <td class="px-2">{{ formatMoney(totals.tps) }}</td>
                    </tr>
                    <tr>
                        <td :colspan="3" class="px-2 text-neutral-500">{{ $t('TVQ (9,975 %)') }}</td>
                        <td class="px-2">{{ formatMoney(totals.tvq) }}</td>
                    </tr>
                </template>
                <tr class="text-base font-bold">
                    <td :colspan="3" class="px-2 pt-1">{{ $t('Total') }}</td>
                    <td class="px-2 pt-1">{{ formatMoney(totals.total) }}</td>
                </tr>
            </tfoot>
        </table>
        <InputError :message="errors['meta.lines']" />
        <div class="mt-3 flex flex-wrap items-center justify-between gap-3 text-sm text-neutral-500">
            <button v-if="!readonly" type="button" class="inline-flex items-center gap-1 text-primary hover:underline" @click="add">
                <Plus class="h-4 w-4" /> {{ $t('Ajouter une ligne') }}
            </button>
            <span class="ml-auto flex items-center gap-2">
                {{ $t('Valable') }}
                <input
                    v-if="!readonly"
                    v-model.number="validDays"
                    type="number"
                    min="1"
                    max="365"
                    class="w-16 rounded border border-neutral-300 bg-transparent px-1 py-0.5 text-right"
                    :aria-label="$t('Validité (jours)')"
                />
                <span v-else>{{ validDays }}</span>
                {{ $t('jours, jusqu’au :date', { date: validUntil }) }}
            </span>
        </div>
        <p v-if="!taxed && !readonly" class="mt-1 text-xs text-neutral-500">
            {{ $t('Taxes non appliquées : ajoutez vos numéros de TPS et de TVQ dans Paramètres › Facturation.') }}
        </p>
    </section>
</template>
