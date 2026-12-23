<script setup lang="ts">
import Toast from '@/components/Toast.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import { MessageSquareText, Pencil, Trash, X } from 'lucide-vue-next';
import { computed, onMounted, ref } from 'vue';

import { trans as t } from '@/composables/useTrans';
import { currentHtmlLang } from '@/composables/useTrans';
// === Types & Props ===
interface User {
    id: number;
    name: string;
    email?: string;
    pivot?: { role: string };
}
interface Message {
    id: number;
    message: string;
    created_at: string;
    user: User;
}
interface Task {
    id: number;
    name: string;
    details?: string;
    status: string;
    due_date?: string;
    hourly_rate: number;
    estimated_hours: number;
    payment_status?: string;
    payment_date?: string;
    test_completed?: boolean;
    integration_completed?: boolean;
    prod_deployed?: boolean;
    invoice_generated?: boolean;
    project?: { name: string; customer?: { name: string }; contact?: { name: string } };
    users?: User[];
    messages?: Message[];
}
const props = defineProps<{ task: Task }>();

// Flash Message
const page = usePage();
onMounted(() => {
    const message = localStorage.getItem('flashMessage');
    const type = localStorage.getItem('flashType');
    if (message) {
        page.props.flash = { [type]: message };
        localStorage.removeItem('flashMessage');
        localStorage.removeItem('flashType');
    }
});

// State
const showMessages = ref(false);
const newMessage = ref('');
const isSubmitting = ref(false);
const editingMessage = ref<number | null>(null);
const editMessage = ref('');

const currentUser = computed(() => page.props.auth?.user);

// Helpers
const formatDate = (date?: string) => (date ? new Date(date).toLocaleDateString('fr-FR') : '-');
const formatDateTime = (date: string) =>
    new Date(date).toLocaleString('fr-FR', { day: '2-digit', month: '2-digit', year: 'numeric', hour: '2-digit', minute: '2-digit' });
const formatCurrency = (amount?: number) => amount?.toLocaleString(currentHtmlLang(), { style: 'currency', currency: 'CAD' }) || '$0.00';
const getStatusClass = (status: string) =>
    status === 'completed'
        ? 'bg-green-100 text-green-800 px-2 py-1 rounded'
        : status === 'in_progress'
          ? 'bg-blue-100 text-blue-800 px-2 py-1 rounded'
          : 'bg-gray-100 text-gray-800 px-2 py-1 rounded';
const getPaymentStatusClass = (p?: string) =>
    p === 'paid'
        ? 'px-2 py-1 rounded text-xs bg-green-100 text-green-800'
        : p === 'overdue'
          ? 'px-2 py-1 rounded text-xs bg-red-100 text-red-800'
          : 'px-2 py-1 rounded text-xs bg-yellow-100 text-yellow-800';

const isMyMessage = (m: Message) => currentUser.value && m.user.id === currentUser.value.id;

// === Actions Messages ===
const handleSubmitMessage = async () => {
    if (!newMessage.value.trim() || isSubmitting.value) return;
    isSubmitting.value = true;
    try {
        await router.post(
            `/projects_manager/tasks/${props.task.id}/messages`,
            { message: newMessage.value },
            { preserveScroll: true, onSuccess: () => (newMessage.value = '') },
        );
    } finally {
        isSubmitting.value = false;
    }
};
const handleEditMessage = (m: Message) => {
    editingMessage.value = m.id;
    editMessage.value = m.message;
};
const handleUpdateMessage = async (id: number) => {
    if (!editMessage.value.trim()) return;
    await router.put(
        `/projects_manager/tasks/${props.task.id}/messages/${id}`,
        { message: editMessage.value },
        {
            preserveScroll: true,
            onSuccess: () => {
                editingMessage.value = null;
                editMessage.value = '';
            },
        },
    );
};
const handleDeleteMessage = async (id: number) => {
    if (!confirm(t('Supprimer ce message ?'))) return;
    await router.delete(`/projects_manager/tasks/${props.task.id}/messages/${id}`);
};
const cancelEdit = () => {
    editingMessage.value = null;
    editMessage.value = '';
};

// === Actions Tâche ===
const editTask = () => router.get(`/projects_manager/tasks/${props.task.id}/show`);
const deleteTask = () => {
    if (confirm(t('Supprimer cette tâche ?'))) router.delete(`/projects_manager/tasks/${props.task.id}`);
};
const goBack = () => window.history.back();

//
const breadcrumbs = [
    {
        title: t('Projets'),
        href: route('projects_manager.dashboard'),
    },
    {
        title: page.props.task.name,
    },
];
</script>

