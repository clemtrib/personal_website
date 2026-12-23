<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import { CheckCircle2, Clock, FileDown, LoaderCircle, Mail, PenLine, Send, ShieldCheck, XCircle } from 'lucide-vue-next';
import { computed, ref } from 'vue';

import InputError from '@/components/InputError.vue';
import SignatureForm from '@/components/legal/SignatureForm.vue';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { formatDate, formatDateTime } from '@/composables/useFormat';
import type { DocumentStatus, SigningState } from '@/lib/legalDocuments';

/** Signature électronique d'un contrat finalisé : envoi au client, signature du prestataire, suivi et PDF signé */
const props = defineProps<{ contractId: number; status: DocumentStatus; signing: SigningState }>();

const latest = (role: 'provider' | 'customer') =>
    [...props.signing.signatures].reverse().find((s) => s.role === role && s.status !== 'cancelled') ?? null;
const provider = computed(() => latest('provider'));
const customer = computed(() => latest('customer'));
const signed = computed(() => props.status === 'signed');

const dateTime = (value: string | null) => formatDateTime(value, { dateStyle: 'long', timeStyle: 'short' });

// --- Envoi au client ---
const showSend = ref(false);
const sendForm = useForm({ name: props.signing.defaults.name, email: props.signing.defaults.email, message: '' });
function send() {
    sendForm.post(route('contracts.signature.request', props.contractId), { preserveScroll: true, onSuccess: () => (showSend.value = false) });
}

function cancel(id: number) {
    router.post(route('contracts.signature.cancel', [props.contractId, id]), {}, { preserveScroll: true });
}

// --- Signature du prestataire ---
const showSign = ref(false);
</script>

