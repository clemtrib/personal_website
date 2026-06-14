<script setup lang="ts">
import { TransitionRoot } from '@headlessui/vue';
import { Head, useForm } from '@inertiajs/vue3';

import HeadingSmall from '@/components/HeadingSmall.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import SettingsLayout from '@/layouts/settings/Layout.vue';
import { type BreadcrumbItem } from '@/types';

interface Props {
    status?: string;
    slug?: string | null;
    headline?: string | null;
    bio?: string | null;
    freelancer_location?: string | null;
    profile_visible?: boolean;
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Répertoire freelance', href: '/settings/freelancer' },
];

const form = useForm({
    slug: props.slug ?? '',
    headline: props.headline ?? '',
    bio: props.bio ?? '',
    freelancer_location: props.freelancer_location ?? '',
    profile_visible: props.profile_visible ?? false,
});
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head title="Répertoire freelance" />

        <SettingsLayout>
            <HeadingSmall
                title="Répertoire de travailleurs autonomes"
                description="Renseignez ces informations et activez la visibilité pour apparaître dans le répertoire public de freelancers."
            />

            <form @submit.prevent="form.patch(route('freelancer.update'))" class="mt-6 space-y-6">
                <div class="grid gap-2">
                    <Label for="slug">Identifiant public (slug)</Label>
                    <Input id="slug" class="mt-1 block w-full" v-model="form.slug" placeholder="ex. jean-dupont" autocomplete="off" />
                    <p class="text-xs text-muted-foreground">
                        URL de votre profil public : /freelancers/<strong>{{ form.slug || 'votre-slug' }}</strong>
                    </p>
                    <InputError class="mt-1" :message="form.errors.slug" />
                </div>

                <div class="grid gap-2">
                    <Label for="headline">Titre professionnel</Label>
                    <Input id="headline" class="mt-1 block w-full" v-model="form.headline" placeholder="ex. Développeur web fullstack" autocomplete="off" />
                    <InputError class="mt-1" :message="form.errors.headline" />
                </div>

                <div class="grid gap-2">
                    <Label for="freelancer_location">Ville / Région</Label>
                    <Input id="freelancer_location" class="mt-1 block w-full" v-model="form.freelancer_location" placeholder="ex. Montréal, QC" autocomplete="off" />
                    <InputError class="mt-1" :message="form.errors.freelancer_location" />
                </div>

                <div class="grid gap-2">
                    <Label for="bio">Présentation</Label>
                    <textarea
                        id="bio"
                        class="mt-1 block w-full rounded-md border border-input bg-background px-3 py-2 text-sm shadow-sm placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring"
                        v-model="form.bio"
                        rows="5"
                        placeholder="Décrivez votre activité, vos expertises, votre approche..."
                    />
                    <InputError class="mt-1" :message="form.errors.bio" />
                </div>

                <div class="flex items-center gap-3">
                    <input
                        id="profile_visible"
                        type="checkbox"
                        class="h-4 w-4 rounded border-gray-300 text-primary focus:ring-primary"
                        v-model="form.profile_visible"
                    />
                    <Label for="profile_visible">Afficher mon profil dans le répertoire public</Label>
                </div>

                <div class="flex items-center gap-4">
                    <Button :disabled="form.processing">Enregistrer</Button>
                    <TransitionRoot :show="form.recentlySuccessful" enter="transition ease-in-out" enter-from="opacity-0" leave="transition ease-in-out" leave-to="opacity-0">
                        <p class="text-sm text-neutral-600">Enregistré.</p>
                    </TransitionRoot>
                </div>
            </form>
        </SettingsLayout>
    </AppLayout>
</template>
