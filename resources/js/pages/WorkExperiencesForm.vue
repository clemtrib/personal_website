<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import WorkExperiencesForm from '../components/WorkExperiencesForm.vue';

import { trans as t } from '@/composables/useTrans';
const breadcrumbs: BreadcrumbItem[] = [
    {
        title: t('CMS'),
        href: route('dashboard'),
    },
    {
        title: t('Expériences'),
        href: '/dashboard/experiences/list',
    },
    {
        title: t('Édition'),
    },
];

const props = defineProps({
    experience: {
        type: Object,
        default: () => null, // Modifier ici
    },
});
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <WorkExperiencesForm :experience="props.experience" />
    </AppLayout>
</template>
