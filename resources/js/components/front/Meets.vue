<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useForm, usePage } from '@inertiajs/vue3';
import '@vuepic/vue-datepicker/dist/main.css';
import axios from 'axios';
import gsap from 'gsap';
import { Calendar, CalendarCheck2, CalendarX2, Clock, Link, LoaderCircle } from 'lucide-vue-next';
import { computed, nextTick, onMounted, ref, watch } from 'vue';

const props = defineProps<{
    readyToLoad: boolean;
    meetings: string[];
    googleauth: {
        google_email: string;
        google_name: string;
        google_picture: string;
    };
    googleauthurl: string;
    usermeet?: {
        start_datetime: string;
        end_datetime: string;
    } | null;
}>();

const form = useForm({
    summary: '',
    timeslot_id: null,
    recaptcha_token: '',
});

const page = usePage();
const successMeeting = computed(() => page.props.flash?.success_meeting);
const failureMeeting = computed(() => page.props.flash?.failure_meeting);
const failureMeetingLink = computed(() => page.props.flash?.failure_meeting_link);
const confirmedMeeting = computed(() => page.props.flash?.confirmed_meeting);

const selectedDate = ref<Date | null>(null);
const timeslots = ref<any[]>([]);
const selectedTimeslotId = ref<number | null>(null);
const siteKey = import.meta.env.VITE_RECAPTCHA_SITE_KEY;
const formKey = ref(0);
const timeslotContainer = ref(null);
const formContainer = ref(null);
const confirmedSlot = ref<{ start: string; end: string } | null>(null);

/* Calendrier : clic sur une date */

const handleDateClick = async ({ date }) => {
    selectedDate.value = date;
    selectedTimeslotId.value = null;
    timeslots.value = [];

    try {
        const response = await axios.get(`/api/spa/timeslots/${date.toISOString().split('T')[0]}`);
        timeslots.value = response.data;

        nextTick(() => {
            if (timeslotContainer.value) {
                gsap.fromTo(timeslotContainer.value, { opacity: 0, y: 20 }, { opacity: 1, y: 0, duration: 0.6 });
            }
        });
    } catch (error) {
        console.error('Erreur lors du chargement des créneaux', error);
    }
};

const selectTimeslot = (id: number) => {
    selectedTimeslotId.value = id;
    form.timeslot_id = id;

    nextTick(() => {
        if (formContainer.value) {
            setupGsapAnimations();
            gsap.fromTo(formContainer.value, { opacity: 0, y: 20 }, { opacity: 1, y: 0, duration: 0.6 });
        }
    });
};

/* Highlight des dates dans le calendrier */
/* /!\ L'utilisateur peut changer de mois */
const attrs = computed(() => {
  if (!props.meetings?.length) return [];
  const parsedDates = props.meetings.map(date => {
    const [year, month, day] = date.split('-').map(Number);
    return new Date(year, month - 1, day);
  });
  return [{ highlight: 'green', dates: parsedDates }];
});


onMounted(() => {

    /* Ancre pour revenir sur le formulaire après la redirection de l'authentification Google */
    if (window.location.hash) {
        nextTick(() => {
            const el = document.querySelector(window.location.hash);
            if (el) {
                el.scrollIntoView({ behavior: 'smooth' });
            }
        });
    }
});

/* Animation sur les champs et les boutons */
watch(
    () => props.readyToLoad,
    (newVal) => {
        if (newVal) {
            nextTick(() => {
                setupGsapAnimations();
            });
        }
    },
);

function setupGsapAnimations() {
    const fields = document.querySelectorAll('.gsap-hover');
    fields.forEach((el) => {
        el.addEventListener('mouseenter', () => {
            gsap.to(el, {
                scale: 1.03,
                boxShadow: '0 6px 18px rgba(100, 255, 218, 0.4)',
                duration: 0.3,
                ease: 'power2.out',
            });
        });
        el.addEventListener('mouseleave', () => {
            gsap.to(el, {
                scale: 1,
                boxShadow: '0 0 0 rgba(0,0,0,0)',
                duration: 0.3,
                ease: 'power2.out',
            });
        });
    });
}

const hasGoogleToken = computed(() => page.props.googleToken !== null);

