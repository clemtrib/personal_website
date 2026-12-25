<script setup lang="ts">
import FormActions from '@/components/form/FormActions.vue';
import FormSection from '@/components/form/FormSection.vue';
import InputError from '@/components/InputError.vue';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { TransitionRoot } from '@headlessui/vue';
import { Head, useForm } from '@inertiajs/vue3';
import { QuillEditor } from '@vueup/vue-quill';
import '@vueup/vue-quill/dist/vue-quill.snow.css';

import { trans as t } from '@/composables/useTrans';
interface AlertItem {
    id: number;
    content: string;
    starts_at: string | null;
    ends_at: string | null;
    scope: 'all' | 'crm';
}

const props = defineProps<{ alert: AlertItem | null }>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: t('Alertes'), href: '/admin/alerts' },
    { title: props.alert ? t('Modifier') : t('Créer'), href: '#' },
];

function toDatetimeLocal(value: string | null): string {
    if (!value) return '';
    const d = new Date(value);
    const pad = (n: number) => String(n).padStart(2, '0');
    return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}T${pad(d.getHours())}:${pad(d.getMinutes())}`;
}

const form = useForm({
    content: props.alert?.content ?? '',
    starts_at: toDatetimeLocal(props.alert?.starts_at ?? null),
    ends_at: toDatetimeLocal(props.alert?.ends_at ?? null),
    crmOnly: props.alert?.scope === 'crm',
});

function submit() {
    const payload = {
        content: form.content,
        starts_at: form.starts_at || null,
        ends_at: form.ends_at || null,
        scope: form.crmOnly ? 'crm' : 'all',
    };

    if (props.alert) {
        form.transform(() => payload).patch(`/admin/alerts/${props.alert!.id}`);
    } else {
        form.transform(() => payload).post('/admin/alerts');
    }
}
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head :title="alert ? $t('Modifier une alerte') : $t('Créer une alerte')" />
        <div class="mx-auto flex w-full max-w-3xl flex-col gap-4 p-4">
            <div>
                <h1 class="text-xl font-bold">{{ alert ? $t("Modifier l'alerte") : $t('Créer une alerte') }}</h1>
                <p class="text-sm text-muted-foreground">{{ $t('Bandeau affiché aux utilisateurs pendant la période choisie.') }}</p>
            </div>

            <form @submit.prevent="submit" class="flex flex-col gap-4">
                <FormSection :title="$t('Message')">
                    <div class="grid gap-2">
                        <Label>{{ $t("Texte de l'alerte") }}</Label>
                        <QuillEditor
                            v-model:content="form.content"
                            content-type="html"
                            theme="snow"
                            class="rounded-md border"
                            style="min-height: 200px"
                        />
                        <InputError :message="form.errors.content" />
                    </div>
                </FormSection>

                <FormSection :title="$t('Diffusion')">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="grid gap-2">
                            <Label for="starts_at">{{ $t('Date de début (facultatif)') }}</Label>
                            <Input id="starts_at" type="datetime-local" v-model="form.starts_at" />
                            <p class="text-xs text-muted-foreground">{{ $t("Vide = l'alerte commence immédiatement.") }}</p>
                            <InputError :message="form.errors.starts_at" />
                        </div>
                        <div class="grid gap-2">
                            <Label for="ends_at">{{ $t('Date de fin (facultatif)') }}</Label>
                            <Input id="ends_at" type="datetime-local" v-model="form.ends_at" />
                            <p class="text-xs text-muted-foreground">{{ $t("Vide = l'alerte reste active jusqu'à suppression.") }}</p>
                            <InputError :message="form.errors.ends_at" />
                        </div>
                    </div>

                    <Label class="flex items-center gap-3">
                        <Checkbox id="crm_only" v-model:checked="form.crmOnly" />
                        <span>{{ $t("Afficher uniquement dans le CRM (décoché = tout le site, y compris la page d'accueil)") }}</span>
                    </Label>
                    <InputError :message="form.errors.scope" />
                </FormSection>

                <div class="flex flex-wrap items-center gap-4">
                    <FormActions :label="$t('Enregistrer')" :processing="form.processing" cancel-href="/admin/alerts" />
                    <TransitionRoot
                        :show="form.recentlySuccessful"
                        enter="transition ease-in-out"
                        enter-from="opacity-0"
                        leave="transition ease-in-out"
                        leave-to="opacity-0"
                    >
                        <p class="text-sm text-neutral-600">{{ $t('Enregistré.') }}</p>
                    </TransitionRoot>
                </div>
            </form>
        </div>
    </AppLayout>
</template>
