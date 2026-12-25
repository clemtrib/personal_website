<script setup lang="ts">
import ActionIcon from '@/components/layout/ActionIcon.vue';
import PageHeader from '@/components/layout/PageHeader.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head } from '@inertiajs/vue3';
import { Pencil } from 'lucide-vue-next';

import { trans as t } from '@/composables/useTrans';
defineProps<{
    pages: { id: number; slug: string; title: string; updated_at: string }[];
}>();

const breadcrumbs: BreadcrumbItem[] = [{ title: t('Pages légales'), href: '/admin/legal' }];
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head :title="$t('Pages légales')" />
        <div class="flex flex-col gap-4 p-4">
            <PageHeader
                :title="$t('Pages légales')"
                :description="$t('Conditions d’utilisation, politique de confidentialité et autres pages publiques.')"
            />
            <div class="divide-y rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
                <div v-for="page in pages" :key="page.id" class="flex items-center justify-between px-4 py-3">
                    <div>
                        <p class="font-medium">{{ page.title }}</p>
                        <p class="text-xs text-muted-foreground">
                            {{ $t('Mis à jour le :date', { date: new Date(page.updated_at).toLocaleDateString($htmlLang()) }) }}
                        </p>
                    </div>
                    <ActionIcon :icon="Pencil" :title="$t('Modifier')" :href="`/admin/legal/${page.id}/edit`" />
                </div>
            </div>
        </div>
    </AppLayout>
</template>
