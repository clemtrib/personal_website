<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import { QuillEditor } from '@vueup/vue-quill';
import '@vueup/vue-quill/dist/vue-quill.snow.css';
import { AlertTriangle, Braces, Check, ChevronDown, GripVertical, Info, Pencil, Plus, Search, Table2, Trash2 } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import draggable from 'vuedraggable';

import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { trans as t } from '@/composables/useTrans';
import { fromCustom, fromGeneric, stripTags, type Clause, type ClauseLibraryData, type CustomClause, type GenericClause } from '@/lib/legalDocuments';

/**
 * Bibliothèque de clauses d'un éditeur de document : clauses génériques par catégorie, clauses personnelles,
 * points de vigilance. Les cartes se glissent dans le document (groupe vuedraggable « clauses », en copie).
 */
const props = defineProps<{
    library: ClauseLibraryData;
    usedSources: Set<string>;
    /** Préfixe des routes : contracts | demand-letters */
    routePrefix: string;
    title?: string;
    watchTitle?: string;
}>();

const emit = defineEmits<{
    (e: 'append', clause: Clause): void;
    (e: 'insertEssentials'): void;
}>();

const search = ref('');
function matches(c: { title: string; body: string }) {
    const q = search.value.trim().toLowerCase();
    return !q || c.title.toLowerCase().includes(q) || stripTags(c.body).toLowerCase().includes(q);
}

const genericByCategory = computed(() =>
    Object.entries(props.library.categories).map(([key, label]) => ({
        key,
        label,
        clauses: props.library.generic.filter((c) => c.category === key && matches(c)),
    })),
);
const customFiltered = computed(() => props.library.custom.filter(matches));
const closed = ref<Record<string, boolean>>({});

function excerpt(html: string): string {
    const text = stripTags(html).replace(/\s+/g, ' ').trim();
    return text.length > 110 ? `${text.slice(0, 110)}…` : text;
}

// --- Clauses personnelles ---
const quillToolbar = [['bold', 'italic', 'underline'], [{ list: 'ordered' }, { list: 'bullet' }], ['clean']];
const showDialog = ref(false);
const clauseForm = useForm({ id: null as number | null, title: '', body: '' });

function newCustomClause(from?: Clause) {
    clauseForm.reset();
    clauseForm.clearErrors();
    if (from) {
        clauseForm.title = from.title;
        clauseForm.body = from.body;
    }
    showDialog.value = true;
}
function editCustomClause(c: CustomClause) {
    clauseForm.clearErrors();
    clauseForm.id = c.id;
    clauseForm.title = c.title;
    clauseForm.body = c.body;
    showDialog.value = true;
}
function saveCustomClause() {
    const options = { preserveScroll: true, preserveState: true, only: ['library', 'flash'], onSuccess: () => (showDialog.value = false) };
    if (clauseForm.id) clauseForm.put(route(`${props.routePrefix}.clauses.update`, clauseForm.id), options);
    else clauseForm.post(route(`${props.routePrefix}.clauses.store`), options);
}
function deleteCustomClause(c: CustomClause) {
    if (!confirm(t("Retirer « :title » de votre bibliothèque ? Les documents qui l'utilisent ne changent pas.", { title: c.title }))) return;
    router.delete(route(`${props.routePrefix}.clauses.destroy`, c.id), { preserveScroll: true, preserveState: true, only: ['library', 'flash'] });
}

/** Écriture d'une variable : {{nom}} */
const varToken = (name: string) => `{${'{'}${name}}${'}'}`;

defineExpose({ newCustomClause });
</script>

