<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { router } from '@inertiajs/vue3';
import { reactive, watch } from 'vue';
import RichEditor from '@/components/RichEditor.vue';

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
    {
        title: t('Édition'),
    },
];

// Types
interface Project {
    id: number;
    name: string;
    customer?: { id: number; tjm: number | null } | null;
}
interface User {
    id: number;
    name: string;
}
interface Task {
    id?: number;
    project_id?: number;
    name?: string;
    details?: string;
    estimated_hours?: number;
    hourly_rate?: number;
    due_date?: string;
    user_ids?: number[];
    responsible_user_id?: number;
}
interface TaskFormData {
    project_id: string;
    name: string;
    details: string;
    estimated_hours: string;
    hourly_rate: string;
    due_date: string;
    user_ids: number[];
    responsible_user_id: string;
}
interface Props {
    task?: Task | null;
    projects: Project[];
    users: User[];
}

const props = withDefaults(defineProps<Props>(), { task: null });

const formData = reactive<TaskFormData>({
    project_id: props.task?.project_id?.toString() || '',
    name: props.task?.name || '',
    details: props.task?.details || '',
    estimated_hours: props.task?.estimated_hours?.toString() || '',
    hourly_rate: props.task?.hourly_rate?.toString() || '',
    due_date: props.task?.due_date || '',
    user_ids: props.task?.user_ids || [],
    responsible_user_id: props.task?.responsible_user_id?.toString() || '',
});

// Pré-remplir le taux horaire depuis le client du projet sélectionné
watch(() => formData.project_id, (id) => {
    const project = props.projects.find(p => p.id === Number(id));
    if (project?.customer?.tjm) {
        formData.hourly_rate = String(project.customer.tjm);
    }
});

const handleSubmit = () => {
    const url = props.task?.id ? `/projects_manager/tasks/${props.task.id}` : '/projects_manager/tasks/create';
    const method = props.task?.id ? 'put' : 'post';

    router[method](url, formData, {
        onSuccess: () => {},
        onError: (errors) => {
            console.error(errors);
        },
    });
};

const handleCancel = () => router.get('/projects_manager/tasks/');
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-gray-800">
                {{ props.task?.id ? $t('Modifier la tâche') : $t('Nouvelle tâche') }}
            </h2>
        </template>

        <form @submit.prevent="handleSubmit" class="mb-6 w-full rounded-lg bg-white p-6 shadow dark:bg-gray-800">
            <h2 class="mb-4 text-xl font-semibold">
                {{ props.task?.id ? $t('Modifier la tâche') : $t('Nouvelle tâche') }}
            </h2>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <div>
                    <label class="mb-2 block text-gray-700 dark:text-gray-300">{{ $t('Projet') }}</label>
                    <select
                        v-model="formData.project_id"
                        required
                        class="w-full rounded border p-2 dark:border-gray-600 dark:bg-gray-700 dark:text-white"
                    >
                        <option value="">{{ $t('Sélectionner un projet') }}</option>
                        <option v-for="project in projects" :key="project.id" :value="project.id">
                            {{ project.name }}
                        </option>
                    </select>
                </div>

                <div>
                    <label class="mb-2 block text-gray-700 dark:text-gray-300">{{ $t('Nom de la tâche') }}</label>
                    <input
                        v-model="formData.name"
                        type="text"
                        required
                        maxlength="255"
                        class="w-full rounded border p-2 dark:border-gray-600 dark:bg-gray-700 dark:text-white"
                    />
                </div>

                <div class="md:col-span-2">
                    <label class="mb-2 block text-gray-700 dark:text-gray-300">{{ $t('Détails') }}</label>
                    <RichEditor v-model="formData.details" />
                </div>

                <div>
                    <label class="mb-2 block text-gray-700 dark:text-gray-300">{{ $t('Heures estimées') }}</label>
                    <input
                        v-model="formData.estimated_hours"
                        type="number"
                        required
                        min="0"
                        step="0.1"
                        class="w-full rounded border p-2 dark:border-gray-600 dark:bg-gray-700 dark:text-white"
                    />
                </div>

                <div>
                    <label class="mb-2 block text-gray-700 dark:text-gray-300">{{ $t('Taux horaire') }}</label>
                    <input
                        v-model="formData.hourly_rate"
                        type="number"
                        required
                        min="0"
                        step="0.01"
                        class="w-full rounded border p-2 dark:border-gray-600 dark:bg-gray-700 dark:text-white"
                    />
                </div>

                <div>
                    <label class="mb-2 block text-gray-700 dark:text-gray-300">{{ $t('Date limite') }}</label>
                    <input
                        v-model="formData.due_date"
                        type="date"
                        required
                        class="w-full rounded border p-2 dark:border-gray-600 dark:bg-gray-700 dark:text-white"
                    />
                </div>

                <div>
                    <label class="mb-2 block text-gray-700 dark:text-gray-300">{{ $t('Utilisateurs') }}</label>
                    <select
                        v-model="formData.user_ids"
                        multiple
                        required
                        class="w-full rounded border p-2 dark:border-gray-600 dark:bg-gray-700 dark:text-white"
                    >
                        <option v-for="user in users" :key="user.id" :value="user.id">
                            {{ user.name }}
                        </option>
                    </select>
                </div>

                <div>
                    <label class="mb-2 block text-gray-700 dark:text-gray-300">{{ $t('Responsable') }}</label>
                    <select
                        v-model="formData.responsible_user_id"
                        required
                        class="w-full rounded border p-2 dark:border-gray-600 dark:bg-gray-700 dark:text-white"
                    >
                        <option value="">{{ $t('Sélectionner un responsable') }}</option>
                        <option v-for="user in users" :key="user.id" :value="user.id">
                            {{ user.name }}
                        </option>
                    </select>
                </div>
            </div>

            <div class="mt-6 flex flex-col gap-2">
                <button type="submit" class="w-full rounded bg-green-600 px-4 py-2 text-white hover:bg-green-700">
                    {{ props.task?.id ? $t('Modifier') : $t('Créer') }}
                </button>
            </div>
        </form>
    </AppLayout>
</template>
