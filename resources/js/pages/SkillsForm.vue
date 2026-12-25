<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import SkillsForm from '../components/SkillsForm.vue';

import { trans as t } from '@/composables/useTrans';
const breadcrumbs: BreadcrumbItem[] = [
    {
        title: t('CMS'),
        href: route('dashboard'),
    },
    {
        title: t('Compétences'),
        href: '/dashboard/skills/list',
    },
    {
        title: t('Édition'),
    },
];

const props = defineProps({
    skill: {
        type: Object,
        default: () => null, // Modifier ici
    },
});
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <SkillsForm :skill="props.skill" />
    </AppLayout>
</template>
