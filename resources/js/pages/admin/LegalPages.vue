<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';

import { trans as t } from '@/composables/useTrans';
defineProps<{
    pages: { id: number; slug: string; title: string; updated_at: string }[];
}>();

const breadcrumbs: BreadcrumbItem[] = [{ title: t('Pages légales'), href: '/admin/legal' }];
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head :title="$t('Pages légales')" />
        <div class="p-6 space-y-4">
            <h1 class="text-2xl font-bold">{{ $t('Pages légales') }}</h1>
            <div class="rounded-lg border divide-y">
                <div v-for="page in pages" :key="page.id" class="flex items-center justify-between px-4 py-3">
                    <div>
                        <p class="font-medium">{{ page.title }}</p>
                        <p class="text-xs text-muted-foreground">
                            {{ $t('Mis à jour le :date', { date: new Date(page.updated_at).toLocaleDateString($htmlLang()) }) }}
                        </p>
                    </div>
                    <Link :href="`/admin/legal/${page.id}/edit`" class="rounded-md border px-3 py-1.5 text-sm hover:bg-muted">
                        {{ $t('Modifier') }}
                    </Link>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
