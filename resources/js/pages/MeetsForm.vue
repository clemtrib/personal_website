<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import MeetsForm from '../components/MeetsForm.vue';

import { trans as t } from '@/composables/useTrans';
const breadcrumbs: BreadcrumbItem[] = [
    {
        title: t('CMS'),
        href: route('dashboard'),
    },
    {
        title: t('Rencontres'),
        href: '/dashboard/meets/list',
    },
    {
        title: t('Édition'),
    },
];

const props = defineProps({
    meet: {
        type: Object,
        default: () => null, // Modifier ici
    },
});
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <MeetsForm :meet="props.meet" />
    </AppLayout>
</template>
