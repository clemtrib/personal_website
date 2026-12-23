<script setup lang="ts">
import { Clock, Lock, PenLine } from 'lucide-vue-next';

import type { DocumentStatus } from '@/lib/legalDocuments';

/** Statut d'un document juridique : brouillon, finalisé, en attente de signature, signé */
defineProps<{ status: DocumentStatus; awaitingSignature?: boolean }>();
</script>

<template>
    <span
        v-if="status === 'signed'"
        class="inline-flex items-center gap-1 rounded-full bg-emerald-600 px-2 py-0.5 text-xs font-medium text-white dark:bg-emerald-500"
    >
        <PenLine class="h-3 w-3" /> {{ $t('Signé') }}
    </span>
    <span
        v-else-if="status === 'finalized' && awaitingSignature"
        class="inline-flex items-center gap-1 rounded-full bg-sky-100 px-2 py-0.5 text-xs font-medium text-sky-800 dark:bg-sky-900/40 dark:text-sky-300"
    >
        <Clock class="h-3 w-3" /> {{ $t('En attente de signature') }}
    </span>
    <span
        v-else-if="status === 'finalized'"
        class="inline-flex items-center gap-1 rounded-full bg-green-100 px-2 py-0.5 text-xs font-medium text-green-800 dark:bg-green-900/40 dark:text-green-300"
    >
        <Lock class="h-3 w-3" /> {{ $t('Finalisé') }}
    </span>
    <span v-else class="rounded-full bg-amber-100 px-2 py-0.5 text-xs font-medium text-amber-800 dark:bg-amber-900/40 dark:text-amber-300">{{
        $t('Brouillon')
    }}</span>
</template>
