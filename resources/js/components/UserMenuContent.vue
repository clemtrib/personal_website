<script setup lang="ts">
import UserInfo from '@/components/UserInfo.vue';
import { DropdownMenuGroup, DropdownMenuItem, DropdownMenuLabel, DropdownMenuSeparator } from '@/components/ui/dropdown-menu';
import type { User } from '@/types';
import { Link, usePage } from '@inertiajs/vue3';
import { CreditCard, LogOut, Settings } from 'lucide-vue-next';

interface Props {
    user: User;
}

defineProps<Props>();

const page = usePage();
const isAdmin = page.props.auth.is_admin as boolean;
const subscribed = page.props.auth.subscribed as boolean;
const onTrial = page.props.auth.on_trial as boolean;
const trialEndsAt = page.props.auth.trial_ends_at as string | null;
</script>

<template>
    <DropdownMenuLabel class="p-0 font-normal">
        <div class="flex items-center gap-2 px-1 py-1.5 text-left text-sm">
            <UserInfo :user="user" :show-email="true" />
        </div>
    </DropdownMenuLabel>
    <DropdownMenuSeparator />
    <DropdownMenuGroup>
        <DropdownMenuItem :as-child="true">
            <Link class="block w-full" :href="route('profile.edit')" as="button">
                <Settings class="mr-2 h-4 w-4" />
                {{ $t('Paramètres') }}
            </Link>
        </DropdownMenuItem>
        <template v-if="!isAdmin">
            <DropdownMenuItem v-if="subscribed" :as-child="true">
                <a class="block w-full" :href="route('subscription.portal')">
                    <CreditCard class="mr-2 h-4 w-4" />
                    {{ $t('Mon abonnement') }}
                </a>
            </DropdownMenuItem>
            <DropdownMenuItem v-else-if="onTrial" :as-child="true">
                <a class="block w-full" :href="route('subscription.pricing')">
                    <CreditCard class="mr-2 h-4 w-4 text-yellow-500" />
                    <span>{{ $t('Essai — fin le :trial_ends_at', { trial_ends_at: trialEndsAt }) }}</span>
                </a>
            </DropdownMenuItem>
            <DropdownMenuItem v-else :as-child="true">
                <a class="block w-full" :href="route('subscription.pricing')">
                    <CreditCard class="mr-2 h-4 w-4 text-red-500" />
                    <span class="text-red-500">{{ $t('Souscrire') }}</span>
                </a>
            </DropdownMenuItem>
        </template>
    </DropdownMenuGroup>
    <DropdownMenuSeparator />
    <DropdownMenuItem :as-child="true">
        <Link class="block w-full" method="post" :href="route('logout')" as="button">
            <LogOut class="mr-2 h-4 w-4" />
            {{ $t('Se déconnecter') }}
        </Link>
    </DropdownMenuItem>
</template>