<template>
    <Toast :flash="page.props.flash" />
    <Head :title="$t('Détails de la tâche')" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div :class="`transition-all duration-300 ${showMessages ? 'pr-80' : ''}`">
            <div class="space-y-6 p-8">
                <!-- Actions haut -->
                <div class="flex items-center justify-between">
                    <button @click="goBack" class="text-gray-500 underline dark:text-green-400">{{ $t('← Retour') }}</button>
                    <button
                        @click="showMessages = !showMessages"
                        class="flex items-center gap-2 rounded bg-indigo-600 px-4 py-2 text-white hover:bg-indigo-700"
                    >
                        <MessageSquareText class="h-5 w-5" />
                        {{ showMessages ? $t('Masquer messages') : $t('Afficher messages') }}
                        <span v-if="task.messages?.length" class="rounded-full bg-white px-2 py-1 text-xs font-semibold text-indigo-600">
                            {{ task.messages.length }}
                        </span>
                    </button>
                </div>

                <!-- Header -->
                <div class="flex items-start justify-between">
                    <div>
                        <h1 class="text-3xl font-bold">{{ task.name }}</h1>
                        <div class="prose dark:prose-invert mt-2 max-w-none" v-html="task.details" />
                        <!-- Lien en vert -->
                        <a
                            :href="`/projects_manager/projects/${task.project?.id}/stats`"
                            class="mt-2 inline-block text-xs text-gray-500 hover:underline dark:text-green-400"
                        >
                            {{ $t('Voir projet →') }}
                        </a>
                    </div>
                    <span :class="getStatusClass(task.status)">{{ task.status }}</span>
                </div>

                <!-- Grid -->
                <div class="grid gap-6 lg:grid-cols-3">
                    <!-- Col gauche -->
                    <div class="space-y-6 lg:col-span-2">
                        <div class="rounded bg-gray-50 p-6 dark:bg-gray-800">
                            <h2 class="mb-4 text-xl font-semibold">{{ $t('Détails') }}</h2>
                            <div class="grid gap-4 md:grid-cols-2">
                                <div>
                                    <label class="text-gray-600">{{ $t('Projet') }}</label>
                                    <p>{{ task.project?.name }}</p>
                                </div>
                                <div>
                                    <label class="text-gray-600">{{ $t('Client') }}</label>
                                    <p>{{ task.project?.customer?.name }}</p>
                                </div>
                                <div>
                                    <label class="text-gray-600">{{ $t('Contact') }}</label>
                                    <p>{{ task.project?.contact?.name || '-' }}</p>
                                </div>
                                <div>
                                    <label class="text-gray-600">{{ $t('Échéance') }}</label>
                                    <p>{{ formatDate(task.due_date) }}</p>
                                </div>
                            </div>
                        </div>

                        <div class="rounded bg-gray-50 p-6 dark:bg-gray-800">
                            <h2 class="mb-4 text-xl font-semibold">{{ $t('Équipe') }}</h2>
                            <div
                                v-for="user in task.users"
                                :key="user.id"
                                class="flex items-center justify-between rounded p-2 hover:bg-gray-100 dark:hover:bg-gray-700"
                            >
                                <div>
                                    <p>{{ user.name }}</p>
                                    <p class="text-sm text-gray-500">{{ user.email }}</p>
                                </div>
                                <span class="text-sm text-gray-500 dark:text-green-400">
                                    {{ user.pivot?.role === 'responsible' ? $t('Responsable') : $t('Collaborateur') }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Col droite -->
                    <div class="space-y-6">
                        <div class="rounded bg-gray-50 p-6 dark:bg-gray-800">
                            <h2 class="mb-4 text-xl font-semibold">{{ $t('Avancement') }}</h2>
                            <div v-for="f in [{ label: $t('Facture générée'), val: task.invoice_generated }]" :key="f.label" class="flex justify-between">
                                <span>{{ f.label }}</span>
                                <input type="checkbox" :checked="f.val" disabled class="h-5 w-5 text-indigo-600" />
                            </div>
                        </div>

                        <div class="rounded bg-gray-50 p-6 dark:bg-gray-800">
                            <h2 class="mb-4 text-xl font-semibold">{{ $t('Finance') }}</h2>
                            <div class="space-y-2">
                                <div class="flex justify-between">
                                    <span>{{ $t('Taux horaire:') }}</span><span>{{ formatCurrency(task.hourly_rate) }}</span>
                                </div>
                                <div class="flex justify-between">
                                    <span>{{ $t('Heures estimées:') }}</span><span>{{ task.estimated_hours }}h</span>
                                </div>
                                <div class="flex justify-between font-semibold">
                                    <span>{{ $t('Total estimé:') }}</span><span>{{ formatCurrency(task.hourly_rate * task.estimated_hours) }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Boutons -->
                <div v-if="!task.invoice_generated" class="flex gap-2">
                    <button
                        @click="editTask"
                        class="flex items-center gap-1 rounded bg-indigo-600 px-3 py-1.5 text-sm text-white hover:bg-indigo-700"
                    >
                        <Pencil class="h-4 w-4" /> {{ $t('Modifier') }}
                    </button>
                    <button @click="deleteTask" class="flex items-center gap-1 rounded bg-red-600 px-3 py-1.5 text-sm text-white hover:bg-red-700">
                        <Trash class="h-4 w-4" /> {{ $t('Supprimer') }}
                    </button>
                </div>
            </div>
        </div>

        <!-- Barre latérale Messages -->
        <div
            :class="`fixed right-0 top-0 z-50 h-full w-80 bg-gray-50 transition-transform duration-300 dark:bg-gray-900 ${showMessages ? 'translate-x-0' : 'translate-x-full'}`"
        >
            <div class="flex h-full flex-col">
                <div class="flex items-center justify-between border-b bg-gray-100 p-4 dark:bg-gray-800">
                    <h3 class="text-lg font-semibold">{{ $t('Messages') }}</h3>
                    <button @click="showMessages = false" class="text-gray-500 hover:text-gray-700">
                        <X class="h-5 w-5" />
                    </button>
                </div>

                <div class="flex-1 overflow-y-auto p-4">
                    <div v-if="task.messages?.length" class="space-y-4">
                        <div v-for="m in task.messages" :key="m.id" class="rounded-lg bg-gray-100 p-3 dark:bg-gray-700">
                            <div class="mb-2 flex items-center justify-between">
                                <span class="text-sm font-semibold text-gray-500 dark:text-green-400">{{ m.user.name }}</span>
                                <div class="flex items-center gap-2">
                                    <span class="text-xs text-gray-500">{{ formatDateTime(m.created_at) }}</span>
                                    <div v-if="isMyMessage(m)" class="flex gap-1">
                                        <button @click="handleEditMessage(m)" class="text-indigo-600 hover:text-indigo-800" :title="$t('Modifier')">
                                            <Pencil class="h-4 w-4" />
                                        </button>
                                        <button @click="handleDeleteMessage(m.id)" class="text-red-600 hover:text-red-800" :title="$t('Supprimer')">
                                            <Trash class="h-4 w-4" />
                                        </button>
                                    </div>
                                </div>
                            </div>
                            <div v-if="editingMessage === m.id" class="space-y-2">
                                <textarea
                                    v-model="editMessage"
                                    class="w-full rounded border border-gray-300 bg-white p-2 text-sm text-gray-900 placeholder-gray-500 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500 dark:border-gray-600 dark:bg-gray-800 dark:text-white dark:placeholder-gray-400"
                                />
                                <div class="flex gap-2">
                                    <button
                                        @click="handleUpdateMessage(m.id)"
                                        class="rounded bg-indigo-600 px-3 py-1 text-xs text-white hover:bg-indigo-700"
                                    >
                                        {{ $t('Sauvegarder') }}
                                    </button>
                                    <button @click="cancelEdit" class="rounded bg-gray-500 px-3 py-1 text-xs text-white hover:bg-gray-600">
                                        {{ $t('Annuler') }}
                                    </button>
                                </div>
                            </div>
                            <div v-else class="text-sm text-gray-800 dark:text-gray-200" v-html="m.message" />
                        </div>
                    </div>
                    <div v-else class="mt-8 text-center text-gray-500">{{ $t('Aucun message') }}</div>
                </div>

                <div class="border-t p-4">
                    <form @submit.prevent="handleSubmitMessage" class="space-y-3">
                        <textarea
                            v-model="newMessage"
                            :disabled="isSubmitting"
                            :placeholder="$t('Écrivez votre message...')"
                            class="w-full resize-none rounded-lg border border-gray-300 bg-white p-3 text-gray-900 placeholder-gray-500 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500 dark:border-gray-600 dark:bg-gray-800 dark:text-white dark:placeholder-gray-400"
                            rows="3"
                        />
                        <button
                            type="submit"
                            :disabled="!newMessage.trim() || isSubmitting"
                            class="w-full rounded-lg bg-indigo-600 px-4 py-2 text-white hover:bg-indigo-700 disabled:opacity-50"
                        >
                            {{ isSubmitting ? $t('Envoi...') : $t('Envoyer') }}
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Backdrop -->
        <div v-if="showMessages" class="fixed inset-0 z-40 bg-black bg-opacity-25" @click="showMessages = false" />
    </AppLayout>
</template>
