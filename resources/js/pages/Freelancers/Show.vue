<script setup lang="ts">
import RecaptchaNotice from '@/components/RecaptchaNotice.vue';
import ServicesSection from '@/components/front/ServicesSection.vue';
import PortfolioLayout from '@/components/portfolio/PortfolioLayout.vue';
import ProfileHero from '@/components/portfolio/ProfileHero.vue';
import ProfileNav from '@/components/portfolio/ProfileNav.vue';
import ProfileTextSection from '@/components/portfolio/ProfileTextSection.vue';
import { useRecaptcha } from '@/composables/useRecaptcha';
import { type ServiceOffer } from '@/lib/serviceOffers';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { X } from 'lucide-vue-next';
import { ref, watch } from 'vue';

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

const props = defineProps<{ freelancer: Freelancer; services: ServiceOffer[]; template?: string }>();

// Contact à propos d'une offre : email pré-rempli, sinon site web
function offerContactUrl(offer: ServiceOffer): string | null {
    if (props.freelancer.public_email) {
        const subject = encodeURIComponent(t('Votre offre « :title »', { title: offer.title }));
        const body = encodeURIComponent(
            t('Bonjour :name,', { name: props.freelancer.name }) +
                '\n\n' +
                t('Je suis intéressé(e) par votre offre « :title ».', { title: offer.title }) +
                '\n\n' +
                t('Mon besoin :') +
                ' ',
        );
        return `mailto:${props.freelancer.public_email}?subject=${subject}&body=${body}`;
    }
    return props.freelancer.public_website || null;
}

const saasName = import.meta.env.VITE_SAAS_NAME || 'clemtrib';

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
        onSuccess: () => {
            reportSent.value = true;
        },
    });
}
</script>

<template>
    <Head :title="freelancer.name" />

    <PortfolioLayout :template="template">
        <template #nav>
            <ProfileNav :name="freelancer.name" @report="showModal = true" />
        </template>
        <!-- Blocs : seuls les blocs affichés comptent dans l'alternance des couleurs (voir PortfolioLayout) -->
        <ProfileHero :freelancer="freelancer" />
        <ProfileTextSection v-if="freelancer.bio" id="about" :title="$t('À propos')" :text="freelancer.bio" />
        <ServicesSection
            v-if="services.length"
            :ready-to-load="true"
            :services="services"
            :title="freelancer.services_title"
            :intro="freelancer.services_intro"
            :tjm="null"
            :has-meetings="false"
            :contact-url="offerContactUrl"
        />
        <ProfileTextSection
            v-if="freelancer.profile_formation"
            id="schools"
            class="pf-half"
            :title="$t('Formation')"
            :html="freelancer.profile_formation"
        />
        <ProfileTextSection
            v-if="freelancer.profile_competences"
            id="skills"
            class="pf-half"
            :title="$t('Compétences')"
            :html="freelancer.profile_competences"
        />
        <ProfileTextSection
            v-if="freelancer.profile_experiences"
            id="experiences"
            :title="$t('Expériences')"
            :html="freelancer.profile_experiences"
        />
        <footer class="bg-[var(--pf-footer)] p-6 text-center text-sm text-[var(--pf-footer-text)]">
            {{ $t('Profil publié sur') }}
            <Link href="/freelancers" class="font-semibold text-[var(--pf-accent)] hover:underline">{{ saasName }}</Link>
        </footer>
    </PortfolioLayout>

    <!-- Modal signalement -->
    <Teleport to="body">
        <div v-if="showModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 px-4" @click.self="showModal = false">
            <div class="w-full max-w-md rounded-xl border bg-background p-6 shadow-xl">
                <div class="mb-4 flex items-center justify-between">
                    <h2 class="text-base font-semibold">{{ $t('Signaler ce profil') }}</h2>
                    <button type="button" class="text-muted-foreground hover:text-foreground" @click="showModal = false">
                        <X class="h-5 w-5" />
                    </button>
                </div>

                <!-- Confirmation envoi -->
                <div v-if="reportSent" class="space-y-2 py-6 text-center">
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
                        <label class="text-sm font-medium"
                            >{{ $t('Votre courriel') }} <span class="text-xs text-muted-foreground">{{ $t('(optionnel)') }}</span></label
                        >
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
                    <RecaptchaNotice class="mt-3 text-right" />
                </form>
            </div>
        </div>
    </Teleport>
</template>
