<script setup lang="ts">
import FormActions from '@/components/form/FormActions.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { QuillEditor } from '@vueup/vue-quill';
import '@vueup/vue-quill/dist/vue-quill.snow.css';
import axios from 'axios';
import { computed, ref } from 'vue';
import Toast from '../components/Toast.vue';

import { trans as t } from '@/composables/useTrans';
const props = defineProps({
    page: {
        type: Object,
        default: () => null,
    },
});

const appUrl = import.meta.env.VITE_APP_URL || window.location.origin;

function safeParseSeo(seo: any) {
    if (!seo) return {};
    if (typeof seo === 'object') return seo;
    try {
        // Corrige les éventuels backticks restants pour éviter une erreur
        const fixed = seo.replace(/`/g, '"');
        return JSON.parse(fixed);
    } catch (e) {
        console.warn('Impossible de parser page_seo:', seo, e);
        return {};
    }
}

const seo = safeParseSeo(props.page?.page_seo);

const form = useForm(
    {
        id: props.page?.id || '',
        page_slug: props.page?.page_slug || '',
        page_name: props.page?.page_name || '',
        hero_subtitle: props.page?.hero_subtitle || '',
        hero_title: props.page?.hero_title || '',
        hero_description: props.page?.hero_description || '',
        hero_image: null,
        content_text: props.page?.content_text || '',
        content_image: null,
        seo_description: seo?.description || '',
        seo_og_title: seo && Object.hasOwn(seo, 'og:title') ? seo['og:title'] : '',
        seo_og_description: seo && Object.hasOwn(seo, 'og:title') ? seo['og:description'] : '',
        seo_twitter_title: seo && Object.hasOwn(seo, 'og:title') ? seo['twitter:title'] : '',
        seo_twitter_description: seo && Object.hasOwn(seo, 'og:title') ? seo['twitter:description'] : '',
    },
    {
        forceFormData: true,
    },
);

const isEditMode = computed(() => !!props.page?.id);
const imageHeroPreview = ref<string | null>(null);
const imagePreview = ref<string | null>(null);
const hasExistingHeroImage = ref(!!props.page?.hero_image);
const hasExistingImage = ref(!!props.page?.content_image);
const removeExistingHeroImage = ref(false);
const removeExistingImage = ref(false);

const handleHeroFileChange = (e: Event) => {
    const input = e.target as HTMLInputElement;
    if (input.files && input.files.length > 0) {
        const file = input.files[0];
        form.hero_image = file;
        imageHeroPreview.value = URL.createObjectURL(file);
        removeExistingHeroImage.value = false;
    } else {
        form.hero_image = null;
        imageHeroPreview.value = null;
    }
};

const handleFileChange = (e: Event) => {
    const input = e.target as HTMLInputElement;
    if (input.files && input.files.length > 0) {
        const file = input.files[0];
        form.content_image = file;
        imagePreview.value = URL.createObjectURL(file);
        removeExistingImage.value = false;
    } else {
        form.content_image = null;
        imagePreview.value = null;
    }
};

const handleHeroRemoveImage = () => {
    form.hero_image = null;
    imageHeroPreview.value = null;
    if (hasExistingHeroImage.value) {
        removeExistingHeroImage.value = true;
    }
};

const handleRemoveImage = () => {
    form.content_image = null;
    imagePreview.value = null;
    if (hasExistingImage.value) {
        removeExistingImage.value = true;
    }
};

const submit = () => {
    if (form.hero_description.trim() === '<p></p>' || form.hero_description.trim() === '<p><br></p>') {
        form.setError('hero_description', t('Le champ Texte est obligatoire'));
        return;
    }

    const formData = new FormData();
    Object.entries(form.data()).forEach(([key, value]) => {
        if (value !== null && value !== undefined) {
            formData.append(key, value);
        }
    });

    if (isEditMode.value) {
        formData.append('_method', 'PUT');
    }

    if (removeExistingImage.value) {
        formData.append('remove_content_image', '1');
    }

    if (removeExistingHeroImage.value) {
        formData.append('remove_hero_image', '1');
    }

    axios
        .post(isEditMode.value ? route('pages.update', props.page.id) : route('pages.store'), formData, {
            headers: { 'Content-Type': 'multipart/form-data' },
        })
        .then((response) => {
            localStorage.setItem('flashMessage', response.data.message);
            localStorage.setItem('flashType', 'success');
            window.location.href = route('pages');
        })
        .catch((error) => {
            const message = error.response?.data?.message || t('Erreur inconnue');
            localStorage.setItem('flashMessage', message);
            localStorage.setItem('flashType', 'error');
            window.location.href = route('pages');
        });
};

const openSection = ref('hero');
const toggleSection = (section: string) => {
    openSection.value = openSection.value === section ? '' : section;
};

const inertiaPage = usePage();
</script>

<template>
    <Toast :flash="inertiaPage.props.flash" />
    <Head :title="isEditMode ? $t('Modifier une page') : $t('Ajouter une page')" />

    <div class="flex w-full flex-col gap-4 p-4">
        <div>
            <h1 class="text-xl font-bold">{{ isEditMode ? $t('Modifier une page') : $t('Ajouter une page') }}</h1>
            <p class="text-sm text-muted-foreground">{{ $t('Cliquez sur le titre d’une section pour la déplier.') }}</p>
        </div>
        <form @submit.prevent="submit" enctype="multipart/form-data" class="flex flex-col gap-8 lg:flex-row">
            <!-- Colonne gauche : formulaire -->
            <div class="flex-1">
                <!-- HERO -->
                <fieldset class="mb-4 overflow-hidden rounded-xl border border-sidebar-border/70 transition-all dark:border-sidebar-border">
                    <legend class="mx-4 cursor-pointer px-2 py-2 text-sm font-semibold" @click="toggleSection('page')">
                        {{ $t('Page') }}
                    </legend>
                    <Transition name="accordion">
                        <div v-show="openSection === 'page'" class="space-y-4 p-4">
                            <div>
                                <div class="grid content-start gap-2">
                                    <Label for="page_slug">Slug</Label>
                                    <Input id="page_slug" type="text" v-model="form.page_slug" required />
                                    <p v-if="form.errors.page_slug" class="mt-1 text-sm text-red-600">{{ form.errors.page_slug }}</p>
                                </div>

                                <div class="grid content-start gap-2">
                                    <Label for="page_name">{{ $t('Nom') }}</Label>
                                    <Input id="page_name" type="text" v-model="form.page_name" required />
                                    <p v-if="form.errors.page_name" class="mt-1 text-sm text-red-600">{{ form.errors.page_name }}</p>
                                </div>
                            </div>
                        </div>
                    </Transition>
                </fieldset>

                <!-- HERO -->
                <fieldset class="mb-4 overflow-hidden rounded-xl border border-sidebar-border/70 transition-all dark:border-sidebar-border">
                    <legend class="mx-4 cursor-pointer px-2 py-2 text-sm font-semibold" @click="toggleSection('hero')">
                        {{ $t('Entête') }}
                    </legend>
                    <Transition name="accordion">
                        <div v-show="openSection === 'hero'" class="space-y-4 p-4">
                            <div class="grid content-start gap-2">
                                <Label for="hero_subtitle">{{ $t('Surtitre') }}</Label>
                                <Input id="hero_subtitle" type="text" v-model="form.hero_subtitle" required />
                                <p v-if="form.errors.hero_subtitle" class="mt-1 text-sm text-red-600">{{ form.errors.hero_subtitle }}</p>
                            </div>

                            <div class="grid content-start gap-2">
                                <Label for="hero_title">{{ $t('Titre') }}</Label>
                                <Input id="hero_title" type="text" v-model="form.hero_title" required />
                                <p v-if="form.errors.hero_title" class="mt-1 text-sm text-red-600">{{ form.errors.hero_title }}</p>
                            </div>

                            <div class="grid content-start gap-2">
                                <Label for="hero_description">{{ $t('Texte') }}</Label>
                                <QuillEditor
                                    theme="snow"
                                    id="hero_description"
                                    v-model:content="form.hero_description"
                                    contentType="html"
                                    class="custom-quill-style"
                                    required
                                />
                                <p v-if="form.errors.hero_description" class="mt-1 text-sm text-red-600">{{ form.errors.hero_description }}</p>
                            </div>

                            <div class="grid content-start gap-2">
                                <Label for="hero_image">{{ $t('Image') }}</Label>
                                <input
                                    id="hero_image"
                                    type="file"
                                    accept="image/*"
                                    @change="handleHeroFileChange"
                                    class="block w-full text-sm text-gray-500 file:mr-4 file:rounded-md file:border-0 file:bg-gray-50 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-gray-700 hover:file:bg-gray-100"
                                />
                                <p v-if="form.errors.hero_image" class="mt-1 text-sm text-red-600">{{ form.errors.hero_image }}</p>
                            </div>
                        </div>
                    </Transition>
                </fieldset>

                <!-- Content -->
                <fieldset class="mb-4 overflow-hidden rounded-xl border border-sidebar-border/70 transition-all dark:border-sidebar-border">
                    <legend class="mx-4 cursor-pointer px-2 py-2 text-sm font-semibold" @click="toggleSection('content')">
                        {{ $t('Contenu') }}
                    </legend>
                    <Transition name="accordion">
                        <div v-show="openSection === 'content'" class="space-y-4 p-4">
                            <div class="grid content-start gap-2">
                                <Label for="content_text">{{ $t('Texte') }}</Label>
                                <QuillEditor
                                    theme="snow"
                                    id="content_text"
                                    v-model:content="form.content_text"
                                    contentType="html"
                                    class="custom-quill-style"
                                />
                                <p v-if="form.errors.content_text" class="mt-1 text-sm text-red-600">{{ form.errors.content_text }}</p>
                            </div>

                            <div class="grid content-start gap-2">
                                <Label for="content_image">{{ $t('Image') }}</Label>
                                <input
                                    id="content_image"
                                    type="file"
                                    accept="image/*"
                                    @change="handleFileChange"
                                    class="block w-full text-sm text-gray-500 file:mr-4 file:rounded-md file:border-0 file:bg-gray-50 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-gray-700 hover:file:bg-gray-100"
                                />
                                <p v-if="form.errors.content_image" class="mt-1 text-sm text-red-600">{{ form.errors.content_image }}</p>
                            </div>
                        </div>
                    </Transition>
                </fieldset>

                <fieldset class="mb-4 overflow-hidden rounded-xl border border-sidebar-border/70 transition-all dark:border-sidebar-border">
                    <legend class="mx-4 cursor-pointer px-2 py-2 text-sm font-semibold" @click="toggleSection('seo')">
                        {{ $t('SEO') }}
                    </legend>
                    <Transition name="accordion">
                        <div v-show="openSection === 'seo'" class="space-y-4 p-4">
                            <div>
                                <div class="grid content-start gap-2">
                                    <Label for="seo_description">{{ $t('Description') }}</Label>
                                    <Input id="seo_description" type="text" v-model="form.seo_description" />
                                    <p v-if="form.errors.seo_description" class="mt-1 text-sm text-red-600">{{ form.errors.seo_description }}</p>
                                </div>

                                <div class="grid content-start gap-2">
                                    <Label for="seo_og_title">{{ $t('Facebook - titre') }}</Label>
                                    <Input id="seo_og_title" type="text" v-model="form.seo_og_title" />
                                    <p v-if="form.errors.seo_og_title" class="mt-1 text-sm text-red-600">{{ form.errors.seo_og_title }}</p>
                                </div>

                                <div class="grid content-start gap-2">
                                    <Label for="seo_og_description">{{ $t('Facebook - description') }}</Label>
                                    <Input id="seo_og_description" type="text" v-model="form.seo_og_description" />
                                    <p v-if="form.errors.seo_og_description" class="mt-1 text-sm text-red-600">
                                        {{ form.errors.seo_og_description }}
                                    </p>
                                </div>

                                <div class="grid content-start gap-2">
                                    <Label for="seo_twitter_title">{{ $t('Twitter - titre') }}</Label>
                                    <Input id="seo_twitter_title" type="text" v-model="form.seo_twitter_title" />
                                    <p v-if="form.errors.seo_twitter_title" class="mt-1 text-sm text-red-600">{{ form.errors.seo_twitter_title }}</p>
                                </div>

                                <div class="grid content-start gap-2">
                                    <Label for="seo_twitter_description">{{ $t('Twitter - description') }}</Label>
                                    <Input id="seo_twitter_description" type="text" v-model="form.seo_twitter_description" />
                                    <p v-if="form.errors.seo_twitter_description" class="mt-1 text-sm text-red-600">
                                        {{ form.errors.seo_twitter_description }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    </Transition>
                </fieldset>

                <FormActions :label="isEditMode ? $t('Enregistrer') : $t('Ajouter')" :processing="form.processing" :cancel-href="route('pages')" />
            </div>

            <!-- Colonne droite : prévisualisation -->
            <div class="w-full lg:w-1/4">
                <div v-if="imageHeroPreview" class="mb-4 rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border">
                    <p class="mb-2 text-sm text-muted-foreground">{{ $t('Nouvelle image (hero) :') }}</p>
                    <img :src="imageHeroPreview" :alt="$t('Aperçu')" class="mb-2 w-full rounded-md border shadow" />
                    <Button type="button" variant="destructive" @click="handleHeroRemoveImage">{{ $t("Supprimer l'image") }}</Button>
                </div>

                <div
                    v-else-if="hasExistingHeroImage && props.page?.hero_image"
                    class="rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border"
                >
                    <p class="mb-2 text-sm text-muted-foreground">{{ $t('Image actuelle (hero) :') }}</p>
                    <img
                        :src="`${appUrl}/uploads-ovh/${props.page?.hero_image.split('/').pop()}`"
                        :alt="$t('Image actuelle')"
                        class="mb-2 w-full rounded-md border shadow"
                    />
                    <Button type="button" variant="destructive" @click="handleHeroRemoveImage">{{ $t("Supprimer l'image") }}</Button>
                </div>

                <div v-if="imagePreview" class="mb-4 rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border">
                    <p class="mb-2 text-sm text-muted-foreground">{{ $t('Nouvelle image (contenu) :') }}</p>
                    <img :src="imagePreview" :alt="$t('Aperçu')" class="mb-2 w-full rounded-md border shadow" />
                    <Button type="button" variant="destructive" @click="handleRemoveImage">{{ $t("Supprimer l'image") }}</Button>
                </div>

                <div
                    v-else-if="hasExistingImage && props.page?.content_image"
                    class="rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border"
                >
                    <p class="mb-2 text-sm text-muted-foreground">{{ $t('Image actuelle (contenu) :') }}</p>
                    <img
                        :src="`${appUrl}/uploads-ovh/${props.page?.content_image.split('/').pop()}`"
                        :alt="$t('Image actuelle')"
                        class="mb-2 w-full rounded-md border shadow"
                    />
                    <Button type="button" variant="destructive" @click="handleRemoveImage">{{ $t("Supprimer l'image") }}</Button>
                </div>
            </div>
        </form>
    </div>
</template>

<style>
/* Transition accordéon */

.accordion-enter-active,
.accordion-leave-active {
    transition:
        max-height 0.3s ease,
        opacity 0.3s ease,
        padding 0.3s ease;
    overflow: hidden;
}

.accordion-enter-from,
.accordion-leave-to {
    max-height: 0;
    opacity: 0;
    padding-top: 0;
    padding-bottom: 0;
}

.accordion-enter-to,
.accordion-leave-from {
    max-height: 1000px;
    opacity: 1;
}
</style>
