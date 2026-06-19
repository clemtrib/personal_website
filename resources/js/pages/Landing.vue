<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowRight, BarChart2, Users, FileText } from 'lucide-vue-next';
</script>

<template>
    <Head title="faktio — Gérez votre activité freelance" />

    <div class="min-h-screen bg-background text-foreground">

        <!-- Header -->
        <header class="border-b">
            <div class="mx-auto flex max-w-5xl items-center justify-between px-6 py-4">
                <Link href="/" class="flex items-center gap-2">
                    <svg width="32" height="32" viewBox="0 0 56 56" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <rect x="4" y="4" width="48" height="48" rx="12" fill="#4ade80"/>
                        <path d="M30 12L17 30H26L22 44L37 25H28Z" fill="white"/>
                    </svg>
                    <span class="text-lg font-bold tracking-tight">faktio</span>
                </Link>
                <div class="flex items-center gap-4">
                    <Link href="/login" class="text-sm text-muted-foreground hover:text-foreground">Connexion</Link>
                    <Link
                        href="/register"
                        class="rounded-md bg-[#4ade80] px-4 py-2 text-sm font-semibold text-[#0a192f] hover:bg-[#22c55e]"
                    >
                        Essai gratuit
                    </Link>
                </div>
            </div>
        </header>

        <!-- Hero -->
        <section class="py-24 text-center">
            <div class="mx-auto max-w-3xl px-6">
                <div class="mb-6 inline-flex items-center gap-2 rounded-full border border-[#4ade80]/30 bg-[#4ade80]/10 px-4 py-1.5 text-sm font-medium text-[#4ade80]">
                    Fait au Québec — par Clément Tribouillard
                </div>
                <h1 class="text-5xl font-bold tracking-tight leading-tight">
                    <span class="text-[#4ade80]">faktio</span><br>
                    pour les travailleurs autonomes du Québec
                </h1>
                <p class="mt-6 text-xl text-muted-foreground">
                    Facturation, clients, projets — et un répertoire pour vous faire trouver.
                </p>
                <div class="mt-10 flex flex-wrap items-center justify-center gap-4">
                    <Link
                        href="/register"
                        class="inline-flex items-center gap-2 rounded-md bg-[#4ade80] px-6 py-3 font-semibold text-[#0a192f] hover:bg-[#22c55e]"
                    >
                        Commencer — 14 jours gratuits <ArrowRight class="h-4 w-4" />
                    </Link>
                    <Link href="/me" class="text-sm text-muted-foreground hover:text-foreground underline underline-offset-4">
                        Voir le portfolio de Clément →
                    </Link>
                </div>
            </div>
        </section>

        <!-- 3 Cards -->
        <section class="mx-auto max-w-5xl px-6 pb-20">
            <div class="grid gap-6 md:grid-cols-3">

                <!-- CRM SaaS -->
                <div class="flex flex-col rounded-xl border-2 border-[#4ade80]/40 bg-card p-6 shadow-sm">
                    <div class="mb-4 flex h-10 w-10 items-center justify-center rounded-lg bg-[#4ade80]/15">
                        <BarChart2 class="h-5 w-5 text-[#4ade80]" />
                    </div>
                    <h2 class="text-lg font-semibold">faktio CRM</h2>
                    <p class="mt-2 flex-1 text-sm text-muted-foreground">
                        Facturation professionnelle, gestion de clients, suivi de projets et tâches — tout ce qu'il faut pour gérer votre activité.
                    </p>
                    <ul class="mt-4 space-y-1 text-sm text-muted-foreground">
                        <li class="flex items-center gap-2"><span class="text-[#4ade80]">✓</span> Clients &amp; factures PDF</li>
                        <li class="flex items-center gap-2"><span class="text-[#4ade80]">✓</span> Envoi par courriel</li>
                        <li class="flex items-center gap-2"><span class="text-[#4ade80]">✓</span> Projets &amp; tâches</li>
                        <li class="flex items-center gap-2"><span class="text-[#4ade80]">✓</span> 14 jours d'essai gratuit</li>
                    </ul>
                    <Link
                        href="/register"
                        class="mt-6 flex items-center justify-center gap-2 rounded-md bg-[#4ade80] px-4 py-2 text-sm font-semibold text-[#0a192f] hover:bg-[#22c55e]"
                    >
                        Essayer gratuitement <ArrowRight class="h-4 w-4" />
                    </Link>
                </div>

                <!-- Répertoire freelances -->
                <div class="flex flex-col rounded-xl border bg-card p-6 shadow-sm">
                    <div class="mb-4 flex h-10 w-10 items-center justify-center rounded-lg bg-blue-500/10">
                        <Users class="h-5 w-5 text-blue-500" />
                    </div>
                    <h2 class="text-lg font-semibold">Répertoire freelance</h2>
                    <p class="mt-2 flex-1 text-sm text-muted-foreground">
                        Trouvez un travailleur autonome qualifié — développeurs, designers, consultants et plus.
                    </p>
                    <ul class="mt-4 space-y-1 text-sm text-muted-foreground">
                        <li class="flex items-center gap-2"><span class="text-blue-400">✓</span> Profils vérifiés</li>
                        <li class="flex items-center gap-2"><span class="text-blue-400">✓</span> Compétences &amp; expériences</li>
                        <li class="flex items-center gap-2"><span class="text-blue-400">✓</span> Taux journalier affiché</li>
                        <li class="flex items-center gap-2"><span class="text-blue-400">✓</span> Contact direct</li>
                    </ul>
                    <Link
                        href="/freelancers"
                        class="mt-6 flex items-center justify-center gap-2 rounded-md border px-4 py-2 text-sm font-medium hover:bg-muted"
                    >
                        Voir le répertoire <ArrowRight class="h-4 w-4" />
                    </Link>
                </div>

                <!-- CV / Portfolio -->
                <div class="flex flex-col rounded-xl border bg-card p-6 shadow-sm">
                    <div class="mb-4 flex h-10 w-10 items-center justify-center rounded-lg bg-muted">
                        <FileText class="h-5 w-5 text-muted-foreground" />
                    </div>
                    <h2 class="text-lg font-semibold">Clément Tribouillard</h2>
                    <p class="mt-2 flex-1 text-sm text-muted-foreground">
                        Développeur web full-stack basé à Montréal. Créateur de faktio.
                    </p>
                    <ul class="mt-4 space-y-1 text-sm text-muted-foreground">
                        <li class="flex items-center gap-2"><span>✓</span> Expériences &amp; formations</li>
                        <li class="flex items-center gap-2"><span>✓</span> Compétences techniques</li>
                        <li class="flex items-center gap-2"><span>✓</span> Téléchargement du CV</li>
                        <li class="flex items-center gap-2"><span>✓</span> Prise de rendez-vous</li>
                    </ul>
                    <Link
                        href="/me"
                        class="mt-6 flex items-center justify-center gap-2 rounded-md border px-4 py-2 text-sm font-medium hover:bg-muted"
                    >
                        Voir le portfolio <ArrowRight class="h-4 w-4" />
                    </Link>
                </div>

            </div>
        </section>

        <!-- Pricing -->
        <section class="border-t py-20">
            <div class="mx-auto max-w-4xl px-6 text-center">
                <h2 class="text-3xl font-bold">Tarifs simples</h2>
                <p class="mt-3 text-muted-foreground">14 jours d'essai gratuit — aucune carte requise.</p>
                <div class="mt-10 grid gap-6 sm:grid-cols-2 max-w-2xl mx-auto">
                    <!-- Mensuel -->
                    <div class="flex flex-col rounded-xl border bg-card p-6 text-left">
                        <p class="text-sm font-medium text-muted-foreground">Mensuel</p>
                        <p class="mt-2 text-4xl font-bold">9 $<span class="text-lg font-normal text-muted-foreground"> CAD/mois</span></p>
                        <ul class="mt-6 space-y-2 text-sm text-muted-foreground flex-1">
                            <li class="flex gap-2"><span class="text-[#4ade80]">✓</span> Clients &amp; factures illimités</li>
                            <li class="flex gap-2"><span class="text-[#4ade80]">✓</span> Projets &amp; tâches</li>
                            <li class="flex gap-2"><span class="text-[#4ade80]">✓</span> Paiement en ligne Stripe</li>
                            <li class="flex gap-2"><span class="text-[#4ade80]">✓</span> Profil dans le répertoire</li>
                        </ul>
                        <Link
                            href="/register"
                            class="mt-6 flex items-center justify-center rounded-md border px-4 py-2 text-sm font-medium hover:bg-muted"
                        >
                            Commencer l'essai gratuit
                        </Link>
                    </div>
                    <!-- Annuel -->
                    <div class="flex flex-col rounded-xl border-2 border-[#4ade80]/60 bg-card p-6 text-left relative">
                        <span class="absolute -top-3 left-1/2 -translate-x-1/2 rounded-full bg-[#4ade80] px-3 py-0.5 text-xs font-bold text-[#0a192f]">Économisez 17 %</span>
                        <p class="text-sm font-medium text-muted-foreground">Annuel</p>
                        <p class="mt-2 text-4xl font-bold">90 $<span class="text-lg font-normal text-muted-foreground"> CAD/an</span></p>
                        <ul class="mt-6 space-y-2 text-sm text-muted-foreground flex-1">
                            <li class="flex gap-2"><span class="text-[#4ade80]">✓</span> Tout le plan mensuel</li>
                            <li class="flex gap-2"><span class="text-[#4ade80]">✓</span> 2 mois offerts</li>
                            <li class="flex gap-2"><span class="text-[#4ade80]">✓</span> Facturation annuelle unique</li>
                        </ul>
                        <Link
                            href="/register"
                            class="mt-6 flex items-center justify-center rounded-md bg-[#4ade80] px-4 py-2 text-sm font-semibold text-[#0a192f] hover:bg-[#22c55e]"
                        >
                            Commencer l'essai gratuit
                        </Link>
                    </div>
                </div>
            </div>
        </section>

        <!-- Footer -->
        <footer class="border-t py-8 text-center text-sm text-muted-foreground">
            <div class="flex items-center justify-center gap-6">
                <Link href="/conditions-utilisation" class="hover:text-foreground">CGU</Link>
                <Link href="/politique-confidentialite" class="hover:text-foreground">Confidentialité</Link>
                <Link href="/support" class="hover:text-foreground">Support</Link>
                <Link href="/login" class="hover:text-foreground">Connexion</Link>
            </div>
            <p class="mt-4">© {{ new Date().getFullYear() }} faktio — par Clément Tribouillard</p>
        </footer>

    </div>
</template>
