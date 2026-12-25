<script setup lang="ts">
import EmptyState from '@/components/layout/EmptyState.vue';
import PageHeader from '@/components/layout/PageHeader.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { Activity, CalendarClock, Clock, DollarSign, ListTodo, TrendingUp } from 'lucide-vue-next';
import { onMounted } from 'vue';
import Toast from '../../components/Toast.vue';

import { currentHtmlLang, trans as t } from '@/composables/useTrans';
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

interface Project {
    id: number;
    name: string;
    customer?: { id: number; name: string } | null;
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

withDefaults(defineProps<Props>(), {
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
            return 'bg-green-100 text-green-800 dark:bg-green-900/40 dark:text-green-200';
        case 'pending':
            return 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/40 dark:text-yellow-200';
        default:
            return 'bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-200';
    }
};

const statusLabels: Record<string, string> = {
    pending: t('En attente'),
    in_progress: t('En cours'),
    completed: t('Terminé'),
    cancelled: t('Annulé'),
};
const statusLabel = (status: string) => statusLabels[status] ?? status;

const getPaymentStatusClass = (paymentStatus: string): string => {
    return paymentStatus === 'paid'
        ? 'bg-green-100 text-green-800 dark:bg-green-900/40 dark:text-green-200'
        : 'bg-red-100 text-red-800 dark:bg-red-900/40 dark:text-red-200';
};
</script>

<template>
    <Toast :flash="page.props.flash" />
    <Head :title="$t('Projets')" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-col gap-4 p-4">
            <PageHeader :title="$t('Projets')" :description="$t('Vue d’ensemble de vos projets, tâches et échéances.')" />

            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div class="rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border">
                    <p class="flex items-center gap-2 text-sm text-muted-foreground"><Activity class="h-4 w-4" /> {{ $t('Projets actifs') }}</p>
                    <p class="mt-1 text-2xl font-bold">{{ stats.active_projects }}/{{ stats.total_projects }}</p>
                </div>
                <div class="rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border">
                    <p class="flex items-center gap-2 text-sm text-muted-foreground"><TrendingUp class="h-4 w-4" /> {{ $t('Tâches terminées') }}</p>
                    <p class="mt-1 text-2xl font-bold">{{ stats.completed_tasks }}/{{ stats.total_tasks }}</p>
                </div>
                <div class="rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border">
                    <p class="flex items-center gap-2 text-sm text-muted-foreground"><DollarSign class="h-4 w-4" /> {{ $t('Montant facturé') }}</p>
                    <p class="mt-1 text-2xl font-bold">{{ formatCurrency(stats.total_revenue) }}</p>
                    <p class="text-xs text-muted-foreground">{{ $t('Tâches déjà reprises sur une facture') }}</p>
                </div>
                <div class="rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border">
                    <p class="flex items-center gap-2 text-sm text-muted-foreground"><Clock class="h-4 w-4" /> {{ $t('Reste à facturer') }}</p>
                    <p class="mt-1 text-2xl font-bold">{{ formatCurrency(stats.pending_payments) }}</p>
                    <p class="text-xs text-muted-foreground">{{ $t('Tâches pas encore facturées') }}</p>
                </div>
            </div>

            <section class="flex flex-col gap-3">
                <h2 class="text-sm font-semibold">{{ $t('Tâches récentes') }}</h2>
                <EmptyState v-if="!recent_tasks.length" :icon="ListTodo" :text="$t('Aucune tâche pour l\'instant.')" />
                <div v-else class="overflow-x-auto rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
                    <table class="w-full text-sm">
                        <thead class="bg-muted/50 text-left text-xs uppercase text-muted-foreground">
                            <tr>
                                <th class="px-4 py-3">{{ $t('Tâche') }}</th>
                                <th class="px-4 py-3">{{ $t('Projet') }}</th>
                                <th class="px-4 py-3">{{ $t('Client') }}</th>
                                <th class="px-4 py-3">{{ $t('Statut') }}</th>
                                <th class="px-4 py-3">{{ $t('Équipe') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="task in recent_tasks" :key="task.id" class="border-t">
                                <td class="px-4 py-3">
                                    <Link :href="route('task.view', task.id)" class="font-medium hover:underline">{{ task.name }}</Link>
                                </td>
                                <td class="px-4 py-3 text-muted-foreground">{{ task.project?.name }}</td>
                                <td class="px-4 py-3 text-muted-foreground">{{ task.project?.customer?.name || '—' }}</td>
                                <td class="px-4 py-3">
                                    <span :class="getStatusClass(task.status)" class="rounded-full px-2.5 py-0.5 text-xs font-medium">{{
                                        statusLabel(task.status)
                                    }}</span>
                                </td>
                                <td class="px-4 py-3">
                                    <div v-for="user in task.users" :key="user.id">
                                        {{ user.name }}
                                        <span v-if="user.pivot?.role === 'responsible'" class="text-xs text-muted-foreground">{{
                                            $t('(Responsable)')
                                        }}</span>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="flex flex-col gap-3">
                <h2 class="text-sm font-semibold">{{ $t('Échéances à venir (7 jours)') }}</h2>
                <EmptyState v-if="!upcoming_deadlines.length" :icon="CalendarClock" :text="$t('Aucune échéance dans les 7 prochains jours.')" />
                <div v-else class="grid gap-3 md:grid-cols-2">
                    <div
                        v-for="task in upcoming_deadlines"
                        :key="task.id"
                        class="rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border"
                    >
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <Link :href="route('task.view', task.id)" class="font-semibold hover:underline">{{ task.name }}</Link>
                                <p class="text-sm text-muted-foreground">
                                    {{ task.project?.name
                                    }}<template v-if="task.project?.customer?.name"> · {{ task.project.customer.name }}</template>
                                </p>
                            </div>
                            <span class="shrink-0 text-sm text-red-600 dark:text-red-400">{{ formatDate(task.due_date) }}</span>
                        </div>
                        <div class="mt-2 flex items-center gap-2">
                            <span :class="getStatusClass(task.status)" class="rounded-full px-2.5 py-0.5 text-xs font-medium">{{
                                statusLabel(task.status)
                            }}</span>
                            <span
                                v-if="task.payment_status"
                                :class="getPaymentStatusClass(task.payment_status)"
                                class="rounded-full px-2.5 py-0.5 text-xs font-medium"
                            >
                                {{ task.payment_status === 'paid' ? $t('Payé') : $t('En attente') }}
                            </span>
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </AppLayout>
</template>
