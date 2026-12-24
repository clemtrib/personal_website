<script setup lang="ts">
import Toast from '@/components/Toast.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';

import { trans as t } from '@/composables/useTrans';
const breadcrumbs: BreadcrumbItem[] = [
    { title: t('Projets'), href: route('projects_manager.dashboard') },
    { title: t('Projets'), href: route('project.list') },
    { title: t('Édition') },
];

interface Customer {
    id: number;
    name: string;
}
interface Contact {
    id: number;
    name: string;
}
interface AppContract {
    id: number;
    reference: string;
    title: string;
    status: string;
    customer_id: number | null;
    customer_name: string;
}
interface Project {
    id?: number;
    name?: string;
    contract_number?: string;
    contract_id?: number | null;
    customer_id?: number;
    contact_id?: number;
    description?: string;
    total_budget?: number;
    status?: string;
}

const props = withDefaults(
    defineProps<{
        project?: Project | null;
        customers: Customer[];
        contacts: Contact[];
        contracts?: AppContract[];
    }>(),
    {
        project: null,
        customers: () => [],
        contacts: () => [],
        contracts: () => [],
    },
);

const form = useForm({
    name: props.project?.name ?? '',
    contract_number: props.project?.contract_number ?? '',
    contract_id: props.project?.contract_id ?? (null as number | null),
    customer_id: props.project?.customer_id ?? (undefined as number | undefined),
    contact_id: props.project?.contact_id ?? (undefined as number | undefined),
    description: props.project?.description ?? '',
    total_budget: props.project?.total_budget ?? (undefined as number | undefined),
    status: props.project?.status ?? 'active',
});

watch(
    () => props.project,
    (p) => {
        if (p) {
            form.name = p.name ?? '';
            form.contract_number = p.contract_number ?? '';
            form.contract_id = p.contract_id ?? null;
            form.customer_id = p.customer_id;
            form.contact_id = p.contact_id;
            form.description = p.description ?? '';
            form.total_budget = p.total_budget;
            form.status = p.status ?? 'active';
        }
    },
);

// Contrat de l'application : remplit le numéro et le client ; « Saisie libre » rend le champ éditable
const linkedContract = computed(() => props.contracts.find((c) => c.id === form.contract_id) ?? null);
const statusLabel = (status: string) =>
    (({ draft: t('brouillon'), finalized: t('finalisé'), signed: t('signé') }) as Record<string, string>)[status] ?? status;

function onContractChange() {
    const contract = linkedContract.value;
    if (!contract) return;
    form.contract_number = contract.reference;
    if (contract.customer_id) form.customer_id = contract.customer_id;
}

const page = usePage();
const showAlert = ref(false);
watch(
    () => page.props.flash,
    (flash) => {
        if ((flash as any)?.success) {
            showAlert.value = true;
            setTimeout(() => (showAlert.value = false), 3000);
        }
    },
    { immediate: true },
);

const handleSubmit = () => {
    if (props.project?.id) {
        form.put(`/projects_manager/projects/${props.project.id}`);
    } else {
        form.post('/projects_manager/projects/create');
    }
};
</script>

