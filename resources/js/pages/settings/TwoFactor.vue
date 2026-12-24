<script setup lang="ts">
import HeadingSmall from '@/components/HeadingSmall.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import SettingsLayout from '@/layouts/settings/Layout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, useForm } from '@inertiajs/vue3';
import { Copy, KeyRound, ShieldAlert, ShieldCheck } from 'lucide-vue-next';
import { ref, watch } from 'vue';

import { trans as t } from '@/composables/useTrans';

const props = defineProps<{
    enabled: boolean;
    required: boolean;
    pending: { secret: string; uri: string } | null;
    recoveryCodesLeft: number;
    recoveryCodes: string[] | null;
}>();

const breadcrumbs: BreadcrumbItem[] = [{ title: t('Double authentification'), href: '/settings/two-factor' }];

const enableForm = useForm({});
const confirmForm = useForm({ code: '' });
const codesForm = useForm({ code: '' });
const disableForm = useForm({ code: '' });
const copied = ref(false);
const qrSvg = ref('');

// QR code de l'URI otpauth://, généré dans le navigateur (le secret ne quitte pas la page)
watch(
    () => props.pending?.uri,
    async (uri) => {
        qrSvg.value = '';
        if (!uri) return;
        const QRCode = await import('qrcode');
        qrSvg.value = await QRCode.toString(uri, { type: 'svg', margin: 1, errorCorrectionLevel: 'M' });
    },
    { immediate: true },
);

function enable() {
    enableForm.post(route('two-factor.enable'), { preserveScroll: true });
}

function confirm() {
    confirmForm.post(route('two-factor.confirm'), { preserveScroll: true, onFinish: () => confirmForm.reset() });
}

function regenerate() {
    codesForm.post(route('two-factor.recovery-codes'), { preserveScroll: true, onFinish: () => codesForm.reset() });
}

function disable() {
    disableForm.delete(route('two-factor.disable'), { preserveScroll: true, onFinish: () => disableForm.reset() });
}

