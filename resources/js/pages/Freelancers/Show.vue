<script setup lang="ts">
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { MapPin, ArrowLeft, Clock, Mail, Phone, Globe, Linkedin, Flag, X, Check, Star } from 'lucide-vue-next';
import { serviceOfferIcon, type ServiceOffer } from '@/lib/serviceOffers';
import { ref, watch } from 'vue';
import { useRecaptcha } from '@/composables/useRecaptcha';

import { trans as t } from '@/composables/useTrans';
interface Freelancer {
    id: number;
    name: string;
    slug: string;
    headline: string | null;
    bio: string | null;
    freelancer_location: string | null;
    profile_formation: string | null;
    profile_competences: string | null;
    profile_experiences: string | null;
    hourly_rate_min: number | null;
    profile_photo_url: string | null;
    public_email: string | null;
    public_phone: string | null;
    public_website: string | null;
    public_linkedin: string | null;
    services_title: string;
    services_intro: string | null;
    daily_rate: number | null;
}

const props = defineProps<{ freelancer: Freelancer; services: ServiceOffer[] }>();

// Contact à propos d'une offre : email pré-rempli, sinon site web
function offerContactUrl(offer: ServiceOffer): string | null {
    if (props.freelancer.public_email) {
        const subject = encodeURIComponent(t('Votre offre « :title »', { title: offer.title }));
        const body = encodeURIComponent(
            t('Bonjour :name,', { name: props.freelancer.name }) + '\n\n' + t('Je suis intéressé(e) par votre offre « :title ».', { title: offer.title }) + '\n\n' + t('Mon besoin :') + ' ',
        );
        return `mailto:${props.freelancer.public_email}?subject=${subject}&body=${body}`;
    }
    return props.freelancer.public_website || null;
}

const page = usePage();
const saasName = import.meta.env.VITE_SAAS_NAME || 'clemtrib';

function displayUrl(url: string): string {
    return url.replace(/^https?:\/\/(www\.)?/, '').replace(/\/$/, '');
}

// --- Signalement ---
const showModal = ref(false);
const reportSent = ref(false);
const { executeRecaptcha } = useRecaptcha();

const reportForm = useForm({
    reporter_email: '',
    reason: '',
    recaptcha_token: '',
});

watch(showModal, (val) => {
    if (!val) {
        reportForm.reset();
        reportSent.value = false;
    }
});

async function submitReport() {
    reportForm.recaptcha_token = await executeRecaptcha('report');
    reportForm.post(route('freelancers.report', props.freelancer.slug), {
        onSuccess: () => { reportSent.value = true; },
    });
}
</script>

