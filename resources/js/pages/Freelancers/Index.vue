<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { MapPin } from 'lucide-vue-next';
import { computed, defineAsyncComponent } from 'vue';

import type { MapFreelancer } from '@/components/map/FreelancerMap.vue';

// Carte chargée à la demande (Leaflet n'est téléchargé que s'il y a des freelances localisés)
const FreelancerMap = defineAsyncComponent(() => import('@/components/map/FreelancerMap.vue'));

interface Freelancer {
    id: number;
    name: string;
    slug: string;
    headline: string | null;
    bio: string | null;
    freelancer_location: string | null;
    profile_photo_url: string | null;
    latitude: number | null;
    longitude: number | null;
}

const props = defineProps<{ freelancers: Freelancer[] }>();

const located = computed(() => props.freelancers.filter((f): f is Freelancer & MapFreelancer => f.latitude !== null && f.longitude !== null));

const saasName = import.meta.env.VITE_SAAS_NAME || 'clemtrib';
</script>

<template>
    <Head :title="$t('Répertoire de freelancers')" />

    <div class="min-h-screen bg-background">
        <!-- Header -->
        <header class="border-b">
            <div class="mx-auto flex max-w-5xl items-center justify-between px-4 py-4">
                <Link href="/" class="flex items-center gap-2">
                    <svg width="32" height="32" viewBox="0 0 56 56" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <rect x="4" y="4" width="48" height="48" rx="12" fill="#4ade80" />
                        <path d="M30 12L17 30H26L22 44L37 25H28Z" fill="white" />
                    </svg>
                    <span class="text-sm font-bold tracking-tight">{{ saasName }}</span>
                </Link>
                <Link href="/" class="text-sm text-muted-foreground hover:text-foreground">{{ $t('← Accueil') }}</Link>
            </div>
        </header>

        <div class="mx-auto max-w-5xl px-4 py-12">
            <div class="mb-10">
                <h1 class="text-3xl font-bold tracking-tight">{{ $t('Répertoire de travailleurs autonomes') }}</h1>
                <p class="mt-2 text-muted-foreground">{{ $t('Découvrez des freelancers disponibles pour vos projets.') }}</p>
            </div>

            <div v-if="freelancers.length === 0" class="py-20 text-center text-muted-foreground">
                {{ $t("Aucun freelancer inscrit au répertoire pour l'instant.") }}
            </div>

            <FreelancerMap v-if="located.length" :freelancers="located" class="mb-8" />

            <div v-if="freelancers.length" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <Link
                    v-for="f in freelancers"
                    :key="f.id"
                    :href="`/freelancers/${f.slug}`"
                    class="flex flex-col gap-2 rounded-xl border bg-card p-5 shadow-sm transition hover:shadow-md"
                >
                    <div class="flex items-center gap-3">
                        <div class="flex h-10 w-10 flex-shrink-0 items-center justify-center overflow-hidden rounded-full bg-primary/10">
                            <img v-if="f.profile_photo_url" :src="f.profile_photo_url" :alt="f.name" class="h-full w-full object-cover" />
                            <span v-else class="text-sm font-semibold text-primary">{{ f.name.charAt(0).toUpperCase() }}</span>
                        </div>
                        <div>
                            <p class="font-semibold leading-tight">{{ f.name }}</p>
                            <p v-if="f.headline" class="text-xs text-muted-foreground">{{ f.headline }}</p>
                        </div>
                    </div>

                    <p v-if="f.bio" class="line-clamp-3 text-sm text-muted-foreground">{{ f.bio }}</p>

                    <div v-if="f.freelancer_location" class="mt-auto flex items-center gap-1 text-xs text-muted-foreground">
                        <MapPin class="h-3 w-3" />
                        {{ f.freelancer_location }}
                    </div>
                </Link>
            </div>
        </div>
    </div>
</template>
