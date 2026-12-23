<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { LoaderCircle, Plus, Send, X } from 'lucide-vue-next';

import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

/** Envoi par courriel d'un document finalisé, PDF en pièce jointe */
const props = defineProps<{ contractId: number; routePrefix: string; defaults: { to: string; cc: string[] }; signed?: boolean }>();
const open = defineModel<boolean>('open', { default: false });

const form = useForm({ to: props.defaults.to, cc: [...props.defaults.cc], message: '' });

function submit() {
    form.transform((d) => ({ ...d, cc: d.cc.map((c) => c.trim()).filter(Boolean) })).post(route(`${props.routePrefix}.send`, props.contractId), {
        preserveScroll: true,
        onSuccess: () => {
            open.value = false;
            form.reset('message');
        },
    });
}
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent>
            <DialogHeader>
                <DialogTitle>{{ $t('Envoyer par courriel') }}</DialogTitle>
                <DialogDescription>
                    {{
                        signed
                            ? $t('La version signée, avec son certificat, est jointe en PDF.')
                            : $t("Le document est joint en PDF. L'envoi est conservé dans l'historique.")
                    }}
                </DialogDescription>
            </DialogHeader>
            <form class="grid gap-3" @submit.prevent="submit">
                <div class="grid gap-1.5">
                    <Label for="send_to">{{ $t('Destinataire') }}</Label>
                    <Input id="send_to" v-model="form.to" type="email" required />
                    <InputError :message="form.errors.to" />
                </div>
                <div class="grid gap-1.5">
                    <Label>{{ $t('Copie (cc)') }}</Label>
                    <div v-for="(_, i) in form.cc" :key="i" class="flex gap-2">
                        <Input v-model="form.cc[i]" type="email" :aria-label="$t('Copie (cc)')" />
                        <Button type="button" size="icon" variant="ghost" :title="$t('Retirer')" @click="form.cc.splice(i, 1)"
                            ><X class="h-4 w-4"
                        /></Button>
                    </div>
                    <Button v-if="form.cc.length < 5" type="button" size="sm" variant="ghost" class="justify-self-start" @click="form.cc.push('')">
                        <Plus class="h-4 w-4" /> {{ $t('Ajouter une copie') }}
                    </Button>
                    <InputError :message="form.errors.cc || Object.entries(form.errors).find(([k]) => k.startsWith('cc.'))?.[1]" />
                </div>
                <div class="grid gap-1.5">
                    <Label for="send_message">{{ $t('Message (facultatif)') }}</Label>
                    <textarea
                        id="send_message"
                        v-model="form.message"
                        rows="3"
                        class="rounded-md border border-input bg-background px-3 py-2 text-sm"
                    />
                </div>
                <Button type="submit" :disabled="form.processing">
                    <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin" />
                    <Send v-else class="h-4 w-4" />
                    {{ $t('Envoyer') }}
                </Button>
            </form>
        </DialogContent>
    </Dialog>
</template>
