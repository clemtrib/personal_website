<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, usePage } from '@inertiajs/vue3';
import { CirclePlus } from 'lucide-vue-next';
import { computed, onMounted, ref } from 'vue';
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

// État de la modale
const showDeleteModal = ref(false);
const objectIdToDelete = ref<number | null>(null);

const openDeleteModal = (id: number) => {
    objectIdToDelete.value = id;
    showDeleteModal.value = true;
};

const closeDeleteModal = () => {
    showDeleteModal.value = false;
    objectIdToDelete.value = null;
};

const page = usePage();
const bills = computed(() => page.props.bills);
const customers = computed(() => page.props.customers);
const filters = computed(() => page.props.filters);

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
    <!-- Alert -->
    <div v-if="showAlert" class="fixed right-4 top-4 rounded border-green-400 bg-green-100 px-4 py-3 text-green-700">
        {{ $page.props.flash.success }}
    </div>

    <Head :title="$t('Tasks')" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-auto min-h-[50px] flex-col gap-4 rounded-xl p-4">
            <div class="relative h-full overflow-hidden rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
                <a :href="route('task.create')" class="flex items-center gap-x-3 rounded-lg px-3 py-2 text-sm font-medium hover:bg-accent">
                    <component :is="CirclePlus" />
                    <span>{{ $t('Ajouter') }}</span>
                </a>
            </div>
        </div>
        <!-- Liste des clients -->
        <div class="flex flex-1 flex-col gap-4 rounded-xl p-4 h-[calc(100vh-200px)]">
            <div class="relative flex-1 rounded-xl border border-sidebar-border/70 dark:border-sidebar-border p-4 h-full">
                <TasksKanban :tasks="tasks" @status-change="handleStatusChange" />
            </div>
        </div>
    </AppLayout>
</template>
