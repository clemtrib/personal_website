<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { MapPin } from 'lucide-vue-next';

interface Freelancer {
    id: number;
    name: string;
    slug: string;
    headline: string | null;
    bio: string | null;
    freelancer_location: string | null;
}

defineProps<{ freelancers: Freelancer[] }>();
</script>

<template>
    <Head title="Répertoire de freelancers" />

    <div class="min-h-screen bg-background">
        <div class="mx-auto max-w-5xl px-4 py-12">
            <div class="mb-10">
                <h1 class="text-3xl font-bold tracking-tight">Répertoire de travailleurs autonomes</h1>
                <p class="mt-2 text-muted-foreground">Découvrez des freelancers disponibles pour vos projets.</p>
            </div>

            <div v-if="freelancers.length === 0" class="py-20 text-center text-muted-foreground">
                Aucun freelancer inscrit au répertoire pour l'instant.
            </div>

            <div v-else class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <Link
                    v-for="f in freelancers"
                    :key="f.id"
                    :href="`/freelancers/${f.slug}`"
                    class="flex flex-col gap-2 rounded-xl border bg-card p-5 shadow-sm transition hover:shadow-md"
                >
                    <div class="flex items-center gap-3">
                        <div class="flex h-10 w-10 items-center justify-center rounded-full bg-primary/10 text-sm font-semibold text-primary">
                            {{ f.name.charAt(0).toUpperCase() }}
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