<template>
    <section class="rounded-xl border bg-card p-4 text-sm">
        <h2 class="flex items-center gap-2 font-semibold"><PenLine class="h-4 w-4" /> {{ $t('Signature électronique') }}</h2>

        <div v-if="signed" class="mt-3 rounded-md bg-emerald-50 p-3 text-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-200">
            <p class="flex items-center gap-2 font-medium"><CheckCircle2 class="h-4 w-4" /> {{ $t('Signé par les deux parties') }}</p>
            <p class="mt-1 text-xs">{{ dateTime(signing.signed_at) }}</p>
            <Button as="a" :href="route('contracts.signature.signedPdf', contractId)" size="sm" class="mt-3 w-full">
                <FileDown class="h-4 w-4" /> {{ $t('PDF signé avec certificat') }}
            </Button>
        </div>
        <p v-else class="mt-1 text-xs text-muted-foreground">
            {{ $t('Le client reçoit un lien unique, confirme son identité par un code envoyé à son courriel, puis signe en ligne.') }}
        </p>

        <!-- Prestataire -->
        <div class="mt-4 rounded-md border p-3">
            <p class="text-xs font-semibold uppercase tracking-wide text-muted-foreground">{{ $t('Le Prestataire') }}</p>
            <template v-if="provider?.status === 'signed'">
                <p class="mt-1 flex items-center gap-1.5 text-emerald-700 dark:text-emerald-400">
                    <CheckCircle2 class="h-4 w-4" /> {{ provider.signed_name }}
                </p>
                <p class="text-xs text-muted-foreground">{{ dateTime(provider.signed_at) }}</p>
            </template>
            <template v-else>
                <p class="mt-1 flex items-center gap-1.5 text-muted-foreground"><Clock class="h-4 w-4" /> {{ $t('Pas encore signé') }}</p>
                <Button size="sm" variant="outline" class="mt-2 w-full" @click="showSign = true">
                    <PenLine class="h-4 w-4" /> {{ $t('Signer maintenant') }}
                </Button>
            </template>
        </div>

        <!-- Client -->
        <div class="mt-3 rounded-md border p-3">
            <p class="text-xs font-semibold uppercase tracking-wide text-muted-foreground">{{ $t('Le Client') }}</p>
            <template v-if="customer?.status === 'signed'">
                <p class="mt-1 flex items-center gap-1.5 text-emerald-700 dark:text-emerald-400">
                    <CheckCircle2 class="h-4 w-4" /> {{ customer.signed_name }}
                </p>
                <p class="text-xs text-muted-foreground">{{ customer.email }} · {{ dateTime(customer.signed_at) }}</p>
            </template>
            <template v-else-if="customer?.status === 'pending'">
                <p class="mt-1 flex items-center gap-1.5 text-sky-700 dark:text-sky-400">
                    <Mail class="h-4 w-4" /> {{ $t('Lien envoyé à :email', { email: customer.email }) }}
                </p>
                <p class="text-xs text-muted-foreground">
                    {{ $t('Le :date · expire le :expires', { date: formatDate(customer.sent_at), expires: formatDate(customer.token_expires_at) }) }}
                </p>
                <div class="mt-2 flex gap-2">
                    <Button size="sm" variant="outline" class="flex-1" @click="showSend = true"><Send class="h-4 w-4" /> {{ $t('Renvoyer') }}</Button>
                    <Button size="sm" variant="ghost" class="text-red-600" @click="cancel(customer.id)"
                        ><XCircle class="h-4 w-4" /> {{ $t('Annuler') }}</Button
                    >
                </div>
            </template>
            <template v-else>
                <p v-if="customer?.status === 'expired'" class="mt-1 text-xs text-amber-700 dark:text-amber-400">
                    {{ $t('Le lien envoyé à :email a expiré.', { email: customer.email }) }}
                </p>
                <p v-else class="mt-1 flex items-center gap-1.5 text-muted-foreground"><Clock class="h-4 w-4" /> {{ $t('Pas encore envoyé') }}</p>
                <Button v-if="!signed" size="sm" class="mt-2 w-full" @click="showSend = true">
                    <Send class="h-4 w-4" /> {{ $t('Envoyer pour signature') }}
                </Button>
            </template>
        </div>

        <div v-if="signing.document_sha256" class="mt-3 flex gap-2 text-xs text-muted-foreground">
            <ShieldCheck class="h-4 w-4 shrink-0" />
            <div class="min-w-0">
                <p>{{ $t('Empreinte SHA-256 du document signé') }}</p>
                <p class="break-all font-mono text-[10px]">{{ signing.document_sha256 }}</p>
            </div>
        </div>
    </section>

    <Dialog v-model:open="showSend">
        <DialogContent>
            <DialogHeader>
                <DialogTitle>{{ $t('Envoyer pour signature') }}</DialogTitle>
                <DialogDescription>{{
                    $t('Le client reçoit le contrat en PDF et un lien personnel valable 30 jours. Un nouvel envoi annule le lien précédent.')
                }}</DialogDescription>
            </DialogHeader>
            <form class="grid gap-3" @submit.prevent="send">
                <div class="grid gap-1.5">
                    <Label for="sig_name">{{ $t('Nom du signataire') }}</Label>
                    <Input id="sig_name" v-model="sendForm.name" required />
                    <InputError :message="sendForm.errors.name" />
                </div>
                <div class="grid gap-1.5">
                    <Label for="sig_email">{{ $t('Courriel du signataire') }}</Label>
                    <Input id="sig_email" v-model="sendForm.email" type="email" required />
                    <InputError :message="sendForm.errors.email" />
                </div>
                <div class="grid gap-1.5">
                    <Label for="sig_message">{{ $t('Message (facultatif)') }}</Label>
                    <textarea
                        id="sig_message"
                        v-model="sendForm.message"
                        rows="3"
                        class="rounded-md border border-input bg-background px-3 py-2 text-sm"
                    />
                </div>
                <Button type="submit" :disabled="sendForm.processing">
                    <LoaderCircle v-if="sendForm.processing" class="h-4 w-4 animate-spin" />
                    <Send v-else class="h-4 w-4" />
                    {{ $t('Envoyer') }}
                </Button>
            </form>
        </DialogContent>
    </Dialog>

    <Dialog v-model:open="showSign">
        <DialogContent>
            <DialogHeader>
                <DialogTitle>{{ $t('Signer en tant que prestataire') }}</DialogTitle>
                <DialogDescription>{{
                    $t('Votre identité est confirmée par votre session. La signature porte sur le PDF finalisé du contrat.')
                }}</DialogDescription>
            </DialogHeader>
            <SignatureForm
                :action="route('contracts.signature.sign', contractId)"
                :default-name="signing.defaults.provider_name"
                @signed="showSign = false"
            />
        </DialogContent>
    </Dialog>
</template>
