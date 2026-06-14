<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { CheckCircle, Clock } from 'lucide-vue-next';

defineProps<{
    bill: {
        id: number;
        customer_name: string;
        total: number;
        is_paid: boolean;
    };
}>();
</script>

<template>
    <Head title="Confirmation de paiement" />

    <div class="min-h-screen flex items-center justify-center bg-background p-6">
        <div class="max-w-md w-full rounded-xl border border-sidebar-border/70 p-8 text-center flex flex-col items-center gap-4">
            <template v-if="bill.is_paid">
                <CheckCircle class="h-16 w-16 text-green-400" />
                <h1 class="text-2xl font-bold">Paiement reçu !</h1>
                <p class="text-muted-foreground">
                    Merci {{ bill.customer_name }}. Votre paiement de
                    <strong>{{ bill.total }} $</strong> pour la facture #{{ bill.id }} a bien été reçu.
                </p>
            </template>
            <template v-else>
                <Clock class="h-16 w-16 text-yellow-400" />
                <h1 class="text-2xl font-bold">Paiement en cours de traitement</h1>
                <p class="text-muted-foreground">
                    Votre paiement pour la facture #{{ bill.id }} est en cours de traitement.
                    Vous recevrez une confirmation sous peu.
                </p>
            </template>
        </div>
    </div>
</template>
