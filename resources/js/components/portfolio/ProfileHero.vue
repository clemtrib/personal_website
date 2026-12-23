<script setup lang="ts">
import { Clock, Globe, Linkedin, Mail, MapPin, Phone } from 'lucide-vue-next';

/** Bloc d'accueil d'un profil freelance : identité, tarifs et coordonnées. */
const props = defineProps<{
    freelancer: {
        name: string;
        headline: string | null;
        freelancer_location: string | null;
        profile_photo_url: string | null;
        hourly_rate_min: number | null;
        daily_rate: number | null;
        public_email: string | null;
        public_phone: string | null;
        public_website: string | null;
        public_linkedin: string | null;
    };
}>();

function displayUrl(url: string): string {
    return url.replace(/^https?:\/\/(www\.)?/, '').replace(/\/$/, '');
}

const hasContact = () =>
    !!(props.freelancer.public_email || props.freelancer.public_phone || props.freelancer.public_website || props.freelancer.public_linkedin);
</script>

<template>
    <section id="hero" class="bg-[var(--pf-bg)] px-6 pb-16 pt-32 text-[var(--pf-text)]">
        <div class="mx-auto flex max-w-6xl flex-col gap-10 md:flex-row md:items-center">
            <div
                class="flex h-32 w-32 shrink-0 items-center justify-center overflow-hidden rounded-full border-2 border-[var(--pf-accent)] bg-[var(--pf-surface)]"
            >
                <img v-if="freelancer.profile_photo_url" :src="freelancer.profile_photo_url" :alt="freelancer.name" class="h-full w-full object-cover" />
                <span v-else class="text-4xl font-bold text-[var(--pf-accent)]">{{ freelancer.name.charAt(0).toUpperCase() }}</span>
            </div>

            <div class="min-w-0 flex-1">
                <h1 class="text-4xl font-bold text-[var(--pf-heading)]">{{ freelancer.name }}</h1>
                <p v-if="freelancer.headline" class="mt-2 text-lg text-[var(--pf-accent)]">{{ freelancer.headline }}</p>
                <div class="mt-4 flex flex-wrap gap-x-6 gap-y-2 text-sm text-[var(--pf-muted)]">
                    <span v-if="freelancer.freelancer_location" class="flex items-center gap-1">
                        <MapPin class="h-4 w-4" /> {{ freelancer.freelancer_location }}
                    </span>
                    <span v-if="freelancer.hourly_rate_min" class="flex items-center gap-1">
                        <Clock class="h-4 w-4" />
                        {{ $t('À partir de :hourly_rate_min $ / heure', { hourly_rate_min: freelancer.hourly_rate_min }) }}
                    </span>
                    <span v-if="freelancer.daily_rate" class="flex items-center gap-1">
                        <Clock class="h-4 w-4" />
                        {{ $t('TJM : :daily_rate $ / jour', { daily_rate: freelancer.daily_rate }) }}
                    </span>
                </div>

                <ul v-if="hasContact()" class="mt-6 flex flex-wrap gap-3 text-sm">
                    <li v-if="freelancer.public_email">
                        <a
                            :href="`mailto:${freelancer.public_email}`"
                            class="inline-flex items-center gap-2 rounded bg-[var(--pf-accent)] px-4 py-2 font-medium text-[var(--pf-on-accent)] hover:brightness-110"
                        >
                            <Mail class="h-4 w-4" /> {{ freelancer.public_email }}
                        </a>
                    </li>
                    <li v-if="freelancer.public_phone">
                        <a
                            :href="`tel:${freelancer.public_phone}`"
                            class="inline-flex items-center gap-2 rounded border border-[var(--pf-border)] px-4 py-2 hover:border-[var(--pf-accent)]"
                        >
                            <Phone class="h-4 w-4" /> {{ freelancer.public_phone }}
                        </a>
                    </li>
                    <li v-if="freelancer.public_website">
                        <a
                            :href="freelancer.public_website"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex items-center gap-2 rounded border border-[var(--pf-border)] px-4 py-2 hover:border-[var(--pf-accent)]"
                        >
                            <Globe class="h-4 w-4" /> {{ displayUrl(freelancer.public_website) }}
                        </a>
                    </li>
                    <li v-if="freelancer.public_linkedin">
                        <a
                            :href="freelancer.public_linkedin"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex items-center gap-2 rounded border border-[var(--pf-border)] px-4 py-2 hover:border-[var(--pf-accent)]"
                        >
                            <Linkedin class="h-4 w-4" /> {{ displayUrl(freelancer.public_linkedin) }}
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </section>
</template>
