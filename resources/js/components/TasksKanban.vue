<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { GripVertical, Inbox } from 'lucide-vue-next';
import { onMounted, reactive, ref, watch } from 'vue';
import draggable from 'vuedraggable';

import { trans as t } from '@/composables/useTrans';
// Types
interface Task {
    id: number;
    name: string;
    status: string; // pending, in_progress, completed, cancelled
    isDragging?: boolean;
    project?: { name: string } | null;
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
    <div class="flex h-full flex-col gap-4 md:flex-row">
        <div
            v-for="status in statuses"
            :key="status.key"
            class="flex min-h-[400px] flex-1 flex-col rounded-xl border border-sidebar-border/70 bg-muted/40 p-3 transition-colors dark:border-sidebar-border"
            :class="{ 'bg-accent': isDraggingOver[status.key] }"
        >
            <h2 class="mb-3 flex items-center justify-between px-1 text-xs font-semibold uppercase text-muted-foreground">
                {{ status.label }}
                <span class="rounded-full bg-background px-2 py-0.5 text-xs font-medium">{{ columns[status.key]?.length || 0 }}</span>
            </h2>

            <draggable
                v-model="columns[status.key]"
                :group="{ name: 'tasks' }"
                item-key="id"
                class="flex min-h-[300px] flex-1 flex-col gap-2"
                @change="(evt) => onColumnChange(evt, status.key)"
                ghost-class="drag-ghost"
                chosen-class="drag-chosen"
                drag-class="drag-active"
                animation="200"
            >
                <template #item="{ element: task }">
                    <div class="group cursor-move rounded-lg border bg-background p-3 shadow-sm transition hover:shadow-md">
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="flex-1 truncate text-sm font-medium">{{ task.name }}</h3>
                            <GripVertical class="h-4 w-4 text-muted-foreground opacity-0 transition-opacity group-hover:opacity-100" />
                        </div>
                        <p v-if="task.project?.name" class="mt-1 truncate text-xs text-muted-foreground">{{ task.project.name }}</p>
                        <Link
                            :href="route('task.view', task.id)"
                            class="mt-2 inline-block text-xs text-muted-foreground hover:text-foreground hover:underline"
                            @click.stop
                        >
                            {{ $t('Voir détails →') }}
                        </Link>
                    </div>
                </template>

                <template #footer>
                    <div v-if="columns[status.key]?.length === 0" class="rounded-lg border border-dashed py-8 text-center text-muted-foreground">
                        <Inbox class="mx-auto mb-2 h-8 w-8 opacity-50" />
                        <p class="text-sm">{{ $t('Aucune tâche') }}</p>
                        <p class="text-xs">{{ $t('Glissez une tâche ici') }}</p>
                    </div>
                </template>
            </draggable>
        </div>
    </div>
</template>

<style scoped>
.drag-ghost {
    opacity: 0.5;
    background: hsl(var(--accent));
}

.drag-chosen {
    box-shadow: 0 0 0 2px hsl(var(--ring));
}

.drag-active {
    transform: rotate(2deg);
    box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
}
</style>
