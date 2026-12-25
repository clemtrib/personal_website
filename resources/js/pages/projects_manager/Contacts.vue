<script setup lang="ts">
import ActionIcon from '@/components/layout/ActionIcon.vue';
import EmptyState from '@/components/layout/EmptyState.vue';
import PageHeader from '@/components/layout/PageHeader.vue';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { CirclePlus, Contact, Pencil, Trash2 } from 'lucide-vue-next';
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
        <div class="flex flex-col gap-4 p-4">
            <PageHeader :title="$t('Contacts')" :description="$t('Interlocuteurs chez vos clients, rattachés à vos projets.')">
                <Button as-child>
                    <Link :href="route('contact.create')"><CirclePlus class="h-4 w-4" /> {{ $t('Nouveau contact') }}</Link>
                </Button>
            </PageHeader>

            <EmptyState v-if="!contacts.length" :icon="Contact" :text="$t('Aucun contact pour l\'instant.')" />
            <div v-else class="overflow-x-auto rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
                <table class="w-full text-sm">
                    <thead class="bg-muted/50 text-left text-xs uppercase text-muted-foreground">
                        <tr>
                            <th class="px-4 py-3">{{ $t('Nom') }}</th>
                            <th class="px-4 py-3">{{ $t('Courriel') }}</th>
                            <th class="px-4 py-3">{{ $t('Téléphone') }}</th>
                            <th class="px-4 py-3">{{ $t('Poste') }}</th>
                            <th class="px-4 py-3">{{ $t('Entreprise') }}</th>
                            <th class="px-4 py-3 text-right">{{ $t('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="contact in contacts" :key="contact.id" class="border-t">
                            <td class="px-4 py-3">
                                <Link :href="route('contact.show', contact.id)" class="font-medium hover:underline">{{ contact.name }}</Link>
                            </td>
                            <td class="px-4 py-3 text-muted-foreground">{{ contact.email || '—' }}</td>
                            <td class="px-4 py-3 text-muted-foreground">{{ contact.phone || '—' }}</td>
                            <td class="px-4 py-3 text-muted-foreground">{{ contact.position || '—' }}</td>
                            <td class="px-4 py-3 text-muted-foreground">{{ contact.customer?.name || '—' }}</td>
                            <td class="px-4 py-3">
                                <div class="flex justify-end gap-1">
                                    <ActionIcon :icon="Pencil" :title="$t('Modifier')" :href="route('contact.show', contact.id)" />
                                    <ActionIcon :icon="Trash2" :title="$t('Supprimer')" danger @click="openDeleteModal(contact.id)" />
                                </div>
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
