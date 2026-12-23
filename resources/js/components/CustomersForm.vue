<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { LoaderCircle } from 'lucide-vue-next';
import { computed } from 'vue';
import Toast from '../components/Toast.vue';

import { currentHtmlLang } from '@/composables/useTrans';
interface Rate {
    rate: string;
    effective_date: string;
}

const props = defineProps<{
    customer?: {
        id?: number;
        name?: string;
        company?: string;
        neq?: string | null;
        address_line_1?: string;
        address_line_2?: string;
        zip_code?: string;
        city?: string;
        province?: string;
        country?: string;
        tjm?: string | number;
        email?: string;
        emails_cc?: string;
        auto_reminder?: boolean;
        communication_language?: string;
    } | null;
    rate_history?: Rate[];
}>();

// Langues de communication proposées : registre Admin › Langues
const communicationLanguages = computed(
    () => (usePage().props.communicationLanguages as Array<{ code: string; name: string; is_default: boolean }>) ?? [],
);
const defaultCommunicationLanguage = communicationLanguages.value.find((l) => l.is_default)?.code ?? communicationLanguages.value[0]?.code ?? 'fr_CA';

const form = useForm({
    name: props.customer?.name || '',
    company: props.customer?.company || '',
    neq: props.customer?.neq || '',
    address_line_1: props.customer?.address_line_1 || '',
    address_line_2: props.customer?.address_line_2 || '',
    zip_code: props.customer?.zip_code || '',
    city: props.customer?.city || '',
    province: props.customer?.province || 'QC',
    country: props.customer?.country || 'CA',
    tjm: props.customer?.tjm || '',
    email: props.customer?.email || '',
    emails_cc: props.customer?.emails_cc || '',
    auto_reminder: props.customer?.auto_reminder ?? false,
    communication_language: props.customer?.communication_language || defaultCommunicationLanguage,
});

const isEditMode = computed(() => !!props.customer?.id);

const onSubmit = () => {
    isEditMode.value
        ? form.put(route('customers.update', props.customer!.id))
        : form.post(route('customers.store'), { preserveScroll: true, onSuccess: () => form.reset() });
};

const page = usePage();

function formatDate(d: string) {
    return new Date(d).toLocaleDateString(currentHtmlLang(), { year: 'numeric', month: 'long', day: 'numeric' });
}
</script>

