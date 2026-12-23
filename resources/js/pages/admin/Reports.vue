<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { Flag, ExternalLink, CheckCheck, X, EyeOff } from 'lucide-vue-next';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';

import { trans as t } from '@/composables/useTrans';
import { currentHtmlLang } from '@/composables/useTrans';
interface Freelancer {
    id: number;
    name: string;
    slug: string;
    profile_visible: boolean;
}

interface Report {
    id: number;
    freelancer_user_id: number;
    freelancer: Freelancer;
    reporter_email: string | null;
    reason: string;
    status: 'pending' | 'reviewed' | 'dismissed';
    created_at: string;
}

interface PaginatedReports {
    data: Report[];
    current_page: number;
    last_page: number;
    prev_page_url: string | null;
    next_page_url: string | null;
}

defineProps<{
    reports: PaginatedReports;
    pending_count: number;
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: t('Admin'), href: '/admin/users' },
    { title: t('Signalements'), href: '/admin/reports' },
];

const statusLabel: Record<string, string> = {
    pending: t('En attente'),
    reviewed: t('Examiné'),
    dismissed: t('Rejeté'),
};

const statusClass: Record<string, string> = {
    pending: 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/30 dark:text-yellow-300',
    reviewed: 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-300',
    dismissed: 'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-400',
};

function markAs(report: Report, status: 'reviewed' | 'dismissed') {
    router.patch(route('admin.reports.update', report.id), { status });
}

function hideProfile(report: Report) {
    if (!confirm(t('Masquer le profil de « :name » du répertoire public ?', { name: report.freelancer.name }))) return;
    router.post(route('admin.reports.hide', report.id));
}

function formatDate(iso: string): string {
    return new Date(iso).toLocaleDateString(currentHtmlLang(), { day: '2-digit', month: 'short', year: 'numeric' });
}
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head :title="$t('Signalements de profils')" />

        <div class="p-6 space-y-6">
            <div class="flex items-center gap-3">
                <Flag class="h-5 w-5 text-destructive" />
                <h1 class="text-xl font-semibold">{{ $t('Signalements de profils') }}</h1>
                <span v-if="pending_count > 0" class="rounded-full bg-destructive px-2 py-0.5 text-xs font-bold text-white">
                    {{ pending_count }}
                </span>
            </div>

            <div v-if="reports.data.length === 0" class="py-20 text-center text-muted-foreground">
                {{ $t('Aucun signalement pour l\'instant.') }}
            </div>

            <div v-else class="space-y-4">
                <div
                    v-for="report in reports.data"
                    :key="report.id"
                    class="rounded-xl border bg-card p-5 space-y-3"
                    :class="{ 'opacity-60': report.status !== 'pending' }"
                >
                    <!-- En-tête -->
                    <div class="flex items-start justify-between gap-4">
                        <div class="space-y-0.5">
                            <div class="flex items-center gap-2">
                                <span class="font-semibold">{{ report.freelancer.name }}</span>
                                <span
                                    v-if="!report.freelancer.profile_visible"
                                    class="rounded bg-gray-100 px-1.5 py-0.5 text-xs text-gray-500 dark:bg-gray-800"
                                >
                                    {{ $t('profil masqué') }}
                                </span>
                                <a
                                    :href="`/freelancers/${report.freelancer.slug}`"
                                    target="_blank"
                                    class="inline-flex items-center gap-0.5 text-xs text-primary hover:underline"
                                >
                                    {{ $t('voir le profil') }} <ExternalLink class="h-3 w-3" />
                                </a>
                            </div>
                            <p class="text-xs text-muted-foreground">
                                {{ $t('Signalé le :created_at', { created_at: formatDate(report.created_at) }) }}
                                <template v-if="report.reporter_email"> {{ $t('· par :reporter_email', { reporter_email: report.reporter_email }) }}</template>
                            </p>
                        </div>
                        <span class="flex-shrink-0 rounded-full px-2.5 py-0.5 text-xs font-medium" :class="statusClass[report.status]">
                            {{ statusLabel[report.status] }}
                        </span>
                    </div>

                    <!-- Motif -->
                    <p class="rounded-lg bg-muted/50 p-3 text-sm whitespace-pre-line">{{ report.reason }}</p>

                    <!-- Actions -->
                    <div v-if="report.status === 'pending'" class="flex flex-wrap gap-2">
                        <button
                            type="button"
                            class="inline-flex items-center gap-1.5 rounded-md bg-destructive/10 px-3 py-1.5 text-xs font-medium text-destructive hover:bg-destructive/20 transition-colors"
                            :disabled="!report.freelancer.profile_visible"
                            @click="hideProfile(report)"
                        >
                            <EyeOff class="h-3.5 w-3.5" />
                            {{ $t('Masquer le profil') }}
                        </button>
                        <button
                            type="button"
                            class="inline-flex items-center gap-1.5 rounded-md bg-green-100 px-3 py-1.5 text-xs font-medium text-green-800 hover:bg-green-200 transition-colors dark:bg-green-900/30 dark:text-green-300"
                            @click="markAs(report, 'reviewed')"
                        >
                            <CheckCheck class="h-3.5 w-3.5" />
                            {{ $t('Marquer comme examiné') }}
                        </button>
                        <button
                            type="button"
                            class="inline-flex items-center gap-1.5 rounded-md border px-3 py-1.5 text-xs font-medium hover:bg-muted transition-colors"
                            @click="markAs(report, 'dismissed')"
                        >
                            <X class="h-3.5 w-3.5" />
                            {{ $t('Rejeter') }}
                        </button>
                    </div>
                </div>
            </div>

            <!-- Pagination -->
            <div v-if="reports.last_page > 1" class="flex justify-center gap-2">
                <Link
                    v-if="reports.prev_page_url"
                    :href="reports.prev_page_url"
                    class="rounded-md border px-3 py-1.5 text-sm hover:bg-muted"
                >
                    {{ $t('← Précédent') }}
                </Link>
                <span class="rounded-md border px-3 py-1.5 text-sm text-muted-foreground">
                    {{ $t('Page :current_page / :last_page', { current_page: reports.current_page, last_page: reports.last_page }) }}
                </span>
                <Link
                    v-if="reports.next_page_url"
                    :href="reports.next_page_url"
                    class="rounded-md border px-3 py-1.5 text-sm hover:bg-muted"
                >
                    {{ $t('Suivant →') }}
                </Link>
            </div>
        </div>
    </AppLayout>
</template>
