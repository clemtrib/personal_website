<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
</script>

<template>
    <Head title="Politique de confidentialité" />

    <div class="min-h-screen bg-background text-foreground">
        <div class="mx-auto max-w-3xl px-6 py-12">
            <h1 class="mb-2 text-3xl font-bold">Politique de confidentialité</h1>
            <p class="mb-8 text-sm text-muted-foreground">Dernière mise à jour : juin 2026</p>

            <section class="mb-8">
                <h2 class="mb-3 text-xl font-semibold">1. Responsable du traitement</h2>
                <p>Clément Tribouillard — <a href="mailto:clement.tribouillard@gmail.com" class="underline">clement.tribouillard@gmail.com</a></p>
            </section>

            <section class="mb-8">
                <h2 class="mb-3 text-xl font-semibold">2. Données collectées</h2>
                <ul class="mt-2 list-disc pl-6 space-y-1">
                    <li><strong>Compte</strong> : nom, adresse email, mot de passe (chiffré).</li>
                    <li><strong>Facturation</strong> : informations de paiement traitées exclusivement par Stripe — nous ne stockons aucun numéro de carte.</li>
                    <li><strong>Données métier</strong> : clients, factures et projets que vous saisissez dans le Service.</li>
                    <li><strong>Logs techniques</strong> : adresse IP, navigateur, pages visitées (à des fins de sécurité uniquement).</li>
                </ul>
            </section>

            <section class="mb-8">
                <h2 class="mb-3 text-xl font-semibold">3. Finalités du traitement</h2>
                <ul class="mt-2 list-disc pl-6 space-y-1">
                    <li>Fourniture et amélioration du Service.</li>
                    <li>Gestion des abonnements et de la facturation.</li>
                    <li>Envoi de notifications transactionnelles (confirmation de paiement, factures).</li>
                    <li>Respect des obligations légales.</li>
                </ul>
            </section>

            <section class="mb-8">
                <h2 class="mb-3 text-xl font-semibold">4. Partage des données</h2>
                <p>Vos données ne sont jamais vendues. Elles peuvent être partagées uniquement avec :</p>
                <ul class="mt-2 list-disc pl-6 space-y-1">
                    <li><strong>Stripe</strong> — traitement des paiements (<a href="https://stripe.com/privacy" target="_blank" class="underline">politique Stripe</a>).</li>
                    <li>Les autorités compétentes si la loi l'exige.</li>
                </ul>
            </section>

            <section class="mb-8">
                <h2 class="mb-3 text-xl font-semibold">5. Conservation des données</h2>
                <p>Les données sont conservées pendant la durée de l'abonnement et 30 jours après sa résiliation, puis supprimées définitivement.</p>
            </section>

            <section class="mb-8">
                <h2 class="mb-3 text-xl font-semibold">6. Vos droits</h2>
                <p>Conformément au RGPD et à la Loi 25 (Québec), vous disposez d'un droit d'accès, de rectification, de suppression et de portabilité de vos données. Pour exercer ces droits : <a href="mailto:clement.tribouillard@gmail.com" class="underline">clement.tribouillard@gmail.com</a></p>
            </section>

            <section class="mb-8">
                <h2 class="mb-3 text-xl font-semibold">7. Cookies</h2>
                <p>Le Service utilise uniquement des cookies techniques nécessaires au fonctionnement (session, CSRF). Aucun cookie publicitaire ou de tracking tiers n'est utilisé.</p>
            </section>

            <div class="mt-8 flex gap-4 text-sm text-muted-foreground">
                <a :href="route('legal.terms')" class="underline hover:text-foreground">Conditions d'utilisation</a>
                <a :href="route('home')" class="underline hover:text-foreground">Retour à l'accueil</a>
            </div>
        </div>
    </div>
</template>
