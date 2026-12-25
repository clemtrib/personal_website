<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import FormActions from '@/components/form/FormActions.vue';
import FormSection from '@/components/form/FormSection.vue';
import { Label } from '@/components/ui/label';
import { NativeSelect } from '@/components/ui/native-select';
import { RangeInput } from '@/components/ui/range-input';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import Toast from '../components/Toast.vue';

const props = defineProps({
    meet: {
        type: Object,
        default: () => null, // Modifier ici
    },
});

// Initialisation conditionnelle du formulaire
const form = useForm({
    days_multiple: props.meet?.days_multiple || null,
    duration: props.meet?.duration || null,
    datetime_range: props.meet?.start_datetime || null,
});

// Mode édition seulement si l'expérience existe
const isEditMode = computed(() => !!props.meet?.id);

const onSubmit = () => {
    // Utiliser form directement pour PUT/POST
    if (isEditMode.value) form.put(route('meets.update', props.meet.id));
    else
        form.post(route('meets.store'), {
            preserveScroll: true,
            onSuccess: () => form.reset(),
        });
};

const page = usePage();
</script>

<template>
    <Toast :flash="page.props.flash" />
    <Head :title="isEditMode ? $t('Modifier une plage horaire') : $t('Ajouter une plage horaire')" />

    <div class="mx-auto flex w-full max-w-3xl flex-col gap-4 p-4">
        <div>
            <h1 class="text-xl font-bold">{{ isEditMode ? $t('Modifier une plage horaire') : $t('Ajouter une plage horaire') }}</h1>
            <p class="text-sm text-muted-foreground">
                {{ $t('Créneaux proposés à la prise de rendez-vous (lien Google Meet généré automatiquement).') }}
            </p>
        </div>

        <form class="flex flex-col gap-4" @submit.prevent="onSubmit">
            <FormSection>
                <div class="grid content-start gap-2">
                    <Label for="datetime_range">{{ $t('Plage de dates') }} *</Label>
                    <RangeInput id="datetime_range" v-model="form.datetime_range" type="text" required autofocus />
                    <InputError :message="form.errors.datetime_range" />
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="grid content-start gap-2">
                        <Label for="duration">{{ $t('Durée des rencontres') }}</Label>
                        <NativeSelect id="duration" v-model="form.duration">
                            <option value="15">{{ $t('15 minutes') }}</option>
                            <option value="30">{{ $t('30 minutes') }}</option>
                            <option value="45">{{ $t('45 minutes') }}</option>
                            <option value="60">{{ $t('60 minutes') }}</option>
                        </NativeSelect>
                        <InputError :message="form.errors.duration" />
                    </div>
                    <div class="grid content-start gap-2">
                        <Label for="days_multiple">{{ $t('Jours disponibles') }}</Label>
                        <select
                            id="days_multiple"
                            v-model="form.days_multiple"
                            multiple
                            class="h-32 w-full rounded-md border border-input bg-background px-3 py-2 text-sm shadow-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                        >
                            <option value="1">{{ $t('Lundi') }}</option>
                            <option value="2">{{ $t('Mardi') }}</option>
                            <option value="3">{{ $t('Mercredi') }}</option>
                            <option value="4">{{ $t('Jeudi') }}</option>
                            <option value="5">{{ $t('Vendredi') }}</option>
                        </select>
                        <p class="text-xs text-muted-foreground">{{ $t('Ctrl (ou Cmd) + clic pour en choisir plusieurs.') }}</p>
                        <InputError :message="form.errors.days_multiple" />
                    </div>
                </div>
            </FormSection>

            <FormActions :label="isEditMode ? $t('Enregistrer') : $t('Ajouter')" :processing="form.processing" :cancel-href="route('meets')" />
        </form>
    </div>
</template>
