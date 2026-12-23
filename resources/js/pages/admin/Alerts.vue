<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import { Button } from '@/components/ui/button';
import { type BreadcrumbItem } from '@/types';

import { trans as t } from '@/composables/useTrans';
import { currentHtmlLang } from '@/composables/useTrans';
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
        <div class="p-6 space-y-4">
            <div class="flex items-center justify-between">
                <h1 class="text-2xl font-bold">{{ $t('Alertes') }}</h1>
                <Link href="/admin/alerts/create">
                    <Button>{{ $t('Créer une alerte') }}</Button>
                </Link>
            </div>

            <p v-if="!alerts.length" class="text-sm text-muted-foreground">{{ $t('Aucune alerte pour le moment.') }}</p>

            <div v-else class="rounded-lg border divide-y">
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
                    <div class="flex shrink-0 gap-2">
                        <Link :href="`/admin/alerts/${alert.id}/edit`" class="rounded-md border px-3 py-1.5 text-sm hover:bg-muted">
                            {{ $t('Modifier') }}
                        </Link>
                        <button @click="destroy(alert)" class="rounded-md border border-destructive/30 px-3 py-1.5 text-sm text-destructive hover:bg-destructive/10">
                            {{ $t('Supprimer') }}
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
