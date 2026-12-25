<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import type { Component } from 'vue';

/** Action en icône (modifier, supprimer…) : lien si href, sinon bouton. */
const props = defineProps<{ icon: Component; title: string; href?: string; danger?: boolean; external?: boolean }>();
const cls = props.danger ? 'rounded p-2 text-red-600 hover:bg-red-50 dark:hover:bg-red-950' : 'rounded p-2 hover:bg-accent';
</script>

<template>
    <a v-if="href && external" :href="href" :class="cls" :title="title" target="_blank" rel="noopener"><component :is="icon" class="h-4 w-4" /></a>
    <Link v-else-if="href" :href="href" :class="cls" :title="title"><component :is="icon" class="h-4 w-4" /></Link>
    <button v-else type="button" :class="cls" :title="title"><component :is="icon" class="h-4 w-4" /></button>
</template>
