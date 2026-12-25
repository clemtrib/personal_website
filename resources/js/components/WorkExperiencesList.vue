<script setup lang="ts">
import ActionIcon from '@/components/layout/ActionIcon.vue';
import EmptyState from '@/components/layout/EmptyState.vue';
import ItemCard from '@/components/layout/ItemCard.vue';
import { formatDate } from '@/composables/useFormat';
import { Briefcase, Pencil, Trash2 } from 'lucide-vue-next';

defineProps<{
    workExperiences: Array<{ id: number; location: string; company: string; job: string; description: string; begin_at: string; end_at: string }>;
}>();
const emit = defineEmits(['open-delete-modal']);
</script>

<template>
    <EmptyState v-if="!workExperiences.length" :icon="Briefcase" :text="$t('Aucune expérience pour l\'instant.')" />
    <div v-else class="flex flex-col gap-3">
        <ItemCard v-for="experience in workExperiences" :key="experience.id">
            <p class="text-xs text-muted-foreground">
                {{ $t('Du :date', { date: formatDate(experience.begin_at) }) }}
                {{ experience.end_at ? $t('au :date', { date: formatDate(experience.end_at) }) : $t("à aujourd'hui") }}
            </p>
            <p class="font-semibold">
                {{ experience.job }}
                <span v-if="experience.company" class="font-normal text-muted-foreground">· {{ experience.company }}</span>
                <span v-if="experience.location" class="text-sm font-normal text-muted-foreground">· {{ experience.location }}</span>
            </p>
            <div class="prose prose-sm mt-1 max-w-none text-muted-foreground dark:prose-invert" v-html="experience.description"></div>
            <template #actions>
                <ActionIcon :icon="Pencil" :title="$t('Modifier')" :href="route('experiences.edit', experience.id)" />
                <ActionIcon :icon="Trash2" :title="$t('Supprimer')" danger @click="emit('open-delete-modal', experience.id)" />
            </template>
        </ItemCard>
    </div>
</template>
