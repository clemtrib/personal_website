<script setup lang="ts">
const props = defineProps < {
    readyToLoad: boolean,
    config: {
        social_networks: Array < {
            facebook: string,
            linkedin: string,
            github: string,
        } > ,
        tjm: number,
    };
} > ();
</script>

<template>
    <section v-if="props.readyToLoad && props.readyToLoad == true && props.config?.tjm" id="tjm" class="pf-half px-6 py-20 bg-[var(--pf-bg)] text-[var(--pf-text)] text-center" data-aos="flip-up">
        <h2 class="text-3xl font-bold mb-4 border-b-2 border-[var(--pf-accent)] inline-block">TJM</h2>
        <p class="text-2xl mt-4 text-[var(--pf-heading)]">{{ $t('Disponible pour missions freelance à partir de') }} <span class="text-[var(--pf-accent)] font-semibold">{{ $t(':tjm CAD / jour', { tjm: props.config.tjm }) }}</span></p>
        <p class="mt-2 text-[var(--pf-muted)]">{{ $t('Tarif ajustable selon la complexité et la durée du projet.') }}</p>
    </section>
</template>
