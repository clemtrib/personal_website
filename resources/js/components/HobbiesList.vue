<script setup lang="ts">
import ActionIcon from '@/components/layout/ActionIcon.vue';
import EmptyState from '@/components/layout/EmptyState.vue';
import axios from 'axios';
import { Gamepad2, GripVertical, Pencil, Trash2 } from 'lucide-vue-next';
import { ref } from 'vue';
import draggable from 'vuedraggable';

const props = defineProps<{
    hobbies: Array<{ id: number; title: string; description: string; order: number }>;
}>();
const emit = defineEmits(['open-delete-modal']);
const items = ref([...props.hobbies]);

// Ordre d'affichage sur la page publique : enregistré après chaque déplacement
const updateOrder = async () => {
    try {
        const payload = items.value.map((item, index) => ({ id: item.id, order: index + 1 }));
        await axios.post(route('hobbies.reorder'), { hobbies: payload });
    } catch (error) {
        console.error("Erreur lors de la mise à jour de l'ordre", error);
    }
};
</script>

<template>
    <EmptyState v-if="!items.length" :icon="Gamepad2" :text="$t('Aucun loisir pour l\'instant.')" />
    <draggable
        v-else
        v-model="items"
        item-key="id"
        handle=".line-handle"
        ghost-class="line-ghost"
        :animation="150"
        class="flex flex-col gap-2"
        @end="updateOrder"
    >
        <template #item="{ element: item }">
            <div class="flex items-center gap-3 rounded-xl border border-sidebar-border/70 px-3 py-2 dark:border-sidebar-border">
                <GripVertical
                    class="line-handle h-4 w-4 shrink-0 cursor-grab text-muted-foreground hover:text-foreground"
                    :aria-label="$t('Déplacer')"
                />
                <p class="min-w-0 flex-1 truncate text-sm">
                    <span class="font-medium">{{ item.title }}</span
                    ><span v-if="item.description" class="text-muted-foreground"> · {{ item.description }}</span>
                </p>
                <div class="flex shrink-0 gap-1">
                    <ActionIcon :icon="Pencil" :title="$t('Modifier')" :href="route('hobbies.edit', item.id)" />
                    <ActionIcon :icon="Trash2" :title="$t('Supprimer')" danger @click="emit('open-delete-modal', item.id)" />
                </div>
            </div>
        </template>
    </draggable>
</template>
