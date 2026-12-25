<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import { formatMoney } from '@/composables/useFormat';
import { useForm } from '@inertiajs/vue3';
import { Plus, Trash2 } from 'lucide-vue-next';
import { computed, watch } from 'vue';

/**
 * Émission d'une note de crédit sur une facture envoyée.
 * La facture n'est pas modifiée : la note réduit le montant dû (taxes recalculées comme sur la facture).
 */
interface Line {
    label: string;
    quantity: number | string;
    rate: number | string;
}

const props = defineProps<{
    open: boolean;
    bill: {
        id: number;
        number?: string | null;
        total: string;
        creditable: number;
        amount_credited: number;
        taxed: boolean;
        details?: Array<{ product: string; price: string | number; quantity: string | number }>;
    } | null;
}>();
const emit = defineEmits<{ (e: 'update:open', value: boolean): void }>();

// Le crédit est plafonné au reste dû : les lignes complètes ne sont proposées que si rien n'a été payé ni crédité
const canTakeAllLines = computed(
    () => !!props.bill?.details?.length && props.bill.amount_credited === 0 && Number(props.bill.creditable) >= Number(props.bill.total) - 0.005,
);

const form = useForm({ reason: '', issued_at: new Date().toLocaleDateString('en-CA'), lines: [] as Line[] });

// Rien de payé ni de crédité : on propose les lignes de la facture (crédit total) ; sinon une ligne vide
function fullLines(): Line[] {
    return (props.bill?.details ?? []).map((d) => ({ label: d.product, quantity: Number(d.quantity), rate: Number(d.price) }));
}

watch(
    () => [props.open, props.bill?.id],
    () => {
        if (!props.open || !props.bill) return;
        form.clearErrors();
        form.reason = '';
        form.issued_at = new Date().toLocaleDateString('en-CA');
        form.lines = canTakeAllLines.value ? fullLines() : [{ label: '', quantity: 1, rate: '' }];
    },
);

const totals = computed(() => {
    const subtotal = Math.round(form.lines.reduce((s, l) => s + (Number(l.quantity) || 0) * (Number(l.rate) || 0), 0) * 100) / 100;
    const tps = props.bill?.taxed ? Math.round(subtotal * 5) / 100 : 0;
    const tvq = props.bill?.taxed ? Math.round(subtotal * 9.975) / 100 : 0;
    return { subtotal, tps, tvq, total: Math.round((subtotal + tps + tvq) * 100) / 100 };
});
const tooHigh = computed(() => !!props.bill && totals.value.total > props.bill.creditable + 0.005);

const cents = (n: number) => Math.round(n * 100) / 100;
const floorCents = (n: number) => Math.floor(n * 100 + 1e-6) / 100;
const totalFor = (subtotal: number) =>
    props.bill?.taxed ? cents(subtotal + Math.round(subtotal * 5) / 100 + Math.round(subtotal * 9.975) / 100) : cents(subtotal);

// Montant maximal avant taxes : le plus grand sous-total dont le total taxes comprises reste ≤ montant créditable
const maxSubtotal = computed(() => {
    if (!props.bill) return 0;
    const creditable = Number(props.bill.creditable) || 0;
    // Arrondi des taxes : on part un peu au-dessus de la division et on redescend au cent près
    let max = props.bill.taxed ? cents(floorCents(creditable / 1.14975) + 0.02) : floorCents(creditable);
    while (max > 0 && totalFor(max) > creditable + 0.005) max = cents(max - 0.01);
    return Math.max(0, max);
});

const lineAmount = (l: Line) => (Number(l.quantity) || 0) * (Number(l.rate) || 0);
// Part du maximum encore disponible pour la ligne i, une fois les autres lignes déduites
const roomFor = (i: number) => cents(maxSubtotal.value - form.lines.reduce((s, l, j) => (j === i ? s : s + lineAmount(l)), 0));
const remaining = computed(() => Math.max(0, cents(maxSubtotal.value - totals.value.subtotal)));

