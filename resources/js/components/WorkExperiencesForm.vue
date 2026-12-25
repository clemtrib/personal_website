<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import FormActions from '@/components/form/FormActions.vue';
import FormSection from '@/components/form/FormSection.vue';
import { DateInput } from '@/components/ui/date-input';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { QuillEditor } from '@vueup/vue-quill';
import '@vueup/vue-quill/dist/vue-quill.snow.css';
import { computed } from 'vue';
import Toast from '../components/Toast.vue';

import { trans as t } from '@/composables/useTrans';
const props = defineProps({
    experience: {
        type: Object,
        default: () => null, // Modifier ici
    },
});

// Initialisation conditionnelle du formulaire
const form = useForm({
    location: props.experience?.location || '',
    company: props.experience?.company || '',
    job: props.experience?.job || '',
    description: props.experience?.description || '<p></p>',
    begin_at: props.experience?.begin_at || '',
    end_at: props.experience?.end_at || '',
});

// Mode édition seulement si l'expérience existe
const isEditMode = computed(() => !!props.experience?.id);

const onSubmit = () => {
    if (form.description.trim() === '<p></p>' || form.description.trim() === '<p><br></p>') {
        form.setError('description', t('Le champ missions est obligatoire'));
        return;
    }

    // Utiliser form directement pour PUT/POST
    if (isEditMode.value) form.put(route('experiences.update', props.experience.id));
    else
        form.post(route('experiences.store'), {
            preserveScroll: true,
            onSuccess: () => form.reset(),
        });
};

const page = usePage();
</script>

<template>
    <Toast :flash="page.props.flash" />
    <Head :title="isEditMode ? $t('Modifier une expérience') : $t('Ajouter une expérience')" />

    <div class="mx-auto flex w-full max-w-3xl flex-col gap-4 p-4">
        <div>
            <h1 class="text-xl font-bold">{{ isEditMode ? $t('Modifier une expérience') : $t('Ajouter une expérience') }}</h1>
            <p class="text-sm text-muted-foreground">{{ $t('Affichée dans la section Expériences de votre page publique.') }}</p>
        </div>

        <form class="flex flex-col gap-4" @submit.prevent="onSubmit">
            <FormSection>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="grid content-start gap-2">
                        <Label for="begin_at">{{ $t('Début') }} *</Label>
                        <DateInput id="begin_at" v-model="form.begin_at" type="text" required autofocus />
                        <InputError :message="form.errors.begin_at" />
                    </div>
                    <div class="grid content-start gap-2">
                        <Label for="end_at">{{ $t('Fin') }}</Label>
                        <DateInput id="end_at" v-model="form.end_at" type="text" />
                        <p class="text-xs text-muted-foreground">{{ $t('Laisser vide pour un poste en cours.') }}</p>
                        <InputError :message="form.errors.end_at" />
                    </div>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="grid content-start gap-2">
                        <Label for="job">{{ $t('Emploi') }} *</Label>
                        <Input id="job" v-model="form.job" required autocomplete="off" />
                        <InputError :message="form.errors.job" />
                    </div>
                    <div class="grid content-start gap-2">
                        <Label for="company">{{ $t('Entreprise') }}</Label>
                        <Input id="company" v-model="form.company" autocomplete="off" />
                        <InputError :message="form.errors.company" />
                    </div>
                </div>
                <div class="grid content-start gap-2 sm:max-w-sm">
                    <Label for="location">{{ $t('Ville') }} *</Label>
                    <Input id="location" v-model="form.location" required autocomplete="off" />
                    <InputError :message="form.errors.location" />
                </div>
                <div class="grid content-start gap-2">
                    <Label for="description">{{ $t('Missions') }} *</Label>
                    <QuillEditor id="description" v-model:content="form.description" theme="snow" contentType="html" class="custom-quill-style" />
                    <InputError :message="form.errors.description" />
                </div>
            </FormSection>

            <FormActions :label="isEditMode ? $t('Enregistrer') : $t('Ajouter')" :processing="form.processing" :cancel-href="route('experiences')" />
        </form>
    </div>
</template>
