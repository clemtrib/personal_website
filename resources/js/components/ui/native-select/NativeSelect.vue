<script setup lang="ts">
import { cn } from '@/lib/utils';
import type { HTMLAttributes } from 'vue';

/** Liste déroulante native au style des champs Input. */
const props = defineProps<{ class?: HTMLAttributes['class'] }>();
const model = defineModel<string | number | Array<string | number> | null | undefined>();
</script>

<template>
    <select
        v-model="model"
        :class="
            cn(
                'flex h-10 w-full rounded-md border border-input bg-background px-3 text-sm shadow-sm focus-visible:outline-none ring-offset-background focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50',
                props.class,
            )
        "
    >
        <slot />
    </select>
</template>