// Bornes HTML : le navigateur refuse une valeur qui ferait dépasser le maximum
function maxRate(i: number): number {
    const qty = Number(form.lines[i]?.quantity) || 1;
    return Math.max(0.01, floorCents(roomFor(i) / qty));
}
function maxQuantity(i: number): number | undefined {
    const rate = Number(form.lines[i]?.rate);
    if (!rate) return undefined;
    return Math.max(0.01, floorCents(roomFor(i) / rate));
}
// À la sortie du champ, une valeur trop élevée est ramenée au maximum autorisé
function clamp(i: number, field: 'quantity' | 'rate') {
    const line = form.lines[i];
    const max = field === 'rate' ? maxRate(i) : maxQuantity(i);
    if (line && max !== undefined && Number(line[field]) > max) line[field] = max;
}

const lineError = (i: number) => form.errors[`lines.${i}.label`] || form.errors[`lines.${i}.quantity`] || form.errors[`lines.${i}.rate`];

function submit() {
    if (!props.bill) return;
    form.post(route('bills.creditNotes.store', props.bill.id), {
        preserveScroll: true,
        onSuccess: () => emit('update:open', false),
    });
}
</script>

<template>
    <Dialog :open="open" @update:open="(v: boolean) => emit('update:open', v)">
        <DialogContent class="max-w-2xl">
            <form class="space-y-5" @submit.prevent="submit">
                <DialogHeader>
                    <DialogTitle>{{ $t('Note de crédit — Facture #:id', { id: bill?.number ?? bill?.id }) }}</DialogTitle>
                    <DialogDescription v-if="bill">
                        {{
                            $t(
                                'La facture reste inchangée : la note de crédit réduit le montant restant dû (une facture réglée ne peut plus être créditée). Une note émise ne peut plus être modifiée.',
                            )
                        }}
                        <br />
                        {{
                            $t('Total de la facture : :total · Reste dû (montant créditable) : :creditable', {
                                total: formatMoney(bill.total),
                                creditable: formatMoney(bill.creditable),
                            })
                        }}
                    </DialogDescription>
                </DialogHeader>

                <div
                    v-if="bill"
                    class="rounded-md border border-violet-200 bg-violet-50 px-3 py-2 text-sm text-violet-900 dark:border-violet-900 dark:bg-violet-950 dark:text-violet-100"
                >
                    <p class="font-semibold">
                        {{ $t('Montant maximal du crédit : :max', { max: formatMoney(bill.creditable) }) }}
                        <span v-if="bill.taxed" class="font-normal">{{ $t('(soit :ht avant taxes)', { ht: formatMoney(maxSubtotal) }) }}</span>
                    </p>
                    <p class="text-xs">{{ $t('Encore disponible avant taxes : :remaining', { remaining: formatMoney(remaining) }) }}</p>
                </div>

                <div class="grid gap-2">
                    <Label for="cn_reason">{{ $t('Motif') }}</Label>
                    <textarea
                        id="cn_reason"
                        v-model="form.reason"
                        rows="2"
                        required
                        maxlength="2000"
                        class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm"
                        :placeholder="$t('Ex. : erreur de quantité, geste commercial, prestation annulée…')"
                    />
                    <InputError :message="form.errors.reason" />
                </div>

                <div>
                    <table class="w-full text-sm">
                        <thead class="text-left text-xs text-muted-foreground">
                            <tr>
                                <th class="py-1 pr-2 font-medium">{{ $t('Libellé') }}</th>
                                <th class="w-20 py-1 pr-2 text-right font-medium">{{ $t('Quantité') }}</th>
                                <th class="w-28 py-1 pr-2 text-right font-medium">{{ $t('Prix unitaire') }}</th>
                                <th class="w-24 py-1 text-right font-medium">{{ $t('Montant') }}</th>
                                <th class="w-6" />
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(line, i) in form.lines" :key="i" class="align-top">
                                <td class="py-1 pr-2">
                                    <input
                                        v-model="line.label"
                                        required
                                        maxlength="255"
                                        class="w-full rounded border border-input bg-background px-2 py-1"
                                        :aria-label="$t('Libellé')"
                                    />
                                    <InputError :message="lineError(i)" />
                                </td>
                                <td class="py-1 pr-2">
                                    <input
                                        v-model="line.quantity"
                                        type="number"
                                        min="0.01"
                                        :max="maxQuantity(i)"
                                        step="0.01"
                                        required
                                        class="w-full rounded border border-input bg-background px-2 py-1 text-right"
                                        :aria-label="$t('Quantité')"
                                        @change="clamp(i, 'quantity')"
                                    />
                                </td>
                                <td class="py-1 pr-2">
                                    <input
                                        v-model="line.rate"
                                        type="number"
                                        min="0.01"
                                        :max="maxRate(i)"
                                        step="0.01"
                                        required
                                        class="w-full rounded border border-input bg-background px-2 py-1 text-right"
                                        :aria-label="$t('Prix unitaire')"
                                        @change="clamp(i, 'rate')"
                                    />
                                </td>
                                <td class="py-2 text-right">{{ formatMoney((Number(line.quantity) || 0) * (Number(line.rate) || 0)) }}</td>
                                <td class="py-1 text-right">
                                    <button
                                        v-if="form.lines.length > 1"
                                        type="button"
                                        class="p-1 text-muted-foreground hover:text-red-600"
                                        :title="$t('Retirer')"
                                        @click="form.lines.splice(i, 1)"
                                    >
                                        <Trash2 class="h-4 w-4" />
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                    <div class="mt-2 flex flex-wrap items-center gap-3 text-sm">
                        <button
                            type="button"
                            class="inline-flex items-center gap-1 text-primary hover:underline"
                            @click="form.lines.push({ label: '', quantity: 1, rate: '' })"
                        >
                            <Plus class="h-4 w-4" /> {{ $t('Ajouter une ligne') }}
                        </button>
                        <button
                            v-if="canTakeAllLines"
                            type="button"
                            class="text-muted-foreground hover:text-foreground hover:underline"
                            @click="form.lines = fullLines()"
                        >
                            {{ $t('Reprendre toutes les lignes de la facture') }}
                        </button>
                    </div>
                    <InputError :message="form.errors.lines" />
                </div>

                <div class="space-y-0.5 text-right text-sm">
                    <p class="text-muted-foreground">{{ $t('Sous-total') }} : {{ formatMoney(totals.subtotal) }}</p>
                    <template v-if="bill?.taxed">
                        <p class="text-muted-foreground">{{ $t('TPS (5 %)') }} : {{ formatMoney(totals.tps) }}</p>
                        <p class="text-muted-foreground">{{ $t('TVQ (9,975 %)') }} : {{ formatMoney(totals.tvq) }}</p>
                    </template>
                    <p class="text-base font-semibold">{{ $t('Total crédité') }} : {{ formatMoney(totals.total) }}</p>
                    <p v-if="tooHigh" class="text-red-600">{{ $t('Le total dépasse le montant encore créditable.') }}</p>
                </div>

                <div class="grid max-w-48 gap-2">
                    <Label for="cn_date">{{ $t('Date de la note') }}</Label>
                    <input
                        id="cn_date"
                        v-model="form.issued_at"
                        type="date"
                        :max="new Date().toLocaleDateString('en-CA')"
                        class="rounded-md border border-input bg-background px-3 py-1.5 text-sm"
                    />
                    <InputError :message="form.errors.issued_at" />
                </div>

                <DialogFooter>
                    <Button type="button" variant="secondary" @click="emit('update:open', false)">{{ $t('Annuler') }}</Button>
                    <Button type="submit" :disabled="form.processing || tooHigh || totals.subtotal <= 0">{{
                        $t('Émettre la note de crédit')
                    }}</Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
