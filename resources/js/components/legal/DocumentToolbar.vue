<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { AlertTriangle, ArrowLeft, Copy, FileDown, LoaderCircle, Lock } from 'lucide-vue-next';
import { ref } from 'vue';

import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';

/** Barre d'actions d'un éditeur de document : statut, enregistrement, PDF, finalisation, duplication */
const props = defineProps<{
    form: { isDirty: boolean; processing: boolean };
    contract: { id: number; reference: string; status: 'draft' | 'finalized' };
    routePrefix: string;
    blanks: number;
    readonly: boolean;
    /** Raison qui empêche la finalisation (ex. aucune facture sélectionnée) */
    finalizeBlocked?: string | null;
    canFinalize?: boolean;
}>();

const emit = defineEmits<{ (e: 'save'): void }>();

const showFinalize = ref(false);
const finalizing = ref(false);

function finalize() {
    finalizing.value = true;
    router.post(
        route(`${props.routePrefix}.finalize`, props.contract.id),
        {},
        {
            preserveScroll: true,
            onFinish: () => {
                finalizing.value = false;
                showFinalize.value = false;
            },
        },
    );
}
</script>

<template>
    <div class="sticky top-0 z-20 flex flex-wrap items-center gap-2 border-b bg-background/95 px-4 py-2 backdrop-blur">
        <Link :href="route(routePrefix)" class="rounded p-2 hover:bg-accent" :title="$t('Retour à la liste')"><ArrowLeft class="h-4 w-4" /></Link>
        <span class="font-mono text-xs text-muted-foreground">{{ contract.reference }}</span>
        <span
            v-if="readonly"
            class="inline-flex items-center gap-1 rounded-full bg-green-100 px-2 py-0.5 text-xs font-medium text-green-800 dark:bg-green-900/40 dark:text-green-300"
        >
            <Lock class="h-3 w-3" /> {{ $t('Finalisé') }}
        </span>
        <span v-else class="rounded-full bg-amber-100 px-2 py-0.5 text-xs font-medium text-amber-800 dark:bg-amber-900/40 dark:text-amber-300">{{
            $t('Brouillon')
        }}</span>
        <span v-if="!readonly && blanks" class="inline-flex items-center gap-1 text-xs text-amber-700 dark:text-amber-400">
            <AlertTriangle class="h-3.5 w-3.5" /> {{ $t(':count champ(s) à compléter', { count: blanks }) }}
        </span>

        <div class="ml-auto flex flex-wrap items-center gap-2">
            <span v-if="!readonly && form.isDirty" class="text-xs text-muted-foreground">{{ $t('Modifications non enregistrées') }}</span>
            <Button v-if="!readonly" size="sm" :disabled="form.processing || !form.isDirty" @click="emit('save')">
                <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin" />
                {{ $t('Enregistrer') }}
            </Button>
            <Button
                as="a"
                :href="route(`${routePrefix}.pdf`, contract.id)"
                size="sm"
                variant="outline"
                :class="{ 'pointer-events-none opacity-50': form.isDirty }"
                :title="form.isDirty ? $t('Enregistrez avant de télécharger le PDF') : undefined"
            >
                <FileDown class="h-4 w-4" /> {{ $t('PDF') }}
            </Button>
            <Button
                v-if="!readonly"
                size="sm"
                variant="outline"
                :disabled="form.isDirty || canFinalize === false"
                :title="finalizeBlocked ?? undefined"
                @click="showFinalize = true"
            >
                <Lock class="h-4 w-4" /> {{ $t('Finaliser') }}
            </Button>
            <Button size="sm" variant="ghost" @click="router.post(route(`${routePrefix}.duplicate`, contract.id))"
                ><Copy class="h-4 w-4" /> {{ $t('Dupliquer') }}</Button
            >
        </div>
    </div>

    <Dialog v-model:open="showFinalize">
        <DialogContent>
            <DialogHeader>
                <DialogTitle>{{ $t('Finaliser le document ?') }}</DialogTitle>
                <DialogDescription>{{ $t("Un document finalisé n'est plus modifiable. Vous pourrez toujours le dupliquer.") }}</DialogDescription>
            </DialogHeader>
            <p v-if="blanks" class="flex gap-2 rounded-md bg-amber-50 p-3 text-sm text-amber-900 dark:bg-amber-950/40 dark:text-amber-200">
                <AlertTriangle class="h-4 w-4 shrink-0" />
                {{ $t('Il reste :count champ(s) à compléter entre crochets [ … ].', { count: blanks }) }}
            </p>
            <DialogFooter>
                <Button variant="outline" @click="showFinalize = false">{{ $t('Annuler') }}</Button>
                <Button :disabled="finalizing" @click="finalize">
                    <LoaderCircle v-if="finalizing" class="h-4 w-4 animate-spin" />
                    {{ blanks ? $t('Finaliser quand même') : $t('Finaliser') }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
