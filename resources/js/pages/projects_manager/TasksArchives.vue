<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { CirclePlus } from 'lucide-vue-next';
import { computed, onMounted, ref } from 'vue';

import { trans as t } from '@/composables/useTrans';
const breadcrumbs: BreadcrumbItem[] = [
    {
        title: t('Projets'),
        href: route('projects_manager.dashboard'),
    },
    {
        title: t('Tâches facturées')
    }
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
</script>

<template>
    <!-- Alert -->
    <div v-if="showAlert" class="fixed right-4 top-4 rounded border-green-400 bg-green-100 px-4 py-3 text-green-700">
        {{ $page.props.flash.success }}
    </div>

    <Head :title="$t('Tâches facturées')" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-auto min-h-[50px] flex-col gap-4 rounded-xl p-4">
            <div class="relative h-full overflow-hidden rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
                <a :href="route('task.create')" class="flex items-center gap-x-3 rounded-lg px-3 py-2 text-sm font-medium hover:bg-accent">
                    <component :is="CirclePlus" />
                    <span>{{ $t('Ajouter') }}</span>
                </a>
            </div>
        </div>
        <!-- Liste des tâches -->
        <div class="flex h-full flex-1 flex-col gap-4 rounded-xl p-4">
            <div class="relative min-h-[100vh] flex-1 rounded-xl border border-sidebar-border/70 dark:border-sidebar-border md:min-h-min">
                <table class="min-w-full border border-gray-200 dark:border-gray-600">
                    <thead class="bg-gray-100 dark:bg-gray-700">
                        <tr>
                            <th class="px-4 py-2 text-left">{{ $t('Tâche') }}</th>
                            <th class="px-4 py-2 text-left">{{ $t('Projet') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="task in tasks"
                            :key="task.id"
                            class="border-t border-gray-200 hover:bg-gray-50 dark:border-gray-600 dark:hover:bg-gray-800"
                        >
                            <td class="px-4 py-2">
                                <Link
                                    :href="route('task.view', task.id)"
                                    class="text-gray-500 dark:text-green-400"
                                >
                                    {{ task.name }}
                                </Link>
                            </td>
                            <td class="px-4 py-2">{{ task.project.name }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </AppLayout>
</template>
