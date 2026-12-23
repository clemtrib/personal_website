<script setup lang="ts">
import { TransitionRoot } from '@headlessui/vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

import DeleteUser from '@/components/DeleteUser.vue';
import HeadingSmall from '@/components/HeadingSmall.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { trans as t } from '@/composables/useTrans';
import AppLayout from '@/layouts/AppLayout.vue';
import SettingsLayout from '@/layouts/settings/Layout.vue';
import { type BreadcrumbItem, type SharedData, type User } from '@/types';

defineProps<{
    mustVerifyEmail: boolean;
    status?: string;
}>();

const breadcrumbs: BreadcrumbItem[] = [{ title: t('Profil'), href: '/settings/profile' }];

const page = usePage<SharedData>();
const user = page.props.auth.user as User & { locale?: string | null };

// Le choix de la langue n'apparaît que si plusieurs langues sont actives
const locales = computed(() => page.props.locales ?? []);

const form = useForm({
    name: user.name,
    email: user.email,
    locale: user.locale ?? '',
});

function submit() {
    form.transform((data) => ({ ...data, locale: data.locale || null })).patch(route('profile.update'), {
        // Recharge complète si la langue change : toute l'interface est retraduite
        onSuccess: () => {
            if ((form.locale || null) !== (user.locale ?? null)) window.location.reload();
        },
    });
}
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head :title="$t('Profil')" />

        <SettingsLayout>
            <HeadingSmall :title="$t('Informations de base')" :description="$t('Votre nom et adresse email')" />

            <form @submit.prevent="submit" class="mt-6 space-y-6">
                <div class="grid gap-2">
                    <Label for="name">{{ $t('Nom') }}</Label>
                    <Input id="name" class="mt-1 block w-full" v-model="form.name" required autocomplete="name" :placeholder="$t('Nom complet')" />
                    <InputError class="mt-2" :message="form.errors.name" />
                </div>

                <div class="grid gap-2">
                    <Label for="email">{{ $t('Adresse email') }}</Label>
                    <Input
                        id="email"
                        type="email"
                        class="mt-1 block w-full"
                        v-model="form.email"
                        required
                        autocomplete="username"
                        :placeholder="$t('email@exemple.com')"
                    />
                    <InputError class="mt-2" :message="form.errors.email" />
                </div>

                <div v-if="locales.length > 1" class="grid gap-2">
                    <Label for="locale">{{ $t("Langue de l'interface") }}</Label>
                    <select
                        id="locale"
                        v-model="form.locale"
                        class="mt-1 block h-10 w-full rounded-md border border-input bg-background px-3 text-sm"
                    >
                        <option value="">{{ $t('Langue par défaut') }}</option>
                        <option v-for="language in locales" :key="language.code" :value="language.code">{{ language.native_name }}</option>
                    </select>
                    <InputError class="mt-2" :message="form.errors.locale" />
                </div>

                <div v-if="mustVerifyEmail && !($page.props.auth.user as User).email_verified_at">
                    <p class="mt-2 text-sm text-neutral-800">
                        {{ $t("Votre adresse email n'est pas vérifiée.") }}
                        <Link
                            :href="route('verification.send')"
                            method="post"
                            as="button"
                            class="rounded-md text-sm text-neutral-600 underline hover:text-neutral-900"
                        >
                            {{ $t("Renvoyer l'email de vérification.") }}
                        </Link>
                    </p>
                    <div v-if="status === 'verification-link-sent'" class="mt-2 text-sm font-medium text-green-600">
                        {{ $t('Un nouveau lien a été envoyé à votre adresse email.') }}
                    </div>
                </div>

                <div class="flex items-center gap-4">
                    <Button :disabled="form.processing">{{ $t('Enregistrer') }}</Button>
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

            <DeleteUser />
        </SettingsLayout>
    </AppLayout>
</template>
