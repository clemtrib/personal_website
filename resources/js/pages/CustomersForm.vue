<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import CustomersForm from '../components/CustomersForm.vue';

import { trans as t } from '@/composables/useTrans';
const props = defineProps({
    customer: {
        type: Object,
        default: () => null,
    },
    rate_history: {
        type: Array,
        default: () => [],
    },
});

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'CRM',
    },
    {
        title: t('Clients'),
        href: '/dashboard/customers/list',
    },
    {
        title: props.customer?.id ? t('Modification') : t('Nouveau'),
    },
];
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <CustomersForm :customer="props.customer" :rate_history="props.rate_history" />
    </AppLayout>
</template>
