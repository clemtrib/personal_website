<script setup lang="ts">
import type { Component } from 'vue';

/** Liste vide : icône, message et action facultative. */
defineProps<{ icon?: Component; text: string }>();
</script>

<template>
    <div class="flex flex-col items-center gap-3 rounded-xl border border-dashed p-10 text-center text-muted-foreground">
        <component :is="icon" v-if="icon" class="h-10 w-10" />
        <p>{{ text }}</p>
        <slot />
    </div>
</template>
