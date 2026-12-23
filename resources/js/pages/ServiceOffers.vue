<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import axios from 'axios';
import { CirclePlus, ExternalLink, Eye, EyeOff, LoaderCircle, Pencil, Eraser, Sparkles, Star, GripVertical } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';
import draggable from 'vuedraggable';
import DeleteModale from '../components/DeleteModale.vue';
import Toast from '../components/Toast.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { serviceOfferIcon, type ServiceOffer } from '@/lib/serviceOffers';

import { trans as t } from '@/composables/useTrans';
const props = defineProps<{
    offers: ServiceOffer[];
    settings: { services_title: string | null; services_intro: string | null; daily_rate: number | null };
    default_title: string;
    default_daily_rate: number | null;
    public_url: string | null;
}>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'CRM' }, { title: t('Offres de service'), href: '/dashboard/service-offers/list' }];

const page = usePage();

// --- Paramètres de la section ---
const settingsForm = useForm({
    services_title: props.settings.services_title ?? '',
    services_intro: props.settings.services_intro ?? '',
    daily_rate: props.settings.daily_rate ?? ('' as number | string),
});

const saveSettings = () => {
    settingsForm
        .transform((data) => ({ ...data, daily_rate: data.daily_rate === '' ? null : Number(data.daily_rate) }))
        .patch(route('service-offers.settings'), { preserveScroll: true });
};

// --- Liste ---
const offersList = ref<ServiceOffer[]>([...props.offers]);
watch(
    () => props.offers,
    (value) => (offersList.value = [...value]),
);

const updateOrder = async () => {
    try {
        await axios.post(route('service-offers.reorder'), {
            offers: offersList.value.map((offer, index) => ({ id: offer.id, order: index + 1 })),
        });
    } catch (error) {
        console.error("Erreur lors de la mise à jour de l'ordre des offres", error);
    }
};

const toggleVisibility = (offer: ServiceOffer) => {
    router.patch(route('service-offers.toggleVisibility', offer.id), {}, { preserveScroll: true });
};

const addingSuggestions = ref(false);
const addSuggestions = () => {
    addingSuggestions.value = true;
    router.post(route('service-offers.suggestions'), {}, { preserveScroll: true, onFinish: () => (addingSuggestions.value = false) });
};

const showDeleteModal = ref(false);
const objectIdToDelete = ref<number | null>(null);
const openDeleteModal = (id: number) => {
    objectIdToDelete.value = id;
    showDeleteModal.value = true;
};
const closeDeleteModal = () => {
    showDeleteModal.value = false;
    objectIdToDelete.value = null;
};

const visibleCount = computed(() => offersList.value.filter((o) => o.is_visible).length);
</script>

