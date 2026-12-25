<script setup lang="ts">
import PageHeader from '@/components/layout/PageHeader.vue';
import Toast from '@/components/Toast.vue';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { Activity, Clock, DollarSign, Pencil, TrendingUp } from 'lucide-vue-next';
import { onMounted } from 'vue';

import { currentHtmlLang, trans as t } from '@/composables/useTrans';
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
        <div class="flex flex-col gap-4 p-4">
            <PageHeader :title="project.name" :description="$t('Statistiques du projet')">
                <Button variant="outline" as-child>
                    <Link :href="route('project.show', project.id)"><Pencil class="h-4 w-4" /> {{ $t('Modifier') }}</Link>
                </Button>
            </PageHeader>

            <h2 class="text-sm font-semibold">{{ $t('Tâches') }}</h2>
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div class="rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border">
                    <p class="flex items-center gap-2 text-sm text-muted-foreground">
                        <Activity class="h-4 w-4 text-green-500" /> {{ $t('Nombre de tâches') }}
                    </p>
                    <p class="mt-1 text-2xl font-bold">{{ stats.total_tasks }}</p>
                </div>
                <div class="rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border">
                    <p class="flex items-center gap-2 text-sm text-muted-foreground">
                        <TrendingUp class="h-4 w-4 text-blue-500" /> {{ $t('Tâches terminées') }}
                    </p>
                    <p class="mt-1 text-2xl font-bold">{{ stats.completed_tasks }}</p>
                </div>
                <div class="rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border">
                    <p class="flex items-center gap-2 text-sm text-muted-foreground">
                        <Clock class="h-4 w-4 text-yellow-500" /> {{ $t('Tâches en attente') }}
                    </p>
                    <p class="mt-1 text-2xl font-bold">{{ stats.pending_tasks }}</p>
                </div>
                <div class="rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border">
                    <p class="flex items-center gap-2 text-sm text-muted-foreground">
                        <Activity class="h-4 w-4 text-indigo-500" /> {{ $t('Tâches en cours') }}
                    </p>
                    <p class="mt-1 text-2xl font-bold">{{ stats.in_progress_tasks }}</p>
                </div>
            </div>

            <h2 class="text-sm font-semibold">{{ $t('Heures et montants') }}</h2>
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div class="rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border">
                    <p class="flex items-center gap-2 text-sm text-muted-foreground">
                        <Clock class="h-4 w-4 text-indigo-500" /> {{ $t("Total d'heures estimées") }}
                    </p>
                    <p class="mt-1 text-2xl font-bold">{{ stats.total_hours }}</p>
                </div>
                <div class="rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border">
                    <p class="flex items-center gap-2 text-sm text-muted-foreground">
                        <DollarSign class="h-4 w-4 text-green-600" /> {{ $t('Montant total') }}
                    </p>
                    <p class="mt-1 text-2xl font-bold">{{ formatCurrency(stats.total_amount) }}</p>
                </div>
                <div class="rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border">
                    <p class="flex items-center gap-2 text-sm text-muted-foreground">
                        <DollarSign class="h-4 w-4 text-yellow-500" /> {{ $t('Montant à facturer') }}
                    </p>
                    <p class="mt-1 text-2xl font-bold">{{ formatCurrency(stats.pending_amount) }}</p>
                </div>
                <div class="rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border">
                    <p class="flex items-center gap-2 text-sm text-muted-foreground">
                        <DollarSign class="h-4 w-4 text-green-500" /> {{ $t('Montant facturé') }}
                    </p>
                    <p class="mt-1 text-2xl font-bold">{{ formatCurrency(stats.paid_amount) }}</p>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
