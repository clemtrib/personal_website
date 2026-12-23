<script setup lang="ts">
import { CalendarPlus, Check, Mail, Star } from 'lucide-vue-next';
import { computed } from 'vue';
import { useContactPrefill } from '@/composables/useContactPrefill';
import { serviceOfferIcon, type ServiceOffer } from '@/lib/serviceOffers';

import { trans as t } from '@/composables/useTrans';
const props = defineProps<{
    readyToLoad: boolean;
    services: ServiceOffer[];
    title: string;
    intro: string | null;
    tjm: number | null;
    hasMeetings: boolean;
    /** Profils freelances : lien de contact par offre (email pré-rempli) au lieu du formulaire du portfolio */
    contactUrl?: (offer: ServiceOffer) => string | null;
}>();

const { requestContact } = useContactPrefill();

const gridClass = computed(() => {
    const n = props.services.length;
    return n >= 3 ? 'md:grid-cols-2 lg:grid-cols-3' : n === 2 ? 'md:grid-cols-2' : 'max-w-xl mx-auto';
});

const contactAbout = (offer: ServiceOffer) => {
    requestContact(t('Bonjour, je suis intéressé(e) par votre offre « :title ».', { title: offer.title }) + '\n\n' + t('Mon besoin :') + ' ');
};
</script>

<template>
    <section v-if="readyToLoad && services.length" id="services" class="bg-[var(--pf-bg)] px-6 py-20 text-[var(--pf-text)]" data-aos="fade-up">
        <div class="mx-auto max-w-6xl">
            <h2 class="mb-4 inline-block border-b-2 border-[var(--pf-accent)] text-3xl font-bold">{{ title }}</h2>
            <p v-if="intro" class="mb-10 max-w-3xl text-[var(--pf-muted)]">{{ intro }}</p>
            <div v-else class="mb-10"></div>

            <div class="grid gap-6" :class="gridClass">
                <article
                    v-for="offer in services"
                    :key="offer.id"
                    class="relative flex flex-col rounded-xl border bg-[var(--pf-surface)] p-6 transition hover:-translate-y-1"
                    :class="offer.is_featured ? 'border-[var(--pf-accent)] shadow-[0_0_24px_rgba(74,222,128,0.15)]' : 'border-[var(--pf-border)]'"
                >
                    <span
                        v-if="offer.is_featured"
                        class="absolute -top-3 left-6 flex items-center gap-1 rounded-full bg-[var(--pf-accent)] px-3 py-0.5 text-xs font-semibold text-[var(--pf-on-accent)]"
                    >
                        <Star class="h-3 w-3" /> {{ $t('Le plus demandé') }}
                    </span>

                    <component :is="serviceOfferIcon(offer.icon)" class="mb-4 h-8 w-8 text-[var(--pf-accent)]" />
                    <h3 class="mb-1 text-xl font-semibold text-[var(--pf-heading)]">{{ offer.title }}</h3>
                    <p v-if="offer.audience" class="mb-3 text-sm text-[var(--pf-accent)]/80">{{ $t('Pour : :audience', { audience: offer.audience }) }}</p>
                    <p class="mb-4 text-[var(--pf-muted)]">{{ offer.summary }}</p>

                    <ul v-if="offer.deliverables?.length" class="mb-4 space-y-2 text-sm">
                        <li v-for="(item, i) in offer.deliverables" :key="i" class="flex items-start gap-2">
                            <Check class="mt-0.5 h-4 w-4 flex-shrink-0 text-[var(--pf-accent)]" />
                            <span>{{ item }}</span>
                        </li>
                    </ul>

                    <p v-if="offer.process" class="mb-6 text-sm italic text-[var(--pf-muted)]">{{ offer.process }}</p>

                    <div class="mt-auto flex flex-wrap gap-2">
                        <a
                            v-if="contactUrl"
                            v-show="contactUrl(offer)"
                            :href="contactUrl(offer) ?? undefined"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="flex items-center gap-2 rounded border border-[var(--pf-accent)] px-4 py-2 text-sm text-[var(--pf-accent)] transition hover:bg-[var(--pf-accent-soft)]"
                        >
                            <Mail class="h-4 w-4" /> {{ $t('En discuter') }}
                        </a>
                        <button
                            v-else
                            type="button"
                            class="flex items-center gap-2 rounded border border-[var(--pf-accent)] px-4 py-2 text-sm text-[var(--pf-accent)] transition hover:bg-[var(--pf-accent-soft)]"
                            @click="contactAbout(offer)"
                        >
                            <Mail class="h-4 w-4" /> {{ $t('En discuter') }}
                        </button>
                        <a
                            v-if="hasMeetings"
                            href="#meets"
                            class="flex items-center gap-2 rounded px-4 py-2 text-sm text-[var(--pf-text)] transition hover:text-[var(--pf-accent)]"
                        >
                            <CalendarPlus class="h-4 w-4" /> {{ $t('Réserver un appel') }}
                        </a>
                    </div>
                </article>
            </div>

            <p v-if="tjm" class="mt-10 text-center text-[var(--pf-muted)]">
                {{ $t('Prestations facturées au temps passé, sur la base d\'un TJM de') }}
                <a href="#tjm" class="font-semibold text-[var(--pf-accent)] hover:underline">{{ $t(':tjm CAD / jour', { tjm: tjm }) }}</a>.
            </p>
        </div>
    </section>
</template>
