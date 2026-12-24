<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AuthLayout from '@/layouts/AuthLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { LoaderCircle } from 'lucide-vue-next';
import { nextTick, ref } from 'vue';

const useRecovery = ref(false);
const codeInput = ref<InstanceType<typeof Input> | null>(null);

const form = useForm({ code: '', recovery_code: '' });

async function toggleMode() {
    useRecovery.value = !useRecovery.value;
    form.reset();
    form.clearErrors();
    await nextTick();
    (codeInput.value?.$el as HTMLInputElement | undefined)?.focus();
}

const submit = () => {
    form.transform((data) => (useRecovery.value ? { recovery_code: data.recovery_code } : { code: data.code })).post(route('two-factor.challenge'), {
        onFinish: () => form.reset(),
    });
};
</script>

<template>
    <AuthLayout
        :title="$t('Double authentification')"
        :description="
            useRecovery
                ? $t('Saisissez l\'un de vos codes de récupération.')
                : $t('Saisissez le code à 6 chiffres affiché dans votre application d\'authentification.')
        "
    >
        <Head :title="$t('Double authentification')" />

        <form @submit.prevent="submit" class="space-y-6">
            <div v-if="!useRecovery" class="grid gap-2">
                <Label for="code">{{ $t('Code') }}</Label>
                <Input
                    id="code"
                    ref="codeInput"
                    v-model="form.code"
                    inputmode="numeric"
                    autocomplete="one-time-code"
                    maxlength="7"
                    placeholder="123456"
                    autofocus
                    required
                    class="text-center font-mono text-lg tracking-widest"
                />
                <InputError :message="form.errors.code" />
            </div>
            <div v-else class="grid gap-2">
                <Label for="recovery_code">{{ $t('Code de récupération') }}</Label>
                <Input
                    id="recovery_code"
                    ref="codeInput"
                    v-model="form.recovery_code"
                    autocomplete="off"
                    placeholder="abcde-12345"
                    required
                    class="font-mono"
                />
                <InputError :message="form.errors.recovery_code" />
            </div>

            <Button class="w-full" :disabled="form.processing">
                <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin" />
                {{ $t('Se connecter') }}
            </Button>

            <button type="button" class="w-full text-center text-sm text-muted-foreground hover:underline" @click="toggleMode">
                {{ useRecovery ? $t("Utiliser un code d'authentification") : $t('Utiliser un code de récupération') }}
            </button>
        </form>
    </AuthLayout>
</template>
