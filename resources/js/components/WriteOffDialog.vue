<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import { formatMoney } from '@/composables/useFormat';
import { useForm } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';

/**
 * Radiation de créance : écriture interne (jamais envoyée au client) qui retire du reste dû la part
 * qui ne sera pas payée — entente, jugement, créance irrécouvrable. La facture n'est pas modifiée.
 */
const props = defineProps<{
    open: boolean;
    bill: {
        id: number;
        number?: string | null;
        total: string;
        creditable: number;
        amount_paid: number;
        amount_credited: number;
        taxed: boolean;
    } | null;
}>();
const emit = defineEmits<{ (e: 'update:open', value: boolean): void }>();

const today = () => new Date().toLocaleDateString('en-CA');
const form = useForm({ reason: '', issued_at: today(), amount: 0 });
const mode = ref<'percent' | 'amount'>('percent');
const percent = ref<number | string>(55);
const manualAmount = ref<number | string>('');

const cents = (n: number) => Math.round(n * 100) / 100;
const max = computed(() => Number(props.bill?.creditable) || 0);

/**
 * Mode pourcentage : le client paiera X % du reste à payer ; on radie exactement le reste
 * (reste à payer − part payée arrondie au cent), si bien que les deux montants totalisent le reste à payer.
 */
const amount = computed(() => {
    if (!props.bill) return 0;
    if (mode.value === 'amount') return Math.min(max.value, Math.max(0, cents(Number(manualAmount.value) || 0)));
    const p = Math.min(100, Math.max(0, Number(percent.value) || 0));
    return Math.max(0, cents(max.value - cents((max.value * p) / 100)));
});
const remainingDue = computed(() => Math.max(0, cents(max.value - amount.value)));

watch(
    () => [props.open, props.bill?.id],
    () => {
        if (!props.open || !props.bill) return;
        form.clearErrors();
        form.reason = '';
        form.issued_at = today();
        mode.value = 'percent';
        percent.value = 55;
        manualAmount.value = '';
    },
);

function clampAmount() {
    if (Number(manualAmount.value) > max.value) manualAmount.value = max.value;
}

function submit() {
    if (!props.bill) return;
    form.amount = amount.value;
    form.post(route('bills.writeOffs.store', props.bill.id), {
        preserveScroll: true,
        onSuccess: () => emit('update:open', false),
    });
}
</script>

<template>
    <Dialog :open="open" @update:open="(v: boolean) => emit('update:open', v)">
        <DialogContent class="max-w-xl">
            <form class="space-y-5" @submit.prevent="submit">
                <DialogHeader>
                    <DialogTitle>{{ $t('Radiation de créance — Facture #:id', { id: bill?.number ?? bill?.id }) }}</DialogTitle>
                    <DialogDescription>
                        {{
                            $t(
                                'Écriture interne, jamais envoyée au client : elle retire du reste dû la part qui ne sera pas payée (entente, jugement, créance irrécouvrable). La facture reste inchangée et une radiation ne peut plus être modifiée.',
                            )
                        }}
                    </DialogDescription>
                </DialogHeader>

                <div
                    v-if="bill"
                    class="rounded-md border border-amber-200 bg-amber-50 px-3 py-2 text-sm text-amber-900 dark:border-amber-900 dark:bg-amber-950 dark:text-amber-100"
                >
                    <p class="font-semibold">{{ $t('Reste à payer (montant maximal radiable) : :max', { max: formatMoney(max) }) }}</p>
                    <p class="text-xs">
                        {{
                            $t('Total de la facture : :total · Déjà payé : :paid · Déjà crédité ou radié : :credited', {
                                total: formatMoney(bill.total),
                                paid: formatMoney(bill.amount_paid),
                                credited: formatMoney(bill.amount_credited),
                            })
                        }}
                    </p>
                </div>

                <div class="grid gap-2">
                    <Label for="wo_reason">{{ $t('Motif') }}</Label>
                    <textarea
                        id="wo_reason"
                        v-model="form.reason"
                        rows="2"
                        required
                        maxlength="2000"
                        class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm"
                        :placeholder="
                            $t('Ex. : entente conclue à la Cour du Québec (petites créances) le …, dossier n° … : le client paie 55 % du solde.')
                        "
                    />
                    <InputError :message="form.errors.reason" />
                </div>

                <fieldset class="space-y-3">
                    <legend class="mb-1 text-sm font-medium">{{ $t('Montant à radier') }}</legend>
                    <label class="flex flex-wrap items-center gap-2 text-sm">
                        <input v-model="mode" type="radio" value="percent" />
                        {{ $t('Le client paiera') }}
                        <input
                            v-model="percent"
                            type="number"
                            min="0"
                            max="100"
                            step="0.01"
                            :disabled="mode !== 'percent'"
                            class="w-20 rounded border border-input bg-background px-2 py-1 text-right disabled:opacity-50"
                            :aria-label="$t('Pourcentage payé par le client')"
                            @focus="mode = 'percent'"
                        />
                        {{ $t('% du reste à payer (:max)', { max: formatMoney(max) }) }}
                    </label>
                    <label class="flex flex-wrap items-center gap-2 text-sm">
                        <input v-model="mode" type="radio" value="amount" />
                        {{ $t('Montant à radier (taxes comprises)') }}
                        <input
                            v-model="manualAmount"
                            type="number"
                            min="0.01"
                            :max="max"
                            step="0.01"
                            :required="mode === 'amount'"
                            :disabled="mode !== 'amount'"
                            class="w-32 rounded border border-input bg-background px-2 py-1 text-right disabled:opacity-50"
                            :aria-label="$t('Montant à radier')"
                            :placeholder="max.toFixed(2)"
                            @change="clampAmount"
                        />
                        <span class="text-muted-foreground">{{ $t('sur un reste à payer de :max', { max: formatMoney(max) }) }}</span>
                        <button v-if="mode === 'amount'" type="button" class="text-primary hover:underline" @click="manualAmount = max">
                            {{ $t('Tout radier') }}
                        </button>
                    </label>
                    <InputError :message="form.errors.amount" />
                </fieldset>

                <div class="space-y-0.5 text-right text-sm">
                    <p class="text-base font-semibold">{{ $t('Montant radié') }} : {{ formatMoney(amount) }}</p>
                    <p class="text-muted-foreground">{{ $t('Reste à payer après radiation') }} : {{ formatMoney(remainingDue) }}</p>
                    <p v-if="bill?.taxed" class="text-xs text-muted-foreground">
                        {{ $t('TPS et TVQ réparties dans les mêmes proportions que sur la facture.') }}
                    </p>
                </div>

                <div class="grid max-w-48 gap-2">
                    <Label for="wo_date">{{ $t('Date de la radiation') }}</Label>
                    <input
                        id="wo_date"
                        v-model="form.issued_at"
                        type="date"
                        :max="today()"
                        class="rounded-md border border-input bg-background px-3 py-1.5 text-sm"
                    />
                    <InputError :message="form.errors.issued_at" />
                </div>

                <DialogFooter>
                    <Button type="button" variant="secondary" @click="emit('update:open', false)">{{ $t('Annuler') }}</Button>
                    <Button type="submit" :disabled="form.processing || amount <= 0">{{ $t('Enregistrer la radiation') }}</Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
