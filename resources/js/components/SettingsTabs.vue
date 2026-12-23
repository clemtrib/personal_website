<script setup lang="ts">
import { onBeforeUnmount, onMounted, type Component } from 'vue';

/**
 * Onglets d'une page de réglages : un seul formulaire réparti en panneaux.
 * - l'onglet actif est gardé dans l'URL (#cle) ;
 * - un point rouge signale un onglet contenant un champ en erreur (via `fields`).
 * Afficher les panneaux avec v-show (et non v-if) pour conserver l'état des éditeurs et cartes.
 */
export interface SettingsTab {
    key: string;
    label: string;
    icon?: Component;
    /** Champs du formulaire présents dans ce panneau */
    fields?: string[];
}

const props = defineProps<{ tabs: SettingsTab[]; errors?: Record<string, unknown> }>();
const active = defineModel<string>({ required: true });

function hasErrors(tab: SettingsTab): boolean {
    return !!props.errors && (tab.fields ?? []).some((field) => field in props.errors!);
}

function open(key: string) {
    active.value = key;
    history.replaceState(history.state, '', `#${key}`);
}

function syncFromHash() {
    const fromHash = window.location.hash.slice(1);
    if (props.tabs.some((tab) => tab.key === fromHash)) active.value = fromHash;
}

onMounted(() => {
    syncFromHash();
    window.addEventListener('hashchange', syncFromHash);
});
onBeforeUnmount(() => window.removeEventListener('hashchange', syncFromHash));

/** Premier onglet contenant une erreur parmi `errors` (pour l'ouvrir après un échec de validation) */
function firstWithErrors(errors: Record<string, unknown>): string | null {
    return props.tabs.find((tab) => (tab.fields ?? []).some((field) => field in errors))?.key ?? null;
}

defineExpose({ open, firstWithErrors });
</script>

<template>
    <div role="tablist" class="flex flex-wrap gap-1 rounded-lg bg-muted p-1">
        <button
            v-for="tab in tabs"
            :key="tab.key"
            type="button"
            role="tab"
            :aria-selected="active === tab.key"
            class="relative flex flex-1 items-center justify-center gap-2 whitespace-nowrap rounded-md px-3 py-1.5 text-sm font-medium transition"
            :class="active === tab.key ? 'bg-background text-foreground shadow-sm' : 'text-muted-foreground hover:text-foreground'"
            @click="open(tab.key)"
        >
            <component :is="tab.icon" v-if="tab.icon" class="h-4 w-4" />
            {{ tab.label }}
            <span v-if="hasErrors(tab)" class="absolute right-1.5 top-1.5 h-2 w-2 rounded-full bg-red-500" :title="$t('Champs à corriger')" />
        </button>
    </div>
</template>
