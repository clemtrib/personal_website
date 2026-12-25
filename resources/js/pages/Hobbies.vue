<script setup lang="ts">
import PageHeader from '@/components/layout/PageHeader.vue';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { CirclePlus } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import DeleteModale from '../components/DeleteModale.vue';
import HobbiesList from '../components/HobbiesList.vue';
import Toast from '../components/Toast.vue';

import { trans as t } from '@/composables/useTrans';
const breadcrumbs: BreadcrumbItem[] = [
    {
        title: t('CMS'),
        href: route('dashboard'),
    },
    {
        title: t('Loisirs'),
        href: '/dashboard/hobbies/list',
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
const hobbies = computed(() => page.props.hobbies);
</script>

<template>
    <Toast :flash="page.props.flash" />
    <Head :title="$t('Loisirs')" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-col gap-4 p-4">
            <PageHeader :title="$t('Loisirs')" :description="$t('Section Loisirs de votre page publique ; glissez pour changer l’ordre.')">
                <Button as-child>
                    <Link :href="route('hobbies.create')"><CirclePlus class="h-4 w-4" /> {{ $t('Nouveau loisir') }}</Link>
                </Button>
            </PageHeader>
            <HobbiesList :hobbies="hobbies" @open-delete-modal="openDeleteModal" />
        </div>

        <!-- Modale de suppression -->
        <DeleteModale :show="showDeleteModal" :object-id="objectIdToDelete" @close="closeDeleteModal" action-form="hobbies.destroy" />
    </AppLayout>
</template>
