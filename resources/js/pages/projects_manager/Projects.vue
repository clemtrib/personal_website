<script setup lang="ts">
import ActionIcon from '@/components/layout/ActionIcon.vue';
import EmptyState from '@/components/layout/EmptyState.vue';
import PageHeader from '@/components/layout/PageHeader.vue';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { CirclePlus, FolderKanban, Pencil, Trash2 } from 'lucide-vue-next';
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
    switch (status) {
        case 'active':
            return 'bg-green-100 text-green-800 dark:bg-green-900/40 dark:text-green-200';
        case 'completed':
            return 'bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-200';
        case 'on_hold':
            return 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-200';
        default:
            return 'bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-200';
    }
};
const statusLabels: Record<string, string> = { active: t('Actif'), completed: t('Terminé'), on_hold: t('En pause'), cancelled: t('Annulé') };
const statusLabel = (status?: string) => (status && statusLabels[status]) || status || '—';
</script>

<template>
    <Toast :flash="page.props.flash" />
    <Head :title="$t('Projets')" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-col gap-4 p-4">
            <PageHeader :title="$t('Projets')" :description="$t('Projets clients, leurs tâches et leur facturation.')">
                <Button as-child>
                    <Link :href="route('project.create')"><CirclePlus class="h-4 w-4" /> {{ $t('Nouveau projet') }}</Link>
                </Button>
            </PageHeader>

            <EmptyState v-if="!projects.length" :icon="FolderKanban" :text="$t('Aucun projet pour l\'instant.')" />
            <div v-else class="overflow-x-auto rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
                <table class="w-full text-sm">
                    <thead class="bg-muted/50 text-left text-xs uppercase text-muted-foreground">
                        <tr>
                            <th class="px-4 py-3">{{ $t('Nom') }}</th>
                            <th class="px-4 py-3">{{ $t('Numéro de contrat') }}</th>
                            <th class="px-4 py-3">{{ $t('Entreprise') }}</th>
                            <th class="px-4 py-3">{{ $t('Contact') }}</th>
                            <th class="px-4 py-3">{{ $t('Statut') }}</th>
                            <th class="px-4 py-3 text-right">{{ $t('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="project in projects" :key="project.id" class="border-t">
                            <td class="px-4 py-3">
                                <Link :href="route('project.stats', project.id)" class="font-medium hover:underline">{{ project.name }}</Link>
                            </td>
                            <td class="px-4 py-3">
                                <Link
                                    v-if="project.contract_id"
                                    :href="route('contracts.edit', project.contract_id)"
                                    class="font-mono text-xs hover:underline"
                                    >{{ project.contract_number }}</Link
                                >
                                <span v-else class="font-mono text-xs text-muted-foreground">{{ project.contract_number || '—' }}</span>
                            </td>
                            <td class="px-4 py-3 text-muted-foreground">{{ project.customer?.name || '—' }}</td>
                            <td class="px-4 py-3 text-muted-foreground">{{ project.contact?.name || '—' }}</td>
                            <td class="px-4 py-3">
                                <span class="rounded-full px-2.5 py-0.5 text-xs font-medium" :class="getStatusClass(project.status)">{{
                                    statusLabel(project.status)
                                }}</span>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex justify-end gap-1">
                                    <ActionIcon :icon="Pencil" :title="$t('Modifier')" :href="route('project.show', project.id)" />
                                    <ActionIcon :icon="Trash2" :title="$t('Supprimer')" danger @click="openDeleteModal(project.id)" />
                                </div>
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
