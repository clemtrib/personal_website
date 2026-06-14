<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
</script>

<template>
    <Head title="Conditions d'utilisation" />

    <div class="min-h-screen bg-background text-foreground">
        <div class="mx-auto max-w-3xl px-6 py-12">
            <h1 class="mb-2 text-3xl font-bold">Conditions générales d'utilisation</h1>
            <p class="mb-8 text-sm text-muted-foreground">Dernière mise à jour : juin 2026</p>

            <section class="mb-8">
                <h2 class="mb-3 text-xl font-semibold">1. Présentation du service</h2>
                <p>Le service proposé sur ce site (ci-après « le Service ») est édité par Clément Tribouillard, travailleur autonome. Il s'agit d'une plateforme SaaS de gestion de facturation et de projets à destination des travailleurs autonomes.</p>
            </section>

            <section class="mb-8">
                <h2 class="mb-3 text-xl font-semibold">2. Accès au service</h2>
                <p>L'accès au Service est conditionné à la création d'un compte et à la souscription d'un abonnement payant, après une période d'essai gratuite de 14 jours. Les plans disponibles sont :</p>
                <ul class="mt-2 list-disc pl-6 space-y-1">
                    <li><strong>Starter mensuel</strong> : 9 $ CAD / mois</li>
                    <li><strong>Starter annuel</strong> : 90 $ CAD / an</li>
                </ul>
            </section>

            <section class="mb-8">
                <h2 class="mb-3 text-xl font-semibold">3. Inscription et compte</h2>
                <p>L'utilisateur s'engage à fournir des informations exactes lors de l'inscription et à maintenir la confidentialité de ses identifiants. Chaque compte est strictement personnel et ne peut être partagé.</p>
            </section>

            <section class="mb-8">
                <h2 class="mb-3 text-xl font-semibold">4. Paiements et abonnement</h2>
                <p>Les paiements sont traités par Stripe. En souscrivant, vous autorisez le prélèvement automatique du montant de votre plan à la date d'échéance. Les abonnements sont renouvelés automatiquement jusqu'à résiliation. Aucun remboursement n'est accordé pour une période entamée.</p>
            </section>

            <section class="mb-8">
                <h2 class="mb-3 text-xl font-semibold">5. Résiliation</h2>
                <p>L'utilisateur peut résilier son abonnement à tout moment depuis le portail de facturation Stripe accessible via son compte. L'accès reste actif jusqu'à la fin de la période payée en cours.</p>
            </section>

            <section class="mb-8">
                <h2 class="mb-3 text-xl font-semibold">6. Données</h2>
                <p>Les données saisies par l'utilisateur (clients, factures, projets) lui appartiennent. En cas de résiliation ou de suppression du compte, ces données sont supprimées dans un délai de 30 jours.</p>
            </section>

            <section class="mb-8">
                <h2 class="mb-3 text-xl font-semibold">7. Responsabilité</h2>
                <p>Le Service est fourni « en l'état ». L'éditeur ne saurait être tenu responsable d'une interruption de service, d'une perte de données ou d'un dommage indirect résultant de l'utilisation du Service.</p>
            </section>

            <section class="mb-8">
                <h2 class="mb-3 text-xl font-semibold">8. Modification des CGU</h2>
                <p>Les présentes CGU peuvent être modifiées à tout moment. Les utilisateurs seront informés par email en cas de modification substantielle.</p>
            </section>

            <section class="mb-8">
                <h2 class="mb-3 text-xl font-semibold">9. Contact</h2>
                <p>Pour toute question : <a href="mailto:clement.tribouillard@gmail.com" class="underline">clement.tribouillard@gmail.com</a></p>
            </section>

            <div class="mt-8 flex gap-4 text-sm text-muted-foreground">
                <a :href="route('legal.privacy')" class="underline hover:text-foreground">Politique de confidentialité</a>
                <a :href="route('home')" class="underline hover:text-foreground">Retour à l'accueil</a>
            </div>
        </div>
    </div>
</template>
