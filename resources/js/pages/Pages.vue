<script setup lang="ts">
import PageHeader from '@/components/layout/PageHeader.vue';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { CirclePlus } from 'lucide-vue-next';
import { computed, onMounted, ref } from 'vue';
import DeleteModale from '../components/DeleteModale.vue';
import PagesList from '../components/PagesList.vue';
import Toast from '../components/Toast.vue';

import { trans as t } from '@/composables/useTrans';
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

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: t('CMS'),
        href: route('dashboard'),
    },
    {
        title: t('Pages'),
        href: '/dashboard/pages/list',
    },
];

const page = usePage();
const pages = computed(() => page.props.pages);

onMounted(async () => {
    const message = localStorage.getItem('flashMessage');
    const type = localStorage.getItem('flashType');
    if (message) {
        page.props.flash = {
            [type]: message,
        };
        localStorage.removeItem('flashMessage');
        localStorage.removeItem('flashType');
    }
});
</script>

<template>
    <Toast :flash="page.props.flash" />
    <Head :title="$t('Pages')" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-col gap-4 p-4">
            <PageHeader :title="$t('Pages')" :description="$t('Pages de contenu de votre site public.')">
                <Button as-child>
                    <Link :href="route('pages.create')"><CirclePlus class="h-4 w-4" /> {{ $t('Nouvelle page') }}</Link>
                </Button>
            </PageHeader>
            <PagesList :pages="pages" @open-delete-modal="openDeleteModal" />
        </div>

        <!-- Modale de suppression -->
        <DeleteModale :show="showDeleteModal" :object-id="objectIdToDelete" @close="closeDeleteModal" action-form="pages.destroy" />
    </AppLayout>
</template>
