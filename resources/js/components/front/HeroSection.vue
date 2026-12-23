<script setup lang="ts">
import gsap from 'gsap';
import { Download } from 'lucide-vue-next';
import { computed, nextTick, onMounted } from 'vue';

const props = defineProps<{
    readyToLoad: boolean;
    home: {
        id: number;
        hero_subtitle: string;
        hero_title: string;
        hero_description: string;
        hero_image: string;
    };
}>();

const parsedDescription = computed(() => {
    return (
        props.home?.hero_description
            ?.replace(/<h1>/g, '<h1 class="text-5xl">')
            .replace(/<h2>/g, '<h2 class="text-4xl">')
            .replace(/<h3>/g, '<h3 class="text-3xl">') ?? ''
    );
});

const appUrl = import.meta.env.VITE_APP_URL || window.location.origin;
const appName = import.meta.env.VITE_APP_NAME || '';
const showImage = import.meta.env.VITE_SHOW_HERO_IMAGE || 0;

// GSAP animation setup for button hover
function setupGsapAnimations() {
    const button = document.querySelector('.gsap-hover');
    if (button) {
        button.addEventListener('mouseenter', () => {
            gsap.to(button, {
                scale: 1.05,
                boxShadow: '0 6px 18px rgba(100, 255, 218, 0.4)',
                duration: 0.3,
                ease: 'power2.out',
            });
        });
        button.addEventListener('mouseleave', () => {
            gsap.to(button, {
                scale: 1,
                boxShadow: '0 0 0 rgba(0,0,0,0)',
                duration: 0.3,
                ease: 'power2.out',
            });
        });
    }
}

onMounted(() => {
    if (props.readyToLoad) {
        nextTick(() => {
            setupGsapAnimations();
        });
    }
});
</script>

<template>
    <section v-if="props.readyToLoad" id="hero" class="flex min-h-screen flex-col justify-between bg-[var(--pf-bg)] px-6 py-20 text-[var(--pf-text)]" data-aos="fade-up">
        <!-- Zone texte + image -->
        <div class="flex flex-col items-center justify-between gap-12 md:flex-row">
            <!-- Colonne gauche : texte -->
            <div class="max-w-xl md:w-1/2">
                <p class="text-[var(--pf-accent)]">{{ props.home?.hero_subtitle }}</p>
                <h1 class="mt-2 text-5xl font-bold text-[var(--pf-heading)]">{{ props.home?.hero_title }}</h1>
                <span class="text-1xl mt-4 text-[var(--pf-muted)]" v-html="parsedDescription"></span>
                <a
                    :href="route('cv.download')"
                    target="_blank"
                    class="inline-flex items-center rounded border border-[var(--pf-accent)] bg-[var(--pf-surface)] px-4 py-2 text-[var(--pf-heading)] transition-all duration-200 hover:bg-[var(--pf-accent-soft)]"
                >
                    <Download class="mr-2 h-5 w-5" />
                    {{ $t('Télécharger mon CV') }}
                </a>
            </div>
            <!-- Colonne droite : image -->
            <div class="mt-10 flex items-center justify-center md:mt-0 md:w-1/2" v-if="props.home?.hero_image && showImage">
                <img
                    :src="`${appUrl}/uploads-ovh/${props.home.hero_image.split('/').pop()}`"
                    :alt="`${appName}`"
                    class="h-64 w-64 rounded-xl object-cover"
                />
            </div>
        </div>

        <!-- Bouton en bas -->
        <div class="mt-12 w-full">
            <a
                href="#contact"
                class="gsap-hover block w-full rounded bg-[var(--pf-accent)] px-6 py-3 text-center text-[var(--pf-on-accent)] transition hover:brightness-110 md:w-auto"
            >
                {{ $t('Me contacter') }}
            </a>
        </div>
    </section>
</template>
