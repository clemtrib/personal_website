<script setup lang="ts">
import PageHeader from '@/components/layout/PageHeader.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link } from '@inertiajs/vue3';
import { CheckCircle, XCircle } from 'lucide-vue-next';

import { trans as t } from '@/composables/useTrans';
const breadcrumbs: BreadcrumbItem[] = [{ title: t('Admin'), href: '/admin/users' }, { title: t('Utilisateurs') }];

interface User {
    id: number;
    name: string;
    email: string;
    is_admin: boolean;
    on_trial: boolean;
    subscribed: boolean;
    trial_ends_at: string | null;
    onboarding_completed_at: string | null;
    created_at: string;
    has_stripe: boolean;
}

defineProps<{ users: User[] }>();
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head :title="$t('Utilisateurs')" />

        <div class="flex flex-col gap-4 p-4">
            <PageHeader
                :title="$t('Utilisateurs (:count)', { count: users.length })"
                :description="$t('Comptes inscrits, abonnement et configuration Stripe.')"
            />
            <div class="rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-muted/50 text-xs uppercase text-muted-foreground">
                            <tr>
                                <th class="px-4 py-3 text-left">{{ $t('Nom') }}</th>
                                <th class="px-4 py-3 text-left">Email</th>
                                <th class="px-4 py-3 text-center">{{ $t('Admin') }}</th>
                                <th class="px-4 py-3 text-center">{{ $t('Statut') }}</th>
                                <th class="px-4 py-3 text-center">{{ $t('Onboarding') }}</th>
                                <th class="px-4 py-3 text-center">{{ $t('Stripe paiement') }}</th>
                                <th class="px-4 py-3 text-left">{{ $t('Inscrit le') }}</th>
                                <th class="px-4 py-3"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y border-t">
                            <tr v-for="user in users" :key="user.id">
                                <td class="px-4 py-3 font-medium">{{ user.name }}</td>
                                <td class="px-4 py-3 text-muted-foreground">{{ user.email }}</td>
                                <td class="px-4 py-3 text-center">
                                    <span
                                        v-if="user.is_admin"
                                        class="rounded-full bg-purple-100 px-2 py-0.5 text-xs font-medium text-purple-700 dark:bg-purple-900/30 dark:text-purple-300"
                                        >{{ $t('Admin') }}</span
                                    >
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <span
                                        v-if="user.subscribed"
                                        class="rounded-full bg-green-100 px-2 py-0.5 text-xs font-medium text-green-700 dark:bg-green-900/30 dark:text-green-300"
                                        >{{ $t('Abonné') }}</span
                                    >
                                    <span
                                        v-else-if="user.on_trial"
                                        class="rounded-full bg-blue-100 px-2 py-0.5 text-xs font-medium text-blue-700 dark:bg-blue-900/30 dark:text-blue-300"
                                    >
                                        {{ $t("Essai jusqu'au :trial_ends_at", { trial_ends_at: user.trial_ends_at }) }}
                                    </span>
                                    <span
                                        v-else
                                        class="rounded-full bg-gray-100 px-2 py-0.5 text-xs font-medium text-gray-600 dark:bg-gray-800 dark:text-gray-400"
                                        >{{ $t('Inactif') }}</span
                                    >
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <CheckCircle v-if="user.onboarding_completed_at" class="mx-auto h-4 w-4 text-green-500" />
                                    <XCircle v-else class="mx-auto h-4 w-4 text-muted-foreground" />
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <CheckCircle v-if="user.has_stripe" class="mx-auto h-4 w-4 text-green-500" />
                                    <XCircle v-else class="mx-auto h-4 w-4 text-muted-foreground" />
                                </td>
                                <td class="px-4 py-3 text-muted-foreground">{{ user.created_at }}</td>
                                <td class="px-4 py-3">
                                    <Link
                                        :href="`/admin/users/${user.id}/payment`"
                                        class="text-xs text-primary underline underline-offset-4 hover:text-primary/80"
                                    >
                                        {{ $t('Config. Stripe') }}
                                    </Link>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
