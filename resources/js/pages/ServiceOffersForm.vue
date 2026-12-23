<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { LoaderCircle, Plus, X } from 'lucide-vue-next';
import { computed } from 'vue';
import Toast from '../components/Toast.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { serviceOfferIcons, type ServiceOffer } from '@/lib/serviceOffers';

import { trans as t } from '@/composables/useTrans';
const props = defineProps<{
    offer: ServiceOffer | null;
    icons: string[];
}>();

const MAX_DELIVERABLES = 6;
const isEditMode = computed(() => !!props.offer?.id);

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'CRM' },
    { title: t('Offres de service'), href: '/dashboard/service-offers/list' },
    { title: isEditMode.value ? 'Modifier' : 'Ajouter' },
];

const form = useForm({
    title: props.offer?.title ?? '',
    audience: props.offer?.audience ?? '',
    summary: props.offer?.summary ?? '',
    deliverables: props.offer?.deliverables?.length ? [...props.offer.deliverables] : [''],
    process: props.offer?.process ?? '',
    icon: props.offer?.icon ?? 'code',
    is_featured: props.offer?.is_featured ?? false,
    is_visible: props.offer?.is_visible ?? true,
});

const addDeliverable = () => {
    if (form.deliverables.length < MAX_DELIVERABLES) form.deliverables.push('');
};
const removeDeliverable = (index: number) => {
    form.deliverables.splice(index, 1);
    if (!form.deliverables.length) form.deliverables.push('');
};

const deliverableError = computed(() => {
    const key = Object.keys(form.errors).find((k) => k.startsWith('deliverables'));
    return key ? (form.errors as Record<string, string>)[key] : undefined;
});

const onSubmit = () => {
    if (isEditMode.value && props.offer) {
        form.put(route('service-offers.update', props.offer.id));
    } else {
        form.post(route('service-offers.store'));
    }
};

const page = usePage();
</script>

<template>
    <Toast :flash="page.props.flash" />
    <Head :title="isEditMode ? $t('Modifier une offre') : $t('Ajouter une offre')" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="p-4">
            <div class="rounded-lg bg-white p-6 shadow dark:bg-gray-800">
                <form class="grid gap-5" @submit.prevent="onSubmit">
                    <div class="grid gap-2">
                        <Label for="title">{{ $t('Titre de l\'offre *') }}</Label>
                        <Input id="title" v-model="form.title" required maxlength="255" :placeholder="$t('Ex. Application web sur mesure')" />
                        <InputError :message="form.errors.title" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="audience">{{ $t('Pour qui ?') }}</Label>
                        <Input id="audience" v-model="form.audience" maxlength="255" :placeholder="$t('Ex. PME et startups avec un besoin métier précis')" />
                        <InputError :message="form.errors.audience" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="summary">{{ $t('Accroche *') }}</Label>
                        <Textarea id="summary" v-model="form.summary" required maxlength="600" rows="3" :placeholder="$t('Le problème que vous résolvez et ce que le client y gagne, en 2-3 phrases.')" />
                        <p class="text-xs text-muted-foreground">{{ form.summary.length }} / 600</p>
                        <InputError :message="form.errors.summary" />
                    </div>

                    <div class="grid gap-2">
                        <Label>{{ $t('Livrables (jusqu\'à :max)', { max: MAX_DELIVERABLES }) }}</Label>
                        <div v-for="(_, index) in form.deliverables" :key="index" class="flex items-center gap-2">
                            <Input v-model="form.deliverables[index]" maxlength="120" :placeholder="`Livrable ${index + 1}`" />
                            <button type="button" class="text-muted-foreground hover:text-red-500" :title="$t('Retirer')" @click="removeDeliverable(index)">
                                <X class="h-4 w-4" />
                            </button>
                        </div>
                        <button
                            v-if="form.deliverables.length < MAX_DELIVERABLES"
                            type="button"
                            class="flex w-fit items-center gap-1 text-sm text-primary hover:underline"
                            @click="addDeliverable"
                        >
                            <Plus class="h-4 w-4" /> {{ $t('Ajouter un livrable') }}
                        </button>
                        <InputError :message="deliverableError" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="process">{{ $t('Déroulement / durée') }}</Label>
                        <Input id="process" v-model="form.process" maxlength="255" :placeholder="$t('Ex. Cadrage, puis livraisons toutes les 2 semaines')" />
                        <InputError :message="form.errors.process" />
                    </div>

                    <div class="grid gap-2">
                        <Label>{{ $t('Icône') }}</Label>
                        <div class="flex flex-wrap gap-2">
                            <button
                                v-for="icon in icons"
                                :key="icon"
                                type="button"
                                :title="$t(serviceOfferIcons[icon]?.label ?? icon)"
                                class="flex h-10 w-10 items-center justify-center rounded-lg border transition"
                                :class="form.icon === icon ? 'border-green-500 bg-green-50 text-green-600 dark:bg-green-900/30' : 'border-input hover:bg-accent'"
                                @click="form.icon = icon"
                            >
                                <component :is="serviceOfferIcons[icon]?.component" class="h-5 w-5" />
                            </button>
                        </div>
                        <InputError :message="form.errors.icon" />
                    </div>

                    <div class="flex flex-wrap gap-6 text-sm">
                        <label class="flex items-center gap-2">
                            <input v-model="form.is_visible" type="checkbox" />
                            {{ $t('Publiée (visible sur la page publique)') }}
                        </label>
                        <label class="flex items-center gap-2">
                            <input v-model="form.is_featured" type="checkbox" />
                            {{ $t('Mettre en vedette (une seule offre à la fois)') }}
                        </label>
                    </div>

                    <div class="flex gap-2">
                        <Button type="submit" :disabled="form.processing">
                            <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin" />
                            {{ isEditMode ? $t('Enregistrer') : $t("Créer l'offre") }}
                        </Button>
                        <Link :href="route('service-offers')">
                            <Button type="button" variant="secondary">{{ $t('Annuler') }}</Button>
                        </Link>
                    </div>
                </form>
            </div>
        </div>
    </AppLayout>
</template>
