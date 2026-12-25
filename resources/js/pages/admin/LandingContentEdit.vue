<script setup lang="ts">
import FormActions from '@/components/form/FormActions.vue';
import FormSection from '@/components/form/FormSection.vue';
import InputError from '@/components/InputError.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { TransitionRoot } from '@headlessui/vue';
import { Head, useForm } from '@inertiajs/vue3';

import { trans as t } from '@/composables/useTrans';
interface LandingContent {
    badge_text: string;
    hero_title_line2: string;
    hero_description: string;
    cta_text: string;
    card1_title: string;
    card1_description: string;
    card2_title: string;
    card2_description: string;
    card3_title: string;
    card3_description: string;
    pricing_title: string;
    pricing_subtitle: string;
}

const props = defineProps<{ content: LandingContent }>();

const breadcrumbs: BreadcrumbItem[] = [{ title: t("Page d'accueil"), href: '/admin/landing' }];

const form = useForm({ ...props.content });

const saasName = import.meta.env.VITE_SAAS_NAME || 'clemtrib';

function submit() {
    form.patch('/admin/landing');
}
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head :title="$t('Modifier — Page d\'accueil')" />
        <div class="flex w-full flex-col gap-4 p-4">
            <div>
                <h1 class="text-xl font-bold">{{ $t("Page d'accueil (:app)", { app: saasName }) }}</h1>
                <p class="text-sm text-muted-foreground">{{ $t('Modifie le contenu affiché sur la page de présentation publique (/).') }}</p>
            </div>

            <form @submit.prevent="submit" class="flex flex-col gap-4">
                <FormSection :title="$t('En-tête')">
                    <div class="grid gap-2">
                        <Label for="badge_text">{{ $t('Badge (au-dessus du titre)') }}</Label>
                        <Input id="badge_text" v-model="form.badge_text" />
                        <InputError :message="form.errors.badge_text" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="hero_title_line2">{{ $t('Titre — deuxième ligne (sous « :app »)', { app: saasName }) }}</Label>
                        <Input id="hero_title_line2" v-model="form.hero_title_line2" />
                        <InputError :message="form.errors.hero_title_line2" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="hero_description">{{ $t('Sous-titre') }}</Label>
                        <Textarea id="hero_description" v-model="form.hero_description" rows="2" />
                        <InputError :message="form.errors.hero_description" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="cta_text">{{ $t('Texte du bouton principal') }}</Label>
                        <Input id="cta_text" v-model="form.cta_text" />
                        <InputError :message="form.errors.cta_text" />
                    </div>
                </FormSection>

                <div class="grid gap-4 lg:grid-cols-3">
                    <FormSection :title="$t('Carte 1 — :app CRM', { app: saasName })">
                        <div class="grid gap-2">
                            <Label for="card1_title">{{ $t('Titre') }}</Label>
                            <Input id="card1_title" v-model="form.card1_title" />
                            <InputError :message="form.errors.card1_title" />
                        </div>
                        <div class="grid gap-2">
                            <Label for="card1_description">{{ $t('Description') }}</Label>
                            <Textarea id="card1_description" v-model="form.card1_description" rows="2" />
                            <InputError :message="form.errors.card1_description" />
                        </div>
                    </FormSection>

                    <FormSection :title="$t('Carte 2 — Répertoire freelance')">
                        <div class="grid gap-2">
                            <Label for="card2_title">{{ $t('Titre') }}</Label>
                            <Input id="card2_title" v-model="form.card2_title" />
                            <InputError :message="form.errors.card2_title" />
                        </div>
                        <div class="grid gap-2">
                            <Label for="card2_description">{{ $t('Description') }}</Label>
                            <Textarea id="card2_description" v-model="form.card2_description" rows="2" />
                            <InputError :message="form.errors.card2_description" />
                        </div>
                    </FormSection>

                    <FormSection :title="$t('Carte 3 — Portfolio')">
                        <div class="grid gap-2">
                            <Label for="card3_title">{{ $t('Titre') }}</Label>
                            <Input id="card3_title" v-model="form.card3_title" />
                            <InputError :message="form.errors.card3_title" />
                        </div>
                        <div class="grid gap-2">
                            <Label for="card3_description">{{ $t('Description') }}</Label>
                            <Textarea id="card3_description" v-model="form.card3_description" rows="2" />
                            <InputError :message="form.errors.card3_description" />
                        </div>
                    </FormSection>
                </div>

                <FormSection :title="$t('Section tarifs')">
                    <div class="grid gap-2">
                        <Label for="pricing_title">{{ $t('Titre de la section tarifs') }}</Label>
                        <Input id="pricing_title" v-model="form.pricing_title" />
                        <InputError :message="form.errors.pricing_title" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="pricing_subtitle">{{ $t('Sous-titre de la section tarifs') }}</Label>
                        <Input id="pricing_subtitle" v-model="form.pricing_subtitle" />
                        <InputError :message="form.errors.pricing_subtitle" />
                    </div>
                </FormSection>

                <div class="flex flex-wrap items-center gap-4">
                    <FormActions :label="$t('Enregistrer')" :processing="form.processing" cancel-href="/dashboard" />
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
