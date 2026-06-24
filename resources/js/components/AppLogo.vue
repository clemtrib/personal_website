<script setup lang="ts">
interface Props {
    class?: string;
}
defineProps<Props>();

const saasName = import.meta.env.VITE_SAAS_NAME || 'clemtrib';
</script>

<template>
    <div class="flex items-center gap-2">
        <svg width="32" height="32" viewBox="0 0 56 56" fill="none" xmlns="http://www.w3.org/2000/svg">
            <rect x="4" y="4" width="48" height="48" rx="12" fill="#4ade80"/>
            <path d="M30 12L17 30H26L22 44L37 25H28Z" fill="white"/>
        </svg>
        <span class="font-bold text-sm tracking-tight">{{ saasName }}</span>
    </div>
</template>
