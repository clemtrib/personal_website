<script setup lang="ts">
import { Head } from '@inertiajs/vue3';

import axios from 'axios';
import { onMounted, ref } from 'vue';

import ContactForm from '@/components/front/ContactForm.vue';
import ExperienceSection from '@/components/front/ExperienceSection.vue';
import Footer from '@/components/front/Footer.vue';
import HeroSection from '@/components/front/HeroSection.vue';
import HobbiesSection from '@/components/front/HobbiesSection.vue';
import Meets from '@/components/front/Meets.vue';
import Navigation from '@/components/front/Navigation.vue';
import SchoolsSection from '@/components/front/SchoolsSection.vue';
import ServicesSection from '@/components/front/ServicesSection.vue';
import SkillsSection from '@/components/front/SkillsSection.vue';
import TJMSection from '@/components/front/TJMSection.vue';
import PortfolioLayout from '@/components/portfolio/PortfolioLayout.vue';

const page = ref([]),
    schools = ref([]),
    skills = ref([]),
    experiences = ref([]),
    hobbies = ref([]),
    services = ref([]),
    config = ref([]),
    home = ref([]),
    meetings = ref([]),
    readyToLoad = ref([]),
    googleauth = ref([]),
    googleauthurl = ref([]),
    usermeet = ref([]);

readyToLoad.value = false;
const siteKey = import.meta.env.VITE_RECAPTCHA_SITE_KEY;

const appUrl = import.meta.env.VITE_APP_URL || window.location.origin;

onMounted(async () => {
    if (siteKey && typeof window.grecaptcha === 'undefined') {
        const script = document.createElement('script');
        script.src = `https://www.google.com/recaptcha/api.js?render=${siteKey}`;
        script.async = true;
        script.defer = true;
        document.head.appendChild(script);
    }
    try {
        var response = await axios.get('/api/spa/list');
        experiences.value = response.data.experiences;
        schools.value = response.data.schools;
        hobbies.value = response.data.hobbies;
        services.value = response.data.services ?? [];
        skills.value = response.data.skills;
        config.value = response.data.config;
        home.value = response.data.content;
        meetings.value = response.data.meetings;
        googleauth.value = response.data.google_auth;
        googleauthurl.value = response.data.google_auth_url;
        usermeet.value = response.data.user_meet;
        readyToLoad.value = true;
    } catch (error) {
        console.error('Erreur lors de la récupération des messages:', error);
    }
});
</script>

<template>
    <Head v-if="readyToLoad" :title="$t('Portfolio')">
        <link rel="preconnect" href="https://rsms.me/" />
        <link rel="stylesheet" href="https://rsms.me/inter/inter.css" />
    </Head>
    <PortfolioLayout :template="config.template">
        <template #nav>
            <Navigation
                :home="home"
                :config="config"
                :readyToLoad="readyToLoad"
                :meetings="meetings"
                :hasServices="services.length > 0"
                :hasSchools="schools.length > 0"
                :hasSkills="skills.length > 0"
                :hasExperiences="experiences.length > 0"
                :hasHobbies="hobbies.length > 0"
            />
        </template>
        <!-- Blocs : seuls les blocs affichés comptent dans l'alternance des couleurs (voir PortfolioLayout) -->
        <HeroSection :home="home" :readyToLoad="readyToLoad" />
        <ServicesSection
            v-if="services.length"
            :readyToLoad="readyToLoad"
            :services="services"
            :title="config.services_title || $t('Services')"
            :intro="config.services_intro"
            :tjm="config.tjm"
            :hasMeetings="meetings?.length > 0"
        />
        <SchoolsSection v-if="schools.length" :schools="schools" :readyToLoad="readyToLoad" />
        <SkillsSection v-if="skills.length" :skills="skills" :readyToLoad="readyToLoad" />
        <ExperienceSection v-if="experiences.length" :experiences="experiences" :readyToLoad="readyToLoad" />
        <HobbiesSection v-if="hobbies.length" :home="home" :hobbies="hobbies" :readyToLoad="readyToLoad" />
        <TJMSection :config="config" :readyToLoad="readyToLoad" />
        <ContactForm :readyToLoad="readyToLoad" />
        <Meets
            v-if="readyToLoad"
            :readyToLoad="readyToLoad"
            :meetings="meetings"
            :googleauth="googleauth"
            :googleauthurl="googleauthurl"
            :usermeet="usermeet"
        />
        <Footer :config="config" :readyToLoad="readyToLoad" />
    </PortfolioLayout>
</template>
