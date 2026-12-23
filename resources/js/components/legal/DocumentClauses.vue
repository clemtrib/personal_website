<script setup lang="ts">
import { QuillEditor } from '@vueup/vue-quill';
import '@vueup/vue-quill/dist/vue-quill.snow.css';
import { BookmarkPlus, Check, GripVertical, ListPlus, Pencil, Trash2 } from 'lucide-vue-next';
import { ref } from 'vue';
import draggable from 'vuedraggable';

import { renderClause, type Clause } from '@/lib/legalDocuments';

/**
 * Clauses / paragraphes d'un document : réordonnables (poignée), modifiables (double-clic ou crayon),
 * et zone de dépôt des cartes de la bibliothèque (groupe vuedraggable « clauses »).
 * Les éléments spéciaux (clause.block) sont rendus par le slot « block ».
 */
const clauses = defineModel<Clause[]>({ required: true });

withDefaults(
    defineProps<{
        readonly?: boolean;
        /** Numérotation « 1. Titre » (contrats) ; sinon titre discret, non imprimé (lettres) */
        numbered?: boolean;
        variables?: Record<string, string>;
        emptyText?: string;
    }>(),
    { readonly: false, numbered: true, variables: () => ({}) },
);

const emit = defineEmits<{ (e: 'saveToLibrary', clause: Clause): void }>();

const editingUid = ref<string | null>(null);
const highlighted = ref<string | null>(null);

function toggleEdit(clause: Clause) {
    if (clause.block) return;
    editingUid.value = editingUid.value === clause.uid ? null : clause.uid;
}

function remove(index: number) {
    const [removed] = clauses.value.splice(index, 1);
    if (removed?.uid === editingUid.value) editingUid.value = null;
}

/** Mise en évidence d'un élément qui vient d'être ajouté */
function flash(uid: string | undefined) {
    if (!uid) return;
    highlighted.value = uid;
    setTimeout(() => (highlighted.value = null), 1200);
}

const quillToolbar = [['bold', 'italic', 'underline'], [{ list: 'ordered' }, { list: 'bullet' }], ['clean']];

defineExpose({ flash, stopEditing: () => (editingUid.value = null) });
</script>

