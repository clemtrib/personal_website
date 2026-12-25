<script setup lang="ts">
/** Section de formulaire : cadre, titre et description facultative (même rendu dans tous les formulaires). */
defineProps<{ title?: string; description?: string }>();
</script>

<template>
    <section class="space-y-4 rounded-xl border border-sidebar-border/70 p-5 dark:border-sidebar-border">
        <div v-if="title || description">
            <h2 v-if="title" class="text-sm font-semibold">{{ title }}</h2>
            <p v-if="description" class="mt-0.5 text-sm text-muted-foreground">{{ description }}</p>
        </div>
        <slot />
    </section>
</template>
