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

            <div v-if="skills.length > 0" class="mb-8">
                <h2 class="mb-3 font-semibold">Compétences</h2>
                <div class="flex flex-wrap gap-2">
                    <span
                        v-for="s in skills"
                        :key="s.label"
                        class="rounded-full border bg-muted px-3 py-1 text-xs font-medium"
                    >
                        {{ s.label }}
                    </span>
                </div>
            </div>

            <div v-if="experiences.length > 0" class="mb-8">
                <h2 class="mb-3 font-semibold">Expériences</h2>
                <div class="space-y-3">
                    <div v-for="(e, i) in experiences" :key="i" class="rounded-xl border bg-card p-4">
                        <p class="font-medium">{{ e.job }}</p>
                        <p class="text-sm text-muted-foreground">
                            <span v-if="e.company">{{ e.company }} · </span>{{ e.location }}
                        </p>
                        <p class="mt-1 text-xs text-muted-foreground">
                            {{ formatYear(e.begin_at) }} – {{ formatYear(e.end_at) }}
                        </p>
                    </div>
                </div>
            </div>

            <div v-if="education.length > 0" class="mb-8">
                <h2 class="mb-3 font-semibold">Formation</h2>
                <div class="space-y-3">
                    <div v-for="(edu, i) in education" :key="i" class="rounded-xl border bg-card p-4">
                        <p class="font-medium">{{ edu.graduation || edu.school }}</p>
                        <p v-if="edu.graduation" class="text-sm text-muted-foreground">{{ edu.school }}</p>
                        <p class="mt-1 text-xs text-muted-foreground">{{ formatYear(edu.date) }}</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
