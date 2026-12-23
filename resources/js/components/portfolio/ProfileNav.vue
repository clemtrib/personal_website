<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowLeft, Flag } from 'lucide-vue-next';

/** Barre de navigation des profils freelances, aux couleurs du template choisi. */
defineProps<{ name: string }>();
defineEmits<{ report: [] }>();

const saasName = import.meta.env.VITE_SAAS_NAME || 'clemtrib';
</script>

<template>
    <nav
        class="fixed left-0 top-[var(--alert-banner-height,0px)] z-50 box-border w-full border-b border-[var(--pf-accent)] bg-[var(--pf-nav)] text-[var(--pf-text)] shadow"
    >
        <div class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-4 sm:px-6">
            <div class="flex min-w-0 items-center gap-4">
                <Link href="/" class="flex shrink-0 items-center gap-2">
                    <svg width="28" height="28" viewBox="0 0 56 56" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <rect x="4" y="4" width="48" height="48" rx="12" fill="#4ade80" />
                        <path d="M30 12L17 30H26L22 44L37 25H28Z" fill="white" />
                    </svg>
                    <span class="hidden text-sm font-bold tracking-tight sm:inline">{{ saasName }}</span>
                </Link>
                <span class="truncate text-sm font-bold text-[var(--pf-accent)]">{{ name }}</span>
            </div>
            <div class="flex shrink-0 items-center gap-4 text-xs">
                <Link href="/freelancers" class="inline-flex items-center gap-1 hover:text-[var(--pf-accent)]">
                    <ArrowLeft class="h-4 w-4" />
                    <span class="hidden sm:inline">{{ $t('Retour au répertoire') }}</span>
                </Link>
                <button type="button" class="inline-flex items-center gap-1 text-[var(--pf-muted)] hover:text-red-400" @click="$emit('report')">
                    <Flag class="h-3.5 w-3.5" />
                    <span class="hidden sm:inline">{{ $t('Signaler ce profil') }}</span>
                </button>
            </div>
        </div>
    </nav>
</template>