<template>
    <Toast :flash="page.props.flash" />
    <Head :title="$t('Offres de service')" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-col gap-4 p-4">
            <!-- Paramètres -->
            <div class="rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border">
                <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-xl font-bold">{{ $t('Section « Offres de service »') }}</h2>
                    <a v-if="public_url" :href="public_url" target="_blank" class="flex items-center gap-1 text-sm text-primary hover:underline">
                        <ExternalLink class="h-4 w-4" /> {{ $t('Voir la page publique') }}
                    </a>
                    <p v-else class="text-sm text-muted-foreground">
                        {{ $t('Vos offres s\'afficheront sur votre profil public une fois celui-ci activé (') }}<Link :href="route('freelancer.edit')" class="text-primary hover:underline">{{ $t('Paramètres › Profil freelance') }}</Link>).
                    </p>
                </div>

                <form class="grid gap-4 md:grid-cols-2" @submit.prevent="saveSettings">
                    <div class="grid gap-2">
                        <Label for="services_title">{{ $t('Titre de la section') }}</Label>
                        <Input id="services_title" v-model="settingsForm.services_title" maxlength="100" :placeholder="default_title" />
                        <InputError :message="settingsForm.errors.services_title" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="daily_rate">{{ $t('TJM (CAD / jour)') }}</Label>
                        <Input
                            id="daily_rate"
                            type="number"
                            min="1"
                            step="1"
                            v-model="settingsForm.daily_rate"
                            :placeholder="default_daily_rate ? $t(':rate (valeur par défaut)', { rate: default_daily_rate }) : $t('Ex. 600')"
                        />
                        <p class="text-xs text-muted-foreground">
                            {{ $t('Affiché avec vos offres') }}<span v-if="default_daily_rate"> {{ $t('et dans la section TJM du portfolio. Laissez vide pour utiliser la valeur par défaut (:default_daily_rate CAD)', { default_daily_rate: default_daily_rate }) }}</span>.
                        </p>
                        <InputError :message="settingsForm.errors.daily_rate" />
                    </div>
                    <div class="grid gap-2 md:col-span-2">
                        <Label for="services_intro">{{ $t('Introduction (optionnel)') }}</Label>
                        <Textarea id="services_intro" v-model="settingsForm.services_intro" maxlength="500" rows="2" :placeholder="$t('Ex. Trois façons de travailler ensemble, selon votre besoin.')" />
                        <InputError :message="settingsForm.errors.services_intro" />
                    </div>
                    <div class="md:col-span-2">
                        <Button type="submit" :disabled="settingsForm.processing">
                            <LoaderCircle v-if="settingsForm.processing" class="h-4 w-4 animate-spin" />
                            {{ $t('Enregistrer') }}
                        </Button>
                    </div>
                </form>
            </div>

            <!-- Actions -->
            <div class="flex flex-wrap items-center gap-2 rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
                <Link :href="route('service-offers.create')" class="flex items-center gap-x-3 rounded-lg px-3 py-2 text-sm font-medium hover:bg-accent">
                    <CirclePlus /> <span>{{ $t('Ajouter une offre') }}</span>
                </Link>
                <button
                    type="button"
                    class="flex items-center gap-x-2 rounded-lg px-3 py-2 text-sm font-medium hover:bg-accent disabled:opacity-50"
                    :disabled="addingSuggestions"
                    @click="addSuggestions"
                >
                    <Sparkles class="h-5 w-5" /> <span>{{ $t('Ajouter les offres suggérées') }}</span>
                </button>
            </div>

            <!-- Liste -->
            <div class="rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border">
                <div class="mb-4 flex items-baseline justify-between">
                    <h2 class="text-2xl font-bold">{{ $t('Offres') }}</h2>
                    <span class="text-sm text-muted-foreground">{{ $t(':visible_count publiée(s) · glissez pour réordonner', { visible_count: visibleCount }) }}</span>
                </div>

                <div v-if="!offersList.length" class="rounded-lg border border-dashed p-8 text-center text-muted-foreground">
                    <p class="mb-4">{{ $t('Aucune offre pour le moment.') }}</p>
                    <Button type="button" :disabled="addingSuggestions" @click="addSuggestions">
                        <Sparkles class="h-4 w-4" /> {{ $t('Commencer avec les offres suggérées') }}
                    </Button>
                </div>

                <draggable v-else v-model="offersList" item-key="id" handle=".drag-handle" class="space-y-4" ghost-class="ghost-class" @end="updateOrder">
                    <template #item="{ element: offer }">
                        <div class="rounded-lg bg-white p-4 shadow dark:bg-gray-800" :class="{ 'opacity-60': !offer.is_visible }">
                            <div class="flex items-start gap-3">
                                <GripVertical class="drag-handle mt-1 h-5 w-5 cursor-grab text-muted-foreground" />
                                <component :is="serviceOfferIcon(offer.icon)" class="mt-1 h-5 w-5 text-green-500" />
                                <div class="flex-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <h3 class="text-lg font-semibold">{{ offer.title }}</h3>
                                        <span v-if="offer.is_featured" class="flex items-center gap-1 rounded-full bg-amber-100 px-2 py-0.5 text-xs text-amber-800 dark:bg-amber-900/40 dark:text-amber-200">
                                            <Star class="h-3 w-3" /> {{ $t('En vedette') }}
                                        </span>
                                        <span
                                            class="rounded-full px-2 py-0.5 text-xs"
                                            :class="offer.is_visible ? 'bg-green-100 text-green-800 dark:bg-green-900/40 dark:text-green-200' : 'bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-300'"
                                        >
                                            {{ offer.is_visible ? $t('Publiée') : $t('Brouillon') }}
                                        </span>
                                    </div>
                                    <p v-if="offer.audience" class="text-sm text-muted-foreground">{{ $t('Pour : :audience', { audience: offer.audience }) }}</p>
                                    <p class="mt-1 text-sm">{{ offer.summary }}</p>
                                </div>
                            </div>
                            <div class="mt-4 flex flex-wrap gap-2">
                                <Link :href="route('service-offers.edit', offer.id)" class="flex items-center gap-2 rounded-lg bg-blue-100 px-3 py-2 text-sm transition hover:bg-blue-200 dark:bg-blue-900/30 dark:hover:bg-blue-900/50">
                                    <Pencil class="h-4 w-4" /> {{ $t('Modifier') }}
                                </Link>
                                <button
                                    type="button"
                                    class="flex items-center gap-2 rounded-lg bg-gray-100 px-3 py-2 text-sm transition hover:bg-gray-200 dark:bg-gray-700 dark:hover:bg-gray-600"
                                    @click="toggleVisibility(offer)"
                                >
                                    <component :is="offer.is_visible ? EyeOff : Eye" class="h-4 w-4" />
                                    {{ offer.is_visible ? $t('Masquer') : $t('Publier') }}
                                </button>
                                <button
                                    type="button"
                                    class="flex items-center gap-2 rounded-lg bg-red-100 px-3 py-2 text-sm transition hover:bg-red-200 dark:bg-red-900/30 dark:hover:bg-red-900/50"
                                    @click="openDeleteModal(offer.id)"
                                >
                                    <Eraser class="h-4 w-4" /> {{ $t('Supprimer') }}
                                </button>
                            </div>
                        </div>
                    </template>
                </draggable>
            </div>
        </div>

        <DeleteModale :show="showDeleteModal" :object-id="objectIdToDelete" @close="closeDeleteModal" action-form="service-offers.destroy" />
    </AppLayout>
</template>
