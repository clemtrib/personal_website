<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { Activity, Clock, DollarSign, TrendingUp } from 'lucide-vue-next';
import { onMounted } from 'vue';
import Toast from '../../components/Toast.vue';

import { trans as t } from '@/composables/useTrans';
import { currentHtmlLang } from '@/composables/useTrans';
const breadcrumbs: BreadcrumbItem[] = [
    {
        title: t('Projets'),
        href: route('projects_manager.dashboard'),
    },
    {
        title: t('Tableau de bord'),
    },
];

const page = usePage();

onMounted(async () => {
    const message = localStorage.getItem('flashMessage');
    const type = localStorage.getItem('flashType');
    if (message) {
        page.props.flash = {
            [type]: message,
        };
        localStorage.removeItem('flashMessage');
        localStorage.removeItem('flashType');
    }
});

// Définition des types
interface Company {
    id: number;
    company_name: string;
}

interface Project {
    id: number;
    name: string;
    company?: Company;
}

interface User {
    id: number;
    name: string;
    pivot?: {
        role: string;
    };
}

interface Task {
    id: number;
    name: string;
    status: string;
    due_date: string;
    payment_status?: string;
    total_amount?: number;
    project?: Project;
    users?: User[];
}

interface Stats {
    total_projects: number;
    active_projects: number;
    total_tasks: number;
    completed_tasks: number;
    pending_tasks: number;
    overdue_tasks: number;
    total_revenue: number;
    pending_payments: number;
}

// Props
interface Props {
    stats: Stats;
    recent_tasks?: Task[];
    upcoming_deadlines?: Task[];
}

const props = withDefaults(defineProps<Props>(), {
    recent_tasks: () => [],
    upcoming_deadlines: () => [],
});

// Méthodes
const formatCurrency = (amount?: number): string => {
    return (
        amount?.toLocaleString(currentHtmlLang(), {
            style: 'currency',
            currency: 'CAD',
        }) || '$0.00'
    );
};

const formatDate = (dateString: string): string => {
    return new Date(dateString).toLocaleDateString();
};

const getStatusClass = (status: string): string => {
    switch (status) {
        case 'completed':
            return 'bg-green-100 text-green-800 dark:bg-green-800 dark:text-green-100';
        case 'pending':
            return 'bg-yellow-100 text-yellow-800 dark:bg-yellow-800 dark:text-yellow-100';
        default:
            return 'bg-blue-100 text-blue-800 dark:bg-blue-800 dark:text-blue-100';
    }
};

const getPaymentStatusClass = (paymentStatus: string): string => {
    return paymentStatus === 'paid'
        ? 'bg-green-100 text-green-800 dark:bg-green-800 dark:text-green-100'
        : 'bg-red-100 text-red-800 dark:bg-red-800 dark:text-red-100';
};
</script>

