<script setup lang="ts">
import Toast from '@/components/Toast.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, usePage } from '@inertiajs/vue3';
import { Activity, Clock, DollarSign, TrendingUp } from 'lucide-vue-next';
import { onMounted } from 'vue';

import { trans as t } from '@/composables/useTrans';
import { currentHtmlLang } from '@/composables/useTrans';
// Récupération des données via Inertia props
const page = usePage();

// Types
interface Project {
    name: string;
}

interface Stats {
    total_tasks: number;
    completed_tasks: number;
    pending_tasks: number;
    in_progress_tasks: number;
    total_hours: number;
    total_amount: number;
    paid_amount: number;
    pending_amount: number;
}

// L'objet props.stats doit être transmis depuis Laravel/Inertia
const stats = page.props.stats as Stats;
const project = page.props.project as Project;

// Breadcrumb
const breadcrumbs: BreadcrumbItem[] = [
    {
        title: t('Projets'),
        href: route('projects_manager.dashboard'),
    },
    {
        title: t('Projets'),
        href: route('project.list'),
    },
    {
        title: project.name,
    },
];

// Flash messages (optionnel)
onMounted(() => {
    const message = localStorage.getItem('flashMessage');
    const type = localStorage.getItem('flashType');
    if (message) {
        page.props.flash = { [type]: message };
        localStorage.removeItem('flashMessage');
        localStorage.removeItem('flashType');
    }
});

// Helpers
const formatCurrency = (amount?: number): string => amount?.toLocaleString(currentHtmlLang(), { style: 'currency', currency: 'CAD' }) || '$0.00';
</script>

<template>
    <Toast :flash="page.props.flash" />
    <Head :title="$t('Statistiques du projet')" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-gray-800">{{ $t('Statistiques du projet :name', { name: project.name }) }}</h2>
        </template>

        <div class="flex flex-col gap-6 p-4">
            <!-- Bloc stats principales -->
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-4">
                <div class="flex flex-col items-center rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border">
                    <Activity class="mb-2 h-6 w-6 text-green-500" />
                    <span class="text-sm text-gray-500 dark:text-gray-400">{{ $t('Nombre de tâches') }}</span>
                    <span class="mt-1 text-2xl font-bold">{{ stats.total_tasks }}</span>
                </div>
                <div class="flex flex-col items-center rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border">
                    <TrendingUp class="mb-2 h-6 w-6 text-blue-500" />
                    <span class="text-sm text-gray-500 dark:text-gray-400">{{ $t('Tâches terminées') }}</span>
                    <span class="mt-1 text-2xl font-bold">{{ stats.completed_tasks }}</span>
                </div>
                <div class="flex flex-col items-center rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border">
                    <Clock class="mb-2 h-6 w-6 text-yellow-500" />
                    <span class="text-sm text-gray-500 dark:text-gray-400">{{ $t('Tâches en attente') }}</span>
                    <span class="mt-1 text-2xl font-bold">{{ stats.pending_tasks }}</span>
                </div>
                <div class="flex flex-col items-center rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border">
                    <Activity class="mb-2 h-6 w-6 text-indigo-500" />
                    <span class="text-sm text-gray-500 dark:text-gray-400">{{ $t('Tâches en cours') }}</span>
                    <span class="mt-1 text-2xl font-bold">{{ stats.in_progress_tasks }}</span>
                </div>
            </div>

            <!-- Stats heures et montants -->
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-4">
                <div class="flex flex-col items-center rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border">
                    <Clock class="mb-2 h-6 w-6 text-indigo-500" />
                    <span class="text-sm text-gray-500 dark:text-gray-400">{{ $t('Total d\'heures estimées') }}</span>
                    <span class="text-xl font-bold">{{ stats.total_hours }}</span>
                </div>
                <div class="flex flex-col items-center rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border">
                    <DollarSign class="mb-2 h-6 w-6 text-green-600" />
                    <span class="text-sm text-gray-500 dark:text-gray-400">{{ $t('Montant total') }}</span>
                    <span class="text-xl font-bold">{{ formatCurrency(stats.total_amount) }}</span>
                </div>
                <div class="flex flex-col items-center rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border">
                    <DollarSign class="mb-2 h-6 w-6 text-yellow-500" />
                    <span class="text-sm text-gray-500 dark:text-gray-400">{{ $t('Montant à facturer') }}</span>
                    <span class="text-xl font-bold">{{ formatCurrency(stats.pending_amount) }}</span>
                </div>
                <div class="flex flex-col items-center rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border">
                    <DollarSign class="mb-2 h-6 w-6 text-green-500" />
                    <span class="text-sm text-gray-500 dark:text-gray-400">{{ $t('Montant facturé') }}</span>
                    <span class="text-xl font-bold">{{ formatCurrency(stats.paid_amount) }}</span>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
