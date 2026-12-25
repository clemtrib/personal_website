<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import PagesForm from '../components/PagesForm.vue';

import { trans as t } from '@/composables/useTrans';
const breadcrumbs: BreadcrumbItem[] = [
    {
        title: t('CMS'),
        href: route('dashboard'),
    },
    {
        title: t('Pages'),
        href: '/dashboard/pages/list',
    },
    {
        title: t('Édition'),
    },
];

const props = defineProps({
    page: {
        type: Object,
        default: () => null, // Modifier ici
    },
});
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <PagesForm :page="props.page" />
    </AppLayout>
</template>
