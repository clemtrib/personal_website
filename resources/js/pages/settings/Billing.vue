<script setup lang="ts">
import { TransitionRoot } from '@headlessui/vue';
import { Head, useForm } from '@inertiajs/vue3';
import { BellRing, Building2, FileText, Percent } from 'lucide-vue-next';
import { computed, ref } from 'vue';

import HeadingSmall from '@/components/HeadingSmall.vue';
import InputError from '@/components/InputError.vue';
import SettingsTabs, { type SettingsTab } from '@/components/SettingsTabs.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import SettingsLayout from '@/layouts/settings/Layout.vue';
import { type BreadcrumbItem } from '@/types';
import { QuillEditor } from '@vueup/vue-quill';
import '@vueup/vue-quill/dist/vue-quill.snow.css';

import { trans as t } from '@/composables/useTrans';
interface Props {
    status?: string;
    no_tps?: string | null;
    no_tvq?: string | null;
    neq?: string | null;
    billing_name?: string | null;
    billing_person_name?: string | null;
    billing_address_line_1?: string | null;
    billing_address_line_2?: string | null;
    billing_zip_code?: string | null;
    billing_city?: string | null;
    billing_province?: string | null;
    billing_country?: string | null;
    billing_phone?: string | null;
    billing_website?: string | null;
    billing_logo_url?: string | null;
    billing_product_name?: string | null;
    billing_payment_instructions?: string | null;
    invoice_prefix?: string | null;
    invoice_next_number: number;
    reminder_delay_1?: number | null;
    reminder_delay_2?: number | null;
    reminder_message_fr?: string | null;
    reminder_message_en?: string | null;
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [{ title: t('Facturation'), href: '/settings/billing' }];

const form = useForm({
    no_tps: props.no_tps ?? '',
    no_tvq: props.no_tvq ?? '',
    neq: props.neq ?? '',
    billing_name: props.billing_name ?? '',
    billing_person_name: props.billing_person_name ?? '',
    billing_address_line_1: props.billing_address_line_1 ?? '',
    billing_address_line_2: props.billing_address_line_2 ?? '',
    billing_zip_code: props.billing_zip_code ?? '',
    billing_city: props.billing_city ?? '',
    billing_province: props.billing_province ?? 'QC',
    billing_country: props.billing_country ?? 'CA',
    billing_phone: props.billing_phone ?? '',
    billing_website: props.billing_website ?? '',
    billing_product_name: props.billing_product_name ?? '',
    billing_payment_instructions: props.billing_payment_instructions ?? '',
    invoice_prefix: props.invoice_prefix ?? '',
    invoice_next_number: props.invoice_next_number,
    reminder_delay_1: props.reminder_delay_1 ?? null,
    reminder_delay_2: props.reminder_delay_2 ?? null,
    reminder_message_fr: props.reminder_message_fr ?? '',
    reminder_message_en: props.reminder_message_en ?? '',
});

const logoForm = useForm({ logo: null as File | null });
const logoPreview = ref<string | null>(props.billing_logo_url ?? null);

// --- Panneaux ---
const panels = computed<SettingsTab[]>(() => [
    {
        key: 'identity',
        label: t('Coordonnées'),
        icon: Building2,
        fields: [
            'billing_person_name',
            'billing_name',
            'neq',
            'billing_address_line_1',
            'billing_address_line_2',
            'billing_city',
            'billing_province',
            'billing_zip_code',
            'billing_country',
            'billing_phone',
            'billing_website',
        ],
    },
    { key: 'taxes', label: t('Taxes'), icon: Percent, fields: ['no_tps', 'no_tvq'] },
    {
        key: 'invoices',
        label: t('Factures'),
        icon: FileText,
        fields: ['invoice_prefix', 'invoice_next_number', 'billing_product_name', 'billing_payment_instructions'],
    },
    {
        key: 'reminders',
        label: t('Relances'),
        icon: BellRing,
        fields: ['reminder_delay_1', 'reminder_delay_2', 'reminder_message_fr', 'reminder_message_en'],
    },
]);
const activePanel = ref('identity');
const tabs = ref<InstanceType<typeof SettingsTabs> | null>(null);

function openFirstPanelWithErrors(errors: Record<string, unknown>) {
    const key = tabs.value?.firstWithErrors(errors);
    if (key) tabs.value?.open(key);
}

const TPS_REGEX = /^\d{9}\s?RT\d{4}$/i;
const TVQ_REGEX = /^\d{10}\s?TQ\d{4}$/i;

function submitBilling() {
    form.clearErrors('no_tps', 'no_tvq');

    if (form.no_tps && !TPS_REGEX.test(form.no_tps)) {
        form.setError('no_tps', t('Le numéro de TPS doit être au format 123456789RT0001.'));
    }
    if (form.no_tvq && !TVQ_REGEX.test(form.no_tvq)) {
        form.setError('no_tvq', t('Le numéro de TVQ doit être au format 1234567890TQ0001.'));
    }
    if (form.errors.no_tps || form.errors.no_tvq) {
        openFirstPanelWithErrors(form.errors);
        return;
    }

    form.patch(route('billing.update'), { preserveScroll: true, onError: openFirstPanelWithErrors });
}

function onLogoChange(e: Event) {
    const file = (e.target as HTMLInputElement).files?.[0];
    if (!file) return;
    logoForm.logo = file;
    logoPreview.value = URL.createObjectURL(file);
}

function submitLogo() {
    logoForm.post(route('profile.logo'), { forceFormData: true });
}

function deleteLogo() {
    logoForm.delete(route('profile.logo.delete'), {
        onSuccess: () => {
            logoPreview.value = null;
        },
    });
}
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head :title="$t('Facturation')" />

