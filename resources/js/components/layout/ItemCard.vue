<script setup lang="ts">
/** Élément de liste au contenu riche : cadre fin, contenu à gauche, actions à droite. */
</script>

<template>
    <div class="flex items-start gap-3 rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border">
        <div class="min-w-0 flex-1">
            <slot />
        </div>
        <div v-if="$slots.actions" class="flex shrink-0 gap-1">
            <slot name="actions" />
        </div>
    </div>
</template>
