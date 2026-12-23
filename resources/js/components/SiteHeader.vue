<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { type SharedData } from '@/types';
import { computed } from 'vue';

const saasName = import.meta.env.VITE_SAAS_NAME || 'clemtrib';

const page = usePage<SharedData>();
const isAuthenticated = computed(() => !!page.props.auth?.user);
</script>

<template>
    <header class="border-b">
        <div class="mx-auto flex max-w-5xl items-center justify-between px-6 py-4">
            <Link href="/" class="flex items-center gap-2">
                <svg width="32" height="32" viewBox="0 0 56 56" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <rect x="4" y="4" width="48" height="48" rx="12" fill="#4ade80"/>
                    <path d="M30 12L17 30H26L22 44L37 25H28Z" fill="white"/>
                </svg>
                <span class="text-lg font-bold tracking-tight">{{ saasName }}</span>
            </Link>
            <div v-if="isAuthenticated" class="flex items-center gap-4">
                <Link href="/dashboard" class="text-sm text-muted-foreground transition-colors hover:text-foreground">{{ $t('Mon tableau de bord') }}</Link>
                <Link
                    method="post"
                    :href="route('logout')"
                    as="button"
                    class="rounded-md bg-[#4ade80] px-4 py-2 text-sm font-semibold text-[#0a192f] transition-transform hover:-translate-y-0.5 hover:bg-[#22c55e]"
                >
                    {{ $t('Déconnexion') }}
                </Link>
            </div>
            <div v-else class="flex items-center gap-4">
                <Link href="/login" class="text-sm text-muted-foreground transition-colors hover:text-foreground">{{ $t('Connexion') }}</Link>
                <Link
                    href="/register"
                    class="rounded-md bg-[#4ade80] px-4 py-2 text-sm font-semibold text-[#0a192f] transition-transform hover:-translate-y-0.5 hover:bg-[#22c55e]"
                >
                    {{ $t('Essai gratuit') }}
                </Link>
            </div>
        </div>
    </header>
</template>