<template>
    <div class="rounded-xl border bg-card">
        <div class="sticky top-0 z-10 space-y-3 rounded-t-xl border-b bg-card p-4">
            <div class="flex items-center justify-between gap-2">
                <h2 class="font-semibold">{{ title ?? $t('Bibliothèque de clauses') }}</h2>
                <button type="button" class="text-xs text-primary hover:underline" @click="emit('insertEssentials')">
                    {{ $t('Insérer les indispensables') }}
                </button>
            </div>
            <div class="relative">
                <Search class="absolute left-2.5 top-2.5 h-4 w-4 text-muted-foreground" />
                <Input v-model="search" class="h-9 pl-8" :placeholder="$t('Rechercher')" />
            </div>
            <p class="text-xs text-muted-foreground">{{ $t("Glissez un élément dans le document, ou cliquez sur + pour l'ajouter à la fin.") }}</p>
        </div>

        <div class="space-y-1 p-2">
            <!-- Génériques par catégorie -->
            <div v-for="category in genericByCategory" :key="category.key">
                <button
                    type="button"
                    class="flex w-full items-center gap-1 rounded px-2 py-2 text-left text-xs font-semibold uppercase tracking-wide text-muted-foreground hover:bg-accent"
                    @click="closed[category.key] = !closed[category.key]"
                >
                    {{ $t(category.label) }} <span class="font-normal">({{ category.clauses.length }})</span>
                    <ChevronDown class="ml-auto h-4 w-4 transition" :class="{ '-rotate-90': closed[category.key] }" />
                </button>
                <draggable
                    v-show="!closed[category.key]"
                    :list="category.clauses"
                    :item-key="(c: GenericClause) => c.key"
                    :group="{ name: 'clauses', pull: 'clone', put: false }"
                    :sort="false"
                    :clone="fromGeneric"
                    class="space-y-1.5 px-1 pb-2"
                >
                    <template #item="{ element: c }">
                        <div
                            class="group flex cursor-grab items-start gap-2 rounded-lg border bg-background p-2.5 text-sm shadow-sm transition hover:border-primary/60 active:cursor-grabbing"
                            :class="{ 'border-dashed border-sky-300 dark:border-sky-800': c.block }"
                        >
                            <GripVertical class="mt-0.5 h-4 w-4 shrink-0 text-muted-foreground/50" />
                            <div class="min-w-0 flex-1">
                                <p class="flex items-center gap-1.5 font-medium">
                                    <Table2 v-if="c.block" class="h-4 w-4 text-sky-600" />
                                    {{ c.title }}
                                    <Check
                                        v-if="usedSources.has(`generic:${c.key}`)"
                                        class="h-3.5 w-3.5 text-green-600"
                                        :aria-label="$t('Déjà dans le document')"
                                    />
                                </p>
                                <p v-if="c.body" class="mt-0.5 text-xs text-muted-foreground">{{ excerpt(c.body) }}</p>
                                <p v-if="c.hint" class="mt-1.5 flex gap-1 text-xs text-sky-700 dark:text-sky-400">
                                    <Info class="mt-px h-3.5 w-3.5 shrink-0" />{{ c.hint }}
                                </p>
                            </div>
                            <button
                                type="button"
                                class="rounded p-1 hover:bg-accent"
                                :title="$t('Ajouter au document')"
                                @click="emit('append', fromGeneric(c))"
                            >
                                <Plus class="h-4 w-4" />
                            </button>
                        </div>
                    </template>
                </draggable>
            </div>

            <!-- Clauses personnelles -->
            <div>
                <button
                    type="button"
                    class="flex w-full items-center gap-1 rounded px-2 py-2 text-left text-xs font-semibold uppercase tracking-wide text-muted-foreground hover:bg-accent"
                    @click="closed.custom = !closed.custom"
                >
                    {{ $t('Mes clauses') }} <span class="font-normal">({{ customFiltered.length }})</span>
                    <ChevronDown class="ml-auto h-4 w-4 transition" :class="{ '-rotate-90': closed.custom }" />
                </button>
                <div v-show="!closed.custom" class="space-y-1.5 px-1 pb-2">
                    <draggable
                        :list="customFiltered"
                        item-key="id"
                        :group="{ name: 'clauses', pull: 'clone', put: false }"
                        :sort="false"
                        :clone="fromCustom"
                        class="space-y-1.5"
                    >
                        <template #item="{ element: c }">
                            <div
                                class="group flex cursor-grab items-start gap-2 rounded-lg border bg-background p-2.5 text-sm shadow-sm hover:border-primary/60 active:cursor-grabbing"
                            >
                                <GripVertical class="mt-0.5 h-4 w-4 shrink-0 text-muted-foreground/50" />
                                <div class="min-w-0 flex-1">
                                    <p class="flex items-center gap-1.5 font-medium">
                                        {{ c.title }}
                                        <Check v-if="usedSources.has(`custom:${c.id}`)" class="h-3.5 w-3.5 text-green-600" />
                                    </p>
                                    <p class="mt-0.5 text-xs text-muted-foreground">{{ excerpt(c.body) }}</p>
                                </div>
                                <div class="flex flex-col gap-0.5">
                                    <button
                                        type="button"
                                        class="rounded p-1 hover:bg-accent"
                                        :title="$t('Ajouter au document')"
                                        @click="emit('append', fromCustom(c))"
                                    >
                                        <Plus class="h-4 w-4" />
                                    </button>
                                    <button
                                        type="button"
                                        class="rounded p-1 opacity-0 hover:bg-accent group-hover:opacity-100"
                                        :title="$t('Modifier')"
                                        @click="editCustomClause(c)"
                                    >
                                        <Pencil class="h-3.5 w-3.5" />
                                    </button>
                                    <button
                                        type="button"
                                        class="rounded p-1 text-red-600 opacity-0 hover:bg-red-50 group-hover:opacity-100 dark:hover:bg-red-950"
                                        :title="$t('Supprimer')"
                                        @click="deleteCustomClause(c)"
                                    >
                                        <Trash2 class="h-3.5 w-3.5" />
                                    </button>
                                </div>
                            </div>
                        </template>
                    </draggable>
                    <button
                        type="button"
                        class="flex w-full items-center justify-center gap-1 rounded-lg border border-dashed p-2 text-xs text-muted-foreground hover:border-primary hover:text-primary"
                        @click="newCustomClause()"
                    >
                        <Plus class="h-3.5 w-3.5" /> {{ $t('Créer une clause') }}
                    </button>
                </div>
            </div>

            <!-- Variables disponibles -->
            <details v-if="Object.keys(library.variables).length" class="rounded-lg border p-3 text-sm">
                <summary class="flex cursor-pointer items-center gap-2 font-medium">
                    <Braces class="h-4 w-4" /> {{ $t('Variables calculées') }}
                </summary>
                <p class="mt-2 text-xs text-muted-foreground">
                    {{ $t('À écrire telles quelles dans un paragraphe ; elles sont remplacées automatiquement.') }}
                </p>
                <ul class="mt-2 space-y-1 text-xs">
                    <li v-for="(label, name) in library.variables" :key="name">
                        <code class="rounded bg-muted px-1">{{ varToken(String(name)) }}</code> — {{ $t(label) }}
                    </li>
                </ul>
            </details>

            <!-- Points de vigilance -->
            <details class="rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm dark:border-amber-900 dark:bg-amber-950/30">
                <summary class="flex cursor-pointer items-center gap-2 font-medium text-amber-900 dark:text-amber-300">
                    <AlertTriangle class="h-4 w-4" /> {{ watchTitle ?? $t("À surveiller dans le contrat d'un client") }}
                </summary>
                <ul class="mt-2 space-y-2 text-xs text-amber-900/90 dark:text-amber-200/90">
                    <li v-for="item in library.watchList" :key="item.title">
                        <strong>{{ item.title }}</strong> — {{ item.text }}
                    </li>
                </ul>
            </details>

            <p class="px-2 py-3 text-xs text-muted-foreground">
                {{ $t("Modèles génériques fournis à titre indicatif, pour le droit québécois. Ils ne remplacent pas l'avis d'un juriste.") }}
            </p>
        </div>

        <Dialog v-model:open="showDialog">
            <DialogContent class="sm:max-w-2xl">
                <form class="grid gap-4" @submit.prevent="saveCustomClause">
                    <DialogHeader>
                        <DialogTitle>{{ clauseForm.id ? $t('Modifier la clause') : $t('Nouvelle clause') }}</DialogTitle>
                        <DialogDescription>{{
                            $t('Elle sera disponible dans tous vos documents de ce type (section « Mes clauses »).')
                        }}</DialogDescription>
                    </DialogHeader>
                    <div class="grid gap-2">
                        <Label for="clause_title">{{ $t('Titre') }}</Label>
                        <Input id="clause_title" v-model="clauseForm.title" required maxlength="255" />
                        <InputError :message="clauseForm.errors.title" />
                    </div>
                    <div class="grid gap-2">
                        <Label>{{ $t('Texte') }}</Label>
                        <QuillEditor
                            v-model:content="clauseForm.body"
                            content-type="html"
                            theme="snow"
                            :toolbar="quillToolbar"
                            class="contract-quill"
                        />
                        <InputError :message="clauseForm.errors.body" />
                    </div>
                    <DialogFooter>
                        <Button type="button" variant="outline" @click="showDialog = false">{{ $t('Annuler') }}</Button>
                        <Button type="submit" :disabled="clauseForm.processing">{{ $t('Enregistrer') }}</Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </div>
</template>
