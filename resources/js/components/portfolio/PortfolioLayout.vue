<script setup lang="ts">
import { findPortfolioTemplate } from '@/lib/portfolioTemplates';
import { computed } from 'vue';

/**
 * Conteneur des pages publiques (portfolio /me, profils freelances).
 * - Applique la palette du template (variables CSS --pf-*).
 * - Les blocs (<section> enfants directs) reçoivent un ton alterné selon leur rang parmi les blocs affichés :
 *   un bloc masqué (v-if) ne laisse qu'un commentaire dans le DOM et n'est pas compté.
 * - La mise en page dépend du template : .pf-classic, .pf-column, .pf-mosaic.
 */
const props = defineProps<{ template?: string | null }>();

const current = computed(() => findPortfolioTemplate(props.template));
</script>

<template>
    <div class="pf-page min-h-screen font-sans" :style="current.palette">
        <slot name="nav" />
        <div class="pf-root" :class="`pf-${current.id}`">
            <slot />
        </div>
    </div>
</template>

<style>
.pf-page {
    background: var(--pf-page);
    color: var(--pf-text);
}

/* Tons alternés, calculés sur les blocs réellement affichés */
.pf-root > section:nth-of-type(odd) {
    --pf-bg: var(--pf-tone-0);
    --pf-surface: var(--pf-tone-1);
}
.pf-root > section:nth-of-type(even) {
    --pf-bg: var(--pf-tone-1);
    --pf-surface: var(--pf-tone-0);
}

/* Contenu riche (descriptions saisies dans le backoffice) */
.pf-prose {
    --tw-prose-body: var(--pf-muted);
    --tw-prose-headings: var(--pf-heading);
    --tw-prose-bold: var(--pf-heading);
    --tw-prose-links: var(--pf-accent);
    --tw-prose-bullets: var(--pf-accent);
    --tw-prose-counters: var(--pf-muted);
    --tw-prose-quotes: var(--pf-text);
    --tw-prose-hr: var(--pf-border);
}

/* ---------- Colonne : une colonne centrée, compacte, façon CV ---------- */
.pf-column {
    padding: 6.5rem 1rem 2.5rem;
}
.pf-column > section,
.pf-column > footer {
    max-width: 56rem;
    margin-inline: auto;
}
.pf-column > section {
    padding: 2.75rem 2.5rem;
    border-inline: 1px solid var(--pf-border);
    box-shadow: 0 1px 0 var(--pf-border);
}
.pf-column > section:first-of-type {
    border-top: 1px solid var(--pf-border);
    border-radius: 1rem 1rem 0 0;
}
.pf-column > section:last-of-type {
    border-bottom: 1px solid var(--pf-border);
    border-radius: 0 0 1rem 1rem;
}
.pf-column > section:only-of-type {
    border-radius: 1rem;
}
.pf-column > section.min-h-screen {
    min-height: auto;
}
.pf-column > section h1 {
    font-size: 2.25rem;
    line-height: 2.5rem;
}
.pf-column > section h2 {
    font-size: 1rem;
    line-height: 1.5rem;
    text-transform: uppercase;
    letter-spacing: 0.12em;
    margin-bottom: 1.5rem;
}
.pf-column > footer {
    margin-top: 1.5rem;
    border-radius: 1rem;
}
@media (max-width: 640px) {
    .pf-column > section {
        padding: 2rem 1.25rem;
    }
}

/* ---------- Mosaïque : cartes arrondies en grille ---------- */
.pf-mosaic {
    display: grid;
    grid-template-columns: minmax(0, 1fr);
    gap: 1.25rem;
    max-width: 80rem;
    margin-inline: auto;
    padding: 6.5rem 1.25rem 1.25rem;
}
.pf-mosaic > section,
.pf-mosaic > footer {
    grid-column: 1 / -1;
    border-radius: 1.5rem;
    border: 1px solid var(--pf-border);
}
.pf-mosaic > section {
    padding: 2.5rem;
}
.pf-mosaic > section.min-h-screen {
    min-height: auto;
}
.pf-mosaic > section h2 {
    font-size: 1.5rem;
    line-height: 2rem;
}
@media (min-width: 768px) {
    .pf-mosaic {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
    /* Blocs courts : une demi-largeur */
    .pf-mosaic > section.pf-half {
        grid-column: span 1;
    }
    /* Bloc court sans voisin court (l'autre est masqué) : pleine largeur, pour ne pas laisser de trou */
    .pf-mosaic > section.pf-half:not(section.pf-half + section.pf-half):not(:has(+ section.pf-half)) {
        grid-column: 1 / -1;
    }
}
@media (max-width: 640px) {
    .pf-mosaic > section {
        padding: 1.75rem 1.25rem;
    }
}
</style>
