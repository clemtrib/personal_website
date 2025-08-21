<script setup lang="ts">
import Toast from '@/components/Toast.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, router, usePage } from '@inertiajs/vue3';
import { reactive, ref, watch } from 'vue';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Projets',
        href: route('projects_manager.dashboard'),
    },
    {
        title: 'Projets',
        href:  route('project.list'),
    },
    {
        title: 'Édition'
    }
];

// Types
interface Customer {
    id: number;
    name: string;
}
interface Contact {
    id: number;
    name: string;
}
interface Project {
    id?: number;
    name?: string;
    contract_number?: string;
    customer_id?: number;
    contact_id?: number;
    description?: string;
    total_budget?: number;
    status?: string;
}

interface Props {
    project?: Project | null;
    customers: Customer[];
    contacts: Contact[];
}

const props = withDefaults(defineProps<Props>(), {
    project: null,
    customers: () => [],
    contacts: () => [],
});

const formData = reactive<Project>({
    id: undefined,
    name: '',
    contract_number: '',
    customer_id: undefined,
    contact_id: undefined,
    description: '',
    total_budget: undefined,
    status: 'active',
});

watch(
    () => props.project,
    (newProject) => {
        if (newProject) {
            Object.assign(formData, {
                id: newProject.id,
                name: newProject.name || '',
                contract_number: newProject.contract_number || '',
                customer_id: newProject.customer_id,
                contact_id: newProject.contact_id,
                description: newProject.description || '',
                total_budget: newProject.total_budget,
                status: newProject.status || 'active',
            });
        } else {
            Object.assign(formData, {
                id: undefined,
                name: '',
                contract_number: '',
                customer_id: undefined,
                contact_id: undefined,
                description: '',
                total_budget: undefined,
                status: 'active',
            });
        }
    },
    { immediate: true },
);

const page = usePage();
const showAlert = ref(false);
watch(
    () => page.props.flash,
    (flash) => {
        if (flash?.success) {
            showAlert.value = true;
            setTimeout(() => (showAlert.value = false), 3000);
        }
    },
    { immediate: true },
);

const handleSubmit = () => {
    if (!formData.customer_id || !formData.contact_id) {
        alert('Veuillez sélectionner une entreprise et un contact');
        return;
    }
    const data = { ...formData };
    const url = formData.id ? `/projects_manager/projects/${formData.id}` : '/projects_manager/projects/create';
    const method = formData.id ? 'put' : 'post';
    router[method](url, data, {
        onSuccess: () => {},
        onError: (errors) => {
            console.error(errors);
        },
    });
};

const cancelEdit = () => {
    router.get('/projects_manager/projects');
};
</script>

<template>
    <Toast :flash="page.props.flash" />
    <Head title="Projet" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 rounded-xl p-4">
            <div class="relative min-h-[100vh] flex-1 rounded-xl border border-sidebar-border/70 dark:border-sidebar-border md:min-h-min">
                <form @submit.prevent="handleSubmit" class="rounded-lg bg-white p-6 shadow dark:bg-gray-800">
                    <h2 class="mb-4 text-xl font-semibold">
                        {{ formData.id ? 'Modifier un projet' : 'Nouveau projet' }}
                    </h2>

                    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                        <div>
                            <label class="mb-2 block text-sm text-gray-700 dark:text-gray-300">Nom du projet</label>
                            <input
                                v-model="formData.name"
                                type="text"
                                name="name"
                                required
                                maxlength="255"
                                class="w-full rounded border p-2 dark:border-gray-600 dark:bg-gray-700 dark:text-white"
                            />
                        </div>

                        <div>
                            <label class="mb-2 block text-sm text-gray-700 dark:text-gray-300">Numéro de contrat</label>
                            <input
                                v-model="formData.contract_number"
                                type="text"
                                name="contract_number"
                                required
                                class="w-full rounded border p-2 dark:border-gray-600 dark:bg-gray-700 dark:text-white"
                            />
                        </div>

                        <div>
                            <label class="mb-2 block text-sm text-gray-700 dark:text-gray-300">Entreprise</label>
                            <select
                                v-model="formData.customer_id"
                                name="customer_id"
                                required
                                class="w-full rounded border p-2 dark:border-gray-600 dark:bg-gray-700 dark:text-white"
                            >
                                <option value="">Sélectionner une entreprise</option>
                                <option v-for="c in customers" :key="c.id" :value="c.id">{{ c.name }}</option>
                            </select>
                        </div>

                        <div>
                            <label class="mb-2 block text-sm text-gray-700 dark:text-gray-300">Contact</label>
                            <select
                                v-model="formData.contact_id"
                                name="contact_id"
                                required
                                class="w-full rounded border p-2 dark:border-gray-600 dark:bg-gray-700 dark:text-white"
                            >
                                <option value="">Sélectionner un contact</option>
                                <option v-for="c in contacts" :key="c.id" :value="c.id">{{ c.name }}</option>
                            </select>
                        </div>

                        <div>
                            <label class="mb-2 block text-sm text-gray-700 dark:text-gray-300">Description</label>
                            <textarea
                                v-model="formData.description"
                                name="description"
                                class="w-full rounded border p-2 dark:border-gray-600 dark:bg-gray-700 dark:text-white"
                            ></textarea>
                        </div>

                        <div>
                            <label class="mb-2 block text-sm text-gray-700 dark:text-gray-300">Budget total</label>
                            <input
                                v-model.number="formData.total_budget"
                                type="number"
                                name="total_budget"
                                min="0"
                                step="0.01"
                                class="w-full rounded border p-2 dark:border-gray-600 dark:bg-gray-700 dark:text-white"
                            />
                        </div>

                        <div>
                            <label class="mb-2 block text-sm text-gray-700 dark:text-gray-300">Statut</label>
                            <select
                                v-model="formData.status"
                                name="status"
                                class="w-full rounded border p-2 dark:border-gray-600 dark:bg-gray-700 dark:text-white"
                            >
                                <option value="active">Actif</option>
                                <option value="completed">Terminé</option>
                                <option value="on_hold">En pause</option>
                                <option value="cancelled">Annulé</option>
                            </select>
                        </div>
                    </div>

                    <div class="mt-4">
                        <button type="submit" class="w-full rounded bg-green-600 px-4 py-2 text-white hover:bg-green-700">
                            {{ formData.id ? 'Modifier' : 'Créer' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AppLayout>
</template>
