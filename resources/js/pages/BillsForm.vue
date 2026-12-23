<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, usePage } from '@inertiajs/vue3';
import { computed, onMounted, ref } from 'vue';
import BillsForm from '../components/BillsForm.vue';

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
        setTimeout(() => (showAlert.value = false), 3000);
    }
});

const page = usePage();
const customers = computed(() => page.props.customers);
const defaultLabel = computed(() => (page.props as any).default_label ?? null);
const prefill = computed(() => (page.props as any).prefill ?? null);
</script>

<template>
    <!-- Alert -->
    <div v-if="showAlert" class="fixed right-4 top-4 rounded border-green-400 bg-green-100 px-4 py-3 text-green-700">
        {{ $page.props.flash.success }}
    </div>

    <Head :title="$t('Loisirs')" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 rounded-xl p-4">
            <div class="relative min-h-[100vh] flex-1 rounded-xl border border-sidebar-border/70 dark:border-sidebar-border md:min-h-min">
                <p v-if="prefill" class="m-4 mb-0 rounded-md bg-sky-50 p-3 text-sm text-sky-900 dark:bg-sky-950/40 dark:text-sky-200">
                    {{
                        $t(
                            'Facture préremplie à partir de la soumission :reference : choisissez la période de facturation, vérifiez les lignes, puis créez la facture.',
                            { reference: prefill.quote_reference },
                        )
                    }}
                </p>
                <BillsForm :customers="customers" :default_label="defaultLabel" :prefill="prefill" />
            </div>
        </div>
    </AppLayout>
</template>
