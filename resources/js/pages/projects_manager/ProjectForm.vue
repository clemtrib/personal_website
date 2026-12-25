<script setup lang="ts">
import FormActions from '@/components/form/FormActions.vue';
import FormSection from '@/components/form/FormSection.vue';
import InputError from '@/components/InputError.vue';
import Toast from '@/components/Toast.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { NativeSelect } from '@/components/ui/native-select';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { computed, watch } from 'vue';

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
        <div class="mx-auto flex w-full max-w-3xl flex-col gap-4 p-4">
            <div>
                <h1 class="text-xl font-bold">{{ project?.id ? $t('Modifier un projet') : $t('Nouveau projet') }}</h1>
                <p class="text-sm text-muted-foreground">
                    {{ $t('Un projet regroupe les tâches réalisées pour un client et sert de base à la facturation.') }}
                </p>
            </div>

            <form class="flex flex-col gap-4" @submit.prevent="handleSubmit">
                <FormSection :title="$t('Projet')">
                    <div class="grid content-start gap-2">
                        <Label for="name">{{ $t('Nom du projet') }} *</Label>
                        <Input id="name" v-model="form.name" required maxlength="255" />
                        <InputError :message="form.errors.name" />
                    </div>
                    <div class="grid content-start gap-2">
                        <Label for="description">{{ $t('Description') }}</Label>
                        <textarea
                            id="description"
                            v-model="form.description"
                            rows="3"
                            class="flex min-h-20 w-full rounded-md border border-input bg-background px-3 py-2 text-sm shadow-sm ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                        ></textarea>
                        <InputError :message="form.errors.description" />
                    </div>
                    <div class="grid gap-4 md:grid-cols-2">
                        <div class="grid content-start gap-2">
                            <Label for="total_budget">{{ $t('Budget total') }}</Label>
                            <Input id="total_budget" v-model.number="form.total_budget" type="number" min="0" step="0.01" />
                            <InputError :message="form.errors.total_budget" />
                        </div>
                        <div class="grid content-start gap-2">
                            <Label for="status">{{ $t('Statut') }}</Label>
                            <NativeSelect id="status" v-model="form.status">
                                <option value="active">{{ $t('Actif') }}</option>
                                <option value="completed">{{ $t('Terminé') }}</option>
                                <option value="on_hold">{{ $t('En pause') }}</option>
                                <option value="cancelled">{{ $t('Annulé') }}</option>
                            </NativeSelect>
                            <InputError :message="form.errors.status" />
                        </div>
                    </div>
                </FormSection>

                <FormSection :title="$t('Client')">
                    <div class="grid gap-4 md:grid-cols-2">
                        <div class="grid content-start gap-2">
                            <Label for="customer_id">{{ $t('Entreprise') }} *</Label>
                            <NativeSelect id="customer_id" v-model="form.customer_id" required>
                                <option :value="undefined">{{ $t('Sélectionner une entreprise') }}</option>
                                <option v-for="c in customers" :key="c.id" :value="c.id">{{ c.name }}</option>
                            </NativeSelect>
                            <InputError :message="form.errors.customer_id" />
                        </div>
                        <div class="grid content-start gap-2">
                            <Label for="contact_id">{{ $t('Contact') }} *</Label>
                            <NativeSelect id="contact_id" v-model="form.contact_id" required>
                                <option :value="undefined">{{ $t('Sélectionner un contact') }}</option>
                                <option v-for="c in contacts" :key="c.id" :value="c.id">{{ c.name }}</option>
                            </NativeSelect>
                            <InputError :message="form.errors.contact_id" />
                        </div>
                    </div>
                </FormSection>

                <FormSection :title="$t('Contrat')">
                    <div class="grid content-start gap-2">
                        <Label for="contract_number">{{ $t('Numéro de contrat') }}</Label>
                        <div class="flex flex-col gap-2 sm:flex-row">
                            <NativeSelect
                                v-if="contracts.length"
                                v-model="form.contract_id"
                                class="sm:w-1/2"
                                :aria-label="$t('Contrat de l\'application')"
                                @change="onContractChange"
                            >
                                <option :value="null">{{ $t('Saisie libre') }}</option>
                                <option v-for="c in contracts" :key="c.id" :value="c.id">
                                    {{ c.reference }} — {{ c.title }}{{ c.customer_name ? ` (${c.customer_name})` : '' }} ·
                                    {{ statusLabel(c.status) }}
                                </option>
                            </NativeSelect>
                            <Input
                                id="contract_number"
                                v-model="form.contract_number"
                                :required="!form.contract_id"
                                :readonly="!!form.contract_id"
                                maxlength="255"
                                :placeholder="$t('Ex. : PO-2025-014')"
                                class="read-only:bg-muted"
                            />
                        </div>
                        <p v-if="linkedContract" class="text-xs text-muted-foreground">
                            <a :href="route('contracts.edit', linkedContract.id)" class="underline hover:text-foreground">{{
                                $t('Ouvrir le contrat :reference', { reference: linkedContract.reference })
                            }}</a>
                        </p>
                        <p v-else-if="contracts.length" class="text-xs text-muted-foreground">
                            {{
                                $t(
                                    "Choisissez un contrat créé dans l'application ou saisissez librement le numéro (bon de commande, contrat du client…).",
                                )
                            }}
                        </p>
                        <InputError :message="form.errors.contract_number" />
                        <InputError :message="form.errors.contract_id" />
                    </div>
                </FormSection>

                <FormActions
                    :label="project?.id ? $t('Enregistrer') : $t('Créer')"
                    :processing="form.processing"
                    :cancel-href="route('project.list')"
                />
            </form>
        </div>
    </AppLayout>
</template>