        <SettingsLayout>
            <HeadingSmall :title="$t('Facturation')" :description="$t('Ces informations apparaissent dans la section « DE » de vos factures.')" />

            <form @submit.prevent="submitBilling" class="space-y-6">
                <SettingsTabs ref="tabs" v-model="activePanel" :tabs="panels" :errors="form.errors" />

                <section v-show="activePanel === 'identity'" role="tabpanel" class="space-y-6">
                    <!-- Coordonnées -->
                    <div>
                        <p class="mb-4 text-sm font-medium">{{ $t('Coordonnées du prestataire') }}</p>
                        <div class="grid gap-4">
                            <div class="grid gap-2">
                                <Label for="billing_person_name">{{ $t('Nom du contact') }}</Label>
                                <Input
                                    id="billing_person_name"
                                    class="mt-1 block w-full"
                                    v-model="form.billing_person_name"
                                    :placeholder="$t('Jean Dupont')"
                                    autocomplete="off"
                                />
                                <p class="text-xs text-muted-foreground">{{ $t('Apparaîtra avant la raison sociale sur la facture.') }}</p>
                                <InputError class="mt-1" :message="form.errors.billing_person_name" />
                            </div>
                            <div class="grid gap-2">
                                <Label for="billing_name">{{ $t('Raison sociale') }}</Label>
                                <Input
                                    id="billing_name"
                                    class="mt-1 block w-full"
                                    v-model="form.billing_name"
                                    :placeholder="$t('Acme Inc.')"
                                    autocomplete="off"
                                />
                                <InputError class="mt-1" :message="form.errors.billing_name" />
                            </div>
                            <div class="grid gap-2">
                                <Label for="neq">{{ $t("NEQ (numéro d'entreprise du Québec)") }}</Label>
                                <Input
                                    id="neq"
                                    class="mt-1 block w-full"
                                    v-model="form.neq"
                                    inputmode="numeric"
                                    maxlength="10"
                                    placeholder="1234567890"
                                    autocomplete="off"
                                />
                                <p class="text-xs text-muted-foreground">{{ $t('Facultatif ; apparaît dans vos contrats.') }}</p>
                                <InputError class="mt-1" :message="form.errors.neq" />
                            </div>
                            <div class="grid gap-2">
                                <Label for="billing_address_line_1">{{ $t('Adresse (ligne 1)') }}</Label>
                                <Input
                                    id="billing_address_line_1"
                                    class="mt-1 block w-full"
                                    v-model="form.billing_address_line_1"
                                    autocomplete="off"
                                />
                            </div>
                            <div class="grid gap-2">
                                <Label for="billing_address_line_2">{{ $t('Adresse (ligne 2)') }}</Label>
                                <Input
                                    id="billing_address_line_2"
                                    class="mt-1 block w-full"
                                    v-model="form.billing_address_line_2"
                                    autocomplete="off"
                                />
                            </div>
                            <div class="grid gap-4 sm:grid-cols-3">
                                <div class="grid gap-2">
                                    <Label for="billing_city">{{ $t('Ville') }}</Label>
                                    <Input id="billing_city" class="mt-1 block w-full" v-model="form.billing_city" autocomplete="off" />
                                </div>
                                <div class="grid gap-2">
                                    <Label for="billing_province">{{ $t('Province') }}</Label>
                                    <select
                                        id="billing_province"
                                        v-model="form.billing_province"
                                        class="mt-1 block h-10 w-full rounded-md border border-input bg-background px-3 text-sm shadow-sm"
                                    >
                                        <option value="QC">{{ $t('Québec') }}</option>
                                        <option value="ON">{{ $t('Ontario') }}</option>
                                        <option value="BC">{{ $t('Colombie-Britannique') }}</option>
                                        <option value="AB">{{ $t('Alberta') }}</option>
                                        <option value="MB">{{ $t('Manitoba') }}</option>
                                        <option value="SK">{{ $t('Saskatchewan') }}</option>
                                        <option value="NS">{{ $t('Nouvelle-Écosse') }}</option>
                                        <option value="NB">{{ $t('Nouveau-Brunswick') }}</option>
                                        <option value="PE">Î.-P.-É.</option>
                                        <option value="NL">T.-N.-L.</option>
                                    </select>
                                </div>
                                <div class="grid gap-2">
                                    <Label for="billing_zip_code">{{ $t('Code postal') }}</Label>
                                    <Input id="billing_zip_code" class="mt-1 block w-full" v-model="form.billing_zip_code" autocomplete="off" />
                                </div>
                            </div>
                            <div class="grid gap-4 sm:grid-cols-2">
                                <div class="grid gap-2">
                                    <Label for="billing_phone">{{ $t('Téléphone') }}</Label>
                                    <Input
                                        id="billing_phone"
                                        class="mt-1 block w-full"
                                        v-model="form.billing_phone"
                                        placeholder="514-555-0000"
                                        autocomplete="off"
                                    />
                                </div>
                                <div class="grid gap-2">
                                    <Label for="billing_website">{{ $t('Site web') }}</Label>
                                    <Input
                                        id="billing_website"
                                        class="mt-1 block w-full"
                                        v-model="form.billing_website"
                                        placeholder="https://monsite.com"
                                        autocomplete="off"
                                    />
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Logo — formulaire multipart séparé -->
                    <div class="rounded-xl border p-5">
                        <p class="mb-1 text-sm font-medium">{{ $t('Logo de facturation') }}</p>
                        <p class="mb-4 text-xs text-muted-foreground">
                            {{ $t('Apparaîtra en haut à droite de vos factures. Formats acceptés : JPG, PNG, WebP, SVG. Max 2 Mo.') }}
                        </p>
                        <div class="flex items-start gap-4">
                            <div v-if="logoPreview" class="flex-shrink-0">
                                <img :src="logoPreview" alt="Logo" class="h-20 w-auto rounded border object-contain" />
                            </div>
                            <div
                                v-else
                                class="flex h-20 w-32 flex-shrink-0 items-center justify-center rounded border border-dashed text-xs text-muted-foreground"
                            >
                                {{ $t('Aucun logo') }}
                            </div>
                            <div class="flex flex-col gap-2">
                                <input type="file" accept="image/*" class="text-sm" @change="onLogoChange" />
                                <div class="flex gap-2">
                                    <Button type="button" size="sm" :disabled="!logoForm.logo || logoForm.processing" @click="submitLogo">
                                        {{ $t('Enregistrer le logo') }}
                                    </Button>
                                    <Button
                                        v-if="logoPreview"
                                        type="button"
                                        size="sm"
                                        variant="outline"
                                        :disabled="logoForm.processing"
                                        @click="deleteLogo"
                                    >
                                        {{ $t('Supprimer') }}
                                    </Button>
                                </div>
                                <p v-if="logoForm.errors.logo" class="text-xs text-red-600">{{ logoForm.errors.logo }}</p>
                            </div>
                        </div>
                    </div>
                </section>

