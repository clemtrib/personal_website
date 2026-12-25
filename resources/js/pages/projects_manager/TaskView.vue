<script setup lang="ts">
import FormSection from '@/components/form/FormSection.vue';
import Toast from '@/components/Toast.vue';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { MessageSquareText, Pencil, Trash2, X } from 'lucide-vue-next';
import { computed, onMounted, ref } from 'vue';

import { currentHtmlLang, trans as t } from '@/composables/useTrans';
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
        ? 'bg-green-100 text-green-800 dark:bg-green-900/40 dark:text-green-200'
        : status === 'in_progress'
          ? 'bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-200'
          : 'bg-muted text-muted-foreground';
const statusLabels: Record<string, string> = { pending: t('En attente'), in_progress: t('En cours'), completed: t('Terminé'), cancelled: t('Annulé') };
const statusLabel = (status: string) => statusLabels[status] ?? status;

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
            <div class="flex flex-col gap-4 p-4">
                <!-- En-tête -->
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <h1 class="text-xl font-bold">{{ task.name }}</h1>
                            <span class="rounded-full px-2.5 py-0.5 text-xs font-medium" :class="getStatusClass(task.status)">{{
                                statusLabel(task.status)
                            }}</span>
                        </div>
                        <p class="text-sm text-muted-foreground">
                            <Link :href="route('project.stats', task.project?.id)" class="hover:underline">{{ task.project?.name }}</Link>
                            <template v-if="task.project?.customer?.name"> · {{ task.project.customer.name }}</template>
                        </p>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <Button variant="outline" @click="showMessages = !showMessages">
                            <MessageSquareText class="h-4 w-4" />
                            {{ showMessages ? $t('Masquer messages') : $t('Afficher messages') }}
                            <span v-if="task.messages?.length" class="rounded-full bg-primary px-2 text-xs text-primary-foreground">{{
                                task.messages.length
                            }}</span>
                        </Button>
                        <template v-if="!task.invoice_generated">
                            <Button variant="outline" @click="editTask"><Pencil class="h-4 w-4" /> {{ $t('Modifier') }}</Button>
                            <Button variant="destructive" @click="deleteTask"><Trash2 class="h-4 w-4" /> {{ $t('Supprimer') }}</Button>
                        </template>
                    </div>
                </div>

                <div class="grid gap-4 lg:grid-cols-3">
                    <div class="flex flex-col gap-4 lg:col-span-2">
                        <FormSection v-if="task.details" :title="$t('Description')">
                            <div class="prose prose-sm max-w-none dark:prose-invert" v-html="task.details" />
                        </FormSection>

                        <FormSection :title="$t('Détails')">
                            <dl class="grid gap-4 text-sm md:grid-cols-2">
                                <div>
                                    <dt class="text-muted-foreground">{{ $t('Projet') }}</dt>
                                    <dd>{{ task.project?.name }}</dd>
                                </div>
                                <div>
                                    <dt class="text-muted-foreground">{{ $t('Client') }}</dt>
                                    <dd>{{ task.project?.customer?.name || '—' }}</dd>
                                </div>
                                <div>
                                    <dt class="text-muted-foreground">{{ $t('Contact') }}</dt>
                                    <dd>{{ task.project?.contact?.name || '—' }}</dd>
                                </div>
                                <div>
                                    <dt class="text-muted-foreground">{{ $t('Échéance') }}</dt>
                                    <dd>{{ formatDate(task.due_date) }}</dd>
                                </div>
                            </dl>
                        </FormSection>

                        <FormSection :title="$t('Équipe')">
                            <ul class="divide-y text-sm">
                                <li v-for="user in task.users" :key="user.id" class="flex items-center justify-between py-2">
                                    <div>
                                        <p class="font-medium">{{ user.name }}</p>
                                        <p class="text-xs text-muted-foreground">{{ user.email }}</p>
                                    </div>
                                    <span class="text-xs text-muted-foreground">
                                        {{ user.pivot?.role === 'responsible' ? $t('Responsable') : $t('Collaborateur') }}
                                    </span>
                                </li>
                            </ul>
                        </FormSection>
                    </div>

                    <div class="flex flex-col gap-4">
                        <FormSection :title="$t('Finance')">
                            <dl class="space-y-2 text-sm">
                                <div class="flex justify-between">
                                    <dt class="text-muted-foreground">{{ $t('Taux horaire') }}</dt>
                                    <dd>{{ formatCurrency(task.hourly_rate) }}</dd>
                                </div>
                                <div class="flex justify-between">
                                    <dt class="text-muted-foreground">{{ $t('Heures estimées') }}</dt>
                                    <dd>{{ task.estimated_hours }} h</dd>
                                </div>
                                <div class="flex justify-between border-t pt-2 font-semibold">
                                    <dt>{{ $t('Total estimé') }}</dt>
                                    <dd>{{ formatCurrency(task.hourly_rate * task.estimated_hours) }}</dd>
                                </div>
                            </dl>
                        </FormSection>

                        <FormSection :title="$t('Avancement')">
                            <p class="flex items-center justify-between text-sm">
                                <span class="text-muted-foreground">{{ $t('Facture générée') }}</span>
                                <span
                                    class="rounded-full px-2.5 py-0.5 text-xs font-medium"
                                    :class="
                                        task.invoice_generated
                                            ? 'bg-green-100 text-green-800 dark:bg-green-900/40 dark:text-green-200'
                                            : 'bg-muted text-muted-foreground'
                                    "
                                >
                                    {{ task.invoice_generated ? $t('Oui') : $t('Non') }}
                                </span>
                            </p>
                        </FormSection>
                    </div>
                </div>
            </div>
        </div>

        <!-- Barre latérale Messages -->
        <div
            :class="`fixed right-0 top-0 z-50 h-full w-80 border-l bg-background shadow-xl transition-transform duration-300 ${showMessages ? 'translate-x-0' : 'translate-x-full'}`"
        >
            <div class="flex h-full flex-col">
                <div class="flex items-center justify-between border-b p-4">
                    <h3 class="text-sm font-semibold">{{ $t('Messages') }}</h3>
                    <button @click="showMessages = false" class="rounded p-1 text-muted-foreground hover:bg-accent">
                        <X class="h-5 w-5" />
                    </button>
                </div>

                <div class="flex-1 overflow-y-auto p-4">
                    <div v-if="task.messages?.length" class="space-y-4">
                        <div v-for="m in task.messages" :key="m.id" class="rounded-lg border p-3">
                            <div class="mb-2 flex items-center justify-between">
                                <span class="text-sm font-semibold">{{ m.user.name }}</span>
                                <div class="flex items-center gap-2">
                                    <span class="text-xs text-muted-foreground">{{ formatDateTime(m.created_at) }}</span>
                                    <div v-if="isMyMessage(m)" class="flex gap-1">
                                        <button @click="handleEditMessage(m)" class="rounded p-1 hover:bg-accent" :title="$t('Modifier')">
                                            <Pencil class="h-4 w-4" />
                                        </button>
                                        <button
                                            @click="handleDeleteMessage(m.id)"
                                            class="rounded p-1 text-red-600 hover:bg-red-50 dark:hover:bg-red-950"
                                            :title="$t('Supprimer')"
                                        >
                                            <Trash2 class="h-4 w-4" />
                                        </button>
                                    </div>
                                </div>
                            </div>
                            <div v-if="editingMessage === m.id" class="space-y-2">
                                <textarea v-model="editMessage" class="w-full rounded-md border border-input bg-background p-2 text-sm" />
                                <div class="flex gap-2">
                                    <button
                                        @click="handleUpdateMessage(m.id)"
                                        class="rounded-md bg-primary px-3 py-1 text-xs text-primary-foreground hover:bg-primary/90"
                                    >
                                        {{ $t('Sauvegarder') }}
                                    </button>
                                    <button @click="cancelEdit" class="rounded-md border border-input px-3 py-1 text-xs hover:bg-accent">
                                        {{ $t('Annuler') }}
                                    </button>
                                </div>
                            </div>
                            <div v-else class="text-sm" v-html="m.message" />
                        </div>
                    </div>
                    <div v-else class="mt-8 text-center text-sm text-muted-foreground">{{ $t('Aucun message') }}</div>
                </div>

                <div class="border-t p-4">
                    <form @submit.prevent="handleSubmitMessage" class="space-y-3">
                        <textarea
                            v-model="newMessage"
                            :disabled="isSubmitting"
                            :placeholder="$t('Écrivez votre message...')"
                            class="w-full resize-none rounded-md border border-input bg-background p-3 text-sm"
                            rows="3"
                        />
                        <button
                            type="submit"
                            :disabled="!newMessage.trim() || isSubmitting"
                            class="w-full rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground hover:bg-primary/90 disabled:opacity-50"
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
