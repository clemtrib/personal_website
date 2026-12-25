<script setup lang="ts">
import { type SharedData } from '@/types';
import { usePage } from '@inertiajs/vue3';
import { CreditCard, Lock } from 'lucide-vue-next';
import { computed } from 'vue';

/** Bandeau d'état de l'abonnement : paiement en échec (accès maintenu) ou compte en lecture seule */
const page = usePage<SharedData>();
const access = computed(() => page.props.auth?.subscription_access ?? null);
const pending = computed(() => page.props.auth?.subscription_pending ?? false);
</script>

<template>
    <div
        v-if="access === 'past_due'"
        role="alert"
        class="flex flex-wrap items-center justify-between gap-3 border-b border-red-500/20 bg-red-500/10 px-4 py-2 text-sm text-red-700 dark:text-red-300"
    >
        <p class="flex items-center gap-2">
            <CreditCard class="h-4 w-4 shrink-0" />
            {{ $t('Le paiement de votre abonnement a échoué. Mettez à jour votre moyen de paiement pour éviter la suspension du compte.') }}
        </p>
        <a :href="route('subscription.portal')" class="shrink-0 font-medium underline hover:opacity-80">{{ $t('Mettre à jour') }}</a>
    </div>
    <div
        v-else-if="access === 'read_only'"
        role="alert"
        class="flex flex-wrap items-center justify-between gap-3 border-b border-amber-500/20 bg-amber-500/10 px-4 py-2 text-sm text-amber-800 dark:text-amber-300"
    >
        <p class="flex items-center gap-2">
            <Lock class="h-4 w-4 shrink-0" />
            {{ $t('Compte en lecture seule : vos données restent consultables et exportables, mais vous ne pouvez plus rien créer ni envoyer.') }}
        </p>
        <a v-if="pending" :href="route('subscription.portal')" class="shrink-0 font-medium underline hover:opacity-80">{{
            $t('Régler mon abonnement')
        }}</a>
        <a v-else :href="route('subscription.pricing')" class="shrink-0 font-medium underline hover:opacity-80">{{ $t('Choisir un plan') }}</a>
    </div>
</template>