/* Soumission du Form */
const submit = async () => {
    if (!form.timeslot_id) {
        console.log('Veuillez sélectionner un créneau horaire.');
        return;
    }

    const token = await window.grecaptcha.execute(siteKey, { action: 'submit' });
    form.recaptcha_token = token;

    form.put(route('meets.book', { timeslot: form.timeslot_id }), {
        preserveScroll: true,
        onSuccess: () => {
            const selectedSlot = timeslots.value.find((slot) => slot.id === selectedTimeslotId.value);
            if (selectedSlot) {
                confirmedSlot.value = {
                    start: selectedSlot.start_datetime,
                    end: selectedSlot.end_datetime,
                };
            }
        },
        onFinish: () => {
            console.log('finish');
            selectedDate.value = null;
            selectedTimeslotId.value = null;
            timeslots.value = [];
            form.summary = '';
            form.timeslot_id = null;
            form.reset('summary', 'timeslot_id');
            formKey.value++;
        },
    });
};
</script>

<template>
    <section id="meets" v-if="props.readyToLoad && props.meetings?.length" class="bg-[var(--pf-bg)] px-6 py-20 text-[var(--pf-text)]" data-aos="fade-bottom">
        <h2 class="mb-10 inline-block border-b-2 border-[var(--pf-accent)] text-3xl font-bold">{{ $t('Prendre rendez-vous') }}</h2>

        <!-- L'utilisateur a déjà rendez-vous prochainement, il ne peut pas en programer un autre -->
        <template v-if="props.usermeet">
            <h3 class="mb-2 flex w-full justify-center text-lg">
                {{ $t('Bonjour') }}<span class="font-semibold">{{ props.googleauth?.google_name }}</span
                >,<br />
            </h3>
            <p class="mb-2 flex w-full justify-center">{{ $t('Nous avons déjà une rencontre programmée.') }}</p>
            <p class="flex w-full justify-center pb-10 pt-10"><CalendarCheck2 :size="40" /></p>
            <p class="flex w-full flex-col items-center gap-2 text-[var(--pf-heading)]">
                <span v-if="props.usermeet.start_datetime" class="flex items-center justify-center gap-2">
                    <Calendar :size="16" />
                    <span>{{ new Date(props.usermeet.start_datetime).toLocaleDateString() }}</span>
                </span>
                <span v-if="props.usermeet.start_datetime" class="flex items-center justify-center gap-2">
                    <Clock :size="16" />
                    <span
                        >{{ new Date(props.usermeet.start_datetime).toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit' }) }} –
                        {{ new Date(props.usermeet.end_datetime).toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit' }) }}</span
                    >
                </span>
                <span v-if="props.usermeet.link" class="flex items-center justify-center gap-2">
                    <Link :size="16" />
                    <a :href="props.usermeet.link" class="text-[var(--pf-accent)] hover:underline" target="_blank"> Google Meet </a>
                </span>
            </p>
        </template>

        <!-- Message de confirmation -->
        <template v-else-if="successMeeting">
            <div class="mt-2 flex flex-col items-center gap-4 text-center text-lg text-[var(--pf-accent)]">
                <p class="w-full" v-html="successMeeting"></p>
                <p class="flex w-full justify-center pb-10 pt-10"><CalendarCheck2 :size="40" /></p>
                <p v-if="confirmedMeeting" class="flex w-full flex-col items-center gap-2 text-[var(--pf-heading)]">
                    <span class="flex items-center justify-center gap-2">
                        <Calendar :size="16" />
                        <span>{{ confirmedMeeting.date }}</span>
                    </span>
                    <span class="flex items-center justify-center gap-2">
                        <Clock :size="16" />
                        <span>{{ confirmedMeeting.start }} – {{ confirmedMeeting.end }}</span>
                    </span>
                    <span class="flex items-center justify-center gap-2">
                        <Link :size="16" />
                        <a :href="confirmedMeeting.link" class="text-[var(--pf-accent)] hover:underline" target="_blank"> Google Meet </a>
                    </span>
                </p>
                <p></p>
            </div>
        </template>

        <!-- Message de d'erreur -->
        <template v-else-if="failureMeeting">
            <div class="mt-2 justify-center gap-4 text-center text-lg text-red-400">
                <p class="w-full">{{ failureMeeting }}</p>
                <p class="flex w-full justify-center pb-10 pt-10">
                    <CalendarX2 :size="40" />
                </p>
                <!-- Si la session est expirée, on affiche le bouton pour se reconnecter -->
                <div v-if="failureMeetingLink" class="mt-4">
                    <a
                        :href="failureMeetingLink"
                        class="rounded border border-[var(--pf-accent)] bg-[var(--pf-surface)] px-4 py-2 text-[var(--pf-heading)] transition-all duration-200 hover:bg-[var(--pf-accent-soft)]"
                    >
                        {{ $t('S\'identifier avec Google') }}
                    </a>
                </div>
            </div>
        </template>

        <!-- Contenu normal (calendrier + formulaire) -->

        <!-- Grille -->
        <div v-else class="grid grid-cols-1 items-start gap-6 md:grid-cols-3">
            <!-- Colonne calendrier (1/3) -->
            <div class="flex w-full justify-center">
                <VCalendar :min-date="new Date()" :attributes="attrs" :is-dark="true" @dayclick="handleDateClick" />
            </div>

            <!-- Colonne créneaux + formulaire (2/3) -->
            <div class="space-y-6 md:col-span-2">
                <template v-if="props.googleauth">
                    <!-- Créneaux -->
                    <div ref="timeslotContainer" class="w-full">
                        <h3 class="mb-2 text-lg font-semibold" v-if="selectedDate">{{ $t('Plages horaire disponibles :') }}</h3>
                        <div v-if="timeslots.length" class="flex flex-wrap gap-2">
                            <button
                                v-for="slot in timeslots"
                                :key="slot.id"
                                @click="selectTimeslot(slot.id)"
                                class="rounded border px-4 py-2 font-mono transition-all duration-200"
                                :class="[
                                    selectedTimeslotId === slot.id
                                        ? 'border-[var(--pf-accent)] bg-[var(--pf-accent)] text-[var(--pf-on-accent)]'
                                        : 'border-[var(--pf-accent)] bg-[var(--pf-surface)] text-[var(--pf-heading)] hover:bg-[var(--pf-accent-soft)]',
                                ]"
                            >
                                {{ new Date(slot.start_datetime).toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit' }) }}
                                -
                                {{ new Date(slot.end_datetime).toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit' }) }}
                            </button>
                        </div>

                        <!-- Aucune plage horaire n'est disponible -->
                        <p v-else-if="selectedDate" class="text-[var(--pf-muted)]">{{ $t('Aucune plage horaire disponible pour cette date.') }}</p>

                        <!-- L'utilisateur est connecté et peut choisir une plage horaire -->
                        <template v-else>
                            <h3 class="mb-2 text-lg font-semibold">{{ $t(':google_email est identifié.', { google_email: props.googleauth?.google_email }) }}</h3>
                            <p class="text-[var(--pf-muted)]">{{ $t('Choisir une date dans le calendrier.') }}</p>
                        </template>
                    </div>

                    <!-- Formulaire -->
                    <form
                        :key="formKey"
                        v-if="selectedTimeslotId && !successMeeting"
                        ref="formContainer"
                        @submit.prevent="submit"
                        class="grid w-full max-w-full gap-4"
                    >
                        <div>
                            <p class="w-full rounded border border-[var(--pf-accent)] bg-[var(--pf-surface)] p-2 text-[var(--pf-heading)]">{{ props.googleauth?.google_name }}</p>
                        </div>

                        <div>
                            <p class="w-full rounded border border-[var(--pf-accent)] bg-[var(--pf-surface)] p-2 text-[var(--pf-heading)]">{{ props.googleauth?.google_email }}</p>
                        </div>

                        <div>
                            <Input
                                id="summary"
                                type="text"
                                required
                                v-model="form.summary"
                                :placeholder="$t('Objet de la rencontre')"
                                class="gsap-hover w-full rounded border border-[var(--pf-accent)] bg-[var(--pf-surface)] p-2 text-[var(--pf-heading)]"
                            />
                            <InputError :message="form.errors.summary" />
                        </div>

                        <Button
                            type="submit"
                            class="gsap-hover mt-2 w-full rounded bg-[var(--pf-accent)] px-4 py-2 text-[var(--pf-on-accent)] transition hover:brightness-110"
                            :disabled="form.processing"
                        >
                            <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin" />
                            <span v-else>{{ $t('Envoyer') }}</span>
                        </Button>
                    </form>
                </template>

                <template v-else>
                    <h3 class="mb-2 text-lg font-semibold">{{ $t('Envie de faire connaissance ?') }}</h3>
                    <p>
                        {{ $t('Utilisez le calendrier pour planifier une rencontre.') }}<br />
                        {{ $t('Une seule plage horaire peut être réservée par personne.') }}<br />
                        {{ $t('L’identification via Google est requise.') }}<br />
                        {{ $t('Une invitation Google Meet vous sera automatiquement envoyée avec le lien de connexion pour le jour et l’heure choisis.') }}
                    </p>
                    <p class="italic">{{ $t('Les horaires affichés sont ceux du fuseau de Montréal.') }}<br />&nbsp;</p>
                    <a
                        :href="googleauthurl"
                        class="rounded border border-[var(--pf-accent)] bg-[var(--pf-surface)] px-4 py-2 text-[var(--pf-heading)] transition-all duration-200 hover:bg-[var(--pf-accent-soft)]"
                    >
                        {{ $t('S\'identifier avec Google') }}
                    </a>
                </template>
            </div>
        </div>
    </section>
</template>
