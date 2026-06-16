<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Head, useForm } from '@inertiajs/vue3';
import { LoaderCircle, CheckCircle } from 'lucide-vue-next';
import { useRecaptcha } from '@/composables/useRecaptcha';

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
    'Gestion de clients et facturation',
    'Envoi de factures par courriel en PDF',
    'Suivi des projets et des tâches',
    'Export CSV pour la comptabilité',
];
</script>

<template>
    <Head title="Créer un compte" />

    <div class="flex min-h-screen">
        <!-- Panneau gauche : bénéfices -->
        <div class="hidden w-1/2 flex-col justify-between bg-gray-900 p-12 text-white lg:flex">
            <div>
                <div class="mb-12 flex items-center gap-2">
                    <svg width="36" height="36" viewBox="0 0 56 56" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <rect x="4" y="4" width="48" height="48" rx="12" fill="#4ade80"/>
                        <path d="M30 12L17 30H26L22 44L37 25H28Z" fill="white"/>
                    </svg>
                    <span class="text-2xl font-bold tracking-tight">faktio</span>
                </div>
                <h1 class="mb-4 text-3xl font-bold leading-tight">
                    Gérez votre activité freelance en toute simplicité.
                </h1>
                <p class="mb-10 text-gray-400">
                    Facturation, clients, projets et paiements — tout au même endroit.
                </p>
                <ul class="space-y-4">
                    <li v-for="b in benefits" :key="b" class="flex items-center gap-3">
                        <CheckCircle class="h-5 w-5 flex-shrink-0 text-green-400" />
                        <span class="text-gray-200">{{ b }}</span>
                    </li>
                </ul>
            </div>

            <div class="rounded-xl border border-gray-700 bg-gray-800 p-5">
                <p class="mb-1 text-sm font-semibold text-green-400">14 jours gratuits</p>
                <p class="text-sm text-gray-400">
                    Essayez toutes les fonctionnalités sans carte de crédit. Souscrivez ensuite à partir de <strong class="text-white">9 $ / mois</strong>.
                </p>
            </div>
        </div>

        <!-- Panneau droit : formulaire -->
        <div class="flex w-full items-center justify-center p-8 lg:w-1/2">
            <div class="w-full max-w-md">
                <div class="mb-8">
                    <div class="mb-3 inline-flex items-center gap-2 rounded-full border border-green-200 bg-green-50 px-3 py-1 text-xs font-medium text-green-700 dark:border-green-800 dark:bg-green-900/20 dark:text-green-400">
                        <CheckCircle class="h-3.5 w-3.5" />
                        14 jours d'essai gratuit — sans carte de crédit
                    </div>
                    <h2 class="text-2xl font-bold tracking-tight text-gray-900 dark:text-white">Créer votre compte</h2>
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                        Déjà inscrit ?
                        <TextLink :href="route('login')" class="underline underline-offset-4">Se connecter</TextLink>
                    </p>
                </div>

                <form @submit.prevent="submit" class="space-y-5">
                    <div class="grid gap-1.5">
                        <Label for="name">Nom complet</Label>
                        <Input
                            id="name"
                            type="text"
                            required
                            autofocus
                            tabindex="1"
                            autocomplete="name"
                            v-model="form.name"
                            placeholder="Jean Dupont"
                        />
                        <InputError :message="form.errors.name" />
                    </div>

                    <div class="grid gap-1.5">
                        <Label for="email">Adresse courriel</Label>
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
                        <Label for="password">Mot de passe</Label>
                        <Input
                            id="password"
                            type="password"
                            required
                            tabindex="3"
                            autocomplete="new-password"
                            v-model="form.password"
                            placeholder="Minimum 8 caractères"
                        />
                        <InputError :message="form.errors.password" />
                    </div>

                    <div class="grid gap-1.5">
                        <Label for="password_confirmation">Confirmer le mot de passe</Label>
                        <Input
                            id="password_confirmation"
                            type="password"
                            required
                            tabindex="4"
                            autocomplete="new-password"
                            v-model="form.password_confirmation"
                            placeholder="Répétez le mot de passe"
                        />
                        <InputError :message="form.errors.password_confirmation" />
                    </div>

                    <Button type="submit" class="mt-2 w-full" tabindex="5" :disabled="form.processing">
                        <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin" />
                        Commencer l'essai gratuit
                    </Button>

                    <p class="text-center text-xs text-gray-400">
                        En créant un compte, vous acceptez nos
                        <TextLink href="/conditions-utilisation" class="underline underline-offset-2">conditions d'utilisation</TextLink>
                        et notre
                        <TextLink href="/politique-confidentialite" class="underline underline-offset-2">politique de confidentialité</TextLink>.
                    </p>
                </form>
            </div>
        </div>
    </div>
</template>
