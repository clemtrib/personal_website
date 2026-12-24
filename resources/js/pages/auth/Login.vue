<script setup lang="ts">
import RecaptchaNotice from '@/components/RecaptchaNotice.vue';
import InputError from '@/components/InputError.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AuthBase from '@/layouts/AuthLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { LoaderCircle } from 'lucide-vue-next';
import { route } from 'ziggy-js';
import { useRecaptcha } from '@/composables/useRecaptcha';

defineProps<{
    status?: string;
    canResetPassword: boolean;
    canRegister: boolean;
}>();

const { executeRecaptcha } = useRecaptcha();

const form = useForm({
    email: '',
    password: '',
    remember: false,
    recaptcha_token: '',
});

const submit = async () => {
    form.recaptcha_token = await executeRecaptcha('login');
    form.post(route('login'), {
        onFinish: () => form.reset('password'),
    });
};

</script>

<template>
    <AuthBase :title="$t('Connectez-vous à votre compte')" :description="$t('Saisissez votre email et votre mot de passe pour vous connecter')">
        <Head :title="$t('Se connecter')" />

        <div v-if="status" class="mb-4 text-center text-sm font-medium text-green-600">
            {{ status }}
        </div>

        <form @submit.prevent="submit" class="flex flex-col gap-6">
            <div class="grid gap-6">
                <div class="grid gap-2">
                    <Label for="email">{{ $t('Adresse email') }}</Label>
                    <Input
                        id="email"
                        type="email"
                        required
                        autofocus
                        tabindex="1"
                        autocomplete="email"
                        v-model="form.email"
                        placeholder="email@example.com"
                    />
                    <InputError :message="form.errors.email" />
                </div>

                <div class="grid gap-2">
                    <div class="flex items-center justify-between">
                        <Label for="password">{{ $t('Mot de passe') }}</Label>
                        <TextLink v-if="canResetPassword" :href="route('password.request')" class="text-sm" tabindex="5"> {{ $t('Mot de passe oublié ?') }} </TextLink>
                    </div>
                    <Input
                        id="password"
                        type="password"
                        required
                        tabindex="2"
                        autocomplete="current-password"
                        v-model="form.password"
                        :placeholder="$t('Mot de passe')"
                    />
                    <InputError :message="form.errors.password" />
                </div>

                <div class="flex items-center justify-between" tabindex="3">
                    <Label for="remember" class="flex items-center space-x-3">
                        <Checkbox id="remember" v-model:checked="form.remember" tabindex="4" />
                        <span>{{ $t('Se souvenir de moi') }}</span>
                    </Label>
                </div>

                <Button type="submit" class="mt-4 w-full" tabindex="4" :disabled="form.processing">
                    <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin" />
                    {{ $t('Se connecter') }}
                </Button>
            </div>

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

            <div v-if="canRegister" class="text-center text-sm text-muted-foreground">
                {{ $t('Vous n\'avez pas de compte ?') }}
                <TextLink :href="route('register')" :tabindex="5">{{ $t('S\'inscrire') }}</TextLink>
            </div>

            <RecaptchaNotice class="text-center" />
        </form>
    </AuthBase>
</template>