<template>
    <Head :title="freelancer.name" />

    <div class="min-h-screen bg-background">
        <!-- Header -->
        <header class="border-b">
            <div class="mx-auto flex max-w-3xl items-center justify-between px-4 py-4">
                <Link href="/" class="flex items-center gap-2">
                    <svg width="32" height="32" viewBox="0 0 56 56" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <rect x="4" y="4" width="48" height="48" rx="12" fill="#4ade80"/>
                        <path d="M30 12L17 30H26L22 44L37 25H28Z" fill="white"/>
                    </svg>
                    <span class="font-bold text-sm tracking-tight">{{ saasName }}</span>
                </Link>
                <Link href="/" class="text-sm text-muted-foreground hover:text-foreground">{{ $t('← Accueil') }}</Link>
            </div>
        </header>

        <div class="mx-auto max-w-3xl px-4 py-12 space-y-6">
            <div class="flex items-center justify-between">
                <Link href="/freelancers" class="inline-flex items-center gap-1 text-sm text-muted-foreground hover:text-foreground">
                    <ArrowLeft class="h-4 w-4" />
                    {{ $t('Retour au répertoire') }}
                </Link>
                <button
                    type="button"
                    class="inline-flex items-center gap-1 text-xs text-muted-foreground hover:text-destructive transition-colors"
                    @click="showModal = true"
                >
                    <Flag class="h-3.5 w-3.5" />
                    {{ $t('Signaler ce profil') }}
                </button>
            </div>

            <!-- Identité -->
            <div class="flex items-start gap-5">
                <div class="flex h-20 w-20 flex-shrink-0 items-center justify-center overflow-hidden rounded-full bg-primary/10">
                    <img v-if="freelancer.profile_photo_url" :src="freelancer.profile_photo_url" :alt="freelancer.name" class="h-full w-full object-cover" />
                    <span v-else class="text-2xl font-bold text-primary">{{ freelancer.name.charAt(0).toUpperCase() }}</span>
                </div>
                <div class="flex-1 min-w-0">
                    <h1 class="text-2xl font-bold">{{ freelancer.name }}</h1>
                    <p v-if="freelancer.headline" class="text-muted-foreground">{{ freelancer.headline }}</p>
                    <div v-if="freelancer.freelancer_location" class="mt-1 flex items-center gap-1 text-sm text-muted-foreground">
                        <MapPin class="h-4 w-4 flex-shrink-0" />
                        {{ freelancer.freelancer_location }}
                    </div>
                    <div v-if="freelancer.hourly_rate_min" class="mt-2 flex items-center gap-1 text-sm font-medium text-primary">
                        <Clock class="h-4 w-4 flex-shrink-0" />
                        {{ $t('À partir de :hourly_rate_min $ / heure', { hourly_rate_min: freelancer.hourly_rate_min }) }}
                    </div>
                    <div v-if="freelancer.daily_rate" class="mt-1 flex items-center gap-1 text-sm font-medium text-primary">
                        <Clock class="h-4 w-4 flex-shrink-0" />
                        {{ $t('TJM : :daily_rate $ / jour', { daily_rate: freelancer.daily_rate }) }}
                    </div>
                </div>
            </div>

            <!-- Contact -->
            <fieldset
                v-if="freelancer.public_email || freelancer.public_phone || freelancer.public_website || freelancer.public_linkedin"
                class="rounded-xl border p-5"
            >
                <legend class="px-2 text-sm font-semibold">{{ $t('Contact') }}</legend>
                <ul class="space-y-2 text-sm">
                    <li v-if="freelancer.public_email" class="flex items-center gap-2">
                        <Mail class="h-4 w-4 flex-shrink-0 text-muted-foreground" />
                        <a :href="`mailto:${freelancer.public_email}`" class="text-primary hover:underline">{{ freelancer.public_email }}</a>
                    </li>
                    <li v-if="freelancer.public_phone" class="flex items-center gap-2">
                        <Phone class="h-4 w-4 flex-shrink-0 text-muted-foreground" />
                        <a :href="`tel:${freelancer.public_phone}`" class="hover:underline">{{ freelancer.public_phone }}</a>
                    </li>
                    <li v-if="freelancer.public_website" class="flex items-center gap-2">
                        <Globe class="h-4 w-4 flex-shrink-0 text-muted-foreground" />
                        <a :href="freelancer.public_website" target="_blank" rel="noopener noreferrer" class="text-primary hover:underline truncate">
                            {{ displayUrl(freelancer.public_website) }}
                        </a>
                    </li>
                    <li v-if="freelancer.public_linkedin" class="flex items-center gap-2">
                        <Linkedin class="h-4 w-4 flex-shrink-0 text-muted-foreground" />
                        <a :href="freelancer.public_linkedin" target="_blank" rel="noopener noreferrer" class="text-primary hover:underline truncate">
                            {{ displayUrl(freelancer.public_linkedin) }}
                        </a>
                    </li>
                </ul>
            </fieldset>

            <!-- Présentation -->
            <fieldset v-if="freelancer.bio" class="rounded-xl border p-5">
                <legend class="px-2 text-sm font-semibold">{{ $t('À propos') }}</legend>
                <p class="whitespace-pre-line text-sm text-muted-foreground">{{ freelancer.bio }}</p>
            </fieldset>

            <!-- Offres de service -->
            <fieldset v-if="services.length" class="rounded-xl border p-5">
                <legend class="px-2 text-sm font-semibold">{{ freelancer.services_title }}</legend>
                <p v-if="freelancer.services_intro" class="mb-4 text-sm text-muted-foreground">{{ freelancer.services_intro }}</p>
                <div class="grid gap-4 sm:grid-cols-2">
                    <article
                        v-for="offer in services"
                        :key="offer.id"
                        class="relative flex flex-col rounded-lg border p-4"
                        :class="offer.is_featured ? 'border-primary' : ''"
                    >
                        <span v-if="offer.is_featured" class="absolute -top-2.5 right-3 flex items-center gap-1 rounded-full bg-primary px-2 py-0.5 text-xs text-primary-foreground">
                            <Star class="h-3 w-3" /> {{ $t('En vedette') }}
                        </span>
                        <div class="mb-2 flex items-center gap-2">
                            <component :is="serviceOfferIcon(offer.icon)" class="h-5 w-5 flex-shrink-0 text-primary" />
                            <h3 class="font-semibold">{{ offer.title }}</h3>
                        </div>
                        <p v-if="offer.audience" class="mb-2 text-xs text-muted-foreground">{{ $t('Pour : :audience', { audience: offer.audience }) }}</p>
                        <p class="mb-3 text-sm text-muted-foreground">{{ offer.summary }}</p>
                        <ul v-if="offer.deliverables?.length" class="mb-3 space-y-1 text-sm">
                            <li v-for="(item, i) in offer.deliverables" :key="i" class="flex items-start gap-2">
                                <Check class="mt-0.5 h-4 w-4 flex-shrink-0 text-primary" />
                                <span>{{ item }}</span>
                            </li>
                        </ul>
                        <p v-if="offer.process" class="mb-3 text-xs italic text-muted-foreground">{{ offer.process }}</p>
                        <a
                            v-if="offerContactUrl(offer)"
                            :href="offerContactUrl(offer)!"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="mt-auto inline-flex w-fit items-center gap-1 text-sm font-medium text-primary hover:underline"
                        >
                            <Mail class="h-4 w-4" /> {{ $t('En discuter') }}
                        </a>
                    </article>
                </div>
            </fieldset>

            <!-- Formation -->
            <fieldset v-if="freelancer.profile_formation" class="rounded-xl border p-5">
                <legend class="px-2 text-sm font-semibold">{{ $t('Formation') }}</legend>
                <div class="prose prose-sm dark:prose-invert max-w-none text-sm text-muted-foreground" v-html="freelancer.profile_formation" />
            </fieldset>

            <!-- Compétences -->
            <fieldset v-if="freelancer.profile_competences" class="rounded-xl border p-5">
                <legend class="px-2 text-sm font-semibold">{{ $t('Compétences') }}</legend>
                <div class="prose prose-sm dark:prose-invert max-w-none text-sm text-muted-foreground" v-html="freelancer.profile_competences" />
            </fieldset>

            <!-- Expériences -->
            <fieldset v-if="freelancer.profile_experiences" class="rounded-xl border p-5">
                <legend class="px-2 text-sm font-semibold">{{ $t('Expériences') }}</legend>
                <div class="prose prose-sm dark:prose-invert max-w-none text-sm text-muted-foreground" v-html="freelancer.profile_experiences" />
            </fieldset>
        </div>
    </div>

    <!-- Modal signalement -->
    <Teleport to="body">
        <div
            v-if="showModal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 px-4"
            @click.self="showModal = false"
        >
            <div class="w-full max-w-md rounded-xl border bg-background p-6 shadow-xl">
                <div class="mb-4 flex items-center justify-between">
                    <h2 class="text-base font-semibold">{{ $t('Signaler ce profil') }}</h2>
                    <button type="button" class="text-muted-foreground hover:text-foreground" @click="showModal = false">
                        <X class="h-5 w-5" />
                    </button>
                </div>

                <!-- Confirmation envoi -->
                <div v-if="reportSent" class="text-center py-6 space-y-2">
                    <p class="text-sm font-medium">{{ $t('Merci pour votre signalement.') }}</p>
                    <p class="text-sm text-muted-foreground">{{ $t('Notre équipe examinera ce profil dans les meilleurs délais.') }}</p>
                    <button type="button" class="mt-4 text-sm text-primary hover:underline" @click="showModal = false">{{ $t('Fermer') }}</button>
                </div>

                <!-- Formulaire -->
                <form v-else @submit.prevent="submitReport" class="space-y-4">
                    <p class="text-sm text-muted-foreground">
                        {{ $t('Ce signalement sera transmis à notre équipe de modération. Merci de décrire précisément le problème.') }}
                    </p>

                    <div class="grid gap-1.5">
                        <label class="text-sm font-medium">{{ $t('Votre courriel') }} <span class="text-xs text-muted-foreground">{{ $t('(optionnel)') }}</span></label>
                        <input
                            type="email"
                            v-model="reportForm.reporter_email"
                            :placeholder="$t('pour qu\'on puisse vous répondre')"
                            class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm focus:outline-none focus:ring-1 focus:ring-ring"
                        />
                        <span v-if="reportForm.errors.reporter_email" class="text-xs text-destructive">{{ reportForm.errors.reporter_email }}</span>
                    </div>

                    <div class="grid gap-1.5">
                        <label class="text-sm font-medium">{{ $t('Motif du signalement') }} <span class="text-destructive">*</span></label>
                        <textarea
                            v-model="reportForm.reason"
                            rows="4"
                            :placeholder="$t('Décrivez le problème : contenu interdit, fausse identité, arnaque...')"
                            class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm focus:outline-none focus:ring-1 focus:ring-ring"
                        />
                        <span v-if="reportForm.errors.reason" class="text-xs text-destructive">{{ reportForm.errors.reason }}</span>
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" class="rounded-md border px-4 py-2 text-sm hover:bg-muted" @click="showModal = false">
                            {{ $t('Annuler') }}
                        </button>
                        <button
                            type="submit"
                            :disabled="reportForm.processing"
                            class="rounded-md bg-destructive px-4 py-2 text-sm font-medium text-white hover:bg-destructive/90 disabled:opacity-50"
                        >
                            {{ reportForm.processing ? $t('Envoi…') : $t('Envoyer le signalement') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </Teleport>
</template>
