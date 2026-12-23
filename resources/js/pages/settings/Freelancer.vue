<script setup lang="ts">
import { TransitionRoot } from '@headlessui/vue';
import { Head, useForm } from '@inertiajs/vue3';
import { QuillEditor } from '@vueup/vue-quill';
import '@vueup/vue-quill/dist/vue-quill.snow.css';
import axios from 'axios';
import { Contact, FileText, Loader2, LocateFixed, MapPin, UserRound } from 'lucide-vue-next';
import { computed, nextTick, ref, watch } from 'vue';

import HeadingSmall from '@/components/HeadingSmall.vue';
import InputError from '@/components/InputError.vue';
import LocationPicker from '@/components/map/LocationPicker.vue';
import SettingsTabs, { type SettingsTab } from '@/components/SettingsTabs.vue';
import Toast from '@/components/Toast.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import SettingsLayout from '@/layouts/settings/Layout.vue';
import { sanitizeSlug } from '@/lib/slug';
import { type BreadcrumbItem } from '@/types';

import { trans as t } from '@/composables/useTrans';
interface Props {
    status?: string;
    slug?: string | null;
    headline?: string | null;
    bio?: string | null;
    freelancer_location?: string | null;
    latitude?: number | null;
    longitude?: number | null;
    show_on_map?: boolean;
    profile_visible?: boolean;
    profile_formation?: string | null;
    profile_competences?: string | null;
    profile_experiences?: string | null;
    hourly_rate_min?: number | null;
    profile_photo_url?: string | null;
    public_email?: string | null;
    public_phone?: string | null;
    public_website?: string | null;
    public_linkedin?: string | null;
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [{ title: t('Répertoire freelance'), href: '/settings/freelancer' }];

const form = useForm({
    slug: props.slug ?? '',
    headline: props.headline ?? '',
    bio: props.bio ?? '',
    freelancer_location: props.freelancer_location ?? '',
    latitude: props.latitude ?? (null as number | null),
    longitude: props.longitude ?? (null as number | null),
    show_on_map: props.show_on_map ?? false,
    profile_visible: props.profile_visible ?? false,
    profile_formation: props.profile_formation ?? '',
    profile_competences: props.profile_competences ?? '',
    profile_experiences: props.profile_experiences ?? '',
    hourly_rate_min: props.hourly_rate_min ?? null,
    public_email: props.public_email ?? '',
    public_phone: props.public_phone ?? '',
    public_website: props.public_website ?? '',
    public_linkedin: props.public_linkedin ?? '',
});

// --- Photo ---
const photoInput = ref<HTMLInputElement | null>(null);
const photoPreview = ref<string | null>(props.profile_photo_url ?? null);
const photoForm = useForm({ photo: null as File | null });
const deletePhotoForm = useForm({});

function onPhotoSelected(event: Event) {
    const file = (event.target as HTMLInputElement).files?.[0];
    if (!file) return;
    photoForm.photo = file;
    photoPreview.value = URL.createObjectURL(file);
}

function submitPhoto() {
    if (!photoForm.photo) return;
    photoForm.post(route('freelancer.photo'), {
        forceFormData: true,
        onSuccess: () => {
            photoForm.reset();
        },
    });
}

function deletePhoto() {
    if (!confirm(t('Supprimer la photo de profil ?'))) return;
    deletePhotoForm.delete(route('freelancer.photo.delete'), {
        onSuccess: () => {
            photoPreview.value = null;
        },
    });
}

// --- Identifiant public : lettres, chiffres et tirets uniquement (corrigé à la saisie) ---
watch(
    () => form.slug,
    (value) => {
        const clean = sanitizeSlug(value ?? '');
        if (clean !== value) form.slug = clean;
    },
);

// --- Panneaux ---
const panels = computed<SettingsTab[]>(() => [
    { key: 'profile', label: t('Profil'), icon: UserRound, fields: ['slug', 'headline', 'profile_visible'] },
    { key: 'location', label: t('Localisation'), icon: MapPin, fields: ['freelancer_location', 'latitude', 'longitude', 'show_on_map'] },
    {
        key: 'presentation',
        label: t('Présentation'),
        icon: FileText,
        fields: ['bio', 'profile_formation', 'profile_competences', 'profile_experiences'],
    },
    {
        key: 'contact',
        label: t('Contact et tarif'),
        icon: Contact,
        fields: ['hourly_rate_min', 'public_email', 'public_phone', 'public_website', 'public_linkedin'],
    },
]);

const activePanel = ref('profile');
const tabs = ref<InstanceType<typeof SettingsTabs> | null>(null);
const picker = ref<InstanceType<typeof LocationPicker> | null>(null);

// Leaflet doit recalculer sa taille quand la carte redevient visible
watch(activePanel, (key) => {
    if (key === 'location') nextTick(() => picker.value?.refresh());
});

function submit() {
    form.patch(route('freelancer.update'), {
        preserveScroll: true,
        onError: (errors) => {
            const key = tabs.value?.firstWithErrors(errors);
            if (key) tabs.value?.open(key);
        },
    });
}

// --- Localisation : aperçu sur la carte ---
const locating = ref(false);
const locateError = ref<string | null>(null);

async function locate() {
    if (!form.freelancer_location.trim()) return;
    locating.value = true;
    locateError.value = null;
    try {
        const { data } = await axios.post(route('freelancer.geocode'), { location: form.freelancer_location });
        form.latitude = data.latitude;
        form.longitude = data.longitude;
    } catch (e: any) {
        locateError.value = e.response?.data?.message ?? t('Ville introuvable.');
    } finally {
        locating.value = false;
    }
}

function onPicked(position: { latitude: number; longitude: number }) {
    form.latitude = position.latitude;
    form.longitude = position.longitude;
}

function clearPosition() {
    form.latitude = null;
    form.longitude = null;
}
</script>

<template>
    <Toast />
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head :title="$t('Répertoire freelance')" />

