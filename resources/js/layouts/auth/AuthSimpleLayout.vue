<script setup lang="ts">
import CookieConsent from '@/components/CookieConsent.vue';
import { Link } from '@inertiajs/vue3';

defineProps<{
    title?: string;
    description?: string;
}>();

const saasName = import.meta.env.VITE_SAAS_NAME || 'clemtrib';
</script>

<template>
    <div class="flex min-h-svh flex-col items-center justify-center gap-6 bg-background p-6 md:p-10">
        <div class="w-full max-w-sm">
            <div class="flex flex-col gap-8">
                <div class="flex flex-col items-center gap-4">
                    <Link :href="route('home')" class="flex items-center gap-2">
                        <svg width="40" height="40" viewBox="0 0 56 56" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <rect x="4" y="4" width="48" height="48" rx="12" fill="#4ade80"/>
                            <path d="M30 12L17 30H26L22 44L37 25H28Z" fill="white"/>
                        </svg>
                        <span class="text-xl font-bold tracking-tight">{{ saasName }}</span>
                    </Link>
                    <div class="space-y-2 text-center">
                        <h1 class="text-xl font-medium">{{ title }}</h1>
                        <p class="text-center text-sm text-muted-foreground">{{ description }}</p>
                    </div>
                </div>
                <slot />
            </div>
        </div>
    </div>
    <CookieConsent />
</template>
