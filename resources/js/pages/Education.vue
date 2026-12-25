<script setup lang="ts">
import PageHeader from '@/components/layout/PageHeader.vue';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { CirclePlus } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import DeleteModale from '../components/DeleteModale.vue';
import EducationList from '../components/EducationList.vue';
import Toast from '../components/Toast.vue';

import { trans as t } from '@/composables/useTrans';
const breadcrumbs: BreadcrumbItem[] = [
    {
        title: t('CMS'),
        href: route('dashboard'),
    },
    {
        title: t('Diplômes'),
        href: '/dashboard/education/list',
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

// Récupération des props envoyées par Inertia
const page = usePage();
const educations = computed(() => page.props.educations);
</script>

<template>
    <Toast :flash="page.props.flash" />
    <Head :title="$t('Diplômes')" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-col gap-4 p-4">
            <PageHeader :title="$t('Diplômes')" :description="$t('Section Formation de votre page publique.')">
                <Button as-child>
                    <Link :href="route('education.create')"><CirclePlus class="h-4 w-4" /> {{ $t('Nouveau diplôme') }}</Link>
                </Button>
            </PageHeader>
            <EducationList :educations="educations" @open-delete-modal="openDeleteModal" />
        </div>

        <!-- Modale de suppression -->
        <DeleteModale :show="showDeleteModal" :object-id="objectIdToDelete" @close="closeDeleteModal" action-form="education.destroy" />
    </AppLayout>
</template>
