<script setup lang="ts">
import ActionIcon from '@/components/layout/ActionIcon.vue';
import EmptyState from '@/components/layout/EmptyState.vue';
import PageHeader from '@/components/layout/PageHeader.vue';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router } from '@inertiajs/vue3';
import { CirclePlus, Megaphone, Pencil, Trash2 } from 'lucide-vue-next';

import { currentHtmlLang, trans as t } from '@/composables/useTrans';
interface AlertItem {
    id: number;
    content: string;
    starts_at: string | null;
    ends_at: string | null;
    scope: 'all' | 'crm';
    created_at: string;
}

defineProps<{ alerts: AlertItem[] }>();

const breadcrumbs: BreadcrumbItem[] = [{ title: t('Alertes'), href: '/admin/alerts' }];

function strip(html: string): string {
    return html.replace(/<[^>]*>/g, '').trim();
}

function formatDate(date: string | null): string {
    return date ? new Date(date).toLocaleString(currentHtmlLang(), { dateStyle: 'medium', timeStyle: 'short' }) : '—';
}

function destroy(alert: AlertItem) {
    if (confirm(t('Supprimer cette alerte ?'))) {
        router.delete(`/admin/alerts/${alert.id}`);
    }
}
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head :title="$t('Alertes')" />
        <div class="flex flex-col gap-4 p-4">
            <PageHeader :title="$t('Alertes')" :description="$t('Bandeaux d’information affichés aux utilisateurs pendant une période donnée.')">
                <Button as-child>
                    <Link href="/admin/alerts/create"><CirclePlus class="h-4 w-4" /> {{ $t('Créer une alerte') }}</Link>
                </Button>
            </PageHeader>

            <EmptyState v-if="!alerts.length" :icon="Megaphone" :text="$t('Aucune alerte pour le moment.')" />

            <div v-else class="divide-y rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
                <div v-for="alert in alerts" :key="alert.id" class="flex items-start justify-between gap-4 px-4 py-3">
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-medium">{{ strip(alert.content) }}</p>
                        <div class="mt-1 flex flex-wrap items-center gap-2 text-xs text-muted-foreground">
                            <span
                                class="rounded-full px-2 py-0.5 font-medium"
                                :class="alert.scope === 'all' ? 'bg-[#4ade80]/15 text-[#4ade80]' : 'bg-blue-500/15 text-blue-500'"
                            >
                                {{ alert.scope === 'all' ? $t('Tout le site') : $t('CRM seulement') }}
                            </span>
                            <span>{{ $t('Début : :starts_at', { starts_at: formatDate(alert.starts_at) }) }}</span>
                            <span>{{ $t('Fin : :ends_at', { ends_at: formatDate(alert.ends_at) }) }}</span>
                        </div>
                    </div>
                    <div class="flex shrink-0 gap-1">
                        <ActionIcon :icon="Pencil" :title="$t('Modifier')" :href="`/admin/alerts/${alert.id}/edit`" />
                        <ActionIcon :icon="Trash2" :title="$t('Supprimer')" danger @click="destroy(alert)" />
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
