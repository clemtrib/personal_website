<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import SiteHeader from '@/components/SiteHeader.vue';

defineProps<{
    page: { title: string; content: string; updated_at: string } | null;
}>();
</script>

<template>
    <Head :title="page?.title ?? 'Conditions d\'utilisation'" />

    <div class="min-h-screen bg-background text-foreground">
        <SiteHeader />
        <div class="mx-auto max-w-3xl px-6 py-12">
            <h1 class="mb-2 text-3xl font-bold">{{ page?.title ?? 'Conditions générales d\'utilisation' }}</h1>
            <p class="mb-8 text-sm text-muted-foreground">
                Dernière mise à jour : {{ page ? new Date(page.updated_at).toLocaleDateString('fr-CA') : '' }}
            </p>

            <div v-if="page" class="prose prose-sm max-w-none dark:prose-invert" v-html="page.content" />
            <p v-else class="text-muted-foreground">Contenu en cours de rédaction.</p>

            <div class="mt-8 flex gap-4 text-sm text-muted-foreground">
                <Link :href="route('legal.privacy')" class="underline hover:text-foreground">Politique de confidentialité</Link>
                <Link :href="route('home')" class="underline hover:text-foreground">Retour à l'accueil</Link>
            </div>
        </div>
    </div>
</template>
