<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import HobbiesForm from '../components/HobbiesForm.vue';

import { trans as t } from '@/composables/useTrans';
const breadcrumbs: BreadcrumbItem[] = [
    {
        title: t('CMS'),
        href: route('dashboard'),
    },
    {
        title: t('Loisirs'),
        href: '/dashboard/hobbies/list',
    },
    {
        title: t('Édition'),
    },
];

const props = defineProps({
    hobby: {
        type: Object,
        default: () => null, // Modifier ici
    },
});
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <HobbiesForm :hobby="props.hobby" />
    </AppLayout>
</template>
