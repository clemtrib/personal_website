<script setup lang="ts">
import FormActions from '@/components/form/FormActions.vue';
import FormSection from '@/components/form/FormSection.vue';
import InputError from '@/components/InputError.vue';
import RichEditor from '@/components/RichEditor.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { NativeSelect } from '@/components/ui/native-select';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, router } from '@inertiajs/vue3';
import { reactive, ref, watch } from 'vue';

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
watch(
    () => formData.project_id,
    (id) => {
        const project = props.projects.find((p) => p.id === Number(id));
        if (project?.customer?.tjm) {
            formData.hourly_rate = String(project.customer.tjm);
        }
    },
);

const processing = ref(false);
const errors = ref<Record<string, string>>({});

const handleSubmit = () => {
    const url = props.task?.id ? `/projects_manager/tasks/${props.task.id}` : '/projects_manager/tasks/create';
    const method = props.task?.id ? 'put' : 'post';

    processing.value = true;
    router[method](
        url,
        { ...formData },
        {
            onError: (e) => (errors.value = e),
            onFinish: () => (processing.value = false),
        },
    );
};
</script>

<template>
    <Head :title="props.task?.id ? $t('Modifier la tâche') : $t('Nouvelle tâche')" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="mx-auto flex w-full max-w-3xl flex-col gap-4 p-4">
            <div>
                <h1 class="text-xl font-bold">{{ props.task?.id ? $t('Modifier la tâche') : $t('Nouvelle tâche') }}</h1>
                <p class="text-sm text-muted-foreground">{{ $t('Les heures estimées et le taux horaire servent au calcul de la facture.') }}</p>
            </div>

            <form class="flex flex-col gap-4" @submit.prevent="handleSubmit">
                <FormSection :title="$t('Tâche')">
                    <div class="grid gap-4 md:grid-cols-2">
                        <div class="grid content-start gap-2">
                            <Label for="project_id">{{ $t('Projet') }} *</Label>
                            <NativeSelect id="project_id" v-model="formData.project_id" required>
                                <option value="">{{ $t('Sélectionner un projet') }}</option>
                                <option v-for="project in projects" :key="project.id" :value="String(project.id)">{{ project.name }}</option>
                            </NativeSelect>
                            <InputError :message="errors.project_id" />
                        </div>
                        <div class="grid content-start gap-2">
                            <Label for="name">{{ $t('Nom de la tâche') }} *</Label>
                            <Input id="name" v-model="formData.name" required maxlength="255" />
                            <InputError :message="errors.name" />
                        </div>
                    </div>
                    <div class="grid content-start gap-2">
                        <Label>{{ $t('Détails') }}</Label>
                        <RichEditor v-model="formData.details" />
                        <InputError :message="errors.details" />
                    </div>
                </FormSection>

                <FormSection :title="$t('Planification et tarif')">
                    <div class="grid gap-4 md:grid-cols-3">
                        <div class="grid content-start gap-2">
                            <Label for="estimated_hours">{{ $t('Heures estimées') }} *</Label>
                            <Input id="estimated_hours" v-model="formData.estimated_hours" type="number" required min="0" step="0.1" />
                            <InputError :message="errors.estimated_hours" />
                        </div>
                        <div class="grid content-start gap-2">
                            <Label for="hourly_rate">{{ $t('Taux horaire') }} *</Label>
                            <Input id="hourly_rate" v-model="formData.hourly_rate" type="number" required min="0" step="0.01" />
                            <p class="text-xs text-muted-foreground">{{ $t('Repris du taux du client du projet.') }}</p>
                            <InputError :message="errors.hourly_rate" />
                        </div>
                        <div class="grid content-start gap-2">
                            <Label for="due_date">{{ $t('Date limite') }} *</Label>
                            <Input id="due_date" v-model="formData.due_date" type="date" required />
                            <InputError :message="errors.due_date" />
                        </div>
                    </div>
                </FormSection>

                <FormSection :title="$t('Équipe')">
                    <div class="grid gap-4 md:grid-cols-2">
                        <div class="grid content-start gap-2">
                            <Label for="user_ids">{{ $t('Utilisateurs') }} *</Label>
                            <NativeSelect id="user_ids" v-model="formData.user_ids" multiple required class="h-auto py-2">
                                <option v-for="user in users" :key="user.id" :value="user.id">{{ user.name }}</option>
                            </NativeSelect>
                            <InputError :message="errors.user_ids" />
                        </div>
                        <div class="grid content-start gap-2">
                            <Label for="responsible_user_id">{{ $t('Responsable') }} *</Label>
                            <NativeSelect id="responsible_user_id" v-model="formData.responsible_user_id" required>
                                <option value="">{{ $t('Sélectionner un responsable') }}</option>
                                <option v-for="user in users" :key="user.id" :value="String(user.id)">{{ user.name }}</option>
                            </NativeSelect>
                            <InputError :message="errors.responsible_user_id" />
                        </div>
                    </div>
                </FormSection>

                <FormActions :label="props.task?.id ? $t('Enregistrer') : $t('Créer')" :processing="processing" :cancel-href="route('task.list')" />
            </form>
        </div>
    </AppLayout>
</template>
