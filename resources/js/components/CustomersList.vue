<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Link, router } from '@inertiajs/vue3';
import { Pencil, Search, Trash2, Users } from 'lucide-vue-next';
import { ref } from 'vue';
import Pager from '../components/Pager.vue';

const props = defineProps<{
    customers: {
        data: Array<{
            id: number;
            name: string;
            company?: string | null;
            email?: string | null;
            address_line_1: string;
            address_line_2: string;
            zip_code: string;
            city: string;
            province: string;
            tjm: number;
        }>;
        current_page: number;
        last_page: number;
        links: Array<any>;
    };
    filters?: {
        search?: string;
    };
}>();

const emit = defineEmits(['open-delete-modal']);

const search = ref(props.filters?.search || '');

let timer: ReturnType<typeof setTimeout> | undefined;
const onSearch = () => {
    clearTimeout(timer);
    timer = setTimeout(() => router.get(route('customers'), { search: search.value || undefined }, { preserveState: true, replace: true }), 300);
};
</script>

<template>
    <div class="flex flex-col gap-4">
        <div class="relative max-w-md">
            <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
            <Input v-model="search" type="search" class="pl-9" :placeholder="$t('Rechercher un client...')" @input="onSearch" />
        </div>

        <div
            v-if="!customers.data.length"
            class="flex flex-col items-center gap-3 rounded-xl border border-dashed p-10 text-center text-muted-foreground"
        >
            <Users class="h-10 w-10" />
            <p>{{ search ? $t('Aucun client ne correspond à la recherche.') : $t("Aucun client pour l'instant.") }}</p>
            <Button v-if="!search" variant="outline" as-child>
                <Link :href="route('customers.create')">{{ $t('Ajouter mon premier client') }}</Link>
            </Button>
        </div>

        <div v-else class="overflow-x-auto rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
            <table class="w-full text-sm">
                <thead class="bg-muted/50 text-left text-xs uppercase text-muted-foreground">
                    <tr>
                        <th class="px-4 py-3">{{ $t('Client') }}</th>
                        <th class="px-4 py-3">{{ $t('Adresse') }}</th>
                        <th class="px-4 py-3">{{ $t('Courriel') }}</th>
                        <th class="px-4 py-3 text-right">{{ $t('Taux horaire') }}</th>
                        <th class="px-4 py-3 text-right">{{ $t('Actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="customer in customers.data" :key="customer.id" class="border-t align-top">
                        <td class="px-4 py-3">
                            <Link :href="route('customers.edit', customer.id)" class="font-medium hover:underline">{{ customer.name }}</Link>
                            <p v-if="customer.company" class="text-xs text-muted-foreground">{{ customer.company }}</p>
                        </td>
                        <td class="px-4 py-3 text-muted-foreground">
                            <p>{{ [customer.address_line_1, customer.address_line_2].filter(Boolean).join(', ') }}</p>
                            <p>{{ [customer.city, customer.province, customer.zip_code].filter(Boolean).join(' ') }}</p>
                        </td>
                        <td class="px-4 py-3 text-muted-foreground">{{ customer.email || '—' }}</td>
                        <td class="px-4 py-3 text-right font-medium">{{ customer.tjm ? `${customer.tjm} $` : '—' }}</td>
                        <td class="px-4 py-3">
                            <div class="flex justify-end gap-1">
                                <Link :href="route('customers.edit', customer.id)" class="rounded p-2 hover:bg-accent" :title="$t('Modifier')">
                                    <Pencil class="h-4 w-4" />
                                </Link>
                                <button
                                    type="button"
                                    class="rounded p-2 text-red-600 hover:bg-red-50 dark:hover:bg-red-950"
                                    :title="$t('Supprimer')"
                                    @click="emit('open-delete-modal', customer.id)"
                                >
                                    <Trash2 class="h-4 w-4" />
                                </button>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <Pager :links="customers.links" />
    </div>
</template>
