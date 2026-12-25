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
    hobby: {
        type: Object,
        default: () => null, // Modifier ici
    },
});

// Initialisation conditionnelle du formulaire
const form = useForm({
    title: props.hobby?.title || '',
    description: props.hobby?.description || '',
    order: props.hobby?.order || '',
});

// Mode édition seulement si l'expérience existe
const isEditMode = computed(() => !!props.hobby?.id);

const onSubmit = () => {
    // Utiliser form directement pour PUT/POST
    if (isEditMode.value) form.put(route('hobbies.update', props.hobby.id));
    else
        form.post(route('hobbies.store'), {
            preserveScroll: true,
            onSuccess: () => form.reset(),
        });
};

const page = usePage();
</script>

<template>
    <Toast :flash="page.props.flash" />
    <Head :title="isEditMode ? $t('Modifier un loisir') : $t('Ajouter un loisir')" />

    <div class="mx-auto flex w-full max-w-3xl flex-col gap-4 p-4">
        <div>
            <h1 class="text-xl font-bold">{{ isEditMode ? $t('Modifier un loisir') : $t('Ajouter un loisir') }}</h1>
            <p class="text-sm text-muted-foreground">{{ $t('Affiché dans la section Loisirs de votre page publique.') }}</p>
        </div>

        <form class="flex flex-col gap-4" @submit.prevent="onSubmit">
            <FormSection>
                <div class="grid content-start gap-2">
                    <Label for="title">{{ $t('Nom') }} *</Label>
                    <Input id="title" v-model="form.title" required autofocus />
                    <InputError :message="form.errors.title" />
                </div>
                <div class="grid content-start gap-2">
                    <Label for="description">{{ $t('Description') }}</Label>
                    <Input id="description" v-model="form.description" autocomplete="off" />
                    <InputError :message="form.errors.description" />
                </div>
            </FormSection>

            <FormActions :label="isEditMode ? $t('Enregistrer') : $t('Ajouter')" :processing="form.processing" :cancel-href="route('hobbies')" />
        </form>
    </div>
</template>
