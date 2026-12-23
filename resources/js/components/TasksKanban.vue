<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { onMounted, reactive, ref, watch } from 'vue';
import draggable from 'vuedraggable';

import { trans as t } from '@/composables/useTrans';
// Types
interface Task {
    id: number;
    name: string;
    status: string; // pending, in_progress, completed, cancelled
    isDragging?: boolean;
}

interface TasksByStatus {
    [status: string]: Task[];
}

// Props
interface Props {
    tasks: Task[];
}

const props = defineProps<Props>();

// Configuration des statuts
const statuses = [
    { key: 'pending', label: t('En attente') },
    { key: 'in_progress', label: t('En cours') },
    { key: 'completed', label: t('Terminées') },
    { key: 'cancelled', label: t('Annulées') },
];

// État réactif
const columns = reactive<TasksByStatus>({});
const isDraggingOver = reactive<{ [key: string]: boolean }>({});
const draggedTask = ref<Task | null>(null);
const originalColumns = ref<TasksByStatus>({});

// Initialiser les colonnes
const initializeColumns = () => {
    statuses.forEach(({ key }) => {
        columns[key] = props.tasks.filter((t) => t.status === key);
        isDraggingOver[key] = false;
    });
};

// Surveiller les changements de props.tasks
watch(
    () => props.tasks,
    () => {
        initializeColumns();
    },
    { deep: true },
);

// Fonction pour mettre à jour le statut côté backend
const updateTaskStatus = async (taskId: number, newStatus: string) => {
    try {
        console.log(`Mise à jour tâche ${taskId} vers ${newStatus}`);

        await router.put(
            `/projects_manager/tasks/${taskId}/status`,
            {
                status: newStatus,
            },
            {
                preserveState: true,
                preserveScroll: true,
                onSuccess: () => {
                    console.log('Statut mis à jour avec succès');
                },
                onError: (errors) => {
                    console.error('Erreur lors de la mise à jour:', errors);
                    throw new Error(t('Échec de la mise à jour'));
                },
            },
        );
    } catch (error) {
        console.error('Erreur:', error);
        throw error;
    }
};

// Gestionnaire pour le changement de colonne
const onColumnChange = async (evt: any, newStatus: string) => {
    console.log('Changement de colonne détecté:', { evt, newStatus });

    // Vérifier si c'est un ajout (déplacement vers cette colonne)
    if (evt.added) {
        const task = evt.added.element;
        const oldStatus = task.status;

        console.log(`Tâche ${task.id} déplacée de ${oldStatus} vers ${newStatus}`);

        if (oldStatus !== newStatus) {
            // Sauvegarder l'état original pour le rollback
            originalColumns.value = JSON.parse(JSON.stringify(columns));

            try {
                // Mettre à jour localement d'abord
                task.status = newStatus;

                // Puis côté serveur
                await updateTaskStatus(task.id, newStatus);
            } catch (error) {
                console.error('Erreur lors de la mise à jour, rollback...', error);

                // Rollback en cas d'erreur
                Object.keys(columns).forEach((key) => {
                    columns[key] = originalColumns.value[key] || [];
                });

                // Remettre le bon statut
                task.status = oldStatus;

                alert(t('Erreur lors de la mise à jour du statut'));
            }
        }
    }
};

// Initialiser au montage
onMounted(() => {
    initializeColumns();
});
</script>

<template>
    <div class="flex h-full gap-4">
        <div
            v-for="status in statuses"
            :key="status.key"
            class="min-h-[400px] flex-1 rounded-md bg-gray-100 p-4"
            :class="{ 'bg-blue-100': isDraggingOver[status.key] }"
        >
            <h2 class="mb-4 font-bold text-gray-800">
                {{ status.label }}
                <span class="text-sm font-normal text-gray-600"> ({{ columns[status.key]?.length || 0 }}) </span>
            </h2>

            <draggable
                v-model="columns[status.key]"
                :group="{ name: 'tasks' }"
                item-key="id"
                class="min-h-[300px] space-y-2"
                @change="(evt) => onColumnChange(evt, status.key)"
                ghost-class="drag-ghost"
                chosen-class="drag-chosen"
                drag-class="drag-active"
                animation="200"
            >
                <template #item="{ element: task }">
                    <div
                        class="group cursor-move rounded border-l-4 border-blue-500 bg-white p-3 shadow transition-all duration-200 hover:shadow-md"
                        :class="{ 'bg-blue-50': task.isDragging }"
                    >
                        <div class="flex items-center justify-between">
                            <h3 class="flex-1 truncate font-medium text-gray-900">
                                {{ task.name }}
                            </h3>

                            <!-- Icône de drag -->
                            <div class="ml-2 opacity-0 transition-opacity duration-200 group-hover:opacity-100">
                                <svg class="h-4 w-4 text-gray-400" fill="currentColor" viewBox="0 0 20 20">
                                    <path d="M10 6a2 2 0 110-4 2 2 0 010 4zM10 12a2 2 0 110-4 2 2 0 010 4zM10 18a2 2 0 110-4 2 2 0 010 4z"></path>
                                </svg>
                            </div>
                        </div>

                        <!-- Lien pour voir les détails -->
                        <a
                            :href="`/projects_manager/tasks/${task.id}/view`"
                            class="mt-2 inline-block text-xs text-blue-600 hover:text-blue-800"
                            @click.stop
                        >
                            {{ $t('Voir détails →') }}
                        </a>
                    </div>
                </template>

                <!-- Template pour colonne vide -->
                <template #footer>
                    <div v-if="columns[status.key]?.length === 0" class="py-8 text-center text-gray-500">
                        <svg class="mx-auto mb-2 h-12 w-12 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="2"
                                d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a1 1 0 011-1h6a1 1 0 011 1v2M7 7v0"
                            ></path>
                        </svg>
                        <p class="text-sm">{{ $t('Aucune tâche') }}</p>
                        <p class="text-xs">{{ $t('Glissez une tâche ici') }}</p>
                    </div>
                </template>
            </draggable>
        </div>
    </div>
</template>

<style scoped>
.space-y-2 > * + * {
    margin-top: 0.5rem;
}

/* Classes de drag & drop */
.drag-ghost {
    opacity: 0.5;
    background: #dbeafe;
    transform: rotate(2deg);
}

.drag-chosen {
    background: #eff6ff;
    box-shadow: 0 0 0 2px #3b82f6;
    border-radius: 0.375rem;
}

.drag-active {
    transform: rotate(2deg);
    box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
}

/* Responsive pour mobile */
@media (max-width: 768px) {
    .flex {
        flex-direction: column;
    }

    .flex-1 {
        min-width: 100%;
    }
}
</style>
