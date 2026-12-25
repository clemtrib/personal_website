<script setup lang="ts">
import EmptyState from '@/components/layout/EmptyState.vue';
import PageHeader from '@/components/layout/PageHeader.vue';
import Toast from '@/components/Toast.vue';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, router, usePage } from '@inertiajs/vue3';
import { Building2, ChevronRight, FileText, ListChecks } from 'lucide-vue-next';
import { onMounted, ref } from 'vue';

import { currentHtmlLang, trans as t } from '@/composables/useTrans';
const breadcrumbs: BreadcrumbItem[] = [
    {
        title: t('Projets'),
        href: route('projects_manager.dashboard'),
    },
    {
        title: t('Créer une facture'),
    },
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
withDefaults(defineProps<Props>(), {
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
        <div class="flex flex-col gap-4 p-4">
            <PageHeader
                :title="$t('Création de facture')"
                :description="selectedCustomerId ? $t('Cochez les tâches à reprendre sur la facture.') : $t('Choisissez le client à facturer.')"
            >
                <Button v-if="selectedTasks.length > 0" @click="generateInvoice">
                    <FileText class="h-4 w-4" />
                    {{ $t('Générer la facture (:count tâches sélectionnées)', { count: selectedTasks.length }) }}
                </Button>
            </PageHeader>

            <!-- Clients -->
            <section v-if="!selectedCustomerId" class="flex flex-col gap-3">
                <h2 class="text-sm font-semibold">{{ $t('Clients à facturer') }}</h2>
                <EmptyState v-if="customers.length === 0" :icon="Building2" :text="$t('Aucun client avec des tâches à facturer')" />
                <div v-else class="grid gap-3 md:grid-cols-2 lg:grid-cols-3">
                    <button
                        v-for="customer in customers"
                        :key="customer.id"
                        type="button"
                        class="flex items-center justify-between rounded-xl border border-sidebar-border/70 p-4 text-left transition hover:bg-accent dark:border-sidebar-border"
                        @click="handleCustomerClick(customer.id)"
                    >
                        <span class="font-medium">{{ customer.name }}</span>
                        <ChevronRight class="h-4 w-4 text-muted-foreground" />
                    </button>
                </div>
            </section>

            <!-- Tâches -->
            <section v-else class="flex flex-col gap-3">
                <h2 class="text-sm font-semibold">{{ $t('Tâches à facturer') }}</h2>
                <EmptyState v-if="!tasks || tasks.length === 0" :icon="ListChecks" :text="$t('Aucune tâche à facturer pour ce client')" />
                <div v-else class="flex flex-col gap-2">
                    <label
                        v-for="task in tasks"
                        :key="task.id"
                        :for="`task-${task.id}`"
                        class="flex cursor-pointer items-center gap-3 rounded-xl border border-sidebar-border/70 p-4 transition hover:bg-accent/50 dark:border-sidebar-border"
                    >
                        <input :id="`task-${task.id}`" v-model="selectedTasks" :value="task.id" type="checkbox" class="h-4 w-4" />
                        <div class="flex-1">
                            <p class="font-medium">{{ task.name }}</p>
                            <p class="text-sm text-muted-foreground">
                                {{
                                    $t('Projet: :name | Montant: :hourly_rate', {
                                        name: task.project.name,
                                        hourly_rate: formatCurrency(task.estimated_hours * task.hourly_rate),
                                    })
                                }}
                            </p>
                        </div>
                    </label>
                </div>
            </section>
        </div>
    </AppLayout>
</template>
