<script setup lang="ts">
import FormActions from '@/components/form/FormActions.vue';
import FormSection from '@/components/form/FormSection.vue';
import InputError from '@/components/InputError.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { TransitionRoot } from '@headlessui/vue';
import { Head, useForm } from '@inertiajs/vue3';
import { QuillEditor } from '@vueup/vue-quill';
import '@vueup/vue-quill/dist/vue-quill.snow.css';

import { trans as t } from '@/composables/useTrans';
const props = defineProps<{
    page: { id: number; slug: string; title: string; content: string };
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: t('Pages légales'), href: '/admin/legal' },
    { title: props.page.title, href: '#' },
];

const form = useForm({
    title: props.page.title,
    content: props.page.content,
});

function submit() {
    form.patch(`/admin/legal/${props.page.id}`);
}
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head :title="`Modifier — ${page.title}`" />
        <div class="mx-auto flex w-full max-w-3xl flex-col gap-4 p-4">
            <div>
                <h1 class="text-xl font-bold">{{ $t('Modifier : :title', { title: page.title }) }}</h1>
                <p class="text-sm text-muted-foreground">{{ $t('Page publique accessible depuis le pied de page du site.') }}</p>
            </div>

            <form @submit.prevent="submit" class="flex flex-col gap-4">
                <FormSection>
                    <div class="grid gap-2">
                        <Label for="title">{{ $t('Titre') }}</Label>
                        <Input id="title" v-model="form.title" />
                        <InputError :message="form.errors.title" />
                    </div>

                    <div class="grid gap-2">
                        <Label>{{ $t('Contenu') }}</Label>
                        <QuillEditor
                            v-model:content="form.content"
                            content-type="html"
                            theme="snow"
                            class="rounded-md border"
                            style="min-height: 400px"
                        />
                        <InputError :message="form.errors.content" />
                    </div>
                </FormSection>

                <div class="flex flex-wrap items-center gap-4">
                    <FormActions :label="$t('Enregistrer')" :processing="form.processing" cancel-href="/admin/legal" />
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
