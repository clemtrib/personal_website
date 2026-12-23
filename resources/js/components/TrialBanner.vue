<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { type SharedData } from '@/types';
import { Zap } from 'lucide-vue-next';
import { computed } from 'vue';

const page = usePage<SharedData>();
const onTrial = computed(() => page.props.auth?.on_trial ?? false);
const isSubscribed = computed(() => page.props.auth?.subscribed ?? false);
const trialEndsAt = computed(() => page.props.auth?.trial_ends_at ?? null);

const daysLeft = computed(() => {
    if (!trialEndsAt.value) return null;
    const diff = Math.ceil((new Date(trialEndsAt.value).getTime() - Date.now()) / 86400000);
    return diff >= 0 ? diff : null;
});

const isUrgent = computed(() => daysLeft.value !== null && daysLeft.value <= 3);
</script>

<template>
    <div
        v-if="onTrial && !isSubscribed && daysLeft !== null"
        class="flex items-center justify-between gap-4 px-4 py-2 text-sm"
        :class="isUrgent
            ? 'bg-red-500/10 border-b border-red-500/20 text-red-400'
            : 'bg-yellow-500/10 border-b border-yellow-500/20 text-yellow-400'"
    >
        <p class="flex items-center gap-2">
            <Zap class="h-4 w-4 shrink-0" />
            <span>
                {{ $t('Période d\'essai —') }}
                <strong>{{ $tc(':count jour restant|:count jours restants', daysLeft) }}</strong>.
            </span>
        </p>
        <Link :href="route('subscription.pricing')" class="shrink-0 underline hover:opacity-80">
            {{ $t('Choisir un plan') }}
        </Link>
    </div>
</template>
