<script setup lang="ts">
import FormActions from '@/components/form/FormActions.vue';
import FormSection from '@/components/form/FormSection.vue';
import InputError from '@/components/InputError.vue';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { trans as t } from '@/composables/useTrans';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, useForm } from '@inertiajs/vue3';

interface LanguageItem {
    id: number;
    code: string;
    name: string;
    native_name: string | null;
    url_prefix: string | null;
    is_active: boolean;
    is_default: boolean;
    for_communication: boolean;
}

const props = defineProps<{ language: LanguageItem | null }>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: t('Langues'), href: '/admin/languages' },
    { title: props.language ? t('Modifier') : t('Ajouter'), href: '#' },
];

const form = useForm({
    code: props.language?.code ?? '',
    name: props.language?.name ?? '',
    native_name: props.language?.native_name ?? '',
    url_prefix: props.language?.url_prefix ?? '',
    is_active: props.language?.is_active ?? false,
    is_default: props.language?.is_default ?? false,
    for_communication: props.language?.for_communication ?? false,
});

function submit() {
    if (props.language) {
        // eslint-disable-next-line @typescript-eslint/no-unused-vars -- le code n'est pas modifiable
        form.transform(({ code, ...data }) => data).patch(`/admin/languages/${props.language.id}`);
    } else {
        form.post('/admin/languages');
    }
}
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head :title="language ? $t('Modifier une langue') : $t('Ajouter une langue')" />
        <div class="mx-auto flex w-full max-w-3xl flex-col gap-4 p-4">
            <div>
                <h1 class="text-xl font-bold">{{ language ? $t('Modifier la langue') : $t('Ajouter une langue') }}</h1>
            </div>

            <form @submit.prevent="submit" class="flex flex-col gap-4">
                <FormSection :title="$t('Identification')">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="grid gap-2">
                            <Label for="code">{{ $t('Code') }}</Label>
                            <Input id="code" v-model="form.code" :disabled="!!language" placeholder="en_CA" maxlength="10" />
                            <p class="text-xs text-muted-foreground">
                                {{ $t('Format langue_PAYS (fr_CA, en_CA). Non modifiable après création.') }}
                            </p>
                            <InputError :message="form.errors.code" />
                        </div>
                        <div class="grid gap-2">
                            <Label for="url_prefix">{{ $t("Préfixe d'URL") }}</Label>
                            <Input id="url_prefix" v-model="form.url_prefix" placeholder="en" maxlength="10" />
                            <p class="text-xs text-muted-foreground">
                                {{ $t('Utilisé dans les adresses publiques quand plusieurs langues sont actives (/en/me).') }}
                            </p>
                            <InputError :message="form.errors.url_prefix" />
                        </div>
                        <div class="grid gap-2">
                            <Label for="name">{{ $t('Nom') }}</Label>
                            <Input id="name" v-model="form.name" :placeholder="$t('Anglais (Canada)')" maxlength="100" />
                            <p class="text-xs text-muted-foreground">{{ $t('Affiché dans le backoffice.') }}</p>
                            <InputError :message="form.errors.name" />
                        </div>
                        <div class="grid gap-2">
                            <Label for="native_name">{{ $t('Nom natif') }}</Label>
                            <Input id="native_name" v-model="form.native_name" placeholder="English" maxlength="100" />
                            <p class="text-xs text-muted-foreground">{{ $t('Affiché dans le sélecteur de langue public.') }}</p>
                            <InputError :message="form.errors.native_name" />
                        </div>
                    </div>
                </FormSection>

                <FormSection :title="$t('Utilisation')">
                    <div class="space-y-3">
                        <Label class="flex items-center gap-3">
                            <Checkbox id="is_active" v-model:checked="form.is_active" :disabled="form.is_default" />
                            <span>{{ $t("Active : proposée pour l'interface et les contenus") }}</span>
                        </Label>
                        <InputError :message="form.errors.is_active" />

                        <Label class="flex items-center gap-3">
                            <Checkbox
                                id="is_default"
                                v-model:checked="form.is_default"
                                :disabled="!!language?.is_default"
                                @update:checked="(value: boolean) => value && (form.is_active = true)"
                            />
                            <span>{{ $t('Langue par défaut (une seule, toujours active)') }}</span>
                        </Label>
                        <InputError :message="form.errors.is_default" />

                        <Label class="flex items-center gap-3">
                            <Checkbox id="for_communication" v-model:checked="form.for_communication" />
                            <span>{{ $t('Langue de communication : proposée sur la fiche client (factures, relances)') }}</span>
                        </Label>
                        <InputError :message="form.errors.for_communication" />
                    </div>
                </FormSection>

                <FormActions :label="$t('Enregistrer')" :processing="form.processing" cancel-href="/admin/languages" />
            </form>
        </div>
    </AppLayout>
</template>