<template>
    <Toast :flash="page.props.flash" />
    <Head :title="$t('Projet')" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 rounded-xl p-4">
            <div class="relative min-h-[100vh] flex-1 rounded-xl border border-sidebar-border/70 dark:border-sidebar-border md:min-h-min">
                <form @submit.prevent="handleSubmit" class="rounded-lg bg-white p-6 shadow dark:bg-gray-800">
                    <h2 class="mb-4 text-xl font-semibold">
                        {{ project?.id ? $t('Modifier un projet') : $t('Nouveau projet') }}
                    </h2>

                    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                        <div>
                            <label class="mb-2 block text-sm text-gray-700 dark:text-gray-300">{{ $t('Nom du projet') }}</label>
                            <input
                                v-model="form.name"
                                type="text"
                                required
                                maxlength="255"
                                class="w-full rounded border p-2 dark:border-gray-600 dark:bg-gray-700 dark:text-white"
                                :class="{ 'border-red-500': form.errors.name }"
                            />
                            <p v-if="form.errors.name" class="mt-1 text-sm text-red-500">{{ form.errors.name }}</p>
                        </div>

                        <div>
                            <label for="contract_number" class="mb-2 block text-sm text-gray-700 dark:text-gray-300">{{
                                $t('Numéro de contrat')
                            }}</label>
                            <div class="flex flex-col gap-2 sm:flex-row">
                                <select
                                    v-if="contracts.length"
                                    v-model="form.contract_id"
                                    class="rounded border p-2 dark:border-gray-600 dark:bg-gray-700 dark:text-white sm:w-1/2"
                                    :aria-label="$t('Contrat de l\'application')"
                                    @change="onContractChange"
                                >
                                    <option :value="null">{{ $t('Saisie libre') }}</option>
                                    <option v-for="c in contracts" :key="c.id" :value="c.id">
                                        {{ c.reference }} — {{ c.title }}{{ c.customer_name ? ` (${c.customer_name})` : '' }} ·
                                        {{ statusLabel(c.status) }}
                                    </option>
                                </select>
                                <input
                                    id="contract_number"
                                    v-model="form.contract_number"
                                    type="text"
                                    :required="!form.contract_id"
                                    :readonly="!!form.contract_id"
                                    maxlength="255"
                                    :placeholder="$t('Ex. : PO-2025-014')"
                                    class="w-full rounded border p-2 read-only:bg-gray-100 dark:border-gray-600 dark:bg-gray-700 dark:text-white dark:read-only:bg-gray-800"
                                    :class="{ 'border-red-500': form.errors.contract_number }"
                                />
                            </div>
                            <p v-if="linkedContract" class="mt-1 text-xs text-gray-500">
                                <a :href="route('contracts.edit', linkedContract.id)" class="text-green-700 hover:underline dark:text-green-400">{{
                                    $t('Ouvrir le contrat :reference', { reference: linkedContract.reference })
                                }}</a>
                            </p>
                            <p v-else-if="contracts.length" class="mt-1 text-xs text-gray-500">
                                {{
                                    $t(
                                        "Choisissez un contrat créé dans l'application ou saisissez librement le numéro (bon de commande, contrat du client…).",
                                    )
                                }}
                            </p>
                            <p v-if="form.errors.contract_number" class="mt-1 text-sm text-red-500">{{ form.errors.contract_number }}</p>
                            <p v-if="form.errors.contract_id" class="mt-1 text-sm text-red-500">{{ form.errors.contract_id }}</p>
                        </div>

                        <div>
                            <label class="mb-2 block text-sm text-gray-700 dark:text-gray-300">{{ $t('Entreprise') }}</label>
                            <select
                                v-model="form.customer_id"
                                required
                                class="w-full rounded border p-2 dark:border-gray-600 dark:bg-gray-700 dark:text-white"
                                :class="{ 'border-red-500': form.errors.customer_id }"
                            >
                                <option :value="undefined">{{ $t('Sélectionner une entreprise') }}</option>
                                <option v-for="c in customers" :key="c.id" :value="c.id">{{ c.name }}</option>
                            </select>
                            <p v-if="form.errors.customer_id" class="mt-1 text-sm text-red-500">{{ form.errors.customer_id }}</p>
                        </div>

                        <div>
                            <label class="mb-2 block text-sm text-gray-700 dark:text-gray-300">{{ $t('Contact') }}</label>
                            <select
                                v-model="form.contact_id"
                                required
                                class="w-full rounded border p-2 dark:border-gray-600 dark:bg-gray-700 dark:text-white"
                                :class="{ 'border-red-500': form.errors.contact_id }"
                            >
                                <option :value="undefined">{{ $t('Sélectionner un contact') }}</option>
                                <option v-for="c in contacts" :key="c.id" :value="c.id">{{ c.name }}</option>
                            </select>
                            <p v-if="form.errors.contact_id" class="mt-1 text-sm text-red-500">{{ form.errors.contact_id }}</p>
                        </div>

                        <div>
                            <label class="mb-2 block text-sm text-gray-700 dark:text-gray-300">{{ $t('Description') }}</label>
                            <textarea
                                v-model="form.description"
                                class="w-full rounded border p-2 dark:border-gray-600 dark:bg-gray-700 dark:text-white"
                            ></textarea>
                        </div>

                        <div>
                            <label class="mb-2 block text-sm text-gray-700 dark:text-gray-300">{{ $t('Budget total') }}</label>
                            <input
                                v-model.number="form.total_budget"
                                type="number"
                                min="0"
                                step="0.01"
                                class="w-full rounded border p-2 dark:border-gray-600 dark:bg-gray-700 dark:text-white"
                            />
                        </div>

                        <div>
                            <label class="mb-2 block text-sm text-gray-700 dark:text-gray-300">{{ $t('Statut') }}</label>
                            <select v-model="form.status" class="w-full rounded border p-2 dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                                <option value="active">{{ $t('Actif') }}</option>
                                <option value="completed">{{ $t('Terminé') }}</option>
                                <option value="on_hold">{{ $t('En pause') }}</option>
                                <option value="cancelled">{{ $t('Annulé') }}</option>
                            </select>
                        </div>
                    </div>

                    <div class="mt-4 flex gap-3">
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="flex-1 rounded bg-green-600 px-4 py-2 text-white hover:bg-green-700 disabled:opacity-50"
                        >
                            {{ form.processing ? $t('Enregistrement…') : project?.id ? $t('Modifier') : $t('Créer') }}
                        </button>
                        <button
                            type="button"
                            @click="$inertia.get('/projects_manager/projects')"
                            class="rounded border px-4 py-2 text-sm hover:bg-gray-50 dark:hover:bg-gray-700"
                        >
                            {{ $t('Annuler') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AppLayout>
</template>
