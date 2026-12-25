<script setup lang="ts">
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { CirclePlus } from 'lucide-vue-next';
import { computed, onMounted, ref } from 'vue';
import BillsList from '../components/BillsList.vue';
import DeleteModale from '../components/DeleteModale.vue';
import Toast from '../components/Toast.vue';

import { trans as t } from '@/composables/useTrans';
const breadcrumbs: BreadcrumbItem[] = [{ title: 'CRM' }, { title: t('Facturation'), href: route('bills') }];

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
const bills = computed(() => page.props.bills);
const customers = computed(() => page.props.customers);
const filters = computed(() => page.props.filters);
const reminderDelay1 = computed(() => (page.props as any).reminder_delay_1);
const reminderDelay2 = computed(() => (page.props as any).reminder_delay_2);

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
    <Head :title="$t('Facturation')" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-col gap-4 p-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 class="text-xl font-bold">{{ $t('Facturation') }}</h1>
                    <p class="text-sm text-muted-foreground">
                        {{ $t('Factures, paiements, notes de crédit et relances de vos clients.') }}
                    </p>
                </div>
                <Button as-child>
                    <Link :href="route('bills.create')"><CirclePlus class="h-4 w-4" /> {{ $t('Nouvelle facture') }}</Link>
                </Button>
            </div>

            <BillsList
                :bills="bills"
                :customers="customers"
                :filters="filters"
                :reminder_delay_1="reminderDelay1"
                :reminder_delay_2="reminderDelay2"
                @open-delete-modal="openDeleteModal"
            />
        </div>

        <!-- Modale de suppression -->
        <DeleteModale :show="showDeleteModal" :object-id="objectIdToDelete" @close="closeDeleteModal" action-form="bills.destroy" />
    </AppLayout>
</template>
