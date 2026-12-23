<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';

defineProps<{
    messages: {
        id: number;
        name: string;
        email: string;
        subject: string;
        message: string;
        read_at: string | null;
        created_at: string;
    }[];
}>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Support', href: '/admin/support' }];

function markRead(id: number) {
    router.patch(`/admin/support/${id}/read`);
}
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head :title="$t('Messages support')" />
        <div class="p-6 space-y-4">
            <h1 class="text-2xl font-bold">{{ $t('Messages de support') }}</h1>

            <div v-if="messages.length === 0" class="text-muted-foreground text-sm">{{ $t('Aucun message pour l\'instant.') }}</div>

            <div class="space-y-3">
                <div
                    v-for="msg in messages"
                    :key="msg.id"
                    :class="['rounded-lg border p-4', msg.read_at ? 'opacity-60' : 'border-primary/30 bg-primary/5']"
                >
                    <div class="flex items-start justify-between gap-4">
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="font-semibold">{{ msg.name }}</span>
                                <a :href="`mailto:${msg.email}`" class="text-sm text-muted-foreground hover:underline">{{ msg.email }}</a>
                                <span v-if="!msg.read_at" class="rounded-full bg-primary px-2 py-0.5 text-xs text-primary-foreground">{{ $t('Nouveau') }}</span>
                            </div>
                            <p class="mt-1 font-medium text-sm">{{ msg.subject }}</p>
                            <p class="mt-2 text-sm text-muted-foreground whitespace-pre-wrap">{{ msg.message }}</p>
                        </div>
                        <div class="shrink-0 text-right space-y-2">
                            <p class="text-xs text-muted-foreground">{{ new Date(msg.created_at).toLocaleDateString($htmlLang()) }}</p>
                            <button v-if="!msg.read_at" @click="markRead(msg.id)" class="rounded-md border px-3 py-1 text-xs hover:bg-muted">
                                {{ $t('Marquer lu') }}
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
