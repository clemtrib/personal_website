<script setup lang="ts">
import { Head, useForm, router } from '@inertiajs/vue3';
import { watch } from 'vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import InputError from '@/components/InputError.vue';
import { Globe } from 'lucide-vue-next';

import { trans as t } from '@/composables/useTrans';
import { sanitizeSlug } from '@/lib/slug';
const props = defineProps<{
    step: number;
    billing_name?: string | null;
    billing_city?: string | null;
    billing_province?: string | null;
    no_tps?: string | null;
    no_tvq?: string | null;
    slug?: string | null;
    headline?: string | null;
    profile_visible?: boolean;
}>();

const steps = [
    { number: 1, label: t('Facturation') },
    { number: 2, label: t('Premier client') },
    { number: 3, label: t('Profil public') },
    { number: 4, label: t('Terminé') },
];

const billingForm = useForm({
    billing_name: props.billing_name ?? '',
    billing_address_line_1: '',
    billing_address_line_2: '',
    billing_city: props.billing_city ?? '',
    billing_province: 'QC',
    billing_zip_code: '',
    no_tps: props.no_tps ?? '',
    no_tvq: props.no_tvq ?? '',
});

const customerForm = useForm({
    name: '',
    company: '',
    email: '',
});

const profileForm = useForm({
    slug: props.slug ?? '',
    headline: props.headline ?? '',
    profile_visible: props.profile_visible ?? false,
});

function skipProfile() {
    router.post(route('onboarding.profile'), {
        slug: props.slug ?? '',
        headline: props.headline ?? '',
        profile_visible: false,
    });
}

function complete() {
    router.post(route('onboarding.complete'));
}

// Identifiant public : lettres, chiffres et tirets uniquement (corrigé à la saisie)
watch(
    () => profileForm.slug,
    (value) => {
        const clean = sanitizeSlug(value ?? '');
        if (clean !== value) profileForm.slug = clean;
    },
);
</script>