<template>
    <Toast :flash="page.props.flash" />
    <Head :title="isEditMode ? $t('Modifier un client') : $t('Ajouter un client')" />

    <div class="rounded-lg bg-white p-6 shadow dark:bg-gray-800">
        <form @submit.prevent="onSubmit">
            <!-- Email -->
            <div class="mb-4">
                <Label for="email" class="block text-sm font-medium text-gray-700 dark:text-gray-300">{{ $t('Adresse courriel principale') }}</Label>
                <Input id="email" type="email" required tabindex="1" v-model="form.email"
                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-300 focus:ring focus:ring-indigo-200 focus:ring-opacity-50 dark:border-gray-600 dark:bg-gray-700 dark:text-white" />
                <p v-if="form.errors.email" class="mt-1 text-sm text-red-600">{{ form.errors.email }}</p>
            </div>

            <!-- Emails CC -->
            <div class="mb-4">
                <Label for="emails_cc" class="block text-sm font-medium text-gray-700 dark:text-gray-300">{{ $t('Adresses courriel secondaires') }} <span class="text-xs text-gray-400">{{ $t('(séparées par ;)') }}</span></Label>
                <Input id="emails_cc" type="text" tabindex="2" v-model="form.emails_cc"
                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-300 focus:ring focus:ring-indigo-200 focus:ring-opacity-50 dark:border-gray-600 dark:bg-gray-700 dark:text-white" />
                <p v-if="form.errors.emails_cc" class="mt-1 text-sm text-red-600">{{ form.errors.emails_cc }}</p>
            </div>

            <!-- Nom -->
            <div class="mb-4">
                <Label for="name" class="block text-sm font-medium text-gray-700 dark:text-gray-300">{{ $t('Nom ou société') }}</Label>
                <Input id="name" type="text" required tabindex="3" v-model="form.name"
                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-300 focus:ring focus:ring-indigo-200 focus:ring-opacity-50 dark:border-gray-600 dark:bg-gray-700 dark:text-white" />
                <p v-if="form.errors.name" class="mt-1 text-sm text-red-600">{{ form.errors.name }}</p>
            </div>

            <!-- Société -->
            <div class="mb-4">
                <Label for="company" class="block text-sm font-medium text-gray-700 dark:text-gray-300">{{ $t('Société') }}</Label>
                <Input id="company" type="text" tabindex="4" v-model="form.company"
                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-300 focus:ring focus:ring-indigo-200 focus:ring-opacity-50 dark:border-gray-600 dark:bg-gray-700 dark:text-white" />
                <p v-if="form.errors.company" class="mt-1 text-sm text-red-600">{{ form.errors.company }}</p>
            </div>
            <div>
                <Label for="neq" class="block text-sm font-medium text-gray-700 dark:text-gray-300">{{ $t('NEQ (numéro d\'entreprise du Québec)') }}</Label>
                <Input id="neq" type="text" inputmode="numeric" maxlength="10" v-model="form.neq" placeholder="1234567890"
                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-300 focus:ring focus:ring-indigo-200 focus:ring-opacity-50 dark:border-gray-600 dark:bg-gray-700 dark:text-white" />
                <p class="mt-1 text-xs text-muted-foreground">{{ $t('Facultatif ; prérempli dans vos contrats.') }}</p>
                <p v-if="form.errors.neq" class="mt-1 text-sm text-red-600">{{ form.errors.neq }}</p>
            </div>

            <!-- Adresse -->
            <div class="mb-4">
                <Label for="address_line_1" class="block text-sm font-medium text-gray-700 dark:text-gray-300">{{ $t('Adresse (ligne 1)') }}</Label>
                <Input id="address_line_1" type="text" tabindex="5" v-model="form.address_line_1"
                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-300 focus:ring focus:ring-indigo-200 focus:ring-opacity-50 dark:border-gray-600 dark:bg-gray-700 dark:text-white" />
            </div>

            <div class="mb-4">
                <Label for="address_line_2" class="block text-sm font-medium text-gray-700 dark:text-gray-300">{{ $t('Adresse (ligne 2)') }}</Label>
                <Input id="address_line_2" type="text" tabindex="6" v-model="form.address_line_2"
                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-300 focus:ring focus:ring-indigo-200 focus:ring-opacity-50 dark:border-gray-600 dark:bg-gray-700 dark:text-white" />
            </div>

            <!-- Ville / Province / Code postal -->
            <div class="mb-4 flex flex-col gap-4 md:flex-row">
                <div class="w-full">
                    <Label for="city" class="block text-sm font-medium text-gray-700 dark:text-gray-300">{{ $t('Ville') }}</Label>
                    <Input id="city" type="text" tabindex="7" v-model="form.city"
                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-300 focus:ring focus:ring-indigo-200 focus:ring-opacity-50 dark:border-gray-600 dark:bg-gray-700 dark:text-white" />
                </div>
                <div class="w-full">
                    <Label for="province" class="block text-sm font-medium text-gray-700 dark:text-gray-300">{{ $t('Province') }}</Label>
                    <select id="province" v-model="form.province"
                        class="mt-1 block h-[42px] w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring focus:ring-indigo-200 focus:ring-opacity-50 dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                        <option value="QC">{{ $t('Québec') }}</option>
                    </select>
                </div>
                <div class="w-full">
                    <Label for="zip_code" class="block text-sm font-medium text-gray-700 dark:text-gray-300">{{ $t('Code postal') }}</Label>
                    <Input id="zip_code" type="text" tabindex="8" v-model="form.zip_code"
                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-300 focus:ring focus:ring-indigo-200 focus:ring-opacity-50 dark:border-gray-600 dark:bg-gray-700 dark:text-white" />
                </div>
            </div>

            <!-- Pays -->
            <div class="mb-4">
                <Label for="country" class="block text-sm font-medium text-gray-700 dark:text-gray-300">{{ $t('Pays') }}</Label>
                <select id="country" v-model="form.country"
                    class="mt-1 block h-[42px] w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring focus:ring-indigo-200 focus:ring-opacity-50 dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                    <option value="CA">{{ $t('Canada') }}</option>
                </select>
            </div>

            <!-- Relances -->
            <div class="mb-4 rounded-lg border border-gray-200 bg-gray-50 p-4 dark:border-gray-600 dark:bg-gray-700">
                <p class="mb-3 text-sm font-medium text-gray-700 dark:text-gray-200">{{ $t('Relances automatiques') }}</p>
                <div class="mb-3 flex items-center gap-3">
                    <button
                        type="button"
                        @click="form.auto_reminder = !form.auto_reminder"
                        class="relative inline-flex h-6 w-11 flex-shrink-0 items-center rounded-full transition-colors"
                        :class="form.auto_reminder ? 'bg-indigo-600' : 'bg-gray-300 dark:bg-gray-600'"
                    >
                        <span
                            class="inline-block h-4 w-4 transform rounded-full bg-white transition-transform"
                            :class="form.auto_reminder ? 'translate-x-6' : 'translate-x-1'"
                        ></span>
                    </button>
                    <span class="text-sm text-gray-700 dark:text-gray-300">
                        {{ form.auto_reminder ? $t('Relance automatique activée') : $t('Relance automatique désactivée') }}
                    </span>
                </div>
                <div class="grid gap-2">
                    <Label for="communication_language" class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                        {{ $t('Langue des communications') }}
                    </Label>
                    <select
                        id="communication_language"
                        v-model="form.communication_language"
                        class="mt-1 block h-[42px] w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring focus:ring-indigo-200 focus:ring-opacity-50 dark:border-gray-600 dark:bg-gray-700 dark:text-white"
                    >
                        <option v-for="language in communicationLanguages" :key="language.code" :value="language.code">{{ language.name }}</option>
                    </select>
                    <p v-if="form.errors.communication_language" class="mt-1 text-sm text-red-600">{{ form.errors.communication_language }}</p>
                </div>
            </div>

            <!-- Taux horaire -->
            <div class="mb-4">
                <Label for="tjm" class="block text-sm font-medium text-gray-700 dark:text-gray-300">{{ $t('Taux horaire actuel ($/h)') }}</Label>
                <Input id="tjm" type="number" min="0" step=".25" tabindex="9" v-model="form.tjm"
                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-300 focus:ring focus:ring-indigo-200 focus:ring-opacity-50 dark:border-gray-600 dark:bg-gray-700 dark:text-white" />
                <p class="mt-1 text-xs text-gray-400">{{ $t('Toute modification crée une nouvelle entrée dans l\'historique.') }}</p>
                <p v-if="form.errors.tjm" class="mt-1 text-sm text-red-600">{{ form.errors.tjm }}</p>
            </div>

            <!-- Historique des taux -->
            <div v-if="rate_history && rate_history.length > 0" class="mb-6 rounded-lg border border-gray-200 bg-gray-50 p-4 dark:border-gray-600 dark:bg-gray-700">
                <p class="mb-2 text-sm font-medium text-gray-700 dark:text-gray-200">{{ $t('Historique des taux') }}</p>
                <table class="w-full text-sm">
                    <thead>
                        <tr class="text-left text-xs text-gray-500 dark:text-gray-400">
                            <th class="pb-1">{{ $t('Date d\'entrée en vigueur') }}</th>
                            <th class="pb-1 text-right">{{ $t('Taux ($/h)') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="(r, i) in rate_history" :key="i" class="border-t border-gray-100 dark:border-gray-600">
                            <td class="py-1 text-gray-600 dark:text-gray-300">{{ formatDate(r.effective_date) }}</td>
                            <td class="py-1 text-right font-medium">{{ Number(r.rate).toFixed(2) }} $</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="mt-6">
                <Button type="submit" class="mt-2 w-full" tabindex="10" :disabled="form.processing">
                    <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin" />
                    {{ $t('Enregistrer') }}
                </Button>
            </div>
        </form>
    </div>
</template>