        <SettingsLayout>
            <HeadingSmall
                :title="$t('Répertoire de travailleurs autonomes')"
                :description="$t('Renseignez ces informations et activez la visibilité pour apparaître dans le répertoire public de freelancers.')"
            />

            <form class="space-y-6" @submit.prevent="submit">
                <SettingsTabs ref="tabs" v-model="activePanel" :tabs="panels" :errors="form.errors" />

                <!-- Profil -->
                <section v-show="activePanel === 'profile'" role="tabpanel" class="space-y-6">
                    <label class="flex items-start gap-3 rounded-xl border p-4" for="profile_visible">
                        <input
                            id="profile_visible"
                            type="checkbox"
                            class="mt-0.5 h-4 w-4 rounded border-gray-300 text-primary focus:ring-primary"
                            v-model="form.profile_visible"
                        />
                        <span class="grid gap-1">
                            <span class="text-sm font-medium">{{ $t('Afficher mon profil dans le répertoire public') }}</span>
                            <span class="text-xs text-muted-foreground">{{
                                $t('Un identifiant public est nécessaire pour que votre profil soit accessible.')
                            }}</span>
                        </span>
                    </label>

                    <div class="rounded-xl border p-5">
                        <h3 class="mb-4 text-sm font-semibold">{{ $t('Photo de profil') }}</h3>
                        <div class="flex items-center gap-5">
                            <div class="flex h-20 w-20 flex-shrink-0 items-center justify-center overflow-hidden rounded-full bg-primary/10">
                                <img v-if="photoPreview" :src="photoPreview" :alt="$t('Photo de profil')" class="h-full w-full object-cover" />
                                <span v-else class="text-2xl font-bold text-primary">?</span>
                            </div>
                            <div class="flex flex-col gap-2">
                                <input
                                    ref="photoInput"
                                    type="file"
                                    accept="image/jpeg,image/png,image/webp"
                                    class="hidden"
                                    @change="onPhotoSelected"
                                />
                                <div class="flex gap-2">
                                    <Button type="button" variant="outline" size="sm" @click="photoInput?.click()">
                                        {{ $t('Choisir une photo') }}
                                    </Button>
                                    <Button v-if="photoForm.photo" type="button" size="sm" :disabled="photoForm.processing" @click="submitPhoto">
                                        {{ photoForm.processing ? $t('Envoi…') : $t('Enregistrer la photo') }}
                                    </Button>
                                    <Button
                                        v-if="photoPreview && !photoForm.photo"
                                        type="button"
                                        variant="destructive"
                                        size="sm"
                                        :disabled="deletePhotoForm.processing"
                                        @click="deletePhoto"
                                    >
                                        {{ $t('Supprimer') }}
                                    </Button>
                                </div>
                                <p class="text-xs text-muted-foreground">{{ $t('JPG, PNG ou WebP · max 2 Mo') }}</p>
                            </div>
                        </div>
                    </div>

