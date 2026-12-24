<script setup lang="ts">
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import SettingsLayout from '@/layouts/settings/Layout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, router } from '@inertiajs/vue3';

import { trans as t } from '@/composables/useTrans';
const breadcrumbs: BreadcrumbItem[] = [{ title: t('Abonnement'), href: '/settings/subscription' }];

const props = defineProps<{
    isSubscribed: boolean;
    onTrial: boolean;
    trialDaysLeft: number | null;
    isCanceled: boolean;
    endsAt: string | null;
    currentPlan: 'monthly' | 'annual' | null;
    plans: { key: string; label: string; price: string }[];
}>();

function subscribe(plan: string) {
    router.post('/subscription/checkout', { plan });
}

function openPortal() {
    router.get('/subscription/portal');
}

function cancelSubscription() {
    if (!confirm(t("Êtes-vous sûr de vouloir annuler ? Vous conserverez l'accès jusqu'à la fin de la période payée."))) return;
    router.post('/subscription/cancel');
}
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <SettingsLayout>
            <Head :title="$t('Abonnement')" />

            <div class="space-y-6">
                <div>
                    <h3 class="text-lg font-medium">{{ $t('Abonnement') }}</h3>
                    <p class="text-sm text-muted-foreground">{{ $t('Gérez votre plan et vos informations de paiement.') }}</p>
                </div>

                <!-- Période d'essai -->
                <div v-if="onTrial && !isSubscribed" class="rounded-lg border border-blue-200 bg-blue-50 p-4 dark:border-blue-800 dark:bg-blue-950">
                    <p class="text-sm font-medium text-blue-800 dark:text-blue-200">
                        {{ $tc("Période d'essai — :count jour restant|Période d'essai — :count jours restants", trialDaysLeft) }}
                    </p>
                    <p class="mt-1 text-sm text-blue-700 dark:text-blue-300">
                        {{ $t("Souscrivez avant la fin de votre essai pour continuer à utiliser l'application.") }}
                    </p>
                </div>

                <!-- Abonnement actif -->
                <div v-if="isSubscribed" class="rounded-lg border bg-card p-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="font-medium">
                                {{ currentPlan === 'monthly' ? $t('Starter mensuel — 9 $/mois') : $t('Starter annuel — 90 $/an') }}
                            </p>
                            <p v-if="isCanceled" class="mt-1 text-sm text-destructive">
                                {{ $t("Annulé — accès jusqu'au :ends_at", { ends_at: endsAt }) }}
                            </p>
                            <p v-else class="mt-1 text-sm text-green-600 dark:text-green-400">
                                {{ $t('Actif') }}
                            </p>
                        </div>
                        <span class="rounded-full bg-green-100 px-2 py-1 text-xs font-medium text-green-800 dark:bg-green-900 dark:text-green-200">
                            {{ $t('Abonné') }}
                        </span>
                    </div>
                </div>

                <!-- Plans disponibles (si pas abonné) -->
                <div v-if="!isSubscribed" class="space-y-3">
                    <h4 class="text-sm font-medium">{{ $t('Choisissez un plan') }}</h4>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div v-for="plan in plans" :key="plan.key" class="rounded-lg border bg-card p-4">
                            <p class="font-medium">{{ plan.label }}</p>
                            <p class="mt-1 text-2xl font-bold">{{ plan.price }}</p>
                            <Button class="mt-4 w-full" @click="subscribe(plan.key)">
                                {{ $t('Souscrire') }}
                            </Button>
                        </div>
                    </div>
                </div>

                <!-- Gestion via portail Stripe -->
                <div v-if="isSubscribed" class="space-y-3">
                    <h4 class="text-sm font-medium">{{ $t('Gestion') }}</h4>
                    <p class="text-sm text-muted-foreground">
                        {{ $t('Changez de plan ou mettez à jour votre moyen de paiement via le portail Stripe.') }}
                    </p>
                    <Button variant="outline" @click="openPortal">
                        {{ $t('Gérer mon abonnement →') }}
                    </Button>
                </div>

                <!-- Annulation -->
                <div v-if="isSubscribed && !isCanceled" class="space-y-2 border-t pt-4">
                    <h4 class="text-sm font-medium text-destructive">{{ $t('Zone de danger') }}</h4>
                    <p class="text-sm text-muted-foreground">
                        {{ $t("L'annulation prend effet à la fin de la période payée. Vos données restent accessibles jusqu'à cette date.") }}
                    </p>
                    <Button variant="destructive" size="sm" @click="cancelSubscription">
                        {{ $t('Annuler mon abonnement') }}
                    </Button>
                </div>
            </div>
        </SettingsLayout>
    </AppLayout>
</template>
