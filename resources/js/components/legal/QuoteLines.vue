<script setup lang="ts">
import { GripVertical, Plus, Trash2 } from 'lucide-vue-next';
import { computed, nextTick, ref } from 'vue';
import draggable from 'vuedraggable';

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

// Clé stable par ligne (les lignes n'ont pas d'identifiant) : nécessaire au glisser-déposer
const keys = new WeakMap<QuoteLine, number>();
let nextKey = 0;
const keyOf = (line: QuoteLine) => keys.get(line) ?? (keys.set(line, ++nextKey), nextKey);

// Champs « Description » : la nouvelle ligne reçoit le curseur
const table = ref<HTMLTableElement | null>(null);

async function add() {
    lines.value.push({ label: '', quantity: 1, rate: lines.value.at(-1)?.rate ?? null });
    await nextTick();
    const inputs = table.value?.querySelectorAll<HTMLInputElement>('input[data-line-label]');
    inputs?.[inputs.length - 1]?.focus();
}
</script>

<template>
    <section class="mt-8">
        <table ref="table" class="w-full text-sm">
            <thead class="bg-neutral-100 text-left text-xs uppercase text-neutral-600 dark:bg-neutral-900 dark:text-neutral-400">
                <tr>
                    <th v-if="!readonly" class="w-6" />
                    <th class="px-2 py-2">{{ $t('Description') }}</th>
                    <th class="w-24 px-2 py-2 text-right">{{ $t('Quantité') }}</th>
                    <th class="w-32 px-2 py-2 text-right">{{ $t('Prix unitaire') }}</th>
                    <th class="w-32 px-2 py-2 text-right">{{ $t('Montant') }}</th>
                    <th v-if="!readonly" class="w-8" />
                </tr>
            </thead>
            <draggable
                v-model="lines"
                tag="tbody"
                :item-key="keyOf"
                :disabled="readonly"
                handle=".line-handle"
                ghost-class="line-ghost"
                :animation="150"
            >
                <template #item="{ element: line, index: i }">
                    <tr class="border-b align-top">
                        <td v-if="!readonly" class="py-2.5">
                            <GripVertical
                                class="line-handle h-4 w-4 cursor-grab text-neutral-400 hover:text-neutral-600"
                                :aria-label="$t('Déplacer la ligne')"
                            />
                        </td>
                        <td class="px-2 py-1.5">
                            <input
                                v-if="!readonly"
                                data-line-label
                                v-model="line.label"
                                class="w-full rounded border border-neutral-200 bg-transparent px-1.5 py-1 hover:border-neutral-300 focus:border-neutral-400 focus:outline-none dark:border-neutral-700"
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
                                class="w-full rounded border border-neutral-200 bg-transparent px-1.5 py-1 text-right hover:border-neutral-300 focus:border-neutral-400 focus:outline-none dark:border-neutral-700"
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
                                class="w-full rounded border border-neutral-200 bg-transparent px-1.5 py-1 text-right hover:border-neutral-300 focus:border-neutral-400 focus:outline-none dark:border-neutral-700"
                                :aria-label="$t('Prix unitaire')"
                            />
                            <span v-else>{{ formatMoney(line.rate) }}</span>
                        </td>
                        <td class="px-2 py-2 text-right font-medium">{{ formatMoney((Number(line.quantity) || 0) * (Number(line.rate) || 0)) }}</td>
                        <td v-if="!readonly" class="py-1.5">
                            <button
                                type="button"
                                class="rounded p-1 text-neutral-400 hover:text-red-600 disabled:opacity-30 disabled:hover:text-neutral-400"
                                :title="$t('Retirer')"
                                :disabled="lines.length === 1"
                                @click="lines.splice(i, 1)"
                            >
                                <Trash2 class="h-4 w-4" />
                            </button>
                        </td>
                    </tr>
                </template>
                <template #footer>
                    <!-- Ajout d'une ligne : juste sous les lignes existantes -->
                    <tr v-if="!readonly">
                        <td colspan="6" class="pb-1 pt-2">
                            <button
                                type="button"
                                class="flex w-full items-center justify-center gap-1 rounded-md border border-dashed border-neutral-300 py-2 text-sm text-neutral-600 transition hover:border-primary hover:text-primary dark:border-neutral-700 dark:text-neutral-400"
                                @click="add"
                            >
                                <Plus class="h-4 w-4" /> {{ $t('Ajouter une ligne') }}
                            </button>
                        </td>
                    </tr>
                </template>
            </draggable>
            <tfoot class="text-right">
                <tr>
                    <td :colspan="readonly ? 3 : 4" class="px-2 pt-3 text-neutral-500">{{ $t('Sous-total') }}</td>
                    <td class="px-2 pt-3">{{ formatMoney(totals.subtotal) }}</td>
                </tr>
                <template v-if="totals.tps !== null">
                    <tr>
                        <td :colspan="readonly ? 3 : 4" class="px-2 text-neutral-500">{{ $t('TPS (5 %)') }}</td>
                        <td class="px-2">{{ formatMoney(totals.tps) }}</td>
                    </tr>
                    <tr>
                        <td :colspan="readonly ? 3 : 4" class="px-2 text-neutral-500">{{ $t('TVQ (9,975 %)') }}</td>
                        <td class="px-2">{{ formatMoney(totals.tvq) }}</td>
                    </tr>
                </template>
                <tr class="text-base font-bold">
                    <td :colspan="readonly ? 3 : 4" class="px-2 pt-1">{{ $t('Total') }}</td>
                    <td class="px-2 pt-1">{{ formatMoney(totals.total) }}</td>
                </tr>
            </tfoot>
        </table>
        <InputError :message="errors['meta.lines']" />
        <div class="mt-3 flex flex-wrap items-center justify-between gap-3 text-sm text-neutral-500">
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
