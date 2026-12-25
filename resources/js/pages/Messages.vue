<script setup lang="ts">
import PageHeader from '@/components/layout/PageHeader.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import MessagesList from '../components/MessagesList.vue';
import Toast from '../components/Toast.vue';

import { trans as t } from '@/composables/useTrans';
const breadcrumbs: BreadcrumbItem[] = [
    {
        title: t('CMS'),
        href: route('dashboard'),
    },
    {
        title: t('Messages'),
        href: '/dashboard/messages/list',
    },
];

// Récupération des props envoyées par Inertia
const page = usePage();
const messages = computed(() => page.props.messages);
</script>

<template>
    <Toast :flash="page.props.flash" />
    <Head :title="$t('Messages')" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-col gap-4 p-4">
            <PageHeader :title="$t('Messages')" :description="$t('Messages reçus par le formulaire de contact.')" />
            <MessagesList :messages="messages" />
        </div>
    </AppLayout>
</template>
