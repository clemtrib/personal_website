<script setup lang="ts">
import Toast from '@/components/Toast.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, router, usePage } from '@inertiajs/vue3';
import { FileText } from 'lucide-vue-next';
import { onMounted, ref } from 'vue';

import { trans as t } from '@/composables/useTrans';
import { currentHtmlLang } from '@/composables/useTrans';
const breadcrumbs: BreadcrumbItem[] = [
    {
        title: t('Projets'),
        href: route('projects_manager.dashboard'),
    },
    {
        title: t('Créer une facture'),
    }
];

// Types
interface Customer {
    id: number;
    name: string;
}
interface Project {
    name: string;
}
interface Task {
    id: number;
    name: string;
    estimated_hours: number;
    hourly_rate: number;
    project: Project;
}
interface Props {
    customers: Customer[];
    selectedCustomerId?: number;
    tasks?: Task[];
}
const props = withDefaults(defineProps<Props>(), {
    customers: () => [],
    tasks: () => [],
});

// Flash props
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

// Sélection des tâches
const selectedTasks = ref<number[]>([]);

const handleCustomerClick = (customerId: number) => {
    router.get(`/projects_manager/invoices/get-tasks?customer_id=${customerId}`);
};

const generateInvoice = async () => {
    try {
        // Utiliser router.post au lieu de window.open
        router.post(
            '/projects_manager/invoices/generate',
            {
                task_ids: selectedTasks.value,
            },
            {
                preserveState: false, // Pour permettre la redirection
                onSuccess: (response) => {
                    // La redirection se fera automatiquement avec le message flash
                    console.log('Facture générée avec succès');
                },
                onError: (errors) => {
                    console.error('Erreur lors de la génération:', errors);
                },
            },
        );
    } catch (error) {
        console.error('Erreur:', error);
    }
};

// helpers
const formatCurrency = (amount: number) => amount.toLocaleString(currentHtmlLang(), { style: 'currency', currency: 'CAD' });
</script>

<template>
    <Toast :flash="page.props.flash" />
    <Head :title="$t('Création de facture')" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-gray-800">{{ $t('Création de facture') }}</h2>
        </template>

        <div class="flex h-full flex-1 flex-col gap-4 rounded-xl p-4">
            <div
                class="relative flex-1 overflow-hidden rounded-xl border border-sidebar-border/70 bg-white p-6 dark:border-sidebar-border dark:bg-gray-900"
            >
                <!-- Clients -->
                <section class="mb-8" v-if="!selectedCustomerId">
                    <h3 class="mb-4 text-lg font-semibold">{{ $t('Clients à facturer') }}</h3>
                    <div v-if="customers.length === 0" class="text-gray-500">{{ $t('Aucun client avec des tâches à facturer') }}</div>
                    <div v-else class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
                        <div
                            v-for="customer in customers"
                            :key="customer.id"
                            @click="handleCustomerClick(customer.id)"
                            class="cursor-pointer rounded border bg-white p-3 transition hover:bg-gray-100 dark:border-gray-700 dark:bg-gray-900 dark:hover:bg-gray-800"
                        >
                            {{ customer.name }}
                        </div>
                    </div>
                </section>

                <!-- Tâches -->
                <section v-if="selectedCustomerId" class="mb-8">
                    <h3 class="mb-4 text-lg font-semibold">{{ $t('Tâches à facturer') }}</h3>
                    <div v-if="!tasks || tasks.length === 0" class="text-gray-500">{{ $t('Aucune tâche à facturer pour ce client') }}</div>
                    <div v-else class="space-y-3">
                        <div v-for="task in tasks" :key="task.id" class="flex items-center rounded border p-3 dark:border-gray-700">
                            <input :id="`task-${task.id}`" v-model="selectedTasks" :value="task.id" type="checkbox" class="mr-3 h-5 w-5" />
                            <div class="flex-1">
                                <h4 class="font-medium">{{ task.name }}</h4>
                                <p class="text-sm text-gray-600 dark:text-gray-400">
                                    {{ $t('Projet: :name | Montant: :hourly_rate', { name: task.project.name, hourly_rate: formatCurrency(task.estimated_hours * task.hourly_rate) }) }}
                                </p>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- Bouton Génération -->
                <div v-if="selectedTasks.length > 0">
                    <button
                        @click="generateInvoice"
                        class="flex items-center gap-2 rounded bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700"
                    >
                        <FileText class="h-4 w-4" />
                        {{ $t('Générer la facture (:count tâches sélectionnées)', { count: selectedTasks.length }) }}
                    </button>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
