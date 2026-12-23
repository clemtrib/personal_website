<script setup lang="ts">
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { CheckCircle2, FileDown, LoaderCircle, Mail, ShieldCheck } from 'lucide-vue-next';

import InputError from '@/components/InputError.vue';
import Toast from '@/components/Toast.vue';
import SignatureForm from '@/components/legal/SignatureForm.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { formatDate, formatDateTime } from '@/composables/useFormat';
import { trans as t } from '@/composables/useTrans';
import { partyLines, type Clause, type Party } from '@/lib/legalDocuments';

/** Page publique : le client consulte le contrat, confirme son identité par un code reçu par courriel, puis signe */
const props = defineProps<{
    token: string;
    contract: {
        reference: string;
        title: string;
        effective_date: string | null;
        provider: Party;
        customer: Party;
        clauses: Clause[];
        signed: boolean;
        document_sha256: string | null;
    };
    signer: { name: string; email_masked: string; verified: boolean; signed_at: string | null; code_sent: boolean };
}>();

const page = usePage();
const lineLabels = { representedBy: (name: string) => t('représentée par :name', { name }), neq: (neq: string) => t('NEQ : :neq', { neq }) };

const codeRequest = useForm({});
const verify = useForm({ code: '' });

function sendCode() {
    codeRequest.post(route('contract-signature.code', props.token), { preserveScroll: true });
}
function verifyCode() {
    verify.post(route('contract-signature.verify', props.token), { preserveScroll: true, onSuccess: () => verify.reset() });
}
</script>

