<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head } from '@inertiajs/vue3';
import BillsForm from '../components/BillsForm.vue';
import { onMounted, ref } from 'vue';
import axios from 'axios';
import { CirclePlus } from 'lucide-vue-next';
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';


import { trans as t } from '@/composables/useTrans';
const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'CRM',
    },
    {
        title: t('Facturation'),
        href: route('bills'),
    },
    {
        title: t('Édition'),
    },
];


const showAlert = ref(false);

onMounted(() => {
    console.log(usePage().props.customers);
    if (usePage().props.flash?.success) {
        showAlert.value = true;
        setTimeout(() => showAlert.value = false, 3000);
    }
});

const page = usePage();
const customers = computed(() => page.props.customers);
const defaultLabel = computed(() => (page.props as any).default_label ?? null);


</script>

<template>
    <!-- Alert -->
    <div v-if="showAlert" class="fixed top-4 right-4 bg-green-100 border-green-400 text-green-700 px-4 py-3 rounded">
        {{ $page.props.flash.success }}
    </div>

    <Head :title="$t('Loisirs')" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 rounded-xl p-4">
            <div class="relative min-h-[100vh] flex-1 rounded-xl border border-sidebar-border/70 dark:border-sidebar-border md:min-h-min">
                <BillsForm :customers="customers" :default_label="defaultLabel" />
            </div>
        </div>
    </AppLayout>
</template>