<template>
    <draggable
        v-model="clauses"
        item-key="uid"
        :group="{ name: 'clauses', pull: false, put: !readonly }"
        :disabled="readonly"
        handle=".clause-handle"
        ghost-class="clause-ghost"
        :animation="150"
        class="min-h-[8rem] space-y-1"
        :class="{ 'rounded-lg border-2 border-dashed border-neutral-300 dark:border-neutral-700': !clauses.length }"
        @add="(e: any) => flash(clauses[e.newIndex]?.uid)"
    >
        <template #header>
            <div v-if="!clauses.length" class="pointer-events-none flex flex-col items-center gap-2 p-8 text-center text-sm text-neutral-500">
                <ListPlus class="h-8 w-8" />
                <p>{{ emptyText ?? $t('Document vierge : glissez des clauses depuis la bibliothèque, ou cliquez sur + pour les ajouter.') }}</p>
            </div>
        </template>
        <template #item="{ element: clause, index }">
            <section
                class="group relative -mx-3 rounded-md px-3 py-2 transition-colors"
                :class="[
                    highlighted === clause.uid ? 'bg-green-50 dark:bg-green-950/40' : 'hover:bg-neutral-50 dark:hover:bg-neutral-900',
                    editingUid === clause.uid ? 'bg-neutral-50 ring-1 ring-neutral-200 dark:bg-neutral-900 dark:ring-neutral-800' : '',
                ]"
            >
                <div class="flex items-start gap-2">
                    <button
                        v-if="!readonly"
                        type="button"
                        class="clause-handle mt-1 cursor-grab text-neutral-300 opacity-0 transition active:cursor-grabbing group-hover:opacity-100"
                        :aria-label="$t('Déplacer')"
                    >
                        <GripVertical class="h-4 w-4" />
                    </button>
                    <div class="min-w-0 flex-1">
                        <!-- Élément spécial (ex. tableau des factures) -->
                        <slot v-if="clause.block" name="block" :clause="clause" />

                        <template v-else>
                            <h2 v-if="numbered" class="flex items-baseline gap-1 font-semibold">
                                <span>{{ index + 1 }}.</span>
                                <input
                                    v-if="editingUid === clause.uid"
                                    v-model="clause.title"
                                    class="flex-1 rounded border border-input bg-background px-2 py-0.5 text-sm font-semibold"
                                    :aria-label="$t('Titre de la clause')"
                                />
                                <span v-else>{{ clause.title }}</span>
                            </h2>
                            <p
                                v-else-if="!readonly"
                                class="pointer-events-none absolute -top-2 left-9 z-10 rounded bg-white px-1 text-[10px] uppercase tracking-wide text-neutral-400 opacity-0 transition group-hover:opacity-100 dark:bg-neutral-950"
                                :class="{ 'pointer-events-auto opacity-100': editingUid === clause.uid }"
                            >
                                <input
                                    v-if="editingUid === clause.uid"
                                    v-model="clause.title"
                                    class="rounded border border-input bg-background px-1 text-[11px] uppercase"
                                    :aria-label="$t('Titre du paragraphe (non imprimé)')"
                                />
                                <template v-else>{{ clause.title }}</template>
                            </p>

                            <div v-if="editingUid === clause.uid" class="mt-2">
                                <QuillEditor
                                    v-model:content="clause.body"
                                    content-type="html"
                                    theme="snow"
                                    :toolbar="quillToolbar"
                                    class="contract-quill"
                                />
                                <p class="mt-1 text-xs text-neutral-500">
                                    {{ $t('Astuce : les passages entre crochets [ … ] sont signalés comme champs à compléter.') }}
                                </p>
                            </div>
                            <div
                                v-else
                                class="contract-body text-sm"
                                :class="{ 'mt-1': numbered }"
                                v-html="renderClause(clause.body, variables)"
                                @dblclick="!readonly && toggleEdit(clause)"
                            />
                        </template>
                    </div>
                    <div
                        v-if="!readonly"
                        class="flex shrink-0 gap-0.5 opacity-0 transition group-hover:opacity-100"
                        :class="{ 'opacity-100': editingUid === clause.uid }"
                    >
                        <template v-if="!clause.block">
                            <button
                                type="button"
                                class="rounded p-1.5 hover:bg-accent"
                                :title="editingUid === clause.uid ? $t('Terminer') : $t('Modifier')"
                                @click="toggleEdit(clause)"
                            >
                                <Check v-if="editingUid === clause.uid" class="h-4 w-4" />
                                <Pencil v-else class="h-4 w-4" />
                            </button>
                            <button
                                type="button"
                                class="rounded p-1.5 hover:bg-accent"
                                :title="$t('Enregistrer dans ma bibliothèque')"
                                @click="emit('saveToLibrary', clause)"
                            >
                                <BookmarkPlus class="h-4 w-4" />
                            </button>
                        </template>
                        <button
                            type="button"
                            class="rounded p-1.5 text-red-600 hover:bg-red-50 dark:hover:bg-red-950"
                            :title="$t('Retirer du document')"
                            @click="remove(index)"
                        >
                            <Trash2 class="h-4 w-4" />
                        </button>
                    </div>
                </div>
            </section>
        </template>
    </draggable>
</template>

<style>
.contract-body p {
    margin: 0 0 0.4rem;
    text-align: justify;
}
.contract-body ul,
.contract-body ol {
    margin: 0 0 0.4rem 1.25rem;
}
.contract-body ul {
    list-style: disc;
}
.contract-body ol {
    list-style: decimal;
}
.contract-blank {
    border-radius: 0.2rem;
    background: #fef08a;
    padding: 0 0.15rem;
    color: inherit;
}
.dark .contract-blank {
    background: #713f12;
}
.doc-var {
    border-radius: 0.2rem;
    background: #dcfce7;
    padding: 0 0.2rem;
    font-weight: 600;
}
.dark .doc-var {
    background: #14532d;
}
.clause-ghost {
    border-radius: 0.5rem;
    border: 2px dashed #22c55e !important;
    background: #f0fdf4 !important;
    opacity: 0.8;
}
.contract-quill .ql-container {
    min-height: 120px;
    font-size: 0.875rem;
}
</style>
