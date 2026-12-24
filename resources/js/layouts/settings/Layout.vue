<script setup lang="ts">
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import { Separator } from '@/components/ui/separator';
import { type NavItem } from '@/types';
import { Link } from '@inertiajs/vue3';

import { trans as t } from '@/composables/useTrans';
const sidebarNavItems: NavItem[] = [
    {
        title: t('Profil'),
        href: '/settings/profile',
    },
    {
        title: t('Mot de passe'),
        href: '/settings/password',
    },
    {
        title: t('Double authentification'),
        href: '/settings/two-factor',
    },
    {
        title: t('Apparence'),
        href: '/settings/appearance',
    },
    {
        title: t('Facturation'),
        href: '/settings/billing',
    },
    {
        title: t('Répertoire freelance'),
        href: '/settings/freelancer',
    },
    {
        title: t('Page publique'),
        href: '/settings/template',
    },
    {
        title: t('Abonnement'),
        href: '/settings/subscription',
    },
    {
        title: t('Paiement Stripe'),
        href: '/settings/payment',
    },
];

const currentPath = window.location.pathname;
</script>

<template>
    <div class="px-4 py-6">
        <Heading :title="$t('Paramètres')" :description="$t('Gérez votre profil et les paramètres de votre compte')" />

        <div class="flex flex-col space-y-8 md:space-y-0 lg:flex-row lg:space-x-12 lg:space-y-0">
            <aside class="w-full max-w-xl lg:w-48">
                <nav class="flex flex-col space-x-0 space-y-1">
                    <Button
                        v-for="item in sidebarNavItems"
                        :key="item.href"
                        variant="ghost"
                        :class="['w-full justify-start', { 'bg-muted': currentPath === item.href }]"
                        as-child
                    >
                        <Link :href="item.href">
                            {{ item.title }}
                        </Link>
                    </Button>
                </nav>
            </aside>

            <Separator class="my-6 md:hidden" />

            <div class="flex-1 md:max-w-2xl">
                <section class="max-w-xl space-y-12">
                    <slot />
                </section>
            </div>
        </div>
    </div>
</template>
