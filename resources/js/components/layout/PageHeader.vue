<script setup lang="ts">
/** En-tête d'écran : titre, description et actions à droite (même rendu partout). */
defineProps<{ title: string; description?: string }>();
</script>

<template>
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold">{{ title }}</h1>
            <p v-if="description" class="text-sm text-muted-foreground">{{ description }}</p>
        </div>
        <div v-if="$slots.default" class="flex flex-wrap items-center gap-2">
            <slot />
        </div>
    </div>
</template>
