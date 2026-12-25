<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import EducationForm from '../components/EducationForm.vue';

import { trans as t } from '@/composables/useTrans';
const breadcrumbs: BreadcrumbItem[] = [
    {
        title: t('CMS'),
        href: route('dashboard'),
    },
    {
        title: t('Diplômes'),
        href: '/dashboard/education/list',
    },
    {
        title: t('Édition'),
    },
];

const props = defineProps({
    education: {
        type: Object,
        default: () => null, // Modifier ici
    },
});
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <EducationForm :education="props.education" />
    </AppLayout>
</template>
