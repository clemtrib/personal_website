<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { type SharedData } from '@/types';
import { Megaphone } from 'lucide-vue-next';
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';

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

// Publie en variable CSS globale la hauteur de bannière encore visible à l'écran, afin que les éléments
// "fixed" (sidebar du CRM, nav publique) se placent juste sous l'alerte sans la recouvrir.
// La bannière défile avec la page : la hauteur visible diminue avec le scroll, jusqu'à 0
// (sinon un espace vide resterait entre le menu et le haut de la fenêtre).
const bannerRef = ref<HTMLElement | null>(null);
let frame = 0;

function updateBannerHeight() {
    frame = 0;
    const height = visibleAlerts.value.length ? (bannerRef.value?.offsetHeight ?? 0) : 0;
    const visible = Math.max(0, height - window.scrollY);
    document.documentElement.style.setProperty('--alert-banner-height', `${visible}px`);
}

function scheduleUpdate() {
    if (!frame) frame = requestAnimationFrame(updateBannerHeight);
}

watch(visibleAlerts, () => nextTick(updateBannerHeight), { immediate: true });

onMounted(() => {
    window.addEventListener('scroll', scheduleUpdate, { passive: true });
    window.addEventListener('resize', scheduleUpdate, { passive: true });
});

onBeforeUnmount(() => {
    window.removeEventListener('scroll', scheduleUpdate);
    window.removeEventListener('resize', scheduleUpdate);
    if (frame) cancelAnimationFrame(frame);
});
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