                    <div class="grid gap-2">
                        <Label for="slug">{{ $t('Identifiant public (slug)') }}</Label>
                        <Input id="slug" v-model="form.slug" :placeholder="$t('ex. jean-dupont')" autocomplete="off" maxlength="100" />
                        <p class="text-xs text-muted-foreground">
                            {{ $t('Lettres, chiffres et tirets uniquement.') }}
                            {{ $t('URL de votre profil : /freelancers/') }}<strong>{{ form.slug || 'votre-slug' }}</strong>
                        </p>
                        <InputError :message="form.errors.slug" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="headline">{{ $t('Titre professionnel') }}</Label>
                        <Input id="headline" v-model="form.headline" :placeholder="$t('ex. Développeur web fullstack')" autocomplete="off" />
                        <InputError :message="form.errors.headline" />
                    </div>
                </section>

                <!-- Localisation -->
                <section v-show="activePanel === 'location'" role="tabpanel" class="space-y-6">
                    <div class="grid gap-2">
                        <Label for="freelancer_location">{{ $t('Ville / Région') }}</Label>
                        <div class="flex gap-2">
                            <Input
                                id="freelancer_location"
                                v-model="form.freelancer_location"
                                :placeholder="$t('ex. Montréal, QC')"
                                autocomplete="off"
                                @keydown.enter.prevent="locate"
                            />
                            <Button type="button" variant="outline" :disabled="locating || !form.freelancer_location.trim()" @click="locate">
                                <Loader2 v-if="locating" class="h-4 w-4 animate-spin" />
                                <LocateFixed v-else class="h-4 w-4" />
                                {{ $t('Localiser') }}
                            </Button>
                        </div>
                        <InputError :message="form.errors.freelancer_location || locateError || undefined" />
                    </div>

                    <label class="flex items-start gap-3 rounded-xl border p-4" for="show_on_map">
                        <input
                            id="show_on_map"
                            type="checkbox"
                            class="mt-0.5 h-4 w-4 rounded border-gray-300 text-primary focus:ring-primary"
                            v-model="form.show_on_map"
                        />
                        <span class="grid gap-1">
                            <span class="text-sm font-medium">{{ $t('Apparaître sur la carte du répertoire') }}</span>
                            <span class="text-xs text-muted-foreground">
                                {{
                                    $t(
                                        "Votre position est arrondie à environ 1 km (niveau de la ville) : votre adresse n'est jamais enregistrée ni affichée.",
                                    )
                                }}
                            </span>
                        </span>
                    </label>

                    <div class="grid gap-2">
                        <LocationPicker ref="picker" :latitude="form.latitude" :longitude="form.longitude" @update="onPicked" />
                        <div class="flex items-center justify-between gap-4 text-xs text-muted-foreground">
                            <span>{{ $t('Cliquez sur la carte ou déplacez le repère pour ajuster votre position.') }}</span>
                            <button
                                v-if="form.latitude !== null"
                                type="button"
                                class="shrink-0 underline hover:text-foreground"
                                @click="clearPosition"
                            >
                                {{ $t('Retirer le repère') }}
                            </button>
                        </div>
                        <InputError :message="form.errors.latitude || form.errors.longitude" />
                    </div>
                </section>

                <!-- Présentation -->
                <section v-show="activePanel === 'presentation'" role="tabpanel" class="space-y-6">
                    <div class="grid gap-2">
                        <Label for="bio">{{ $t('Présentation') }}</Label>
                        <textarea
                            id="bio"
                            class="mt-1 block w-full rounded-md border border-input bg-background px-3 py-2 text-sm shadow-sm placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring"
                            v-model="form.bio"
                            rows="4"
                            :placeholder="$t('Décrivez votre activité, vos expertises, votre approche...')"
                        />
                        <InputError :message="form.errors.bio" />
                    </div>

                    <div class="grid gap-2">
                        <Label
                            >{{ $t('Formation') }} <span class="text-xs text-muted-foreground">{{ $t('(facultatif)') }}</span></Label
                        >
                        <QuillEditor theme="snow" v-model:content="form.profile_formation" contentType="html" class="custom-quill-style" />
                        <InputError :message="form.errors.profile_formation" />
                    </div>

                    <div class="grid gap-2">
                        <Label
                            >{{ $t('Compétences') }} <span class="text-xs text-muted-foreground">{{ $t('(facultatif)') }}</span></Label
                        >
                        <QuillEditor theme="snow" v-model:content="form.profile_competences" contentType="html" class="custom-quill-style" />
                        <InputError :message="form.errors.profile_competences" />
                    </div>