                <section v-show="activePanel === 'taxes'" role="tabpanel" class="space-y-6">
                    <!-- Taxes -->
                    <div>
                        <p class="mb-1 text-sm font-medium">{{ $t('Numéros de taxes') }}</p>
                        <p class="mb-4 text-xs text-muted-foreground">
                            {{
                                $t(
                                    'Si renseignés, la TPS (5 %) et la TVQ (9,975 %) seront calculées sur vos factures. Laissez vide pour « Non applicable ».',
                                )
                            }}
                        </p>
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div class="grid gap-2">
                                <Label for="no_tps">{{ $t('Numéro TPS') }}</Label>
                                <Input
                                    id="no_tps"
                                    class="mt-1 block w-full"
                                    v-model="form.no_tps"
                                    :placeholder="$t('ex. 123456789RT0001')"
                                    pattern="\d{9}\s?RT\d{4}"
                                    :title="$t('Format attendu : 123456789RT0001')"
                                    autocomplete="off"
                                />
                                <InputError class="mt-1" :message="form.errors.no_tps" />
                            </div>
                            <div class="grid gap-2">
                                <Label for="no_tvq">{{ $t('Numéro TVQ') }}</Label>
                                <Input
                                    id="no_tvq"
                                    class="mt-1 block w-full"
                                    v-model="form.no_tvq"
                                    :placeholder="$t('ex. 1234567890TQ0001')"
                                    pattern="\d{10}\s?TQ\d{4}"
                                    :title="$t('Format attendu : 1234567890TQ0001')"
                                    autocomplete="off"
                                />
                                <InputError class="mt-1" :message="form.errors.no_tvq" />
                            </div>
                        </div>
                    </div>
                </section>

