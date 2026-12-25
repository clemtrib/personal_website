<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Link } from '@inertiajs/vue3';
import { LoaderCircle } from 'lucide-vue-next';

/** Pied de formulaire : bouton d'enregistrement et retour à la liste. */
defineProps<{ label: string; processing?: boolean; disabled?: boolean; cancelHref?: string }>();
</script>

<template>
    <div class="flex flex-wrap items-center gap-2">
        <Button type="submit" :disabled="processing || disabled">
            <LoaderCircle v-if="processing" class="h-4 w-4 animate-spin" />
            {{ label }}
        </Button>
        <Button v-if="cancelHref" type="button" variant="secondary" as-child>
            <Link :href="cancelHref">{{ $t('Annuler') }}</Link>
        </Button>
    </div>
</template>
