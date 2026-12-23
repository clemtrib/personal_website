<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { watch } from 'vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

const props = defineProps<{
    open: boolean;
    bill: { id: number; total: string; amount_paid: number; amount_due: number } | null;
}>();

const emit = defineEmits<{ (e: 'update:open', value: boolean): void }>();

const today = () => new Date().toLocaleDateString('en-CA'); // AAAA-MM-JJ en heure locale

const form = useForm({
    type: 'full' as 'full' | 'partial',
    amount: '' as string | number,
    paid_at: today(),
    method: 'interac' as 'stripe' | 'interac' | 'other',
    note: '',
});

// Pré-remplit le formulaire à chaque ouverture avec le solde restant
watch(
    () => [props.open, props.bill?.id],
    () => {
        if (props.open && props.bill) {
            form.clearErrors();
            form.type = 'full';
            form.amount = props.bill.amount_due.toFixed(2);
            form.paid_at = today();
            form.method = 'interac';
            form.note = '';
        }
    },
);

// Passer en "complet" remet le solde restant ; en "partiel" on laisse saisir
watch(
    () => form.type,
    (type) => {
        if (type === 'full' && props.bill) {
            form.amount = props.bill.amount_due.toFixed(2);
        }
    },
);

const submit = () => {
    if (!props.bill) return;
    form.post(route('bills.payments.store', props.bill.id), {
        preserveScroll: true,
        onSuccess: () => emit('update:open', false),
    });
};

const methods = [
    { value: 'interac', label: 'Interac' },
    { value: 'stripe', label: 'Stripe' },
    { value: 'other', label: 'Autre' },
];
</script>

<template>
    <Dialog :open="open" @update:open="(v: boolean) => emit('update:open', v)">
        <DialogContent>
            <form class="space-y-5" @submit.prevent="submit">
                <DialogHeader>
                    <DialogTitle>Enregistrer un paiement — Facture #{{ bill?.id }}</DialogTitle>
                    <DialogDescription v-if="bill">
                        Total : {{ bill.total }} $ · Déjà reçu : {{ bill.amount_paid.toFixed(2) }} $ · Reste dû : {{ bill.amount_due.toFixed(2) }} $
                    </DialogDescription>
                </DialogHeader>

                <div class="grid gap-2">
                    <Label>Type de paiement</Label>
                    <div class="flex gap-4 text-sm">
                        <label class="flex items-center gap-2">
                            <input type="radio" value="full" v-model="form.type" />
                            Complet (facture soldée)
                        </label>
                        <label class="flex items-center gap-2">
                            <input type="radio" value="partial" v-model="form.type" />
                            Partiel
                        </label>
                    </div>
                    <p v-if="form.type === 'partial'" class="text-xs text-muted-foreground">
                        Les relances automatiques ne seront plus envoyées pour cette facture.
                    </p>
                    <InputError :message="form.errors.type" />
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div class="grid gap-2">
                        <Label for="payment-amount">Somme reçue ($)</Label>
                        <Input id="payment-amount" type="number" step="0.01" min="0.01" v-model="form.amount" required />
                        <InputError :message="form.errors.amount" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="payment-date">Date du paiement</Label>
                        <Input id="payment-date" type="date" v-model="form.paid_at" required />
                        <InputError :message="form.errors.paid_at" />
                    </div>
                </div>

                <div class="grid gap-2">
                    <Label for="payment-method">Moyen de paiement</Label>
                    <select
                        id="payment-method"
                        v-model="form.method"
                        class="rounded-md border border-input bg-transparent p-2 text-sm dark:bg-gray-800"
                    >
                        <option v-for="m in methods" :key="m.value" :value="m.value">{{ m.label }}</option>
                    </select>
                    <InputError :message="form.errors.method" />
                </div>

                <div class="grid gap-2">
                    <Label for="payment-note">Note (optionnel)</Label>
                    <Input id="payment-note" v-model="form.note" maxlength="255" placeholder="Référence, commentaire…" />
                    <InputError :message="form.errors.note" />
                </div>

                <DialogFooter>
                    <Button type="button" variant="secondary" @click="emit('update:open', false)">Annuler</Button>
                    <Button type="submit" :disabled="form.processing">Enregistrer</Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
