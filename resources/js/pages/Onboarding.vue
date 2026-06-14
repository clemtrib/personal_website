<script setup lang="ts">
import { Head, useForm, router } from '@inertiajs/vue3';
import { computed } from 'vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import InputError from '@/components/InputError.vue';

const props = defineProps<{
    step: number;
    billing_name?: string | null;
    billing_city?: string | null;
    billing_province?: string | null;
    no_tps?: string | null;
    no_tvq?: string | null;
}>();

const steps = [
    { number: 1, label: 'Facturation' },
    { number: 2, label: 'Premier client' },
    { number: 3, label: 'Terminé' },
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

function complete() {
    router.post('/onboarding/complete');
}
</script>

<template>
    <Head title="Bienvenue" />

    <div class="flex min-h-screen flex-col items-center justify-center bg-background px-4">
        <div class="w-full max-w-lg">

            <!-- Logo / titre -->
            <div class="mb-8 text-center">
                <h1 class="text-2xl font-bold">Bienvenue 👋</h1>
                <p class="mt-1 text-sm text-muted-foreground">Configurons votre compte en 3 étapes rapides.</p>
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
                    <div v-if="i < steps.length - 1" class="mb-4 h-px w-16 bg-border" />
                </template>
            </div>

            <!-- Étape 1 : Facturation -->
            <div v-if="step === 1" class="rounded-lg border bg-card p-6 shadow-sm">
                <h2 class="mb-1 text-lg font-semibold">Vos informations de facturation</h2>
                <p class="mb-6 text-sm text-muted-foreground">Ces informations apparaîtront sur vos factures.</p>

                <form @submit.prevent="billingForm.post(route('onboarding.billing'))" class="space-y-4">
                    <div class="grid gap-2">
                        <Label for="billing_name">Nom / Raison sociale <span class="text-red-500">*</span></Label>
                        <Input id="billing_name" v-model="billingForm.billing_name" placeholder="Jean Dupont" required />
                        <InputError :message="billingForm.errors.billing_name" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="billing_address_line_1">Adresse (ligne 1)</Label>
                        <Input id="billing_address_line_1" v-model="billingForm.billing_address_line_1" placeholder="123 rue Principale" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="billing_address_line_2">Adresse (ligne 2)</Label>
                        <Input id="billing_address_line_2" v-model="billingForm.billing_address_line_2" placeholder="App. 4, bureau 200..." />
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div class="grid gap-2">
                            <Label for="billing_city">Ville <span class="text-red-500">*</span></Label>
                            <Input id="billing_city" v-model="billingForm.billing_city" placeholder="Montréal" required />
                            <InputError :message="billingForm.errors.billing_city" />
                        </div>
                        <div class="grid gap-2">
                            <Label for="billing_province">Province</Label>
                            <Input id="billing_province" v-model="billingForm.billing_province" :value="'Québec'" disabled class="bg-muted text-muted-foreground" />
                            <input type="hidden" v-model="billingForm.billing_province" />
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div class="grid gap-2">
                            <Label for="no_tps">Numéro TPS</Label>
                            <Input id="no_tps" v-model="billingForm.no_tps" placeholder="Optionnel" />
                        </div>
                        <div class="grid gap-2">
                            <Label for="no_tvq">Numéro TVQ</Label>
                            <Input id="no_tvq" v-model="billingForm.no_tvq" placeholder="Optionnel" />
                        </div>
                    </div>
                    <p class="text-xs text-muted-foreground">Si renseignés, TPS (5%) et TVQ (9,975%) seront calculées sur vos factures.</p>

                    <Button type="submit" class="w-full" :disabled="billingForm.processing">
                        Continuer →
                    </Button>
                </form>
            </div>

            <!-- Étape 2 : Premier client -->
            <div v-else-if="step === 2" class="rounded-lg border bg-card p-6 shadow-sm">
                <h2 class="mb-1 text-lg font-semibold">Ajoutez votre premier client</h2>
                <p class="mb-6 text-sm text-muted-foreground">Vous pourrez en ajouter d'autres plus tard.</p>

                <form @submit.prevent="customerForm.post(route('onboarding.customer'))" class="space-y-4">
                    <div class="grid gap-2">
                        <Label for="customer_name">Nom du contact <span class="text-red-500">*</span></Label>
                        <Input id="customer_name" v-model="customerForm.name" placeholder="Marie Martin" required />
                        <InputError :message="customerForm.errors.name" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="customer_company">Entreprise</Label>
                        <Input id="customer_company" v-model="customerForm.company" placeholder="Acme Inc." />
                    </div>
                    <div class="grid gap-2">
                        <Label for="customer_email">Email</Label>
                        <Input id="customer_email" type="email" v-model="customerForm.email" placeholder="marie@acme.com" />
                        <InputError :message="customerForm.errors.email" />
                    </div>

                    <Button type="submit" class="w-full" :disabled="customerForm.processing">
                        Continuer →
                    </Button>
                </form>
            </div>

            <!-- Étape 3 : Terminé -->
            <div v-else class="rounded-lg border bg-card p-6 shadow-sm text-center">
                <div class="mb-4 text-5xl">🎉</div>
                <h2 class="mb-2 text-lg font-semibold">Vous êtes prêt !</h2>
                <p class="mb-6 text-sm text-muted-foreground">
                    Vos informations de facturation et votre premier client sont configurés.<br>
                    Créez votre première facture pour commencer.
                </p>
                <Button class="w-full" @click="complete">
                    Créer ma première facture →
                </Button>
            </div>

        </div>
    </div>
</template>