<template>
    <Head :title="`${contract.reference} — ${contract.title}`" />
    <Toast :flash="page.props.flash" />

    <div class="min-h-screen bg-muted/40 px-4 py-8">
        <div class="mx-auto flex max-w-6xl flex-col gap-6 lg:flex-row lg:items-start">
            <!-- Contrat -->
            <article
                class="min-w-0 flex-1 rounded-lg border bg-white px-6 py-10 text-neutral-800 shadow-sm dark:bg-neutral-950 dark:text-neutral-200 sm:px-12"
            >
                <h1 class="text-center text-2xl font-bold uppercase tracking-wide">{{ contract.title }}</h1>
                <p class="mt-1 text-center text-sm text-neutral-500">
                    {{ contract.reference }}
                    <template v-if="contract.effective_date">
                        · {{ $t('En vigueur le') }} {{ formatDate(contract.effective_date, { dateStyle: 'long' }) }}</template
                    >
                </p>

                <div class="mt-8 grid gap-4 sm:grid-cols-2">
                    <section
                        v-for="key in ['provider', 'customer'] as const"
                        :key="key"
                        class="min-w-0 rounded-md border p-4 text-sm leading-relaxed [overflow-wrap:anywhere]"
                    >
                        <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-neutral-500">
                            {{ key === 'provider' ? $t('Entre') : $t('Et') }}
                        </p>
                        <p class="font-semibold">{{ contract[key].company || contract[key].person_name }}</p>
                        <p v-for="(line, i) in partyLines(contract[key], lineLabels)" :key="i" class="text-neutral-600 dark:text-neutral-400">
                            {{ line }}
                        </p>
                        <p class="mt-2 text-xs italic text-neutral-500">
                            {{ key === 'provider' ? $t('ci-après « le Prestataire »') : $t('ci-après « le Client »') }}
                        </p>
                    </section>
                </div>

                <section v-for="(clause, i) in contract.clauses" :key="clause.uid" class="mt-6">
                    <h2 class="font-semibold">{{ i + 1 }}. {{ clause.title }}</h2>
                    <!-- Corps nettoyé côté serveur (HtmlSanitizer) -->
                    <div
                        class="mt-1 text-justify text-[15px] leading-relaxed [&_ol]:list-decimal [&_ol]:pl-6 [&_p]:mb-2 [&_ul]:list-disc [&_ul]:pl-6"
                        v-html="clause.body"
                    />
                </section>
            </article>

            <!-- Signature -->
            <aside class="w-full shrink-0 lg:sticky lg:top-8 lg:w-96">
                <div class="rounded-xl border bg-card p-5 text-sm shadow-sm">
                    <template v-if="contract.signed">
                        <p class="flex items-center gap-2 text-base font-semibold text-emerald-700 dark:text-emerald-400">
                            <CheckCircle2 class="h-5 w-5" /> {{ $t('Contrat signé par les deux parties') }}
                        </p>
                        <p class="mt-2 text-muted-foreground">{{ $t('Une copie signée vous a été envoyée par courriel.') }}</p>
                        <Button as="a" :href="route('contract-signature.document', token)" class="mt-4 w-full">
                            <FileDown class="h-4 w-4" /> {{ $t('Télécharger le contrat signé') }}
                        </Button>
                    </template>

                    <template v-else-if="signer.signed_at">
                        <p class="flex items-center gap-2 text-base font-semibold text-emerald-700 dark:text-emerald-400">
                            <CheckCircle2 class="h-5 w-5" /> {{ $t('Merci, votre signature est enregistrée') }}
                        </p>
                        <p class="mt-2 text-muted-foreground">
                            {{
                                $t('Signé le :date. Vous recevrez la copie signée par courriel dès que le prestataire aura signé à son tour.', {
                                    date: formatDateTime(signer.signed_at),
                                })
                            }}
                        </p>
                    </template>

                    <template v-else>
                        <h2 class="text-base font-semibold">{{ $t('Signer ce contrat') }}</h2>
                        <p class="mt-1 text-muted-foreground">
                            {{ $t('Bonjour :name, lisez le contrat puis suivez les étapes ci-dessous.', { name: signer.name }) }}
                        </p>
                        <Button as="a" :href="route('contract-signature.document', token)" variant="outline" size="sm" class="mt-3 w-full">
                            <FileDown class="h-4 w-4" /> {{ $t('Télécharger le PDF') }}
                        </Button>

                        <ol class="mt-5 grid gap-5">
                            <li>
                                <p class="font-medium" :class="{ 'text-muted-foreground': signer.verified }">
                                    1. {{ $t('Confirmez votre identité') }}
                                    <CheckCircle2 v-if="signer.verified" class="inline h-4 w-4 text-emerald-600" />
                                </p>
                                <template v-if="!signer.verified">
                                    <p class="mt-1 text-muted-foreground">
                                        {{ $t('Un code à 6 chiffres sera envoyé à :email.', { email: signer.email_masked }) }}
                                    </p>
                                    <Button size="sm" variant="outline" class="mt-2 w-full" :disabled="codeRequest.processing" @click="sendCode">
                                        <LoaderCircle v-if="codeRequest.processing" class="h-4 w-4 animate-spin" />
                                        <Mail v-else class="h-4 w-4" />
                                        {{ signer.code_sent ? $t('Renvoyer un code') : $t('Recevoir mon code') }}
                                    </Button>
                                    <form v-if="signer.code_sent" class="mt-3 flex gap-2" @submit.prevent="verifyCode">
                                        <Input
                                            v-model="verify.code"
                                            inputmode="numeric"
                                            autocomplete="one-time-code"
                                            maxlength="6"
                                            pattern="\d{6}"
                                            :placeholder="$t('Code à 6 chiffres')"
                                            :aria-label="$t('Code à 6 chiffres')"
                                            class="font-mono tracking-widest"
                                        />
                                        <Button type="submit" size="sm" :disabled="verify.processing || verify.code.length !== 6">{{
                                            $t('Vérifier')
                                        }}</Button>
                                    </form>
                                    <InputError :message="verify.errors.code" />
                                </template>
                            </li>
                            <li>
                                <p class="font-medium" :class="{ 'text-muted-foreground': !signer.verified }">2. {{ $t('Signez') }}</p>
                                <SignatureForm
                                    v-if="signer.verified"
                                    class="mt-2"
                                    :action="route('contract-signature.sign', token)"
                                    :default-name="signer.name"
                                />
                            </li>
                        </ol>
                    </template>

                    <p v-if="contract.document_sha256" class="mt-5 flex gap-2 border-t pt-4 text-xs text-muted-foreground">
                        <ShieldCheck class="h-4 w-4 shrink-0" />
                        <span class="min-w-0">
                            {{ $t('Empreinte SHA-256 du document') }}
                            <span class="block break-all font-mono text-[10px]">{{ contract.document_sha256 }}</span>
                        </span>
                    </p>
                </div>
                <p class="mt-3 px-1 text-xs text-muted-foreground">
                    {{
                        $t(
                            "Signature électronique conforme à la Loi concernant le cadre juridique des technologies de l'information (Québec). Votre nom, votre courriel vérifié, la date, votre adresse IP et votre navigateur sont conservés comme preuve de signature.",
                        )
                    }}
                </p>
            </aside>
        </div>
    </div>
</template>
