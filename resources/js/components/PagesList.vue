<script setup lang="ts">
import ActionIcon from '@/components/layout/ActionIcon.vue';
import EmptyState from '@/components/layout/EmptyState.vue';
import { Link } from '@inertiajs/vue3';
import { FileText, Pencil, Trash2 } from 'lucide-vue-next';

defineProps<{
    pages: Array<{ id: number; page_slug: string; page_name: string; hero_title: string }>;
}>();
const emit = defineEmits(['open-delete-modal']);
</script>

<template>
    <EmptyState v-if="!pages.length" :icon="FileText" :text="$t('Aucune page pour l\'instant.')" />
    <div v-else class="overflow-x-auto rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
        <table class="w-full text-sm">
            <thead class="bg-muted/50 text-left text-xs uppercase text-muted-foreground">
                <tr>
                    <th class="px-4 py-3">{{ $t('Nom') }}</th>
                    <th class="px-4 py-3">{{ $t('Titre') }}</th>
                    <th class="px-4 py-3">{{ $t('Adresse') }}</th>
                    <th class="px-4 py-3 text-right">{{ $t('Actions') }}</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="page in pages" :key="page.id" class="border-t">
                    <td class="px-4 py-3">
                        <Link :href="route('pages.edit', page.id)" class="font-medium hover:underline">{{ page.page_name }}</Link>
                    </td>
                    <td class="px-4 py-3 text-muted-foreground">{{ page.hero_title }}</td>
                    <td class="px-4 py-3 font-mono text-xs text-muted-foreground">/{{ page.page_slug }}</td>
                    <td class="px-4 py-3">
                        <div class="flex justify-end gap-1">
                            <ActionIcon :icon="Pencil" :title="$t('Modifier')" :href="route('pages.edit', page.id)" />
                            <ActionIcon :icon="Trash2" :title="$t('Supprimer')" danger @click="emit('open-delete-modal', page.id)" />
                        </div>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</template>
