<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { CirclePlus, Pencil, Trash } from 'lucide-vue-next';
import { onMounted, ref } from 'vue';
import DeleteModale from '../../components/DeleteModale.vue';
import Toast from '../../components/Toast.vue';

import { trans as t } from '@/composables/useTrans';
const breadcrumbs: BreadcrumbItem[] = [
    {
        title: t('Projets'),
        href: route('projects_manager.dashboard'),
    },
    {
        title: t('Projets'),
    },
];

const page = usePage();
onMounted(() => {
    const message = localStorage.getItem('flashMessage');
    const type = localStorage.getItem('flashType');
    if (message) {
        page.props.flash = { [type]: message };
        localStorage.removeItem('flashMessage');
        localStorage.removeItem('flashType');
    }
});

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
    id: number;
    name: string;
    contract_number: string;
    contract_id?: number | null;
    customer_id: number;
    contact_id: number;
    customer?: Customer;
    contact?: Contact;
    description?: string;
    total_budget?: number;
    status?: string;
    tasks?: Array<{ id: number; name: string }>;
}
interface Props {
    projects: Project[];
    customers: Customer[];
    contacts: Contact[];
}
withDefaults(defineProps<Props>(), {
    projects: () => [],
    customers: () => [],
    contacts: () => [],
});

// État modale suppression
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

// Status formatter
const getStatusClass = (status?: string) => {
    const baseClass = 'px-2 py-1 rounded text-xs';
    switch (status) {
        case 'active':
            return `${baseClass} bg-green-100 text-green-800 dark:bg-green-800 dark:text-green-100`;
        case 'completed':
            return `${baseClass} bg-blue-100 text-blue-800 dark:bg-blue-800 dark:text-blue-100`;
        case 'on_hold':
            return `${baseClass} bg-yellow-100 text-yellow-800 dark:bg-yellow-800 dark:text-yellow-100`;
        default:
            return `${baseClass} bg-red-100 text-red-800 dark:bg-red-800 dark:text-red-100`;
    }
};
</script>

<template>
    <Toast :flash="page.props.flash" />
    <Head :title="$t('Projets')" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-gray-800">{{ $t('Projets') }}</h2>
        </template>

        <!-- Bouton Ajouter -->
        <div class="flex h-auto min-h-[50px] flex-col gap-4 rounded-xl p-4">
            <div class="relative h-full overflow-hidden rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
                <a :href="route('project.create')" class="flex items-center gap-x-3 rounded-lg px-3 py-2 text-sm font-medium hover:bg-accent">
                    <component :is="CirclePlus" />
                    <span>{{ $t('Ajouter') }}</span>
                </a>
            </div>
        </div>

        <!-- Liste des projets -->
        <div class="flex h-full flex-1 flex-col gap-4 rounded-xl p-4">
            <div class="relative min-h-[100vh] flex-1 rounded-xl border border-sidebar-border/70 dark:border-sidebar-border md:min-h-min">
                <table class="min-w-full border border-gray-200 dark:border-gray-600">
                    <thead class="bg-gray-100 dark:bg-gray-700">
                        <tr>
                            <th class="px-4 py-2 text-left">{{ $t('Nom') }}</th>
                            <th class="px-4 py-2 text-left">{{ $t('Numéro de contrat') }}</th>
                            <th class="px-4 py-2 text-left">{{ $t('Entreprise') }}</th>
                            <th class="px-4 py-2 text-left">{{ $t('Contact') }}</th>
                            <th class="px-4 py-2 text-left">{{ $t('Statut') }}</th>
                            <th class="px-4 py-2 text-left">{{ $t('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="project in projects"
                            :key="project.id"
                            class="border-t border-gray-200 hover:bg-gray-50 dark:border-gray-600 dark:hover:bg-gray-800"
                        >
                            <td class="px-4 py-2">
                                <Link :href="route('project.stats', project.id)" class="text-gray-500 dark:text-green-400">
                                    {{ project.name }}
                                </Link>
                            </td>
                            <td class="px-4 py-2">
                                <Link
                                    v-if="project.contract_id"
                                    :href="route('contracts.edit', project.contract_id)"
                                    class="text-green-700 hover:underline dark:text-green-400"
                                    >{{ project.contract_number }}</Link
                                >
                                <template v-else>{{ project.contract_number }}</template>
                            </td>
                            <td class="px-4 py-2">{{ project.customer?.name }}</td>
                            <td class="px-4 py-2">{{ project.contact?.name }}</td>
                            <td class="px-4 py-2">
                                <span :class="getStatusClass(project.status)">
                                    {{ project.status }}
                                </span>
                            </td>
                            <td class="flex gap-2 px-4 py-2">
                                <!-- Modifier -->
                                <Link
                                    :href="route('project.show', project.id)"
                                    class="flex items-center gap-2 rounded-lg bg-blue-100 px-3 py-2 text-sm transition hover:bg-blue-200 dark:bg-blue-900/30 dark:hover:bg-blue-900/50"
                                >
                                    <Pencil class="h-4 w-4" /> {{ $t('Modifier') }}
                                </Link>

                                <!-- Supprimer -->
                                <button
                                    @click="openDeleteModal(project.id)"
                                    class="flex items-center gap-2 rounded-lg bg-red-100 px-3 py-2 text-sm transition hover:bg-red-200 dark:bg-red-900/30 dark:hover:bg-red-900/50"
                                >
                                    <Trash class="h-4 w-4" />
                                    <span>{{ $t('Supprimer') }}</span>
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Modale de suppression -->
        <DeleteModale :show="showDeleteModal" :object-id="objectIdToDelete" @close="closeDeleteModal" action-form="project.destroy" />
    </AppLayout>
</template>
