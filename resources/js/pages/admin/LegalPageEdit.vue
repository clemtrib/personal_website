<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { useForm } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import InputError from '@/components/InputError.vue';
import { QuillEditor } from '@vueup/vue-quill';
import '@vueup/vue-quill/dist/vue-quill.snow.css';
import { type BreadcrumbItem } from '@/types';
import { TransitionRoot } from '@headlessui/vue';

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
        <div class="p-6 max-w-3xl space-y-6">
            <h1 class="text-2xl font-bold">{{ $t('Modifier : :title', { title: page.title }) }}</h1>

            <form @submit.prevent="submit" class="space-y-6">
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
                        style="min-height: 400px;"
                    />
                    <InputError :message="form.errors.content" />
                </div>

                <div class="flex items-center gap-4">
                    <Button :disabled="form.processing">{{ $t('Enregistrer') }}</Button>
                    <TransitionRoot :show="form.recentlySuccessful" enter="transition ease-in-out" enter-from="opacity-0" leave="transition ease-in-out" leave-to="opacity-0">
                        <p class="text-sm text-neutral-600">{{ $t('Enregistré.') }}</p>
                    </TransitionRoot>
                </div>
            </form>
        </div>
    </AppLayout>
</template>
