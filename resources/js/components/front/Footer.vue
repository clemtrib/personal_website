<script setup lang="ts">
import { Facebook, Linkedin, Github } from 'lucide-vue-next';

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
    <footer v-if="props.readyToLoad && props.readyToLoad == true" class="p-6 text-center bg-[var(--pf-footer)] text-[var(--pf-footer-text)]">
        <p>{{ $t('codé à') }} <span class="text-[var(--pf-accent)]">{{ $t('Montréal') }}</span></p>
        <p>{{ $t('avec') }} <span class="text-[var(--pf-accent)]">Laravel 12</span> {{ $t('et') }} <span class="text-[var(--pf-accent)]">Vue.js 3</span></p>
        <p>- <span class="text-[var(--pf-accent)]">2025</span> -</p>
        <div class="flex justify-center gap-4 mt-2">
            <a v-if="props.config?.social_networks?.github" :href="props.config.social_networks.github" class="hover:text-[var(--pf-accent)]" target="_blank">
                <Github />
            </a>
            <a v-if="props.config?.social_networks?.linkedin" :href="props.config.social_networks.linkedin" class="hover:text-[var(--pf-accent)]" target="_blank">
                <Linkedin />
            </a>
            <a v-if="props.config?.social_networks?.facebook" :href="props.config.social_networks.facebook" class="hover:text-[var(--pf-accent)]" target="_blank">
                <Facebook />
            </a>
        </div>
        <p><a href="/page/confidentialite" class="text-sm font-bold text-[var(--pf-accent)] hover:underline">{{ $t('Politique de confidentialité') }}</a></p>
    </footer>
</template>
