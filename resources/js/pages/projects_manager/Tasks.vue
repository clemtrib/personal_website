<script setup lang="ts">
import PageHeader from '@/components/layout/PageHeader.vue';
import Toast from '@/components/Toast.vue';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { CirclePlus } from 'lucide-vue-next';
import { onMounted } from 'vue';
import TasksKanban from '../../components/TasksKanban.vue';

import { trans as t } from '@/composables/useTrans';
const breadcrumbs: BreadcrumbItem[] = [
    {
        title: t('Projets'),
        href: route('projects_manager.dashboard'),
    },
    {
        title: t('Tâches à effectuer'),
        href: route('task.list'),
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

const handleStatusChange = async (taskId: number, newStatus: string) => {
    await router.post(
        `/projects_manager/tasks/${taskId}/update-status`,
        { status: newStatus },
        {
            preserveScroll: true,
            onError: (errors) => {
                console.error(errors);
            },
        },
    );
};
</script>

<template>
    <Toast :flash="$page.props.flash" />
    <Head :title="$t('Tâches à effectuer')" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-[calc(100vh-120px)] flex-col gap-4 p-4">
            <PageHeader :title="$t('Tâches à effectuer')" :description="$t('Glissez une tâche d’une colonne à l’autre pour changer son statut.')">
                <Button as-child>
                    <Link :href="route('task.create')"><CirclePlus class="h-4 w-4" /> {{ $t('Nouvelle tâche') }}</Link>
                </Button>
            </PageHeader>
            <div class="min-h-0 flex-1">
                <TasksKanban :tasks="tasks" @status-change="handleStatusChange" />
            </div>
        </div>
    </AppLayout>
</template>
