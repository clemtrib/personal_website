<script setup lang="ts">
defineProps < {
    readyToLoad: boolean,
    home: {
        content_image: number;
    },
    hobbies: Array < {
        id: number;
        title: string;
        description: string;
        order: number;
    } > ;
} > ();
const appUrl = import.meta.env.VITE_APP_URL || window.location.origin;
const appName = import.meta.env.VITE_APP_NAME || '';
</script>

<template>
    <section v-if="readyToLoad && readyToLoad == true" id="hobbies" class="pf-half flex flex-col justify-between px-6 py-20 bg-[var(--pf-bg)] text-[var(--pf-text)] flex flex-col md:flex-row items-center gap-10" data-aos="zoom-in-up">
        <div class="md:w-1/2  max-w-xl">
            <h2 class="text-3xl font-bold mb-6 border-b-2 border-[var(--pf-accent)] inline-block">{{ $t('Loisirs') }}</h2>
            <ul class="space-y-4 text-[var(--pf-muted)]">
                <li v-for="hobby in hobbies" :key="hobby.id"><strong>{{ hobby.title }}</strong> {{ hobby.description }}</li>
            </ul>
        </div>
        <div class="md:w-1/2 flex justify-center items-center mt-10 md:mt-0" v-if="home?.content_image">
            <img :src="`${appUrl}/uploads-ovh/${home.content_image.split('/').pop()}`" :alt="`${appName}`" class="rounded-xl w-64 h-64 object-cover">
        </div>
    </section>
</template>
