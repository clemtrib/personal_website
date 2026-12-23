<script setup lang="ts">
import Toast from '@/components/Toast.vue';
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
        href:  route('contact.list'),
    },
    {
        title: t('Édition')
    }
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

// Flash message handling
const page = usePage();
const showAlert = ref(false);
watch(
    () => page.props.flash,
    (flash) => {
        if (flash?.success) {
            showAlert.value = true;
            setTimeout(() => {
                showAlert.value = false;
            }, 3000);
        }
    },
    { immediate: true },
);

// Submit handler
const handleSubmit = () => {
    if (!formData.customer_id) {
        alert(t('Veuillez sélectionner une entreprise'));
        return;
    }

    const data = { ...formData };
    const url = formData.id ? `/projects_manager/contacts/${formData.id}` : '/projects_manager/contacts/create';
    const method = formData.id ? 'put' : 'post';

    router[method](url, data, {
        onSuccess: () => {},
        onError: (errors) => {
            console.error(errors);
        },
    });
};

// Navigation for cancel button
const cancelEdit = () => {
    router.get('/projects_manager/contacts');
};
</script>

<template>
    <Toast :flash="page.props.flash" />

    <Head :title="$t('Contact')" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 rounded-xl p-4">
            <div class="relative min-h-[100vh] flex-1 rounded-xl border border-sidebar-border/70 dark:border-sidebar-border md:min-h-min">
                <form @submit.prevent="handleSubmit" class="rounded-lg bg-white p-6 shadow dark:bg-gray-800">
                    <h2 class="mb-4 text-xl font-semibold">
                        {{ formData.id ? $t('Modifier un contact') : $t('Nouveau contact') }}
                    </h2>

                    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                        <div>
                            <label for="customer_id" class="mb-2 block text-sm text-gray-700 dark:text-gray-300">{{ $t('Entreprise') }}</label>
                            <select
                                v-model="formData.customer_id"
                                name="customer_id"
                                required
                                id="customer_id"
                                class="w-full rounded border p-2 dark:border-gray-600 dark:bg-gray-700 dark:text-white"
                            >
                                <option value="">{{ $t('Sélectionner une entreprise') }}</option>
                                <option v-for="c in customers" :key="c.id" :value="c.id">{{ c.name }}</option>
                            </select>
                        </div>

                        <div>
                            <label for="name" class="mb-2 block text-sm text-gray-700 dark:text-gray-300">{{ $t('Nom') }}</label>
                            <input
                                v-model="formData.name"
                                type="text"
                                name="name"
                                id="name"
                                required
                                maxlength="255"
                                class="w-full rounded border p-2 dark:border-gray-600 dark:bg-gray-700 dark:text-white"
                            />
                        </div>

                        <div>
                            <label for="email" class="mb-2 block text-sm text-gray-700 dark:text-gray-300">Email</label>
                            <input
                                v-model="formData.email"
                                type="email"
                                name="email"
                                id="email"
                                class="w-full rounded border p-2 dark:border-gray-600 dark:bg-gray-700 dark:text-white"
                            />
                        </div>

                        <div>
                            <label for="phone" class="mb-2 block text-sm text-gray-700 dark:text-gray-300">{{ $t('Téléphone') }}</label>
                            <input
                                v-model="formData.phone"
                                type="tel"
                                name="phone"
                                id="phone"
                                class="w-full rounded border p-2 dark:border-gray-600 dark:bg-gray-700 dark:text-white"
                            />
                        </div>

                        <div>
                            <label for="position" class="mb-2 block text-sm text-gray-700 dark:text-gray-300">{{ $t('Poste') }}</label>
                            <input
                                v-model="formData.position"
                                type="text"
                                name="position"
                                id="position"
                                class="w-full rounded border p-2 dark:border-gray-600 dark:bg-gray-700 dark:text-white"
                            />
                        </div>
                    </div>

                    <div class="mt-4">
                        <button type="submit" class="w-full rounded bg-green-600 px-4 py-2 text-white hover:bg-green-700">
                            {{ formData.id ? $t('Modifier') : $t('Créer') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AppLayout>
</template>
