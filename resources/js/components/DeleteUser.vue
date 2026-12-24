<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { Download } from 'lucide-vue-next';
import { ref } from 'vue';

// Components
import HeadingSmall from '@/components/HeadingSmall.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

const passwordInput = ref<HTMLInputElement | null>(null);

const form = useForm({
    password: '',
});

const deleteUser = (e: Event) => {
    e.preventDefault();

    form.delete(route('profile.destroy'), {
        preserveScroll: true,
        onSuccess: () => closeModal(),
        onError: () => passwordInput.value?.focus(),
        onFinish: () => form.reset(),
    });
};

const closeModal = () => {
    form.clearErrors();
    form.reset();
};
</script>

<template>
    <div class="space-y-6">
        <HeadingSmall
            :title="$t('Exporter mes données')"
            :description="$t('Archive ZIP : factures et documents en PDF, factures, paiements et clients en CSV, profil en JSON.')"
        />
        <Button as="a" :href="route('profile.export')" variant="outline">
            <Download class="h-4 w-4" />
            {{ $t("Télécharger l'export") }}
        </Button>

        <HeadingSmall :title="$t('Supprimer le compte')" :description="$t('Fermer votre compte et couper l\'accès')" />
        <div class="space-y-4 rounded-lg border border-red-100 bg-red-50 p-4 dark:border-red-200/10 dark:bg-red-700/10">
            <div class="relative space-y-0.5 text-red-600 dark:text-red-100">
                <p class="font-medium">{{ $t('Warning') }}</p>
                <p class="text-sm">{{ $t('Please proceed with caution, this cannot be undone.') }}</p>
                <p class="text-sm">{{ $t("Téléchargez votre export avant de supprimer votre compte : vous n'y aurez plus accès ensuite.") }}</p>
            </div>
            <Dialog>
                <DialogTrigger as-child>
                    <Button variant="destructive">{{ $t('Supprimer le compte') }}</Button>
                </DialogTrigger>
                <DialogContent>
                    <form class="space-y-6" @submit="deleteUser">
                        <!-- Rappel de l'export, proposé dans le flux de suppression -->
                        <DialogHeader class="space-y-3">
                            <DialogTitle>{{ $t('Voulez-vous vraiment supprimer votre compte ?') }}</DialogTitle>
                            <DialogDescription>
                                {{
                                    $t(
                                        "Votre abonnement est annulé et l'accès coupé immédiatement. Vos factures, paiements et clients sont conservés 6 ans, durée de conservation légale des pièces comptables, puis effacés définitivement. Saisissez votre mot de passe pour confirmer.",
                                    )
                                }}
                            </DialogDescription>
                        </DialogHeader>

                        <a :href="route('profile.export')" class="inline-flex items-center gap-2 text-sm text-primary hover:underline">
                            <Download class="h-4 w-4" />
                            {{ $t("Télécharger l'export de mes données") }}
                        </a>

                        <div class="grid gap-2">
                            <Label for="password" class="sr-only">{{ $t('Mot de passe') }}</Label>
                            <Input
                                id="password"
                                type="password"
                                name="password"
                                ref="passwordInput"
                                v-model="form.password"
                                :placeholder="$t('Mot de passe')"
                            />
                            <InputError :message="form.errors.password" />
                        </div>

                        <DialogFooter>
                            <DialogClose as-child>
                                <Button variant="secondary" @click="closeModal"> {{ $t('Annuler') }} </Button>
                            </DialogClose>

                            <Button variant="destructive" :disabled="form.processing">
                                <button type="submit">{{ $t('Supprimer le compte') }}</button>
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </div>
    </div>
</template>
