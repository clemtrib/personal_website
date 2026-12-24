<script setup lang="ts">
import RecaptchaNotice from '@/components/RecaptchaNotice.vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import InputError from '@/components/InputError.vue';
import { useRecaptcha } from '@/composables/useRecaptcha';
import { computed } from 'vue';

const { executeRecaptcha } = useRecaptcha();
const page = usePage();
const success = computed(() => (page.props.flash as any)?.success_message as string | undefined);
const saasName = import.meta.env.VITE_SAAS_NAME || 'clemtrib';

const form = useForm({
    name: '',
    email: '',
    subject: '',
    message: '',
    recaptcha_token: '',
});

async function submit() {
    form.recaptcha_token = await executeRecaptcha('support');
    form.post('/support', { preserveScroll: true });
}
</script>

<template>
    <Head :title="`Support · ${saasName}`" />

    <div class="min-h-screen bg-background text-foreground">
        <!-- Header -->
        <header class="border-b">
            <div class="mx-auto flex max-w-5xl items-center justify-between px-6 py-4">
                <Link href="/" class="flex items-center gap-2">
                    <svg width="28" height="28" viewBox="0 0 56 56" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <rect x="4" y="4" width="48" height="48" rx="12" fill="#4ade80"/>
                        <path d="M30 12L17 30H26L22 44L37 25H28Z" fill="white"/>
                    </svg>
                    <span class="text-lg font-bold tracking-tight">{{ saasName }}</span>
                </Link>
                <div class="flex items-center gap-4">
                    <Link href="/login" class="text-sm text-muted-foreground hover:text-foreground">{{ $t('Connexion') }}</Link>
                </div>
            </div>
        </header>

        <div class="mx-auto max-w-lg px-6 py-16">
            <h1 class="text-3xl font-bold">{{ $t('Contactez-nous') }}</h1>
            <p class="mt-2 text-muted-foreground">{{ $t('Une question, un problème ou une suggestion ? Nous vous répondons sous 24–48 h.') }}</p>

            <div v-if="success" class="mt-6 rounded-lg border border-green-200 bg-green-50 p-4 text-sm text-green-800 dark:border-green-800 dark:bg-green-950 dark:text-green-200">
                {{ success }}
            </div>

            <form v-else @submit.prevent="submit" class="mt-8 space-y-5">
                <div class="grid gap-2">
                    <Label for="name">{{ $t('Nom') }}</Label>
                    <Input id="name" v-model="form.name" :placeholder="$t('Jean Dupont')" autocomplete="name" />
                    <InputError :message="form.errors.name" />
                </div>
                <div class="grid gap-2">
                    <Label for="email">Email</Label>
                    <Input id="email" type="email" v-model="form.email" placeholder="jean@exemple.com" autocomplete="email" />
                    <InputError :message="form.errors.email" />
                </div>
                <div class="grid gap-2">
                    <Label for="subject">{{ $t('Sujet') }}</Label>
                    <Input id="subject" v-model="form.subject" :placeholder="$t('Problème de facturation…')" />
                    <InputError :message="form.errors.subject" />
                </div>
                <div class="grid gap-2">
                    <Label for="message">{{ $t('Message') }}</Label>
                    <textarea
                        id="message"
                        v-model="form.message"
                        rows="6"
                        :placeholder="$t('Décrivez votre problème ou question…')"
                        class="flex w-full rounded-md border border-input bg-background px-3 py-2 text-sm shadow-sm placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring"
                    />
                    <InputError :message="form.errors.message" />
                </div>
                <InputError :message="form.errors.recaptcha" />
                <Button type="submit" class="w-full" :disabled="form.processing">{{ $t('Envoyer le message') }}</Button>
                <RecaptchaNotice class="text-center" />
            </form>
        </div>

        <footer class="border-t py-6 text-center text-sm text-muted-foreground">
            <div class="flex items-center justify-center gap-6">
                <Link href="/conditions-utilisation" class="hover:text-foreground">{{ $t('CGU') }}</Link>
                <Link href="/politique-confidentialite" class="hover:text-foreground">{{ $t('Confidentialité') }}</Link>
                <Link href="/" class="hover:text-foreground">{{ $t('Accueil') }}</Link>
            </div>
        </footer>
    </div>
</template>
