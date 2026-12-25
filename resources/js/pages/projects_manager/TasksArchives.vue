<script setup lang="ts">
import EmptyState from '@/components/layout/EmptyState.vue';
import PageHeader from '@/components/layout/PageHeader.vue';
import Toast from '@/components/Toast.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { Archive } from 'lucide-vue-next';
import { onMounted } from 'vue';

import { trans as t } from '@/composables/useTrans';
const breadcrumbs: BreadcrumbItem[] = [
    {
        title: t('Projets'),
        href: route('projects_manager.dashboard'),
    },
    {
        title: t('Tâches facturées'),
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

interface Task {
    id: number;
    name: string;
    status: string;
}

interface Project {
    id: number;
    name: string;
}

interface User {
    id: number;
    name: string;
}

interface Props {
    tasks: Task[];
    projects: Project[];
    users: User[];
}

defineProps<Props>();
</script>

<template>
    <Toast :flash="$page.props.flash" />
    <Head :title="$t('Tâches facturées')" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-col gap-4 p-4">
            <PageHeader :title="$t('Tâches facturées')" :description="$t('Tâches déjà reprises sur une facture.')" />

            <EmptyState v-if="!tasks.length" :icon="Archive" :text="$t('Aucune tâche facturée pour l\'instant.')" />
            <div v-else class="overflow-x-auto rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
                <table class="w-full text-sm">
                    <thead class="bg-muted/50 text-left text-xs uppercase text-muted-foreground">
                        <tr>
                            <th class="px-4 py-3">{{ $t('Tâche') }}</th>
                            <th class="px-4 py-3">{{ $t('Projet') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="task in tasks" :key="task.id" class="border-t">
                            <td class="px-4 py-3">
                                <Link :href="route('task.view', task.id)" class="font-medium hover:underline">{{ task.name }}</Link>
                            </td>
                            <td class="px-4 py-3 text-muted-foreground">{{ task.project?.name }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </AppLayout>
</template>
