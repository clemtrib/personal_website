<script setup lang="ts">
import { Head, router, usePage } from '@inertiajs/vue3';
import { Check, ExternalLink } from 'lucide-vue-next';
import { ref } from 'vue';

import HeadingSmall from '@/components/HeadingSmall.vue';
import Toast from '@/components/Toast.vue';
import { trans as t } from '@/composables/useTrans';
import AppLayout from '@/layouts/AppLayout.vue';
import SettingsLayout from '@/layouts/settings/Layout.vue';
import { portfolioTemplates, type PortfolioTemplate } from '@/lib/portfolioTemplates';
import { type BreadcrumbItem } from '@/types';

const props = defineProps<{
    portfolio_template: string;
    portfolio_url: string | null;
    profile_url: string | null;
}>();

const breadcrumbs: BreadcrumbItem[] = [{ title: t('Page publique'), href: '/settings/template' }];
const page = usePage();

const selected = ref(props.portfolio_template);
const saving = ref<string | null>(null);

function choose(template: PortfolioTemplate) {
    if (template.id === selected.value) return;
    saving.value = template.id;
    router.patch(
        route('template.update'),
        { portfolio_template: template.id },
        {
            preserveScroll: true,
            onSuccess: () => (selected.value = template.id),
            onFinish: () => (saving.value = null),
        },
    );
}

// Aperçu schématique : blocs du portfolio avec la palette et la disposition du template
const previewBlocks = ['hero', 'services', 'skills', 'schools', 'experiences'];
</script>

<template>
    <Toast :flash="page.props.flash" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head :title="$t('Page publique')" />

        <SettingsLayout>
            <HeadingSmall
                :title="$t('Template de la page publique')"
                :description="$t('Mise en page et couleurs de votre profil public. Les blocs vides sont masqués et les couleurs s\'alternent automatiquement.')"
            />

            <div class="flex flex-wrap gap-4 text-sm">
                <a v-if="portfolio_url" :href="portfolio_url" target="_blank" class="inline-flex items-center gap-1 text-primary hover:underline">
                    <ExternalLink class="h-4 w-4" /> {{ $t('Voir le portfolio') }}
                </a>
                <a v-if="profile_url" :href="profile_url" target="_blank" class="inline-flex items-center gap-1 text-primary hover:underline">
                    <ExternalLink class="h-4 w-4" /> {{ $t('Voir mon profil freelance') }}
                </a>
                <p v-if="!portfolio_url && !profile_url" class="text-muted-foreground">
                    {{ $t('Le template s\'appliquera à votre profil public dès qu\'il sera visible (Répertoire freelance).') }}
                </p>
            </div>

            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                <button
                    v-for="template in portfolioTemplates"
                    :key="template.id"
                    type="button"
                    class="group relative flex flex-col overflow-hidden rounded-xl border text-left transition hover:shadow-md disabled:opacity-60"
                    :class="selected === template.id ? 'border-primary ring-2 ring-primary' : 'border-border'"
                    :disabled="saving !== null"
                    :aria-pressed="selected === template.id"
                    @click="choose(template)"
                >
                    <!-- Aperçu -->
                    <div class="h-40 overflow-hidden p-3" :style="{ ...template.palette, background: 'var(--pf-page)' }">
                        <div
                            :class="{
                                'flex h-full flex-col': template.id === 'classic',
                                'mx-auto flex h-full w-3/5 flex-col overflow-hidden rounded-md border border-[var(--pf-border)]': template.id === 'column',
                                'grid h-full grid-cols-2 gap-1.5': template.id === 'mosaic',
                            }"
                        >
                            <div
                                v-for="(block, i) in previewBlocks"
                                :key="block"
                                class="flex items-center px-2"
                                :class="{
                                    'flex-[2]': block === 'hero' && template.id !== 'mosaic',
                                    'flex-1': block !== 'hero' && template.id !== 'mosaic',
                                    'col-span-2 rounded-md': template.id === 'mosaic' && (block === 'hero' || block === 'services' || block === 'experiences'),
                                    'rounded-md': template.id === 'mosaic',
                                }"
                                :style="{ background: i % 2 === 0 ? 'var(--pf-tone-0)' : 'var(--pf-tone-1)' }"
                            >
                                <span class="h-1.5 rounded-full" :class="block === 'hero' ? 'w-1/2' : 'w-1/4'" style="background: var(--pf-accent)" />
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-1 flex-col gap-1 border-t p-4">
                        <span class="flex items-center gap-2 font-medium">
                            {{ $t(template.name) }}
                            <Check v-if="selected === template.id" class="h-4 w-4 text-primary" />
                        </span>
                        <span class="text-xs text-muted-foreground">{{ $t(template.description) }}</span>
                    </div>
                </button>
            </div>
        </SettingsLayout>
    </AppLayout>
</template>
