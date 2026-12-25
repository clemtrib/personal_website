<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import FormActions from '@/components/form/FormActions.vue';
import FormSection from '@/components/form/FormSection.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { NativeSelect } from '@/components/ui/native-select';
import { Head, useForm, usePage } from '@inertiajs/vue3';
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
    if (isEditMode.value) form.put(route('customers.update', props.customer!.id));
    else form.post(route('customers.store'), { preserveScroll: true, onSuccess: () => form.reset() });
};

const page = usePage();

function formatDate(d: string) {
    return new Date(d).toLocaleDateString(currentHtmlLang(), { year: 'numeric', month: 'long', day: 'numeric' });
}
</script>

<template>
    <Toast :flash="page.props.flash" />
    <Head :title="isEditMode ? $t('Modifier un client') : $t('Ajouter un client')" />

    <div class="mx-auto flex w-full max-w-3xl flex-col gap-4 p-4">
        <div>
            <h1 class="text-xl font-bold">{{ isEditMode ? $t('Modifier un client') : $t('Ajouter un client') }}</h1>
            <p class="text-sm text-muted-foreground">{{ $t('Coordonnées reprises sur vos factures, soumissions et contrats.') }}</p>
        </div>

        <form class="flex flex-col gap-4" @submit.prevent="onSubmit">
            <FormSection :title="$t('Identité')">
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="grid content-start gap-2">
                        <Label for="name">{{ $t('Nom ou société') }} *</Label>
                        <Input id="name" v-model="form.name" required autofocus />
                        <InputError :message="form.errors.name" />
                    </div>
                    <div class="grid content-start gap-2">
                        <Label for="company">{{ $t('Société') }}</Label>
                        <Input id="company" v-model="form.company" />
                        <InputError :message="form.errors.company" />
                    </div>
                </div>
                <div class="grid content-start gap-2 sm:max-w-xs">
                    <Label for="neq">{{ $t("NEQ (numéro d'entreprise du Québec)") }}</Label>
                    <Input id="neq" v-model="form.neq" inputmode="numeric" maxlength="10" placeholder="1234567890" />
                    <p class="text-xs text-muted-foreground">{{ $t('Facultatif ; prérempli dans vos contrats.') }}</p>
                    <InputError :message="form.errors.neq" />
                </div>
            </FormSection>

            <FormSection :title="$t('Courriels')" :description="$t('Les factures, notes de crédit et relances sont envoyées à ces adresses.')">
                <div class="grid content-start gap-2">
                    <Label for="email">{{ $t('Adresse courriel principale') }} *</Label>
                    <Input id="email" v-model="form.email" type="email" required />
                    <InputError :message="form.errors.email" />
                </div>
                <div class="grid content-start gap-2">
                    <Label for="emails_cc">{{ $t('Adresses courriel secondaires') }}</Label>
                    <Input id="emails_cc" v-model="form.emails_cc" />
                    <p class="text-xs text-muted-foreground">{{ $t('(séparées par ;)') }}</p>
                    <InputError :message="form.errors.emails_cc" />
                </div>
            </FormSection>

            <FormSection :title="$t('Adresse')">
                <div class="grid content-start gap-2">
                    <Label for="address_line_1">{{ $t('Adresse (ligne 1)') }}</Label>
                    <Input id="address_line_1" v-model="form.address_line_1" />
                    <InputError :message="form.errors.address_line_1" />
                </div>
                <div class="grid content-start gap-2">
                    <Label for="address_line_2">{{ $t('Adresse (ligne 2)') }}</Label>
                    <Input id="address_line_2" v-model="form.address_line_2" />
                    <InputError :message="form.errors.address_line_2" />
                </div>
                <div class="grid gap-4 sm:grid-cols-3">
                    <div class="grid content-start gap-2">
                        <Label for="city">{{ $t('Ville') }}</Label>
                        <Input id="city" v-model="form.city" />
                        <InputError :message="form.errors.city" />
                    </div>
                    <div class="grid content-start gap-2">
                        <Label for="province">{{ $t('Province') }}</Label>
                        <NativeSelect id="province" v-model="form.province">
                            <option value="QC">{{ $t('Québec') }}</option>
                        </NativeSelect>
                        <InputError :message="form.errors.province" />
                    </div>
                    <div class="grid content-start gap-2">
                        <Label for="zip_code">{{ $t('Code postal') }}</Label>
                        <Input id="zip_code" v-model="form.zip_code" />
                        <InputError :message="form.errors.zip_code" />
                    </div>
                </div>
                <div class="grid content-start gap-2 sm:max-w-xs">
                    <Label for="country">{{ $t('Pays') }}</Label>
                    <NativeSelect id="country" v-model="form.country">
                        <option value="CA">{{ $t('Canada') }}</option>
                    </NativeSelect>
                    <InputError :message="form.errors.country" />
                </div>
            </FormSection>

            <FormSection :title="$t('Facturation et relances')">
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="grid content-start gap-2">
                        <Label for="tjm">{{ $t('Taux horaire actuel ($/h)') }}</Label>
                        <Input id="tjm" v-model="form.tjm" type="number" min="0" step=".25" />
                        <p class="text-xs text-muted-foreground">{{ $t("Toute modification crée une nouvelle entrée dans l'historique.") }}</p>
                        <InputError :message="form.errors.tjm" />
                    </div>
                    <div class="grid content-start gap-2">
                        <Label for="communication_language">{{ $t('Langue des communications') }}</Label>
                        <NativeSelect id="communication_language" v-model="form.communication_language">
                            <option v-for="language in communicationLanguages" :key="language.code" :value="language.code">
                                {{ language.name }}
                            </option>
                        </NativeSelect>
                        <InputError :message="form.errors.communication_language" />
                    </div>
                </div>

                <label class="flex items-center gap-3 text-sm">
                    <button
                        type="button"
                        role="switch"
                        :aria-checked="form.auto_reminder"
                        class="relative inline-flex h-6 w-11 flex-shrink-0 items-center rounded-full transition-colors"
                        :class="form.auto_reminder ? 'bg-primary' : 'bg-input'"
                        @click="form.auto_reminder = !form.auto_reminder"
                    >
                        <span
                            class="inline-block h-4 w-4 transform rounded-full bg-background shadow transition-transform"
                            :class="form.auto_reminder ? 'translate-x-6' : 'translate-x-1'"
                        ></span>
                    </button>
                    {{ form.auto_reminder ? $t('Relance automatique activée') : $t('Relance automatique désactivée') }}
                </label>

                <div v-if="rate_history && rate_history.length > 0" class="overflow-hidden rounded-lg border">
                    <table class="w-full text-sm">
                        <thead class="bg-muted/50 text-left text-xs uppercase text-muted-foreground">
                            <tr>
                                <th class="px-3 py-2">{{ $t("Date d'entrée en vigueur") }}</th>
                                <th class="px-3 py-2 text-right">{{ $t('Taux ($/h)') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(r, i) in rate_history" :key="i" class="border-t">
                                <td class="px-3 py-2 text-muted-foreground">{{ formatDate(r.effective_date) }}</td>
                                <td class="px-3 py-2 text-right font-medium">{{ Number(r.rate).toFixed(2) }} $</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </FormSection>

            <FormActions
                :label="isEditMode ? $t('Enregistrer') : $t('Créer le client')"
                :processing="form.processing"
                :cancel-href="route('customers')"
            />
        </form>
    </div>
</template>
