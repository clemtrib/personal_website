<script setup lang="ts">
import ActionIcon from '@/components/layout/ActionIcon.vue';
import EmptyState from '@/components/layout/EmptyState.vue';
import ItemCard from '@/components/layout/ItemCard.vue';
import { formatDate } from '@/composables/useFormat';
import { GraduationCap, Pencil, Trash2 } from 'lucide-vue-next';

defineProps<{
    educations: Array<{ id: number; date: string; school: string; graduation: string }>;
}>();
const emit = defineEmits(['open-delete-modal']);
</script>

<template>
    <EmptyState v-if="!educations.length" :icon="GraduationCap" :text="$t('Aucun diplôme pour l\'instant.')" />
    <div v-else class="flex flex-col gap-3">
        <ItemCard v-for="education in educations" :key="education.id">
            <p class="text-xs text-muted-foreground">{{ education.date ? formatDate(education.date) : '—' }}</p>
            <p class="font-semibold">{{ education.school }}</p>
            <div class="prose prose-sm mt-1 max-w-none text-muted-foreground dark:prose-invert" v-html="education.graduation"></div>
            <template #actions>
                <ActionIcon :icon="Pencil" :title="$t('Modifier')" :href="route('education.edit', education.id)" />
                <ActionIcon :icon="Trash2" :title="$t('Supprimer')" danger @click="emit('open-delete-modal', education.id)" />
            </template>
        </ItemCard>
    </div>
</template>
