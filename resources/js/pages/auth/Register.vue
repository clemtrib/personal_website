<script setup lang="ts">
import RecaptchaNotice from '@/components/RecaptchaNotice.vue';
import InputError from '@/components/InputError.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Head, useForm } from '@inertiajs/vue3';
import { LoaderCircle, CheckCircle } from 'lucide-vue-next';
import { useRecaptcha } from '@/composables/useRecaptcha';

import { trans as t } from '@/composables/useTrans';
const { executeRecaptcha } = useRecaptcha();

const form = useForm({
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
    recaptcha_token: '',
});

const submit = async () => {
    form.recaptcha_token = await executeRecaptcha('register');
    form.post(route('register'), {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
};

const benefits = [
    t('Gestion de clients et facturation'),
    t('Envoi de factures par email en PDF'),
    t('Suivi des projets et des tâches'),
    t('Export CSV pour la comptabilité'),
];

const saasName = import.meta.env.VITE_SAAS_NAME || 'clemtrib';
</script>

<template>
    <Head :title="$t('Créer un compte')" />

    <div class="flex min-h-screen">
        <!-- Panneau gauche : bénéfices -->
        <div class="hidden w-1/2 flex-col justify-between bg-gray-900 p-12 text-white lg:flex">
            <div>
                <div class="mb-12 flex items-center gap-2">
                    <svg width="36" height="36" viewBox="0 0 56 56" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <rect x="4" y="4" width="48" height="48" rx="12" fill="#4ade80"/>
                        <path d="M30 12L17 30H26L22 44L37 25H28Z" fill="white"/>
                    </svg>
                    <span class="text-2xl font-bold tracking-tight">{{ saasName }}</span>
                </div>
                <h1 class="mb-4 text-3xl font-bold leading-tight">
                    {{ $t('Gérez votre activité freelance en toute simplicité.') }}
                </h1>
                <p class="mb-10 text-gray-400">
                    {{ $t('Facturation, clients, projets et paiements — tout au même endroit.') }}
                </p>
                <ul class="space-y-4">
                    <li v-for="b in benefits" :key="b" class="flex items-center gap-3">
                        <CheckCircle class="h-5 w-5 flex-shrink-0 text-green-400" />
                        <span class="text-gray-200">{{ b }}</span>
                    </li>
                </ul>
            </div>

            <div class="rounded-xl border border-gray-700 bg-gray-800 p-5">
                <p class="mb-1 text-sm font-semibold text-green-400">{{ $t('14 jours gratuits') }}</p>
                <p class="text-sm text-gray-400">
                    {{ $t('Essayez toutes les fonctionnalités sans carte de crédit. Souscrivez ensuite à partir de') }} <strong class="text-white">{{ $t('9 $ / mois') }}</strong>.
                </p>
            </div>
        </div>

        <!-- Panneau droit : formulaire -->
        <div class="flex w-full items-center justify-center p-8 lg:w-1/2">
            <div class="w-full max-w-md">
                <div class="mb-8">
                    <div class="mb-3 inline-flex items-center gap-2 rounded-full border border-green-200 bg-green-50 px-3 py-1 text-xs font-medium text-green-700 dark:border-green-800 dark:bg-green-900/20 dark:text-green-400">
                        <CheckCircle class="h-3.5 w-3.5" />
                        {{ $t('14 jours d\'essai gratuit — sans carte de crédit') }}
                    </div>
                    <h2 class="text-2xl font-bold tracking-tight text-gray-900 dark:text-white">{{ $t('Créer votre compte') }}</h2>
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                        {{ $t('Déjà inscrit ?') }}
                        <TextLink :href="route('login')" class="underline underline-offset-4">{{ $t('Se connecter') }}</TextLink>
                    </p>
                </div>

                <form @submit.prevent="submit" class="space-y-5">
                    <div class="grid gap-1.5">
                        <Label for="name">{{ $t('Nom complet') }}</Label>
                        <Input
                            id="name"
                            type="text"
                            required
                            autofocus
                            tabindex="1"
                            autocomplete="name"
                            v-model="form.name"
                            :placeholder="$t('Jean Dupont')"
                        />
                        <InputError :message="form.errors.name" />
                    </div>

                    <div class="grid gap-1.5">
                        <Label for="email">{{ $t('Adresse courriel') }}</Label>
                        <Input
                            id="email"
                            type="email"
                            required
                            tabindex="2"
                            autocomplete="email"
                            v-model="form.email"
                            placeholder="jean@exemple.com"
                        />
                        <InputError :message="form.errors.email" />
                    </div>

                    <div class="grid gap-1.5">
                        <Label for="password">{{ $t('Mot de passe') }}</Label>
                        <Input
                            id="password"
                            type="password"
                            required
                            tabindex="3"
                            autocomplete="new-password"
                            v-model="form.password"
                            :placeholder="$t('Minimum 8 caractères')"
                        />
                        <InputError :message="form.errors.password" />
                    </div>

                    <div class="grid gap-1.5">
                        <Label for="password_confirmation">{{ $t('Confirmer le mot de passe') }}</Label>
                        <Input
                            id="password_confirmation"
                            type="password"
                            required
                            tabindex="4"
                            autocomplete="new-password"
                            v-model="form.password_confirmation"
                            :placeholder="$t('Répétez le mot de passe')"
                        />
                        <InputError :message="form.errors.password_confirmation" />
                    </div>

                    <Button type="submit" class="mt-2 w-full" tabindex="5" :disabled="form.processing">
                        <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin" />
                        {{ $t('Commencer l\'essai gratuit') }}
                    </Button>

                    <div class="relative text-center text-sm">
                        <span class="relative bg-background px-2 text-muted-foreground">{{ $t('ou') }}</span>
                        <div class="absolute inset-0 top-1/2 -z-10 border-t border-sidebar-border/70"></div>
                    </div>

                    <a
                        :href="route('google.crm.redirect')"
                        class="flex w-full items-center justify-center gap-2 rounded-md border border-sidebar-border/70 px-4 py-2 text-sm font-medium transition-colors hover:bg-muted"
                    >
                        <svg class="h-4 w-4" viewBox="0 0 24 24"><path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/><path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.99.69-2.26 1.1-3.71 1.1-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/><path fill="#FBBC05" d="M5.84 14.14c-.22-.69-.35-1.42-.35-2.14s.13-1.45.35-2.14V7.02H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.98z"/><path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 1.99 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.02l3.66 2.84c.87-2.6 3.3-4.48 6.16-4.48z"/></svg>
                        {{ $t('Continuer avec Google') }}
                    </a>

                    <p class="text-center text-xs text-gray-400">
                        {{ $t('En créant un compte, vous acceptez nos') }}
                        <TextLink href="/conditions-utilisation" class="underline underline-offset-2">{{ $t('conditions d\'utilisation') }}</TextLink>
                        {{ $t('et notre') }}
                        <TextLink href="/politique-confidentialite" class="underline underline-offset-2">{{ $t('politique de confidentialité') }}</TextLink>.
                    </p>
                    <RecaptchaNotice class="text-center" />
                </form>
            </div>
        </div>
    </div>
</template>
