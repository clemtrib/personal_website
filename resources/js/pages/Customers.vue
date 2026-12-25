<script setup lang="ts">
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { CirclePlus } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import CustomersList from '../components/CustomersList.vue';
import DeleteModale from '../components/DeleteModale.vue';
import Toast from '../components/Toast.vue';

import { trans as t } from '@/composables/useTrans';
const breadcrumbs: BreadcrumbItem[] = [{ title: 'CRM' }, { title: t('Clients'), href: '/dashboard/customers/list' }];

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
const customers = computed(() => page.props.customers as any);
const filters = computed(() => (page.props.filters ?? {}) as { search?: string });
</script>

<template>
    <Toast :flash="page.props.flash" />
    <Head :title="$t('Clients')" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-col gap-4 p-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 class="text-xl font-bold">{{ $t('Clients') }}</h1>
                    <p class="text-sm text-muted-foreground">
                        {{ $t('Coordonnées reprises sur vos factures, soumissions et contrats.') }}
                    </p>
                </div>
                <Button as-child>
                    <Link :href="route('customers.create')"><CirclePlus class="h-4 w-4" /> {{ $t('Nouveau client') }}</Link>
                </Button>
            </div>

            <CustomersList :customers="customers" :filters="filters" @open-delete-modal="openDeleteModal" />
        </div>

        <!-- Modale de suppression -->
        <DeleteModale :show="showDeleteModal" :object-id="objectIdToDelete" @close="closeDeleteModal" action-form="customers.destroy" />
    </AppLayout>
</template>
