<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

import HeadingSmall from '@/components/HeadingSmall.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

import { trans as t } from '@/composables/useTrans';
interface User { id: number; name: string; email: string; }

const props = defineProps<{
    user: User;
    has_payment_stripe_key: boolean;
    payment_stripe_key_hint: string | null;
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: t('Admin'), href: '/admin/users' },
    { title: t('Utilisateurs'), href: '/admin/users' },
    { title: props.user.name },
];

const form = useForm({ payment_stripe_secret_key: '' });

const showSuccess = ref(false);

const submit = () => {
    form.patch(`/admin/users/${props.user.id}/payment`, {
        onSuccess: () => {
            form.reset();
            showSuccess.value = true;
            setTimeout(() => (showSuccess.value = false), 3000);
        },
    });
};

const removeKey = () => {
    if (!confirm(t('Supprimer la clé Stripe de :name ?', { name: props.user.name }))) return;
    form.delete(`/admin/users/${props.user.id}/payment`, {
        onSuccess: () => {
            showSuccess.value = true;
            setTimeout(() => (showSuccess.value = false), 3000);
        },
    });
};
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head :title="`Stripe — ${user.name}`" />

        <div class="flex h-full flex-1 flex-col gap-4 rounded-xl p-4">
            <div class="mx-auto w-full max-w-xl rounded-xl border border-sidebar-border/70 bg-card p-6 dark:border-sidebar-border">
                <HeadingSmall
                    :title="`Paiement Stripe — ${user.name}`"
                    :description="user.email"
                />

                <div class="mt-6 space-y-6">
                    <!-- Statut -->
                    <div
                        v-if="has_payment_stripe_key"
                        class="flex items-center justify-between rounded-lg border border-green-200 bg-green-50 p-4 dark:border-green-800 dark:bg-green-900/20"
                    >
                        <div>
                            <p class="text-sm font-medium text-green-800 dark:text-green-300">{{ $t('Stripe configuré') }}</p>
                            <p class="mt-0.5 font-mono text-xs text-green-600 dark:text-green-400">{{ payment_stripe_key_hint }}</p>
                        </div>
                        <Button variant="ghost" size="sm" class="text-red-600 hover:text-red-700" @click="removeKey">
                            {{ $t('Supprimer') }}
                        </Button>
                    </div>
                    <div v-else class="rounded-lg border border-yellow-200 bg-yellow-50 p-4 dark:border-yellow-800 dark:bg-yellow-900/20">
                        <p class="text-sm text-yellow-800 dark:text-yellow-300">{{ $t('Aucune clé Stripe configurée pour cet utilisateur.') }}</p>
                    </div>

                    <!-- Formulaire -->
                    <form @submit.prevent="submit" class="space-y-4">
                        <div class="space-y-2">
                            <Label for="key">{{ has_payment_stripe_key ? $t('Remplacer la clé') : $t('Clé secrète Stripe') }}</Label>
                            <Input
                                id="key"
                                v-model="form.payment_stripe_secret_key"
                                type="password"
                                :placeholder="$t('sk_live_…')"
                                autocomplete="off"
                            />
                            <InputError :message="form.errors.payment_stripe_secret_key" />
                        </div>

                        <p v-if="showSuccess" class="text-sm font-medium text-green-600">{{ $t('Clé enregistrée.') }}</p>

                        <div class="flex gap-3">
                            <Button type="submit" :disabled="form.processing || !form.payment_stripe_secret_key">
                                {{ $t('Enregistrer') }}
                            </Button>
                            <Button variant="outline" as="a" href="/admin/users">{{ $t('Retour') }}</Button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
