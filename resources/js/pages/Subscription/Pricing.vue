<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import AuthLayout from '@/layouts/AuthLayout.vue';
import { type BreadcrumbItem, type SharedData } from '@/types';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import gsap from 'gsap';
import { Check, CreditCard, Zap } from 'lucide-vue-next';
import { computed, onMounted, onUnmounted, ref } from 'vue';

import { trans as t } from '@/composables/useTrans';
const props = defineProps<{
    isSubscribed: boolean;
    trialDaysLeft: number | null;
    plan: string | null;
    plans: Array<{
        id: string;
        name: string;
        interval: string;
        price: number;
        key: 'monthly' | 'annual';
        features: string[];
    }>;
}>();

const page = usePage<SharedData>();
const isAuthenticated = computed(() => !!page.props.auth?.user);

const breadcrumbs: BreadcrumbItem[] = [{ title: t('Abonnement'), href: route('subscription.pricing') }, { title: t('Tarifs') }];

const form = useForm({ plan: '' });

function subscribe(plan: string) {
    form.plan = plan;
    form.post(route('subscription.checkout'));
}

const plansRef = ref<HTMLElement | null>(null);
let ctx: gsap.Context | null = null;

onMounted(() => {
    ctx = gsap.context(() => {
        if (plansRef.value) {
            gsap.from(plansRef.value.querySelectorAll('[data-plan]'), {
                opacity: 0,
                y: 24,
                duration: 0.5,
                stagger: 0.12,
                ease: 'power2.out',
            });
        }
    });
});

onUnmounted(() => {
    ctx?.revert();
    ctx = null;
});
</script>

<template>
    <Head :title="$t('Tarifs')" />

    <component
        :is="isAuthenticated ? AppLayout : AuthLayout"
        :breadcrumbs="breadcrumbs"
        :title="$t('Tarifs')"
        :description="$t('Choisissez le plan adapté à votre activité freelance.')"
    >
        <div class="flex flex-col gap-6 p-6">
            <div v-if="isSubscribed" class="rounded-xl border border-green-500/30 bg-green-500/10 p-4">
                <p class="flex items-center gap-2 font-medium text-green-400">
                    <Check class="h-4 w-4" />
                    {{ $t('Votre abonnement est actif.') }}
                    <a :href="route('subscription.portal')" class="underline hover:text-green-300">{{ $t('Gérer mon abonnement') }}</a>
                </p>
            </div>

            <div v-else-if="trialDaysLeft !== null" class="rounded-xl border border-yellow-500/30 bg-yellow-500/10 p-4">
                <p class="flex items-center gap-2 font-medium text-yellow-400">
                    <Zap class="h-4 w-4" />
                    {{ $t("Période d'essai : il vous reste") }} <strong>{{ $tc(':count jour|:count jours', trialDaysLeft) }}</strong
                    >{{ $t(". Souscrivez avant la fin pour garder l'accès.") }}
                </p>
            </div>

            <div class="text-center">
                <h1 class="text-3xl font-bold tracking-tight">{{ $t('Choisissez votre plan') }}</h1>
                <p class="mt-2 text-muted-foreground">
                    {{ $t('Accédez à tous les outils dont vous avez besoin pour gérer votre activité freelance.') }}
                </p>
            </div>

            <div ref="plansRef" class="mx-auto grid w-full max-w-3xl gap-6 md:grid-cols-2">
                <div
                    v-for="plan in plans"
                    :key="plan.id"
                    data-plan
                    class="relative flex flex-col gap-4 rounded-xl border p-6 transition-all duration-300 hover:-translate-y-1 hover:shadow-lg"
                    :class="plan.interval === 'year' ? 'border-primary shadow-lg' : 'border-sidebar-border/70 dark:border-sidebar-border'"
                >
                    <div v-if="plan.interval === 'year'" class="absolute -top-3 left-1/2 -translate-x-1/2">
                        <span class="flex items-center gap-1 rounded-full bg-primary px-3 py-1 text-xs font-semibold text-primary-foreground">
                            <Zap class="h-3 w-3" /> {{ $t('Meilleure valeur') }}
                        </span>
                    </div>

                    <div>
                        <h2 class="text-xl font-semibold">{{ plan.name }}</h2>
                        <p class="text-sm text-muted-foreground">
                            {{ plan.interval === 'month' ? $t('Facturation mensuelle') : $t('Facturation annuelle') }}
                        </p>
                    </div>

                    <div class="flex items-baseline gap-1">
                        <span class="text-4xl font-bold">{{ plan.price }}$</span>
                        <span class="text-muted-foreground">/ {{ plan.interval === 'month' ? 'mois' : 'an' }}</span>
                    </div>

                    <ul class="flex flex-1 flex-col gap-2">
                        <li v-for="feature in plan.features" :key="feature" class="flex items-center gap-2 text-sm">
                            <Check class="h-4 w-4 flex-shrink-0 text-green-400" />
                            {{ feature }}
                        </li>
                    </ul>

                    <template v-if="isAuthenticated">
                        <button
                            :disabled="form.processing || isSubscribed"
                            @click="subscribe(plan.key)"
                            class="mt-2 flex w-full items-center justify-center gap-2 rounded-lg px-4 py-2 font-medium transition-colors"
                            :class="
                                plan.interval === 'year'
                                    ? 'bg-primary text-primary-foreground hover:bg-primary/90 disabled:opacity-50'
                                    : 'border border-sidebar-border/70 hover:bg-accent disabled:opacity-50'
                            "
                        >
                            <CreditCard class="h-4 w-4" />
                            {{ isSubscribed ? $t('Déjà abonné') : $t('Commencer') }}
                        </button>
                    </template>
                    <template v-else>
                        <Link
                            href="/register"
                            class="mt-2 flex w-full items-center justify-center gap-2 rounded-lg px-4 py-2 font-medium transition-colors"
                            :class="
                                plan.interval === 'year'
                                    ? 'bg-primary text-primary-foreground hover:bg-primary/90'
                                    : 'border border-sidebar-border/70 hover:bg-accent'
                            "
                        >
                            <CreditCard class="h-4 w-4" />
                            {{ $t('Créer un compte — 14 jours gratuits') }}
                        </Link>
                    </template>
                </div>
            </div>

            <p v-if="!isAuthenticated" class="text-center text-sm text-muted-foreground">
                {{ $t('Déjà un compte ?') }}
                <Link href="/login" class="underline hover:text-foreground">{{ $t('Se connecter') }}</Link>
            </p>
        </div>
    </component>
</template>
