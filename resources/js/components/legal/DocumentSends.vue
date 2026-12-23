<script setup lang="ts">
import { History } from 'lucide-vue-next';

import { formatDateTime } from '@/composables/useFormat';
import { trans as t } from '@/composables/useTrans';
import type { DocumentSendRow } from '@/lib/legalDocuments';

/** Historique des courriels envoyés pour un document */
defineProps<{ sends: DocumentSendRow[] }>();

const kinds: Record<DocumentSendRow['kind'], string> = {
    document: t('Document envoyé'),
    signature_request: t('Demande de signature'),
    signed_copy: t('Copie signée'),
};
</script>

<template>
    <section v-if="sends.length" class="rounded-xl border bg-card p-4 text-sm">
        <h2 class="flex items-center gap-2 font-semibold"><History class="h-4 w-4" /> {{ $t('Historique des envois') }}</h2>
        <ol class="mt-3 grid gap-2">
            <li v-for="s in sends" :key="s.id" class="border-l-2 border-muted pl-3">
                <p class="font-medium">{{ kinds[s.kind] ?? s.kind }}</p>
                <p class="break-all text-xs text-muted-foreground">
                    {{ s.to }}<template v-if="s.cc"> · cc {{ s.cc }}</template>
                </p>
                <p class="text-xs text-muted-foreground">{{ formatDateTime(s.created_at) }}</p>
            </li>
        </ol>
    </section>
</template>
