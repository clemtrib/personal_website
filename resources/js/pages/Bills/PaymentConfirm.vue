<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { CheckCircle, Clock } from 'lucide-vue-next';
import { onMounted, onUnmounted } from 'vue';

const props = defineProps<{
    bill: {
        id: number;
        number: string;
        customer_name: string;
        total: number;
        is_paid: boolean;
    };
}>();

let interval: ReturnType<typeof setInterval> | null = null;
let attempts = 0;
const MAX_ATTEMPTS = 10;

onMounted(() => {
    if (!props.bill.is_paid) {
        interval = setInterval(() => {
            attempts++;
            router.reload({ only: ['bill'] });
            if (props.bill.is_paid || attempts >= MAX_ATTEMPTS) {
                clearInterval(interval!);
                interval = null;
            }
        }, 3000);
    }
});

onUnmounted(() => {
    if (interval) clearInterval(interval);
});
</script>

<template>
    <Head :title="$t('Confirmation de paiement')" />

    <div class="flex min-h-screen items-center justify-center bg-background p-6">
        <div class="flex w-full max-w-md flex-col items-center gap-4 rounded-xl border border-sidebar-border/70 p-8 text-center">
            <template v-if="bill.is_paid">
                <CheckCircle class="h-16 w-16 text-green-400" />
                <h1 class="text-2xl font-bold">{{ $t('Paiement reçu !') }}</h1>
                <p class="text-muted-foreground">
                    {{ $t('Merci :customer_name. Votre paiement de', { customer_name: bill.customer_name }) }}
                    <strong>{{ bill.total }} $</strong> {{ $t('pour la facture #:id a bien été reçu.', { id: bill.number }) }}
                </p>
            </template>
            <template v-else>
                <Clock class="h-16 w-16 animate-spin text-yellow-400" style="animation-duration: 3s" />
                <h1 class="text-2xl font-bold">{{ $t('Paiement en cours de traitement') }}</h1>
                <p class="text-muted-foreground">
                    {{
                        $t('Votre paiement pour la facture #:id est en cours de traitement. Cette page se met à jour automatiquement.', {
                            id: bill.number,
                        })
                    }}
                </p>
            </template>
        </div>
    </div>
</template>
