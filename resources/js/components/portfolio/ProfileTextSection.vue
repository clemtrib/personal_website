<script setup lang="ts">
/** Bloc de texte d'un profil freelance (présentation, formation, compétences, expériences). */
defineProps<{
    id: string;
    title: string;
    /** Texte brut (sauts de ligne conservés) */
    text?: string | null;
    /** Contenu riche saisi dans l'éditeur (HTML) */
    html?: string | null;
}>();
</script>

<template>
    <section :id="id" class="bg-[var(--pf-bg)] px-6 py-16 text-[var(--pf-text)]">
        <div class="mx-auto max-w-6xl">
            <h2 class="mb-6 inline-block border-b-2 border-[var(--pf-accent)] text-3xl font-bold">{{ title }}</h2>
            <p v-if="text" class="whitespace-pre-line text-[var(--pf-muted)]">{{ text }}</p>
            <div v-else-if="html" class="pf-prose prose max-w-none" v-html="html" />
        </div>
    </section>
</template>
