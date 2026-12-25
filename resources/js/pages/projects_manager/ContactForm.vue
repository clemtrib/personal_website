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
import { Head, router, usePage } from '@inertiajs/vue3';
import { reactive, ref, watch } from 'vue';

import { trans as t } from '@/composables/useTrans';
const breadcrumbs: BreadcrumbItem[] = [
    {
        title: t('Projets'),
        href: route('projects_manager.dashboard'),
    },
    {
        title: t('Contacts'),
        href: route('contact.list'),
    },
    {
        title: t('Édition'),
    },
];

// Types
interface Customer {
    id: number;
    name: string;
}

interface Contact {
    id?: number;
    customer_id?: number;
    name?: string;
    email?: string;
    phone?: string;
    position?: string;
}

interface Props {
    customers: Customer[];
    contact?: Contact | null;
}

const props = withDefaults(defineProps<Props>(), {
    contact: null,
});

// Reactive form data
const formData = reactive<Contact>({
    id: undefined,
    customer_id: undefined,
    name: '',
    email: '',
    phone: '',
    position: '',
});

// Reset or populate the form when prop changes
watch(
    () => props.contact,
    (newContact) => {
        if (newContact) {
            Object.assign(formData, {
                id: newContact.id,
                customer_id: newContact.customer_id,
                name: newContact.name || '',
                email: newContact.email || '',
                phone: newContact.phone || '',
                position: newContact.position || '',
            });
        } else {
            Object.assign(formData, {
                id: undefined,
                customer_id: undefined,
                name: '',
                email: '',
                phone: '',
                position: '',
            });
        }
    },
    { immediate: true },
);

const page = usePage();
const processing = ref(false);
const errors = ref<Record<string, string>>({});

// Submit handler
const handleSubmit = () => {
    if (!formData.customer_id) {
        alert(t('Veuillez sélectionner une entreprise'));
        return;
    }

    const data = { ...formData };
    const url = formData.id ? `/projects_manager/contacts/${formData.id}` : '/projects_manager/contacts/create';
    const method = formData.id ? 'put' : 'post';

    processing.value = true;
    router[method](url, data, {
        onError: (e) => (errors.value = e),
        onFinish: () => (processing.value = false),
    });
};
</script>

<template>
    <Toast :flash="page.props.flash" />
    <Head :title="$t('Contact')" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="mx-auto flex w-full max-w-3xl flex-col gap-4 p-4">
            <div>
                <h1 class="text-xl font-bold">{{ formData.id ? $t('Modifier un contact') : $t('Nouveau contact') }}</h1>
                <p class="text-sm text-muted-foreground">{{ $t('Interlocuteur chez un client, que vous pourrez rattacher à un projet.') }}</p>
            </div>

            <form class="flex flex-col gap-4" @submit.prevent="handleSubmit">
                <FormSection :title="$t('Contact')">
                    <div class="grid gap-4 md:grid-cols-2">
                        <div class="grid content-start gap-2">
                            <Label for="customer_id">{{ $t('Entreprise') }} *</Label>
                            <NativeSelect id="customer_id" v-model="formData.customer_id" required>
                                <option :value="undefined">{{ $t('Sélectionner une entreprise') }}</option>
                                <option v-for="c in customers" :key="c.id" :value="c.id">{{ c.name }}</option>
                            </NativeSelect>
                            <InputError :message="errors.customer_id" />
                        </div>
                        <div class="grid content-start gap-2">
                            <Label for="name">{{ $t('Nom') }} *</Label>
                            <Input id="name" v-model="formData.name" required maxlength="255" />
                            <InputError :message="errors.name" />
                        </div>
                        <div class="grid content-start gap-2">
                            <Label for="position">{{ $t('Poste') }}</Label>
                            <Input id="position" v-model="formData.position" />
                            <InputError :message="errors.position" />
                        </div>
                    </div>
                </FormSection>

                <FormSection :title="$t('Coordonnées')">
                    <div class="grid gap-4 md:grid-cols-2">
                        <div class="grid content-start gap-2">
                            <Label for="email">{{ $t('Courriel') }}</Label>
                            <Input id="email" v-model="formData.email" type="email" />
                            <InputError :message="errors.email" />
                        </div>
                        <div class="grid content-start gap-2">
                            <Label for="phone">{{ $t('Téléphone') }}</Label>
                            <Input id="phone" v-model="formData.phone" type="tel" />
                            <InputError :message="errors.phone" />
                        </div>
                    </div>
                </FormSection>

                <FormActions :label="formData.id ? $t('Enregistrer') : $t('Créer')" :processing="processing" :cancel-href="route('contact.list')" />
            </form>
        </div>
    </AppLayout>
</template>
