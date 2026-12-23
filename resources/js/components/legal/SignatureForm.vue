<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { LoaderCircle, PenLine } from 'lucide-vue-next';

import InputError from '@/components/InputError.vue';
import SignaturePad from '@/components/legal/SignaturePad.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

/** Signature : nom saisi + consentement explicite + tracé facultatif, envoyés à `action` */
const props = defineProps<{ action: string; defaultName?: string; submitLabel?: string }>();
const emit = defineEmits<{ (e: 'signed'): void }>();

const form = useForm({ signed_name: props.defaultName ?? '', consent: false, image: null as string | null });

function submit() {
    form.post(props.action, { preserveScroll: true, onSuccess: () => emit('signed') });
}
</script>

<template>
    <form class="grid gap-4" @submit.prevent="submit">
        <div class="grid gap-1.5">
            <Label for="signed_name">{{ $t('Votre nom complet') }}</Label>
            <Input id="signed_name" v-model="form.signed_name" autocomplete="name" required />
            <InputError :message="form.errors.signed_name" />
        </div>
        <div class="grid gap-1.5">
            <Label>{{ $t('Signature manuscrite') }}</Label>
            <SignaturePad v-model="form.image" />
            <p class="text-xs text-muted-foreground">{{ $t('Sans tracé, votre nom saisi tient lieu de signature.') }}</p>
        </div>
        <label class="flex items-start gap-2 text-sm">
            <input v-model="form.consent" type="checkbox" class="mt-0.5 h-4 w-4 rounded border-input" required />
            <span>{{
                $t(
                    "J'ai lu le contrat et j'accepte de le signer électroniquement. Ma signature électronique a la même valeur qu'une signature manuscrite.",
                )
            }}</span>
        </label>
        <InputError :message="form.errors.consent" />
        <Button type="submit" :disabled="form.processing || !form.consent || !form.signed_name.trim()">
            <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin" />
            <PenLine v-else class="h-4 w-4" />
            {{ submitLabel ?? $t('Signer le contrat') }}
        </Button>
    </form>
</template>
