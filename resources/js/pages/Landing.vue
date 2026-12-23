<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowRight, BarChart2, Users, FileText } from 'lucide-vue-next';
import { onMounted, onUnmounted, ref } from 'vue';
import gsap from 'gsap';
import SiteHeader from '@/components/SiteHeader.vue';

import { trans as t } from '@/composables/useTrans';
interface LandingContent {
    badge_text: string;
    hero_title_line2: string;
    hero_description: string;
    cta_text: string;
    card1_title: string;
    card1_description: string;
    card2_title: string;
    card2_description: string;
    card3_title: string;
    card3_description: string;
    pricing_title: string;
    pricing_subtitle: string;
}

const props = defineProps<{ content?: LandingContent | null }>();

const saasName = import.meta.env.VITE_SAAS_NAME || 'clemtrib';

const c = props.content ?? {
    badge_text: t('Fait au Québec — par Clément Tribouillard'),
    hero_title_line2: t('pour les travailleurs autonomes du Québec'),
    hero_description: t('Facturation, clients, projets — et un répertoire pour vous faire trouver.'),
    cta_text: t('Commencer — 14 jours gratuits'),
    card1_title: `${saasName} CRM`,
    card1_description: t('Facturation professionnelle, gestion de clients, suivi de projets et tâches — tout ce qu\'il faut pour gérer votre activité.'),
    card2_title: t('Répertoire freelance'),
    card2_description: t('Trouvez un travailleur autonome qualifié — développeurs, designers, consultants et plus.'),
    card3_title: 'Clément Tribouillard',
    card3_description: t('Développeur web full-stack basé à Montréal. Créateur de :app.', { app: saasName }),
    pricing_title: t('Tarifs simples'),
    pricing_subtitle: t('14 jours d\'essai gratuit — aucune carte requise.'),
};

const heroRef = ref<HTMLElement | null>(null);

let ctx: gsap.Context | null = null;

onMounted(() => {
    ctx = gsap.context(() => {
        if (heroRef.value) {
            gsap.from(heroRef.value.querySelectorAll('[data-animate]'), {
                opacity: 0,
                y: 24,
                duration: 0.6,
                stagger: 0.12,
                ease: 'power2.out',
            });
        }
    });
});

onUnmounted(() => {
    ctx?.revert();
    ctx = null;
});
</script>

