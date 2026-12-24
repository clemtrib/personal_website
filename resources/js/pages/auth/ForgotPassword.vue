<script setup lang="ts">
import RecaptchaNotice from '@/components/RecaptchaNotice.vue';
import InputError from '@/components/InputError.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AuthLayout from '@/layouts/AuthLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { LoaderCircle } from 'lucide-vue-next';
import { useRecaptcha } from '@/composables/useRecaptcha';

defineProps<{
    status?: string;
}>();

const { executeRecaptcha } = useRecaptcha();

const form = useForm({
    email: '',
    recaptcha_token: '',
});

const submit = async () => {
    form.recaptcha_token = await executeRecaptcha('forgot_password');
    form.post(route('password.email'));
};
</script>

<template>
    <AuthLayout :title="$t('Mot de passe oublié')" :description="$t('Saisissez votre email pour recevoir un lien de réinitialisation')">
        <Head :title="$t('Mot de passe oublié')" />

        <div v-if="status" class="mb-4 text-center text-sm font-medium text-green-600">
            {{ status }}
        </div>

        <div class="space-y-6">
            <form @submit.prevent="submit">
                <div class="grid gap-2">
                    <Label for="email">{{ $t('Adresse email') }}</Label>
                    <Input id="email" type="email" name="email" autocomplete="off" v-model="form.email" autofocus placeholder="email@example.com" />
                    <InputError :message="form.errors.email" />
                </div>

                <div class="my-6 flex items-center justify-start">
                    <Button class="w-full" :disabled="form.processing">
                        <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin" />
                        {{ $t('Envoyer le lien de réinitialisation') }}
                    </Button>
                </div>
                <RecaptchaNotice class="text-center" />
            </form>

            <div class="space-x-1 text-center text-sm text-muted-foreground">
                <span>{{ $t('Ou revenir à la') }}</span>
                <TextLink :href="route('login')">{{ $t('page de connexion') }}</TextLink>
            </div>
        </div>
    </AuthLayout>
</template>
