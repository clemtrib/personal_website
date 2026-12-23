<script setup lang="ts">
import { Head } from '@inertiajs/vue3';

import AppearanceTabs from '@/components/AppearanceTabs.vue';
import HeadingSmall from '@/components/HeadingSmall.vue';
import { type BreadcrumbItem } from '@/types';

import AppLayout from '@/layouts/AppLayout.vue';
import SettingsLayout from '@/layouts/settings/Layout.vue';

import { trans as t } from '@/composables/useTrans';
const breadcrumbItems: BreadcrumbItem[] = [
    {
        title: t('Paramètres d\'apparence'),
        href: '/settings/appearance',
    },
];
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbItems">
        <Head :title="$t('Paramètres d\'apparence')" />

        <SettingsLayout>
            <div class="space-y-6">
                <HeadingSmall :title="$t('Paramètres d\'apparence')" :description="$t('Modifiez l\'apparence de votre compte')" />
                <AppearanceTabs />
            </div>
        </SettingsLayout>
    </AppLayout>
</template>
