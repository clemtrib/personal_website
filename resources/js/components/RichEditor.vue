<script setup lang="ts">
import { QuillEditor } from '@vueup/vue-quill';
import '@vueup/vue-quill/dist/vue-quill.snow.css';

const model = defineModel<string>({ default: '' });

const toolbarOptions = [
    [{ heading: [1, 2, 3, false] }],
    ['bold', 'italic', 'underline'],
    ['link'],
    [{ list: 'ordered' }, { list: 'bullet' }],
    ['blockquote'],
    [{ indent: '-1' }, { indent: '+1' }],
    ['clean'],
];
</script>

<template>
    <div class="rich-editor">
        <QuillEditor
            v-model:content="model"
            content-type="html"
            :toolbar="toolbarOptions"
            theme="snow"
        />
    </div>
</template>

<style>
/* Hauteur fixe — Quill injecte son CSS après le nôtre, d'où le !important */
.rich-editor .ql-container {
    height: 180px !important;
    overflow-y: auto !important;
}
.rich-editor .ql-editor {
    height: 100% !important;
    font-size: 0.875rem;
}

/* Dark mode — toolbar */
.dark .rich-editor .ql-toolbar {
    background-color: #374151;
    border-color: #4b5563;
}
.dark .rich-editor .ql-toolbar .ql-stroke {
    stroke: #d1d5db;
}
.dark .rich-editor .ql-toolbar .ql-fill {
    fill: #d1d5db;
}
.dark .rich-editor .ql-toolbar .ql-picker-label,
.dark .rich-editor .ql-toolbar .ql-picker-item {
    color: #d1d5db;
}
.dark .rich-editor .ql-toolbar button:hover .ql-stroke,
.dark .rich-editor .ql-toolbar button.ql-active .ql-stroke,
.dark .rich-editor .ql-toolbar .ql-picker-label:hover .ql-stroke {
    stroke: #ffffff;
}
.dark .rich-editor .ql-toolbar button:hover .ql-fill,
.dark .rich-editor .ql-toolbar button.ql-active .ql-fill {
    fill: #ffffff;
}
.dark .rich-editor .ql-toolbar button:hover,
.dark .rich-editor .ql-toolbar .ql-picker-label:hover,
.dark .rich-editor .ql-toolbar button.ql-active {
    color: #ffffff;
}

/* Dark mode — contenu */
.dark .rich-editor .ql-container {
    background-color: #374151;
    border-color: #4b5563;
    color: #f9fafb;
}
.dark .rich-editor .ql-editor.ql-blank::before {
    color: #6b7280;
}

/* Dark mode — dropdown heading */
.dark .rich-editor .ql-picker-options {
    background-color: #374151;
    border-color: #4b5563;
}
</style>
