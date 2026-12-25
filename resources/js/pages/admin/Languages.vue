<script setup lang="ts">
import ActionIcon from '@/components/layout/ActionIcon.vue';
import PageHeader from '@/components/layout/PageHeader.vue';
import Toast from '@/components/Toast.vue';
import { Button } from '@/components/ui/button';
import { trans as t } from '@/composables/useTrans';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { CirclePlus, GripVertical, Pencil, Trash2 } from 'lucide-vue-next';
import { ref, watch } from 'vue';
import draggable from 'vuedraggable';

interface LanguageItem {
    id: number;
    code: string;
    name: string;
    native_name: string | null;
    url_prefix: string | null;
    is_active: boolean;
    is_default: boolean;
    for_communication: boolean;
    is_source: boolean;
    customers_count: number;
    users_count: number;
    coverage: { exists: boolean; total: number; translated: number; percent: number };
}

const props = defineProps<{ languages: LanguageItem[] }>();

const page = usePage();
const breadcrumbs: BreadcrumbItem[] = [{ title: t('Langues'), href: '/admin/languages' }];

const list = ref<LanguageItem[]>([...props.languages]);
watch(
    () => props.languages,
    (value) => (list.value = [...value]),
);

function saveOrder() {
    router.post('/admin/languages/reorder', { ids: list.value.map((l) => l.id) }, { preserveScroll: true, preserveState: true });
}

function destroy(language: LanguageItem) {
    if (confirm(t('Supprimer la langue « :name » ?', { name: language.name }))) {
        router.delete(`/admin/languages/${language.id}`, { preserveScroll: true });
    }
}
</script>

<template>
    <Toast :flash="page.props.flash" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head :title="$t('Langues')" />
        <div class="flex flex-col gap-4 p-4">
            <PageHeader :title="$t('Langues')">
                <Button as-child>
                    <Link href="/admin/languages/create"><CirclePlus class="h-4 w-4" /> {{ $t('Ajouter une langue') }}</Link>
                </Button>
            </PageHeader>

            <p class="-mt-2 max-w-3xl text-sm text-muted-foreground">
                {{
                    $t(
                        "Les langues actives sont proposées pour l'interface et les contenus. Tant qu'une seule langue est active, aucun sélecteur n'est affiché. Les langues de communication sont proposées sur la fiche client pour les factures et les relances. Une traduction incomplète retombe sur le français.",
                    )
                }}
            </p>

            <div class="divide-y rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
                <draggable v-model="list" item-key="id" handle=".drag-handle" @end="saveOrder">
                    <template #item="{ element: language }">
                        <div class="flex flex-wrap items-center justify-between gap-4 px-4 py-3">
                            <div class="flex min-w-0 flex-1 items-start gap-3">
                                <GripVertical class="drag-handle mt-1 h-4 w-4 shrink-0 cursor-move text-muted-foreground" />
                                <div class="min-w-0">
                                    <p class="text-sm font-medium">
                                        {{ language.name }}
                                        <span class="ml-1 font-mono text-xs text-muted-foreground">{{ language.code }}</span>
                                    </p>
                                    <div class="mt-1 flex flex-wrap items-center gap-2 text-xs text-muted-foreground">
                                        <span v-if="language.is_default" class="rounded-full bg-primary/15 px-2 py-0.5 font-medium text-primary">
                                            {{ $t('Par défaut') }}
                                        </span>
                                        <span
                                            class="rounded-full px-2 py-0.5 font-medium"
                                            :class="language.is_active ? 'bg-[#4ade80]/15 text-[#4ade80]' : 'bg-muted text-muted-foreground'"
                                        >
                                            {{ language.is_active ? $t('Active') : $t('Inactive') }}
                                        </span>
                                        <span
                                            v-if="language.for_communication"
                                            class="rounded-full bg-blue-500/15 px-2 py-0.5 font-medium text-blue-500"
                                        >
                                            {{ $t('Communication') }}
                                        </span>
                                        <span v-if="language.url_prefix">{{ $t('Préfixe : /:prefix', { prefix: language.url_prefix }) }}</span>
                                        <span v-if="language.is_source">{{ $t('Langue source') }}</span>
                                        <span v-else-if="!language.coverage.exists" class="text-amber-600">
                                            {{ $t('Fichier lang/:code.json absent', { code: language.code }) }}
                                        </span>
                                        <span v-else>
                                            {{
                                                $t('Traduction : :percent % (:translated / :total)', {
                                                    percent: language.coverage.percent,
                                                    translated: language.coverage.translated,
                                                    total: language.coverage.total,
                                                })
                                            }}
                                        </span>
                                        <span v-if="language.customers_count">{{
                                            $tc(':count client|:count clients', language.customers_count)
                                        }}</span>
                                        <span v-if="language.users_count">{{
                                            $tc(':count utilisateur|:count utilisateurs', language.users_count)
                                        }}</span>
                                    </div>
                                </div>
                            </div>
                            <div class="flex shrink-0 gap-1">
                                <ActionIcon :icon="Pencil" :title="$t('Modifier')" :href="`/admin/languages/${language.id}/edit`" />
                                <ActionIcon v-if="!language.is_default" :icon="Trash2" :title="$t('Supprimer')" danger @click="destroy(language)" />
                            </div>
                        </div>
                    </template>
                </draggable>
            </div>
        </div>
    </AppLayout>
</template>