                    <div class="grid gap-2">
                        <Label
                            >{{ $t('Expériences') }} <span class="text-xs text-muted-foreground">{{ $t('(facultatif)') }}</span></Label
                        >
                        <QuillEditor theme="snow" v-model:content="form.profile_experiences" contentType="html" class="custom-quill-style" />
                        <InputError :message="form.errors.profile_experiences" />
                    </div>
                </section>

                <!-- Contact et tarif -->
                <section v-show="activePanel === 'contact'" role="tabpanel" class="space-y-6">
                    <div class="grid gap-2">
                        <Label for="hourly_rate_min">{{ $t('Taux horaire minimum ($/h)') }}</Label>
                        <Input
                            id="hourly_rate_min"
                            type="number"
                            min="0"
                            v-model.number="form.hourly_rate_min"
                            :placeholder="$t('ex. 80')"
                            class="w-40"
                        />
                        <p v-if="form.hourly_rate_min" class="text-xs text-muted-foreground">
                            {{ $t('Affiché :') }}
                            <strong>{{ $t('À partir de :hourly_rate_min $ / heure', { hourly_rate_min: form.hourly_rate_min }) }}</strong>
                        </p>
                        <InputError :message="form.errors.hourly_rate_min" />
                    </div>

                    <div class="space-y-4 rounded-xl border p-5">
                        <h3 class="text-sm font-semibold">
                            {{ $t('Informations de contact') }}
                            <span class="text-xs font-normal text-muted-foreground">{{ $t('(optionnelles)') }}</span>
                        </h3>

                        <div class="grid gap-2">
                            <Label for="public_email">{{ $t('Courriel public') }}</Label>
                            <Input
                                id="public_email"
                                type="email"
                                v-model="form.public_email"
                                :placeholder="$t('ex. jean@example.com')"
                                autocomplete="off"
                            />
                            <InputError :message="form.errors.public_email" />
                        </div>

                        <div class="grid gap-2">
                            <Label for="public_phone">{{ $t('Téléphone') }}</Label>
                            <Input id="public_phone" v-model="form.public_phone" :placeholder="$t('ex. +1 514 000-0000')" autocomplete="off" />
                            <InputError :message="form.errors.public_phone" />
                        </div>

                        <div class="grid gap-2">
                            <Label for="public_website">{{ $t('Site web') }}</Label>
                            <Input id="public_website" v-model="form.public_website" placeholder="https://monsite.com" autocomplete="off" />
                            <InputError :message="form.errors.public_website" />
                        </div>

                        <div class="grid gap-2">
                            <Label for="public_linkedin">LinkedIn</Label>
                            <Input id="public_linkedin" v-model="form.public_linkedin" placeholder="https://linkedin.com/in/..." autocomplete="off" />
                            <InputError :message="form.errors.public_linkedin" />
                        </div>
                    </div>
                </section>

                <!-- Un seul enregistrement pour tous les panneaux -->
                <div class="sticky bottom-0 flex items-center gap-4 border-t bg-background/95 py-4 backdrop-blur">
                    <Button :disabled="form.processing">{{ $t('Enregistrer') }}</Button>
                    <TransitionRoot
                        :show="form.recentlySuccessful"
                        enter="transition ease-in-out"
                        enter-from="opacity-0"
                        leave="transition ease-in-out"
                        leave-to="opacity-0"
                    >
                        <p class="text-sm text-neutral-600">{{ $t('Enregistré.') }}</p>
                    </TransitionRoot>
                </div>
            </form>
        </SettingsLayout>
    </AppLayout>
</template>

<style scoped>
.custom-quill-style :deep(.ql-container) {
    min-height: 120px;
    border-radius: 0 0 6px 6px;
    font-size: 0.875rem;
}
.custom-quill-style :deep(.ql-toolbar) {
    border-radius: 6px 6px 0 0;
}
.dark .custom-quill-style :deep(.ql-toolbar),
.dark .custom-quill-style :deep(.ql-container) {
    background: #1f2937;
    border-color: #374151;
    color: #f9fafb;
}
.dark .custom-quill-style :deep(.ql-editor.ql-blank::before) {
    color: #6b7280;
}
.dark .custom-quill-style :deep(.ql-stroke) {
    stroke: #9ca3af;
}
.dark .custom-quill-style :deep(.ql-fill) {
    fill: #9ca3af;
}
</style>
