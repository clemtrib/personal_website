<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Cookie } from 'lucide-vue-next';
import { onMounted, ref } from 'vue';

/**
 * Avis d'information (Loi 25) : le site n'utilise que des cookies nécessaires et aucun traceur
 * publicitaire ni de mesure d'audience ; il n'y a donc pas de consentement à recueillir.
 * À remplacer par un vrai choix (désactivé par défaut) si un outil de suivi est ajouté un jour.
 */
const STORAGE_KEY = 'cookie_notice_seen';
const visible = ref(false);

onMounted(() => {
    try {
        visible.value = !localStorage.getItem(STORAGE_KEY);
        localStorage.removeItem('cookie_consent'); // ancien bandeau accepter / refuser
    } catch {
        visible.value = true;
    }
});

function dismiss() {
    try {
        localStorage.setItem(STORAGE_KEY, '1');
    } catch {
        // stockage indisponible (navigation privée stricte) : l'avis reviendra à la prochaine visite
    }
    visible.value = false;
}
</script>

<template>
    <Transition
        enter-active-class="transition duration-300 ease-out"
        enter-from-class="translate-y-4 opacity-0"
        leave-active-class="transition duration-200 ease-in"
        leave-to-class="translate-y-4 opacity-0"
    >
        <div
            v-if="visible"
            role="region"
            :aria-label="$t('Information sur les cookies')"
            class="fixed bottom-4 left-4 right-4 z-50 mx-auto max-w-3xl rounded-xl border bg-background/95 p-4 text-foreground shadow-lg backdrop-blur-sm"
        >
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                <Cookie class="hidden h-5 w-5 shrink-0 text-muted-foreground sm:block" />
                <p class="flex-1 text-sm text-muted-foreground">
                    {{
                        $t(
                            'Ce site n’utilise que des cookies nécessaires à son fonctionnement (session, sécurité, anti-spam). Aucun traceur publicitaire ni de mesure d’audience.',
                        )
                    }}
                    <Link href="/politique-confidentialite" class="underline hover:text-foreground">{{ $t('En savoir plus') }}</Link>
                </p>
                <button
                    type="button"
                    class="shrink-0 rounded-md bg-[#4ade80] px-4 py-1.5 text-sm font-semibold text-[#0a192f] hover:bg-[#22c55e]"
                    @click="dismiss"
                >
                    {{ $t('Compris') }}
                </button>
            </div>
        </div>
    </Transition>
</template>
