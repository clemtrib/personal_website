<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { MapPin, ArrowLeft } from 'lucide-vue-next';

interface Freelancer {
    id: number;
    name: string;
    slug: string;
    headline: string | null;
    bio: string | null;
    freelancer_location: string | null;
}

interface Skill {
    label: string;
}

interface Education {
    school: string;
    graduation: string | null;
    date: string;
}

interface Experience {
    company: string | null;
    job: string;
    location: string;
    begin_at: string;
    end_at: string | null;
}

defineProps<{
    freelancer: Freelancer;
    skills: Skill[];
    education: Education[];
    experiences: Experience[];
}>();

function formatYear(date: string | null): string {
    if (!date) return 'présent';
    return new Date(date).getFullYear().toString();
}
</script>

<template>
    <Head :title="freelancer.name" />

    <div class="min-h-screen bg-background">
        <!-- Header -->
        <header class="border-b">
            <div class="mx-auto flex max-w-3xl items-center justify-between px-4 py-4">
                <Link href="/" class="flex items-center gap-2">
                    <svg width="32" height="32" viewBox="0 0 56 56" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <rect x="4" y="4" width="48" height="48" rx="12" fill="#4ade80"/>
                        <path d="M30 12L17 30H26L22 44L37 25H28Z" fill="white"/>
                    </svg>
                    <span class="font-bold text-sm tracking-tight">faktio</span>
                </Link>
                <Link href="/" class="text-sm text-muted-foreground hover:text-foreground">← Accueil</Link>
            </div>
        </header>

        <div class="mx-auto max-w-3xl px-4 py-12">
            <Link href="/freelancers" class="mb-8 inline-flex items-center gap-1 text-sm text-muted-foreground hover:text-foreground">
                <ArrowLeft class="h-4 w-4" />
                Retour au répertoire
            </Link>

            <div class="mb-8 flex items-start gap-4">
                <div class="flex h-16 w-16 flex-shrink-0 items-center justify-center rounded-full bg-primary/10 text-2xl font-bold text-primary">
                    {{ freelancer.name.charAt(0).toUpperCase() }}
                </div>
                <div>
                    <h1 class="text-2xl font-bold">{{ freelancer.name }}</h1>
                    <p v-if="freelancer.headline" class="text-muted-foreground">{{ freelancer.headline }}</p>
                    <div v-if="freelancer.freelancer_location" class="mt-1 flex items-center gap-1 text-sm text-muted-foreground">
                        <MapPin class="h-4 w-4" />
                        {{ freelancer.freelancer_location }}
                    </div>
                </div>
            </div>

            <div v-if="freelancer.bio" class="mb-8 rounded-xl border bg-card p-5">
                <h2 class="mb-2 font-semibold">À propos</h2>
                <p class="whitespace-pre-line text-sm text-muted-foreground">{{ freelancer.bio }}</p>
            </div>

        </div>
    </div>
</template>