async function copyCodes() {
    await navigator.clipboard.writeText((props.recoveryCodes ?? []).join('\n'));
    copied.value = true;
    setTimeout(() => (copied.value = false), 2000);
}
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head :title="$t('Double authentification')" />

        <SettingsLayout>
            <HeadingSmall
                :title="$t('Double authentification')"
                :description="
                    $t(
                        'À la connexion, un code de votre application d\'authentification (Google Authenticator, 1Password, Authy…) est demandé en plus du mot de passe.',
                    )
                "
            />

            <div
                v-if="required && !enabled"
                class="flex gap-3 rounded-lg border border-amber-300 bg-amber-50 p-4 text-sm text-amber-900 dark:border-amber-700 dark:bg-amber-950/40 dark:text-amber-100"
            >
                <ShieldAlert class="h-5 w-5 shrink-0" />
                <p>
                    {{
                        $t("La double authentification est obligatoire pour les comptes administrateur : activez-la pour accéder à l'administration.")
                    }}
                </p>
            </div>

            <!-- Désactivée -->
            <div v-if="!enabled && !pending" class="space-y-4">
                <p class="flex items-center gap-2 text-sm text-muted-foreground"><ShieldAlert class="h-4 w-4" /> {{ $t('Non activée.') }}</p>
                <Button :disabled="enableForm.processing" @click="enable">{{ $t('Activer la double authentification') }}</Button>
            </div>

            <!-- Configuration en cours -->
            <div v-else-if="pending" class="space-y-5 rounded-xl border p-5">
                <div class="space-y-2 text-sm">
                    <p class="font-medium">{{ $t("1. Ajoutez ce compte dans votre application d'authentification") }}</p>
                    <p class="text-muted-foreground">
                        {{ $t('Scannez ce QR code avec votre application, ou saisissez la clé ci-dessous (type « basé sur le temps »).') }}
                    </p>
                    <div
                        v-if="qrSvg"
                        class="mx-auto w-48 rounded-lg bg-white p-2 [&>svg]:h-auto [&>svg]:w-full"
                        role="img"
                        :aria-label="$t('QR code de configuration')"
                        v-html="qrSvg"
                    />
                    <p class="select-all break-all rounded-md bg-muted px-3 py-2 text-center font-mono text-base tracking-wider">
                        {{ pending.secret }}
                    </p>
                    <a :href="pending.uri" class="inline-flex items-center gap-1 text-primary hover:underline">
                        <KeyRound class="h-4 w-4" /> {{ $t("Ouvrir dans l'application d'authentification") }}
                    </a>
                </div>
                <form class="space-y-2" @submit.prevent="confirm">
                    <Label for="confirm_code" class="font-medium">{{ $t('2. Saisissez le code à 6 chiffres affiché') }}</Label>
                    <div class="flex gap-2">
                        <Input
                            id="confirm_code"
                            v-model="confirmForm.code"
                            inputmode="numeric"
                            autocomplete="one-time-code"
                            maxlength="7"
                            placeholder="123456"
                            class="max-w-40 font-mono tracking-widest"
                            required
                        />
                        <Button :disabled="confirmForm.processing">{{ $t('Confirmer') }}</Button>
                        <Button type="button" variant="ghost" :disabled="disableForm.processing" @click="disable">{{ $t('Annuler') }}</Button>
                    </div>
                    <InputError :message="confirmForm.errors.code" />
                </form>
            </div>

            <!-- Activée -->
            <div v-else class="space-y-6">
                <p class="flex items-center gap-2 text-sm font-medium text-green-700 dark:text-green-400">
                    <ShieldCheck class="h-4 w-4" /> {{ $t('Activée.') }}
                </p>

                <div v-if="recoveryCodes?.length" class="space-y-3 rounded-xl border border-amber-300 p-5 dark:border-amber-700">
                    <p class="text-sm font-medium">{{ $t('Codes de récupération') }}</p>
                    <p class="text-xs text-muted-foreground">
                        {{
                            $t('Conservez-les en lieu sûr : chacun permet une connexion si vous perdez votre téléphone. Ils ne seront plus affichés.')
                        }}
                    </p>
                    <ul class="grid grid-cols-2 gap-1 font-mono text-sm">
                        <li v-for="c in recoveryCodes" :key="c">{{ c }}</li>
                    </ul>
                    <Button type="button" size="sm" variant="outline" @click="copyCodes">
                        <Copy class="h-4 w-4" /> {{ copied ? $t('Copié') : $t('Copier') }}
                    </Button>
                </div>
                <p v-else class="text-sm text-muted-foreground">{{ $t('Codes de récupération restants : :count', { count: recoveryCodesLeft }) }}</p>

                <form class="space-y-2" @submit.prevent="regenerate">
                    <Label for="codes_code">{{ $t('Générer de nouveaux codes de récupération') }}</Label>
                    <p class="text-xs text-muted-foreground">
                        {{ $t('Les anciens codes ne fonctionneront plus. Confirmez avec un code de votre application.') }}
                    </p>
                    <div class="flex gap-2">
                        <Input
                            id="codes_code"
                            v-model="codesForm.code"
                            autocomplete="one-time-code"
                            placeholder="123456"
                            class="max-w-40 font-mono"
                            required
                        />
                        <Button variant="outline" :disabled="codesForm.processing">{{ $t('Générer') }}</Button>
                    </div>
                    <InputError :message="codesForm.errors.code" />
                </form>

                <form v-if="!required" class="space-y-2" @submit.prevent="disable">
                    <Label for="disable_code">{{ $t('Désactiver la double authentification') }}</Label>
                    <p class="text-xs text-muted-foreground">{{ $t('Confirmez avec un code de votre application ou un code de récupération.') }}</p>
                    <div class="flex gap-2">
                        <Input
                            id="disable_code"
                            v-model="disableForm.code"
                            autocomplete="one-time-code"
                            placeholder="123456"
                            class="max-w-40 font-mono"
                            required
                        />
                        <Button variant="destructive" :disabled="disableForm.processing">{{ $t('Désactiver') }}</Button>
                    </div>
                    <InputError :message="disableForm.errors.code" />
                </form>
            </div>
        </SettingsLayout>
    </AppLayout>
</template>
