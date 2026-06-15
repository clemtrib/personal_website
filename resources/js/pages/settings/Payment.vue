<script setup lang="ts">
import { TransitionRoot } from '@headlessui/vue';
import { Head, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

import HeadingSmall from '@/components/HeadingSmall.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import SettingsLayout from '@/layouts/settings/Layout.vue';
import { type BreadcrumbItem } from '@/types';

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Paramètres', href: '/settings/profile' },
    { title: 'Paiement Stripe' },
];

const props = defineProps<{
    has_payment_stripe_key: boolean;
    payment_stripe_key_hint: string | null;
}>();

const form = useForm({
    payment_stripe_secret_key: '',
});

const showSuccess = ref(false);

const submit = () => {
    form.patch(route('payment.update'), {
        onSuccess: () => {
            form.reset();
            showSuccess.value = true;
            setTimeout(() => (showSuccess.value = false), 3000);
        },
    });
};

const removeKey = () => {
    if (!confirm('Supprimer la clé Stripe ? Les liens de paiement ne seront plus générés.')) return;
    form.delete(route('payment.destroy'), {
        onSuccess: () => {
            showSuccess.value = true;
            setTimeout(() => (showSuccess.value = false), 3000);
        },
    });
};
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head title="Paiement Stripe" />

        <SettingsLayout>
            <div class="space-y-6">
                <HeadingSmall
                    title="Paiement Stripe"
                    description="Configurez votre clé secrète Stripe pour générer automatiquement des liens de paiement dans vos factures."
                />

                <!-- Statut actuel -->
                <div
                    v-if="has_payment_stripe_key"
                    class="flex items-center justify-between rounded-lg border border-green-200 bg-green-50 p-4 dark:border-green-800 dark:bg-green-900/20"
                >
                    <div>
                        <p class="text-sm font-medium text-green-800 dark:text-green-300">Stripe configuré</p>
                        <p class="mt-0.5 font-mono text-xs text-green-600 dark:text-green-400">{{ payment_stripe_key_hint }}</p>
                    </div>
                    <Button variant="ghost" size="sm" class="text-red-600 hover:text-red-700" @click="removeKey">
                        Supprimer
                    </Button>
                </div>
                <div
                    v-else
                    class="rounded-lg border border-yellow-200 bg-yellow-50 p-4 dark:border-yellow-800 dark:bg-yellow-900/20"
                >
                    <p class="text-sm text-yellow-800 dark:text-yellow-300">
                        Aucune clé Stripe configurée — les liens de paiement ne seront pas inclus dans vos factures.
                    </p>
                </div>

                <!-- Formulaire -->
                <form @submit.prevent="submit" class="space-y-4">
                    <div class="space-y-2">
                        <Label for="payment_stripe_secret_key">
                            {{ has_payment_stripe_key ? 'Remplacer la clé secrète' : 'Clé secrète Stripe' }}
                        </Label>
                        <Input
                            id="payment_stripe_secret_key"
                            v-model="form.payment_stripe_secret_key"
                            type="password"
                            placeholder="sk_live_…"
                            autocomplete="off"
                        />
                        <InputError :message="form.errors.payment_stripe_secret_key" />
                        <p class="text-xs text-muted-foreground">
                            Trouvez votre clé dans le
                            <a href="https://dashboard.stripe.com/apikeys" target="_blank" class="underline">tableau de bord Stripe</a>
                            → Développeurs → Clés API → Clé secrète.
                            Utilisez une clé <strong>live</strong> en production.
                        </p>
                    </div>

                    <TransitionRoot
                        :show="showSuccess"
                        enter="transition ease-in-out duration-300"
                        enter-from="opacity-0"
                        enter-to="opacity-100"
                        leave="transition ease-in-out duration-300"
                        leave-from="opacity-100"
                        leave-to="opacity-0"
                    >
                        <p class="text-sm font-medium text-green-600">Clé Stripe enregistrée.</p>
                    </TransitionRoot>

                    <Button type="submit" :disabled="form.processing || !form.payment_stripe_secret_key">
                        Enregistrer la clé
                    </Button>
                </form>
            </div>
        </SettingsLayout>
    </AppLayout>
</template>
