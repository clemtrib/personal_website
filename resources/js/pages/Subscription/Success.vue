<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { CheckCircle, Loader2 } from 'lucide-vue-next';
import { onMounted, onUnmounted } from 'vue';

const props = defineProps<{ isSubscribed: boolean }>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Abonnement', href: route('subscription.pricing') },
    { title: 'Confirmation' },
];

let interval: ReturnType<typeof setInterval> | null = null;
let attempts = 0;
const MAX_ATTEMPTS = 10;

onMounted(() => {
    if (!props.isSubscribed) {
        interval = setInterval(() => {
            attempts++;
            router.reload({ only: ['isSubscribed'] });
            if (props.isSubscribed || attempts >= MAX_ATTEMPTS) {
                clearInterval(interval!);
                interval = null;
            }
        }, 3000);
    }
});

onUnmounted(() => {
    if (interval) clearInterval(interval);
});
</script>

<template>
    <Head title="Abonnement activé" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-col items-center justify-center gap-6 p-12 text-center">
            <template v-if="isSubscribed">
                <CheckCircle class="h-16 w-16 text-green-400" />
                <h1 class="text-3xl font-bold">Abonnement activé !</h1>
                <p class="text-muted-foreground max-w-md">
                    Votre abonnement est maintenant actif. Vous avez accès à tous les outils de gestion de votre activité freelance.
                </p>
                <div class="flex gap-3">
                    <a :href="route('dashboard')" class="rounded-lg bg-primary px-6 py-2 font-medium text-primary-foreground hover:bg-primary/90 transition-colors">
                        Accéder au tableau de bord
                    </a>
                    <a :href="route('subscription.portal')" class="rounded-lg border border-sidebar-border/70 px-6 py-2 font-medium hover:bg-accent transition-colors">
                        Gérer mon abonnement
                    </a>
                </div>
            </template>
            <template v-else>
                <Loader2 class="h-16 w-16 text-muted-foreground animate-spin" />
                <h1 class="text-2xl font-bold">Activation en cours…</h1>
                <p class="text-muted-foreground max-w-md">
                    Votre paiement a été reçu. L'activation de votre abonnement peut prendre quelques secondes.
                </p>
            </template>
        </div>
    </AppLayout>
</template>
