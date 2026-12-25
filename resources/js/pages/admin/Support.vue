<script setup lang="ts">
import EmptyState from '@/components/layout/EmptyState.vue';
import PageHeader from '@/components/layout/PageHeader.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, router } from '@inertiajs/vue3';
import { LifeBuoy } from 'lucide-vue-next';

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
        <div class="flex flex-col gap-4 p-4">
            <PageHeader :title="$t('Messages de support')" :description="$t('Demandes envoyées par les utilisateurs depuis l’application.')" />

            <EmptyState v-if="messages.length === 0" :icon="LifeBuoy" :text="$t('Aucun message pour l\'instant.')" />

            <div v-else class="flex flex-col gap-3">
                <div
                    v-for="msg in messages"
                    :key="msg.id"
                    :class="[
                        'rounded-xl border p-4',
                        msg.read_at ? 'border-sidebar-border/70 opacity-60 dark:border-sidebar-border' : 'border-primary/30 bg-primary/5',
                    ]"
                >
                    <div class="flex items-start justify-between gap-4">
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-semibold">{{ msg.name }}</span>
                                <a :href="`mailto:${msg.email}`" class="text-sm text-muted-foreground hover:underline">{{ msg.email }}</a>
                                <span v-if="!msg.read_at" class="rounded-full bg-primary px-2 py-0.5 text-xs text-primary-foreground">{{
                                    $t('Nouveau')
                                }}</span>
                            </div>
                            <p class="mt-1 text-sm font-medium">{{ msg.subject }}</p>
                            <p class="mt-2 whitespace-pre-wrap text-sm text-muted-foreground">{{ msg.message }}</p>
                        </div>
                        <div class="shrink-0 space-y-2 text-right">
                            <p class="text-xs text-muted-foreground">{{ new Date(msg.created_at).toLocaleDateString($htmlLang()) }}</p>
                            <button
                                v-if="!msg.read_at"
                                @click="markRead(msg.id)"
                                class="rounded-md border border-input bg-background px-3 py-1.5 text-xs transition hover:bg-accent"
                            >
                                {{ $t('Marquer lu') }}
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
