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
    education: {
        type: Object,
        default: () => null, // Modifier ici
    },
});

// Initialisation conditionnelle du formulaire
const form = useForm({
    location: props.education?.location || '',
    school: props.education?.school || '',
    graduation: props.education?.graduation || '<p></p>',
    date: props.education?.date || '',
});

// Mode édition seulement si l'expérience existe
const isEditMode = computed(() => !!props.education?.id);

const onSubmit = () => {
    if (form.graduation.trim() === '<p></p>' || form.graduation.trim() === '<p><br></p>') {
        form.setError('graduation', t('Le champ Diplôme est obligatoire'));
        return;
    }

    // Utiliser form directement pour PUT/POST
    if (isEditMode.value) form.put(route('education.update', props.education.id));
    else
        form.post(route('education.store'), {
            preserveScroll: true,
            onSuccess: () => form.reset(),
        });
};

const page = usePage();
</script>

<template>
    <Toast :flash="page.props.flash" />
    <Head :title="isEditMode ? $t('Modifier un diplôme') : $t('Ajouter un diplôme')" />

    <div class="mx-auto flex w-full max-w-3xl flex-col gap-4 p-4">
        <div>
            <h1 class="text-xl font-bold">{{ isEditMode ? $t('Modifier un diplôme') : $t('Ajouter un diplôme') }}</h1>
            <p class="text-sm text-muted-foreground">{{ $t('Affiché dans la section Formation de votre page publique.') }}</p>
        </div>

        <form class="flex flex-col gap-4" @submit.prevent="onSubmit">
            <FormSection>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="grid content-start gap-2">
                        <Label for="date">{{ $t('Date') }}</Label>
                        <DateInput id="date" v-model="form.date" type="text" />
                        <InputError :message="form.errors.date" />
                    </div>
                    <div class="grid content-start gap-2">
                        <Label for="school">{{ $t('École') }} *</Label>
                        <Input id="school" v-model="form.school" required autocomplete="off" />
                        <InputError :message="form.errors.school" />
                    </div>
                </div>
                <div class="grid content-start gap-2">
                    <Label for="graduation">{{ $t('Diplôme') }} *</Label>
                    <QuillEditor id="graduation" v-model:content="form.graduation" theme="snow" contentType="html" class="custom-quill-style" />
                    <InputError :message="form.errors.graduation" />
                </div>
            </FormSection>

            <FormActions :label="isEditMode ? $t('Enregistrer') : $t('Ajouter')" :processing="form.processing" :cancel-href="route('education')" />
        </form>
    </div>
</template>