                <section v-show="activePanel === 'invoices'" role="tabpanel" class="space-y-6">
                    <!-- Numérotation -->
                    <div>
                        <p class="mb-1 text-sm font-medium">{{ $t('Numérotation des factures') }}</p>
                        <p class="mb-4 text-xs text-muted-foreground">
                            {{ $t('Vos factures suivent leur propre suite, sans trou ni doublon. Les factures déjà émises gardent leur numéro.') }}
                        </p>
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div class="grid gap-2">
                                <Label for="invoice_prefix">{{ $t('Préfixe') }}</Label>
                                <Input
                                    id="invoice_prefix"
                                    class="mt-1 block w-full"
                                    v-model="form.invoice_prefix"
                                    maxlength="20"
                                    placeholder="2027-"
                                    autocomplete="off"
                                />
                                <InputError class="mt-1" :message="form.errors.invoice_prefix" />
                            </div>
                            <div class="grid gap-2">
                                <Label for="invoice_next_number">{{ $t('Prochain numéro') }}</Label>
                                <Input
                                    id="invoice_next_number"
                                    type="number"
                                    min="1"
                                    class="mt-1 block w-full"
                                    v-model="form.invoice_next_number"
                                    autocomplete="off"
                                />
                                <InputError class="mt-1" :message="form.errors.invoice_next_number" />
                            </div>
                        </div>
                        <p class="mt-2 text-xs text-muted-foreground">
                            {{ $t('Prochaine facture : :number', { number: `${form.invoice_prefix ?? ''}${form.invoice_next_number ?? ''}` }) }}
                        </p>
                    </div>

                    <div class="grid gap-2">
                        <Label for="billing_product_name">{{ $t('Libellé produit par défaut') }}</Label>
                        <Input
                            id="billing_product_name"
                            class="mt-1 block w-full"
                            v-model="form.billing_product_name"
                            :placeholder="$t('ex. Services de développement web')"
                            autocomplete="off"
                        />
                        <p class="text-xs text-muted-foreground">{{ $t("Pré-rempli automatiquement lors de la création d'une facture.") }}</p>
                    </div>