<template>
    <Head :title="$t('Bienvenue')" />

    <div class="flex min-h-screen flex-col items-center justify-center bg-background px-4">
        <div class="w-full max-w-lg">

            <!-- Logo / titre -->
            <div class="mb-8 text-center">
                <h1 class="text-2xl font-bold">{{ $t('Bienvenue 👋') }}</h1>
                <p class="mt-1 text-sm text-muted-foreground">{{ $t('Configurons votre compte en quelques étapes rapides.') }}</p>
            </div>

            <!-- Stepper -->
            <div class="mb-8 flex items-center justify-center gap-0">
                <template v-for="(s, i) in steps" :key="s.number">
                    <div class="flex flex-col items-center">
                        <div
                            class="flex h-8 w-8 items-center justify-center rounded-full text-sm font-semibold"
                            :class="s.number < step ? 'bg-green-600 text-white' : s.number === step ? 'bg-primary text-primary-foreground' : 'bg-muted text-muted-foreground'"
                        >
                            <span v-if="s.number < step">✓</span>
                            <span v-else>{{ s.number }}</span>
                        </div>
                        <span class="mt-1 text-xs" :class="s.number === step ? 'font-medium' : 'text-muted-foreground'">
                            {{ s.label }}
                        </span>
                    </div>
                    <div v-if="i < steps.length - 1" class="mb-4 h-px w-12 bg-border" />
                </template>
            </div>

            <!-- Étape 1 : Facturation -->
            <div v-if="step === 1" class="rounded-lg border bg-card p-6 shadow-sm">
                <h2 class="mb-1 text-lg font-semibold">{{ $t('Vos informations de facturation') }}</h2>
                <p class="mb-6 text-sm text-muted-foreground">{{ $t('Ces informations apparaîtront sur vos factures.') }}</p>

                <form @submit.prevent="billingForm.post(route('onboarding.billing'))" class="space-y-4">
                    <div class="grid gap-2">
                        <Label for="billing_name">{{ $t('Nom / Raison sociale') }} <span class="text-red-500">*</span></Label>
                        <Input id="billing_name" v-model="billingForm.billing_name" :placeholder="$t('Jean Dupont')" required />
                        <InputError :message="billingForm.errors.billing_name" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="billing_address_line_1">{{ $t('Adresse (ligne 1)') }}</Label>
                        <Input id="billing_address_line_1" v-model="billingForm.billing_address_line_1" :placeholder="$t('123 rue Principale')" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="billing_address_line_2">{{ $t('Adresse (ligne 2)') }}</Label>
                        <Input id="billing_address_line_2" v-model="billingForm.billing_address_line_2" :placeholder="$t('App. 4, bureau 200...')" />
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div class="grid gap-2">
                            <Label for="billing_city">{{ $t('Ville') }} <span class="text-red-500">*</span></Label>
                            <Input id="billing_city" v-model="billingForm.billing_city" :placeholder="$t('Montréal')" required />
                            <InputError :message="billingForm.errors.billing_city" />
                        </div>
                        <div class="grid gap-2">
                            <Label for="billing_province">{{ $t('Province') }}</Label>
                            <Input id="billing_province" :value="'Québec'" disabled class="bg-muted text-muted-foreground" />
                            <input type="hidden" v-model="billingForm.billing_province" />
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div class="grid gap-2">
                            <Label for="no_tps">{{ $t('Numéro TPS') }}</Label>
                            <Input id="no_tps" v-model="billingForm.no_tps" :placeholder="$t('Optionnel')" />
                        </div>
                        <div class="grid gap-2">
                            <Label for="no_tvq">{{ $t('Numéro TVQ') }}</Label>
                            <Input id="no_tvq" v-model="billingForm.no_tvq" :placeholder="$t('Optionnel')" />
                        </div>
                    </div>
                    <p class="text-xs text-muted-foreground">{{ $t('Si renseignés, TPS (5%) et TVQ (9,975%) seront calculées sur vos factures.') }}</p>

                    <Button type="submit" class="w-full" :disabled="billingForm.processing">
                        {{ $t('Continuer →') }}
                    </Button>
                </form>
            </div>

            <!-- Étape 2 : Premier client -->
            <div v-else-if="step === 2" class="rounded-lg border bg-card p-6 shadow-sm">
                <h2 class="mb-1 text-lg font-semibold">{{ $t('Ajoutez votre premier client') }}</h2>
                <p class="mb-6 text-sm text-muted-foreground">{{ $t('Vous pourrez en ajouter d\'autres plus tard.') }}</p>

                <form @submit.prevent="customerForm.post(route('onboarding.customer'))" class="space-y-4">
                    <div class="grid gap-2">
                        <Label for="customer_name">{{ $t('Nom du contact') }} <span class="text-red-500">*</span></Label>
                        <Input id="customer_name" v-model="customerForm.name" :placeholder="$t('Marie Martin')" required />
                        <InputError :message="customerForm.errors.name" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="customer_company">{{ $t('Entreprise') }}</Label>
                        <Input id="customer_company" v-model="customerForm.company" :placeholder="$t('Acme Inc.')" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="customer_email">Email</Label>
                        <Input id="customer_email" type="email" v-model="customerForm.email" placeholder="marie@acme.com" />
                        <InputError :message="customerForm.errors.email" />
                    </div>

                    <Button type="submit" class="w-full" :disabled="customerForm.processing">
                        {{ $t('Continuer →') }}
                    </Button>
                </form>
            </div>

            <!-- Étape 3 : Profil public -->
            <div v-else-if="step === 3" class="rounded-lg border bg-card p-6 shadow-sm">
                <div class="mb-4 flex items-center gap-2">
                    <Globe class="h-5 w-5 text-primary" />
                    <h2 class="text-lg font-semibold">{{ $t('Créez votre profil public') }}</h2>
                </div>
                <p class="mb-6 text-sm text-muted-foreground">
                    {{ $t('Votre profil sera visible dans le répertoire des freelancers et référencé sur le web. Vous pourrez le compléter à tout moment dans les paramètres.') }}
                </p>

                <form @submit.prevent="profileForm.post(route('onboarding.profile'))" class="space-y-4">
                    <div class="grid gap-2">
                        <Label for="slug">{{ $t('Votre URL personnalisée') }} <span class="text-red-500">*</span></Label>
                        <div class="flex items-center rounded-md border bg-muted px-3 py-2 text-sm">
                            <span class="text-muted-foreground shrink-0">{{ $t('clementtribouillard.com/freelancers/') }}</span>
                            <input
                                id="slug"
                                v-model="profileForm.slug"
                                required
                                :placeholder="$t('jean-dupont')"
                                class="min-w-0 flex-1 bg-transparent outline-none ml-1 font-medium"
                            />
                        </div>
                        <p class="text-xs text-muted-foreground">{{ $t('Lettres, chiffres et tirets uniquement.') }}</p>
                        <InputError :message="profileForm.errors.slug" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="headline">{{ $t('Titre professionnel') }}</Label>
                        <Input id="headline" v-model="profileForm.headline" :placeholder="$t('Développeur Fullstack Freelance')" />
                        <InputError :message="profileForm.errors.headline" />
                    </div>

                    <div class="flex items-center gap-3 rounded-lg border p-3">
                        <input
                            id="profile_visible"
                            type="checkbox"
                            v-model="profileForm.profile_visible"
                            class="h-4 w-4 rounded border-gray-300"
                        />
                        <div>
                            <Label for="profile_visible" class="cursor-pointer font-medium">{{ $t('Rendre mon profil visible') }}</Label>
                            <p class="text-xs text-muted-foreground">{{ $t('Votre profil apparaîtra dans le répertoire public des freelancers.') }}</p>
                        </div>
                    </div>

                    <div class="flex gap-3">
                        <Button type="submit" class="flex-1" :disabled="profileForm.processing">
                            {{ $t('Enregistrer mon profil →') }}
                        </Button>
                        <Button type="button" variant="ghost" @click="skipProfile" :disabled="profileForm.processing">
                            {{ $t('Passer') }}
                        </Button>
                    </div>
                </form>
            </div>

            <!-- Étape 4 : Terminé -->
            <div v-else class="rounded-lg border bg-card p-6 shadow-sm text-center">
                <div class="mb-4 text-5xl">🎉</div>
                <h2 class="mb-2 text-lg font-semibold">{{ $t('Vous êtes prêt !') }}</h2>
                <p class="mb-6 text-sm text-muted-foreground">
                    {{ $t('Votre compte est configuré.') }}<br>
                    {{ $t('Accédez à votre tableau de bord pour commencer.') }}
                </p>
                <Button class="w-full" @click="complete">
                    {{ $t('Accéder au tableau de bord →') }}
                </Button>
            </div>

        </div>
    </div>
</template>
