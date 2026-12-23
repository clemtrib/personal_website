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
        title: t('Contacts'),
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
    customer_id: number;
    name: string;
    email?: string;
    phone?: string;
    position?: string;
    customer?: Customer;
}
interface Props {
    contacts: Contact[];
    customers: Customer[];
}
withDefaults(defineProps<Props>(), {
    contacts: () => [],
    customers: () => [],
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
</script>

<template>
    <Toast :flash="page.props.flash" />
    <Head :title="$t('Contacts')" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-gray-800">{{ $t('Contacts') }}</h2>
        </template>

        <!-- Bouton ajouter -->
        <div class="flex h-auto min-h-[50px] flex-col gap-4 rounded-xl p-4">
            <div class="relative h-full overflow-hidden rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
                <a :href="route('contact.create')" class="flex items-center gap-x-3 rounded-lg px-3 py-2 text-sm font-medium hover:bg-accent">
                    <component :is="CirclePlus" />
                    <span>{{ $t('Ajouter') }}</span>
                </a>
            </div>
        </div>

        <!-- Liste des contacts -->
        <div class="flex h-full flex-1 flex-col gap-4 rounded-xl p-4">
            <div class="relative min-h-[100vh] flex-1 rounded-xl border border-sidebar-border/70 dark:border-sidebar-border md:min-h-min">
                <table class="min-w-full border border-gray-200 dark:border-gray-600">
                    <thead class="bg-gray-100 dark:bg-gray-700">
                        <tr>
                            <th class="px-4 py-2 text-left">{{ $t('Nom') }}</th>
                            <th class="px-4 py-2 text-left">Email</th>
                            <th class="px-4 py-2 text-left">{{ $t('Téléphone') }}</th>
                            <th class="px-4 py-2 text-left">{{ $t('Poste') }}</th>
                            <th class="px-4 py-2 text-left">{{ $t('Entreprise') }}</th>
                            <th class="px-4 py-2 text-left">{{ $t('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="contact in contacts"
                            :key="contact.id"
                            class="border-t border-gray-200 hover:bg-gray-50 dark:border-gray-600 dark:hover:bg-gray-800"
                        >
                            <td class="px-4 py-2">{{ contact.name }}</td>
                            <td class="px-4 py-2">{{ contact.email || '-' }}</td>
                            <td class="px-4 py-2">{{ contact.phone || '-' }}</td>
                            <td class="px-4 py-2">{{ contact.position || '-' }}</td>
                            <td class="px-4 py-2">{{ contact.customer?.name || '-' }}</td>
                            <td class="flex gap-2 px-4 py-2">
                                <!-- Modifier -->
                                <Link
                                    :href="route('contact.show', contact.id)"
                                    class="flex items-center gap-2 rounded-lg bg-blue-100 px-3 py-2 text-sm transition hover:bg-blue-200 dark:bg-blue-900/30 dark:hover:bg-blue-900/50"
                                >
                                    <Pencil class="h-4 w-4" /> {{ $t('Modifier') }}
                                </Link>

                                <!-- Supprimer -->
                                <button
                                    @click="openDeleteModal(contact.id)"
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
        <DeleteModale :show="showDeleteModal" :object-id="objectIdToDelete" @close="closeDeleteModal" action-form="contact.destroy" />
    </AppLayout>
</template>
