<script setup lang="ts">
import { ref } from 'vue';
import { Link } from '@inertiajs/vue3';
import { Mail, CalendarPlus } from 'lucide-vue-next';

const props = defineProps < {
    meetings: string[];
    home: {
        id: number;
        hero_subtitle: string;
        hero_title: string;
        hero_description: string;
    },
    readyToLoad: boolean,
    config: {
        social_networks: Array < {
            facebook: string,
            linkedin: string,
            github: string,
        } > ,
        tjm: number,
        services_title?: string,
    };
    hasServices?: boolean,
    // Sections affichées : une section vide n'apparaît ni sur la page ni dans le menu
    hasSchools?: boolean,
    hasSkills?: boolean,
    hasExperiences?: boolean,
    hasHobbies?: boolean,
} > ();

const isOpen = ref(false);
const toggleMenu = () => {
    isOpen.value = !isOpen.value;
};
</script>

<template>
    <nav v-if="props.readyToLoad" class="fixed top-[var(--alert-banner-height,0px)] left-0 w-full box-border bg-[#0a192f] text-[#ccd6f6] shadow z-50 overflow-x-hidden">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 py-4 flex justify-between items-center">
            <a href="/" class="text-sm font-bold text-green-400">{{ props.home?.hero_title }}</a>

            <!-- Menu desktop -->
            <ul class="hidden sm:flex gap-6 text-xs uppercase tracking-wider">
                <li v-if="props.hasServices"><a href="#services" class="hover:text-green-400">{{ props.config?.services_title || $t('Services') }}</a></li>
                <li v-if="props.hasSchools"><a href="#schools" class="hover:text-green-400">{{ $t('Formation') }}</a></li>
                <li v-if="props.hasSkills"><a href="#skills" class="hover:text-green-400">{{ $t('Compétences') }}</a></li>
                <li v-if="props.hasExperiences"><a href="#experiences" class="hover:text-green-400">{{ $t('Expériences') }}</a></li>
                <li v-if="props.hasHobbies"><a href="#hobbies" class="hover:text-green-400">{{ $t('Loisirs') }}</a></li>
                <li v-if="props.config?.tjm"><a href="#tjm" class="hover:text-green-400">TJM</a></li>
                <li><a href="#contact" class="hover:text-green-400"><Mail :size="16" /></a></li>
                <li v-if="props.meetings?.length"><a href="#meets" class="hover:text-green-400"><CalendarPlus :size="16" /></a></li>
            </ul>

            <!-- Icône burger -->
            <button class="sm:hidden text-green-400 focus:outline-none" @click="toggleMenu">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none"
                 viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
              <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
            </svg>
          </button>
        </div>

        <!-- Menu mobile -->
        <transition name="fade">
            <ul v-show="isOpen" class="sm:hidden bg-[#0a192f] px-6 pb-4 space-y-3 text-sm uppercase tracking-wider">
                <li v-if="props.hasServices"><a href="#services" class="block py-1 hover:text-green-400" @click="toggleMenu">{{ props.config?.services_title || $t('Services') }}</a></li>
                <li v-if="props.hasSchools"><a href="#schools" class="block py-1 hover:text-green-400" @click="toggleMenu">{{ $t('Formation') }}</a></li>
                <li v-if="props.hasSkills"><a href="#skills" class="block py-1 hover:text-green-400" @click="toggleMenu">{{ $t('Compétences') }}</a></li>
                <li v-if="props.hasExperiences"><a href="#experiences" class="block py-1 hover:text-green-400" @click="toggleMenu">{{ $t('Expériences') }}</a></li>
                <li v-if="props.hasHobbies"><a href="#hobbies" class="block py-1 hover:text-green-400" @click="toggleMenu">{{ $t('Loisirs') }}</a></li>
                <li v-if="props.config?.tjm"><a href="#tjm" class="block py-1 hover:text-green-400" @click="toggleMenu">TJM</a></li>
                <li><a href="#contact" class="block py-1 hover:text-green-400" @click="toggleMenu">{{ $t('Contact') }}</a></li>
                <li v-if="props.meetings?.length"><a href="#meets" class="block py-1 hover:text-green-400" @click="toggleMenu">{{ $t('Prendre rendez-vous') }}</a></li>
            </ul>
        </transition>
    </nav>
</template>

<style scoped>
.fade-enter-active,
.fade-leave-active {
    transition: opacity 0.3s ease;
}

.fade-enter-from,
.fade-leave-to {
    opacity: 0;
}

.fade-enter-to,
.fade-leave-from {
    opacity: 1;
}

nav {
    border-bottom: 0.1em solid rgb(74, 222, 128);
}

</style>
