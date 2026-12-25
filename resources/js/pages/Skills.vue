<script setup lang="ts">
import PageHeader from '@/components/layout/PageHeader.vue';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { CirclePlus } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import DeleteModale from '../components/DeleteModale.vue';
import SkillsList from '../components/SkillsList.vue';
import Toast from '../components/Toast.vue';

import { trans as t } from '@/composables/useTrans';
const breadcrumbs: BreadcrumbItem[] = [
    {
        title: t('CMS'),
        href: route('dashboard'),
    },
    {
        title: t('Compétences'),
        href: '/dashboard/skills/list',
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

// Données des compétences
const page = usePage();
const skills = computed(() => page.props.skills);
</script>

<template>
    <Toast :flash="page.props.flash" />
    <Head :title="$t('Compétences')" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-col gap-4 p-4">
            <PageHeader :title="$t('Compétences')" :description="$t('Section Compétences de votre page publique ; glissez pour changer l’ordre.')">
                <Button as-child>
                    <Link :href="route('skills.create')"><CirclePlus class="h-4 w-4" /> {{ $t('Nouvelle compétence') }}</Link>
                </Button>
            </PageHeader>
            <SkillsList :skills="skills" @open-delete-modal="openDeleteModal" />
        </div>

        <!-- Modale de suppression -->
        <DeleteModale :show="showDeleteModal" :object-id="objectIdToDelete" @close="closeDeleteModal" action-form="skills.destroy" />
    </AppLayout>
</template>
