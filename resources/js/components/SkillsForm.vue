<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import FormActions from '@/components/form/FormActions.vue';
import FormSection from '@/components/form/FormSection.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import Toast from '../components/Toast.vue';

const props = defineProps({
    skill: {
        type: Object,
        default: () => null, // Modifier ici
    },
});

// Initialisation conditionnelle du formulaire
const form = useForm({
    label: props.skill?.label || '',
    order: props.skill?.order || '',
});

// Mode édition seulement si l'expérience existe
const isEditMode = computed(() => !!props.skill?.id);

const onSubmit = () => {
    // Utiliser form directement pour PUT/POST
    if (isEditMode.value) form.put(route('skills.update', props.skill.id));
    else
        form.post(route('skills.store'), {
            preserveScroll: true,
            onSuccess: () => form.reset(),
        });
};

const page = usePage();
</script>

<template>
    <Toast :flash="page.props.flash" />
    <Head :title="isEditMode ? $t('Modifier une compétence') : $t('Ajouter une compétence')" />

    <div class="mx-auto flex w-full max-w-3xl flex-col gap-4 p-4">
        <div>
            <h1 class="text-xl font-bold">{{ isEditMode ? $t('Modifier une compétence') : $t('Ajouter une compétence') }}</h1>
            <p class="text-sm text-muted-foreground">{{ $t('Affichée dans la section Compétences de votre page publique.') }}</p>
        </div>

        <form class="flex flex-col gap-4" @submit.prevent="onSubmit">
            <FormSection>
                <div class="grid content-start gap-2">
                    <Label for="label">{{ $t('Nom') }} *</Label>
                    <Input id="label" v-model="form.label" required autofocus />
                    <InputError :message="form.errors.label" />
                </div>
            </FormSection>

            <FormActions :label="isEditMode ? $t('Enregistrer') : $t('Ajouter')" :processing="form.processing" :cancel-href="route('skills')" />
        </form>
    </div>
</template>