<template>
    <Toast :flash="page.props.flash" />
    <Head :title="$t('Dashboard')" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-gray-800">{{ $t('Dashboard') }}</h2>
        </template>

        <div class="flex h-full flex-1 flex-col gap-4 rounded-xl p-4">
            <!-- Section Statistiques -->
            <div class="grid auto-rows-min gap-4 md:grid-cols-4">
                <div class="relative overflow-hidden rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border">
                    <h3 class="mb-2 flex items-center text-sm text-gray-500 dark:text-gray-400">
                        <Activity class="mr-2 h-4 w-4" />
                        {{ $t('Projets actifs') }}
                    </h3>
                    <p class="text-2xl font-bold">{{ stats.active_projects }}/{{ stats.total_projects }}</p>
                </div>
                <div class="relative overflow-hidden rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border">
                    <h3 class="mb-2 flex items-center text-sm text-gray-500 dark:text-gray-400">
                        <TrendingUp class="mr-2 h-4 w-4" />
                        {{ $t('Tâches terminées') }}
                    </h3>
                    <p class="text-2xl font-bold">{{ stats.completed_tasks }}/{{ stats.total_tasks }}</p>
                </div>
                <div class="relative overflow-hidden rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border">
                    <h3 class="mb-2 flex items-center text-sm text-gray-500 dark:text-gray-400">
                        <DollarSign class="mr-2 h-4 w-4" />
                        {{ $t('Montant facturé') }}
                    </h3>
                    <p class="text-2xl font-bold">
                        {{ formatCurrency(stats.total_revenue) }}
                    </p>
                </div>
                <div class="relative overflow-hidden rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border">
                    <h3 class="mb-2 flex items-center text-sm text-gray-500 dark:text-gray-400">
                        <Clock class="mr-2 h-4 w-4" />
                        {{ $t('Encaissements en attente') }}
                    </h3>
                    <p class="text-2xl font-bold">
                        {{ formatCurrency(stats.pending_payments) }}
                    </p>
                </div>
            </div>

            <!-- Tâches récentes -->
            <div class="relative overflow-hidden rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border">
                <h3 class="mb-4 text-xl font-medium">{{ $t('Tâches récentes') }}</h3>
                <div class="overflow-auto">
                    <table class="w-full border border-gray-200 dark:border-gray-600">
                        <thead class="bg-gray-100 dark:bg-gray-700">
                            <tr>
                                <th class="px-4 py-2 text-left">{{ $t('Tâche') }}</th>
                                <th class="px-4 py-2 text-left">{{ $t('Projet') }}</th>
                                <th class="px-4 py-2 text-left">{{ $t('Client') }}</th>
                                <th class="px-4 py-2 text-left">{{ $t('Statut') }}</th>
                                <th class="px-4 py-2 text-left">{{ $t('Équipe') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="task in recent_tasks"
                                :key="task.id"
                                class="border-t border-gray-200 hover:bg-gray-50 dark:border-gray-600 dark:hover:bg-gray-800"
                            >
                                <td class="px-4 py-2">
                                    <Link :href="route('task.view', task.id)" class="text-gray-500 dark:text-green-400">
                                        {{ task.name }}
                                    </Link>
                                </td>
                                <td class="px-4 py-2">{{ task.project?.name }}</td>
                                <td class="px-4 py-2">{{ task.project?.customer?.name }}</td>
                                <td class="px-4 py-2">
                                    <span :class="getStatusClass(task.status)" class="rounded px-2 py-1 text-xs">
                                        {{ task.status }}
                                    </span>
                                </td>
                                <td class="px-4 py-2">
                                    <div v-for="user in task.users" :key="user.id" class="block">
                                        {{ user.name }}
                                        <span v-if="user.pivot?.role === 'responsible'" class="text-xs text-gray-500"> {{ $t('(Responsable)') }} </span>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Échéances à venir -->
            <div class="relative overflow-hidden rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border">
                <h3 class="mb-4 text-xl font-medium">{{ $t('Échéances à venir (7 jours)') }}</h3>
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <div v-for="task in upcoming_deadlines" :key="task.id" class="rounded border border-gray-200 p-4 dark:border-gray-600">
                        <div class="flex items-start justify-between">
                            <div>
                                <h4 class="font-semibold">{{ task.name }}</h4>
                                <p class="text-sm text-gray-600 dark:text-gray-400">
                                    {{ task.project?.name }} - {{ task.project?.company?.company_name }}
                                </p>
                            </div>
                            <span class="text-sm text-red-600 dark:text-red-400">
                                {{ formatDate(task.due_date) }}
                            </span>
                        </div>
                        <div class="mt-2 flex items-center gap-2">
                            <span :class="getStatusClass(task.status)" class="rounded px-2 py-1 text-xs">
                                {{ task.status }}
                            </span>
                            <span v-if="task.payment_status" :class="getPaymentStatusClass(task.payment_status)" class="rounded px-2 py-1 text-xs">
                                {{ task.payment_status === 'paid' ? $t('Payé') : $t('En attente') }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