<template>
    <Head :title="$t(':app — Gérez votre activité freelance', { app: saasName })" />

    <div class="min-h-screen bg-background text-foreground">

        <SiteHeader />

        <!-- Hero -->
        <section ref="heroRef" class="relative overflow-hidden py-24 text-center">
            <div class="pointer-events-none absolute inset-0 -z-10 flex justify-center">
                <div class="h-[420px] w-[420px] animate-pulse rounded-full bg-[#4ade80]/10 blur-3xl"></div>
            </div>
            <div class="mx-auto max-w-3xl px-6">
                <div data-animate class="mb-6 inline-flex items-center gap-2 rounded-full border border-[#4ade80]/30 bg-[#4ade80]/10 px-4 py-1.5 text-sm font-medium text-[#4ade80]">
                    {{ c.badge_text }}
                </div>
                <h1 data-animate class="text-5xl font-bold tracking-tight leading-tight">
                    <span class="text-[#4ade80]">{{ saasName }}</span><br>
                    {{ c.hero_title_line2 }}
                </h1>
                <p data-animate class="mt-6 text-xl text-muted-foreground">
                    {{ c.hero_description }}
                </p>
                <div data-animate class="mt-10 flex flex-wrap items-center justify-center gap-4">
                    <Link
                        href="/register"
                        class="inline-flex items-center gap-2 rounded-md bg-[#4ade80] px-6 py-3 font-semibold text-[#0a192f] transition-transform hover:-translate-y-0.5 hover:bg-[#22c55e]"
                    >
                        {{ c.cta_text }} <ArrowRight class="h-4 w-4" />
                    </Link>
                    <Link href="/me" class="text-sm text-muted-foreground underline underline-offset-4 transition-colors hover:text-foreground">
                        {{ $t('Voir le portfolio de Clément →') }}
                    </Link>
                </div>
            </div>
        </section>

        <!-- 3 Cards -->
        <section class="mx-auto max-w-5xl px-6 pb-20">
            <div class="grid gap-6 md:grid-cols-3">

                <!-- CRM SaaS -->
                <div class="flex flex-col rounded-xl border-2 border-[#4ade80]/40 bg-card p-6 shadow-sm transition-all duration-300 hover:-translate-y-1 hover:shadow-lg hover:shadow-[#4ade80]/10">
                    <div class="mb-4 flex h-10 w-10 items-center justify-center rounded-lg bg-[#4ade80]/15">
                        <BarChart2 class="h-5 w-5 text-[#4ade80]" />
                    </div>
                    <h2 class="text-lg font-semibold">{{ c.card1_title }}</h2>
                    <p class="mt-2 flex-1 text-sm text-muted-foreground">
                        {{ c.card1_description }}
                    </p>
                    <ul class="mt-4 space-y-1 text-sm text-muted-foreground">
                        <li class="flex items-center gap-2"><span class="text-[#4ade80]">✓</span> {{ $t('Clients & factures PDF') }}</li>
                        <li class="flex items-center gap-2"><span class="text-[#4ade80]">✓</span> {{ $t('Envoi par courriel') }}</li>
                        <li class="flex items-center gap-2"><span class="text-[#4ade80]">✓</span> {{ $t('Projets & tâches') }}</li>
                        <li class="flex items-center gap-2"><span class="text-[#4ade80]">✓</span> {{ $t('14 jours d\'essai gratuit') }}</li>
                    </ul>
                    <Link
                        href="/register"
                        class="mt-6 flex items-center justify-center gap-2 rounded-md bg-[#4ade80] px-4 py-2 text-sm font-semibold text-[#0a192f] transition-transform hover:-translate-y-0.5 hover:bg-[#22c55e]"
                    >
                        {{ $t('Essayer gratuitement') }} <ArrowRight class="h-4 w-4" />
                    </Link>
                </div>

                <!-- Répertoire freelances -->
                <div class="flex flex-col rounded-xl border bg-card p-6 shadow-sm transition-all duration-300 hover:-translate-y-1 hover:shadow-lg">
                    <div class="mb-4 flex h-10 w-10 items-center justify-center rounded-lg bg-blue-500/10">
                        <Users class="h-5 w-5 text-blue-500" />
                    </div>
                    <h2 class="text-lg font-semibold">{{ c.card2_title }}</h2>
                    <p class="mt-2 flex-1 text-sm text-muted-foreground">
                        {{ c.card2_description }}
                    </p>
                    <ul class="mt-4 space-y-1 text-sm text-muted-foreground">
                        <li class="flex items-center gap-2"><span class="text-blue-400">✓</span> {{ $t('Profils vérifiés') }}</li>
                        <li class="flex items-center gap-2"><span class="text-blue-400">✓</span> {{ $t('Compétences & expériences') }}</li>
                        <li class="flex items-center gap-2"><span class="text-blue-400">✓</span> {{ $t('Taux journalier affiché') }}</li>
                        <li class="flex items-center gap-2"><span class="text-blue-400">✓</span> {{ $t('Contact direct') }}</li>
                    </ul>
                    <Link
                        href="/freelancers"
                        class="mt-6 flex items-center justify-center gap-2 rounded-md border px-4 py-2 text-sm font-medium transition-colors hover:bg-muted"
                    >
                        {{ $t('Voir le répertoire') }} <ArrowRight class="h-4 w-4" />
                    </Link>
                </div>

                <!-- CV / Portfolio -->
                <div class="flex flex-col rounded-xl border bg-card p-6 shadow-sm transition-all duration-300 hover:-translate-y-1 hover:shadow-lg">
                    <div class="mb-4 flex h-10 w-10 items-center justify-center rounded-lg bg-muted">
                        <FileText class="h-5 w-5 text-muted-foreground" />
                    </div>
                    <h2 class="text-lg font-semibold">{{ c.card3_title }}</h2>
                    <p class="mt-2 flex-1 text-sm text-muted-foreground">
                        {{ c.card3_description }}
                    </p>
                    <ul class="mt-4 space-y-1 text-sm text-muted-foreground">
                        <li class="flex items-center gap-2"><span>✓</span> {{ $t('Expériences & formations') }}</li>
                        <li class="flex items-center gap-2"><span>✓</span> {{ $t('Compétences techniques') }}</li>
                        <li class="flex items-center gap-2"><span>✓</span> {{ $t('Téléchargement du CV') }}</li>
                        <li class="flex items-center gap-2"><span>✓</span> {{ $t('Prise de rendez-vous') }}</li>
                    </ul>
                    <Link
                        href="/me"
                        class="mt-6 flex items-center justify-center gap-2 rounded-md border px-4 py-2 text-sm font-medium transition-colors hover:bg-muted"
                    >
                        {{ $t('Voir le portfolio') }} <ArrowRight class="h-4 w-4" />
                    </Link>
                </div>

            </div>
        </section>

        <!-- Pricing -->
        <section class="border-t py-20">
            <div class="mx-auto max-w-4xl px-6 text-center">
                <h2 class="text-3xl font-bold">{{ c.pricing_title }}</h2>
                <p class="mt-3 text-muted-foreground">{{ c.pricing_subtitle }}</p>
                <div class="mt-10 grid gap-6 sm:grid-cols-2 max-w-2xl mx-auto">
                    <!-- Mensuel -->
                    <div class="flex flex-col rounded-xl border bg-card p-6 text-left transition-all duration-300 hover:-translate-y-1 hover:shadow-lg">
                        <p class="text-sm font-medium text-muted-foreground">{{ $t('Mensuel') }}</p>
                        <p class="mt-2 text-4xl font-bold">9 $<span class="text-lg font-normal text-muted-foreground"> {{ $t('CAD/mois') }}</span></p>
                        <ul class="mt-6 space-y-2 text-sm text-muted-foreground flex-1">
                            <li class="flex gap-2"><span class="text-[#4ade80]">✓</span> {{ $t('Clients & factures illimités') }}</li>
                            <li class="flex gap-2"><span class="text-[#4ade80]">✓</span> {{ $t('Projets & tâches') }}</li>
                            <li class="flex gap-2"><span class="text-[#4ade80]">✓</span> {{ $t('Paiement en ligne Stripe') }}</li>
                            <li class="flex gap-2"><span class="text-[#4ade80]">✓</span> {{ $t('Profil dans le répertoire') }}</li>
                        </ul>
                        <Link
                            href="/register"
                            class="mt-6 flex items-center justify-center rounded-md border px-4 py-2 text-sm font-medium transition-colors hover:bg-muted"
                        >
                            {{ $t('Commencer l\'essai gratuit') }}
                        </Link>
                    </div>
                    <!-- Annuel -->
                    <div class="flex flex-col rounded-xl border-2 border-[#4ade80]/60 bg-card p-6 text-left relative transition-all duration-300 hover:-translate-y-1 hover:shadow-lg hover:shadow-[#4ade80]/10">
                        <span class="absolute -top-3 left-1/2 -translate-x-1/2 rounded-full bg-[#4ade80] px-3 py-0.5 text-xs font-bold text-[#0a192f]">{{ $t('Économisez 17 %') }}</span>
                        <p class="text-sm font-medium text-muted-foreground">{{ $t('Annuel') }}</p>
                        <p class="mt-2 text-4xl font-bold">90 $<span class="text-lg font-normal text-muted-foreground"> {{ $t('CAD/an') }}</span></p>
                        <ul class="mt-6 space-y-2 text-sm text-muted-foreground flex-1">
                            <li class="flex gap-2"><span class="text-[#4ade80]">✓</span> {{ $t('Tout le plan mensuel') }}</li>
                            <li class="flex gap-2"><span class="text-[#4ade80]">✓</span> {{ $t('2 mois offerts') }}</li>
                            <li class="flex gap-2"><span class="text-[#4ade80]">✓</span> {{ $t('Facturation annuelle unique') }}</li>
                        </ul>
                        <Link
                            href="/register"
                            class="mt-6 flex items-center justify-center rounded-md bg-[#4ade80] px-4 py-2 text-sm font-semibold text-[#0a192f] transition-transform hover:-translate-y-0.5 hover:bg-[#22c55e]"
                        >
                            {{ $t('Commencer l\'essai gratuit') }}
                        </Link>
                    </div>
                </div>
            </div>
        </section>

        <!-- Footer -->
        <footer class="border-t py-8 text-center text-sm text-muted-foreground">
            <div class="flex items-center justify-center gap-6">
                <Link href="/conditions-utilisation" class="hover:text-foreground">{{ $t('CGU') }}</Link>
                <Link href="/politique-confidentialite" class="hover:text-foreground">{{ $t('Confidentialité') }}</Link>
                <Link href="/support" class="hover:text-foreground">Support</Link>
                <Link href="/login" class="hover:text-foreground">{{ $t('Connexion') }}</Link>
            </div>
            <p class="mt-4">{{ $t('© :year :app — par Clément Tribouillard', { year: new Date().getFullYear(), app: saasName }) }}</p>
        </footer>

    </div>
</template>
