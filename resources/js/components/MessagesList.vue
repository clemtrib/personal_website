<script setup lang="ts">
import ActionIcon from '@/components/layout/ActionIcon.vue';
import EmptyState from '@/components/layout/EmptyState.vue';
import ItemCard from '@/components/layout/ItemCard.vue';
import { formatDateTime } from '@/composables/useFormat';
import { Mail, Trash2 } from 'lucide-vue-next';
import { ref } from 'vue';
import DeleteModale from './DeleteModale.vue';
import Pager from './Pager.vue';

defineProps<{
    messages: {
        data: Array<{ id: number; fullname: string; email: string; message: string; created_at: string }>;
        links: Array<any>;
    };
}>();

const deleteId = ref<number | null>(null);
</script>

<template>
    <EmptyState v-if="!messages.data.length" :icon="Mail" :text="$t('Aucun message pour l\'instant.')" />
    <div v-else class="flex flex-col gap-3">
        <ItemCard v-for="message in messages.data" :key="message.id">
            <p class="text-xs text-muted-foreground">{{ formatDateTime(message.created_at) }}</p>
            <p class="font-semibold">
                {{ message.fullname }}
                <a :href="`mailto:${message.email}`" class="text-sm font-normal text-muted-foreground hover:underline">{{ message.email }}</a>
            </p>
            <p class="mt-1 whitespace-pre-line text-sm">{{ message.message }}</p>
            <template #actions>
                <ActionIcon :icon="Mail" :title="$t('Répondre')" :href="`mailto:${message.email}`" external />
                <ActionIcon :icon="Trash2" :title="$t('Supprimer')" danger @click="deleteId = message.id" />
            </template>
        </ItemCard>
        <Pager :links="messages.links" />
    </div>

    <DeleteModale :show="deleteId !== null" :object-id="deleteId" action-form="messages.destroy" @close="deleteId = null" />
</template>