                    <!-- Instructions de paiement -->
                    <div>
                        <p class="mb-1 text-sm font-medium">{{ $t('Instructions de paiement') }}</p>
                        <p class="mb-4 text-xs text-muted-foreground">
                            {{ $t('Si renseigné, ce texte apparaîtra en bas de vos factures (ex. coordonnées bancaires, virement).') }}
                        </p>
                        <QuillEditor
                            v-model:content="form.billing_payment_instructions"
                            content-type="html"
                            theme="snow"
                            class="rounded-md border"
                            style="min-height: 120px"
                        />
                        <InputError class="mt-1" :message="form.errors.billing_payment_instructions" />
                    </div>
                </section>

                <section v-show="activePanel === 'reminders'" role="tabpanel" class="space-y-6">
                    <!-- Relances automatiques -->
                    <div>
                        <p class="mb-1 text-sm font-medium">{{ $t('Relances automatiques') }}</p>
                        <p class="mb-4 text-xs text-muted-foreground">
                            {{ $t('Configurez les délais et messages envoyés automatiquement aux clients dont la relance est activée.') }}
                        </p>
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div class="grid gap-2">
                                <Label for="reminder_delay_1">{{ $t("1re relance (jours après l'envoi)") }}</Label>
                                <Input
                                    id="reminder_delay_1"
                                    type="number"
                                    min="1"
                                    class="mt-1 block w-full"
                                    v-model="form.reminder_delay_1"
                                    :placeholder="$t('ex. 14')"
                                    autocomplete="off"
                                />
                                <InputError class="mt-1" :message="form.errors.reminder_delay_1" />
                            </div>
                            <div class="grid gap-2">
                                <Label for="reminder_delay_2">{{ $t('2e relance (jours après la 1re relance)') }}</Label>
                                <Input
                                    id="reminder_delay_2"
                                    type="number"
                                    min="1"
                                    class="mt-1 block w-full"
                                    v-model="form.reminder_delay_2"
                                    :placeholder="$t('ex. 7')"
                                    autocomplete="off"
                                />
                                <InputError class="mt-1" :message="form.errors.reminder_delay_2" />
                            </div>
                        </div>

                        <!-- Message FR -->
                        <div class="mt-4 grid gap-2">
                            <Label for="reminder_message_fr">{{ $t('Message de relance (Français)') }}</Label>
                            <textarea
                                id="reminder_message_fr"
                                v-model="form.reminder_message_fr"
                                rows="4"
                                class="mt-1 block w-full rounded-md border border-input bg-background px-3 py-2 text-sm shadow-sm focus:outline-none focus:ring-1 focus:ring-ring"
                                :placeholder="$t('Bonjour, nous vous rappelons que votre facture est toujours en attente de paiement...')"
                            ></textarea>
                            <InputError class="mt-1" :message="form.errors.reminder_message_fr" />
                        </div>

                        <!-- Message EN -->
                        <div class="mt-4 grid gap-2">
                            <Label for="reminder_message_en">{{ $t('Message de relance (English)') }}</Label>
                            <textarea
                                id="reminder_message_en"
                                v-model="form.reminder_message_en"
                                rows="4"
                                class="mt-1 block w-full rounded-md border border-input bg-background px-3 py-2 text-sm shadow-sm focus:outline-none focus:ring-1 focus:ring-ring"
                                :placeholder="$t('Hello, this is a reminder that your invoice is still awaiting payment...')"
                            ></textarea>
                            <InputError class="mt-1" :message="form.errors.reminder_message_en" />
                        </div>
                    </div>
                </section>

                <div class="sticky bottom-0 flex items-center gap-4 border-t bg-background/95 py-4 backdrop-blur">
                    <Button :disabled="form.processing">{{ $t('Enregistrer') }}</Button>
                    <TransitionRoot
                        :show="form.recentlySuccessful"
                        enter="transition ease-in-out"
                        enter-from="opacity-0"
                        leave="transition ease-in-out"
                        leave-to="opacity-0"
                    >
                        <p class="text-sm text-neutral-600">{{ $t('Enregistré.') }}</p>
                    </TransitionRoot>
                </div>
            </form>
        </SettingsLayout>
    </AppLayout>
</template>
