<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import BillsForm from '../components/BillsForm.vue';

import { trans as t } from '@/composables/useTrans';
const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'CRM',
    },
    {
        title: t('Facturation'),
        href: route('bills'),
    },
    {
        title: t('Nouvelle facture'),
    },
];

const page = usePage();
const customers = computed(() => page.props.customers);
const defaultLabel = computed(() => (page.props as any).default_label ?? null);
const prefill = computed(() => (page.props as any).prefill ?? null);
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <BillsForm :customers="customers" :default_label="defaultLabel" :prefill="prefill" />
    </AppLayout>
</template>
