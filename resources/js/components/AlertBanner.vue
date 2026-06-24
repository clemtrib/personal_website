<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { type SharedData } from '@/types';
import { Megaphone } from 'lucide-vue-next';
import { computed, nextTick, ref, watch } from 'vue';

interface AlertItem {
    id: number;
    content: string;
    scope: 'all' | 'crm';
}

const page = usePage<SharedData>();
const isAuthenticated = computed(() => !!page.props?.auth?.user);

const visibleAlerts = computed<AlertItem[]>(() => {
    const alerts = (page.props?.alerts as AlertItem[] | undefined) ?? [];
    return alerts.filter((alert) => alert.scope === 'all' || (alert.scope === 'crm' && isAuthenticated.value));
});

// Publie la hauteur réelle de la bannière en variable CSS globale, afin que les éléments
// "fixed" (sidebar du CRM, nav publique) puissent se décaler sous l'alerte au lieu de la recouvrir.
const bannerRef = ref<HTMLElement | null>(null);

function updateBannerHeight() {
    const height = visibleAlerts.value.length ? (bannerRef.value?.offsetHeight ?? 0) : 0;
    document.documentElement.style.setProperty('--alert-banner-height', `${height}px`);
}

watch(visibleAlerts, () => nextTick(updateBannerHeight), { immediate: true });
</script>

<template>
    <Teleport to="#alert-banner-target">
        <div v-if="visibleAlerts.length" ref="bannerRef" class="flex flex-col">
            <div
                v-for="alert in visibleAlerts"
                :key="alert.id"
                class="flex items-start gap-3 border-b border-[#4ade80]/20 bg-[#4ade80]/10 px-4 py-2.5 text-sm text-foreground"
            >
                <Megaphone class="mt-0.5 h-4 w-4 shrink-0 text-[#4ade80]" />
                <div class="prose prose-sm max-w-none dark:prose-invert [&_p]:m-0" v-html="alert.content" />
            </div>
        </div>
    </Teleport>
</template>
