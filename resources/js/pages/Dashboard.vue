<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link } from '@inertiajs/vue3';
import SalesChart from '../components/SalesChart.vue';

import { formatDate } from '@/composables/useFormat';
import { type SharedData } from '@/types';
import { usePage } from '@inertiajs/vue3';
import { Calendar, Database, FileSpreadsheet, Mail, Receipt, Recycle } from 'lucide-vue-next';
import { computed } from 'vue';

import { trans as t } from '@/composables/useTrans';
const page = usePage<SharedData>();
const isAdmin = computed(() => page.props.auth?.is_admin ?? false);

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: t('CMS'),
        href: route('dashboard'),
    },
    {
        title: t('Dashboard'),
    },
];

defineProps<{
    name?: string;
    annualSummary: Array<{
        year: number;
        total_subtotal: number;
        total_tps: number;
        total_tvq: number;
        total_total: number;
    }>;
    last12MonthsSales: Array<{
        month: string;
        total_subtotal_month: number;
    }>;
    recentBills: Array<{
        id: number;
        number: string;
        created_at: string;
        customer_name: string;
        subtotal: number;
        total: number;
    }>;
    messages: Array<{
        id: number;
        fullname: string;
        email: string;
        message: string;
    }>;
    meets: Array<{
        id: number;
        recipient_email: string;
        recipient_fullname: string;
        start_datetime: string;
        end_datetime: string;
        link: string;
    }>;
}>();
</script>

<template>
    <Head :title="$t('Dashboard')" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <!-- Boutons admin uniquement -->
        <div v-if="isAdmin" class="flex h-auto min-h-[50px] flex-col gap-4 rounded-xl p-4">
            <div class="relative flex h-full flex-row overflow-hidden rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
                <a :href="route('dashboard.cache')" class="flex w-1/2 items-center gap-x-3 rounded-lg px-3 py-2 text-sm font-medium hover:bg-accent">
                    <Recycle class="h-4 w-4" />
                    <span>{{ $t('Nettoyer le cache') }}</span>
                </a>
                <a
                    :href="route('dashboard.clearTimeslotsTable')"
                    class="flex w-1/2 items-center gap-x-3 rounded-lg px-3 py-2 text-sm font-medium hover:bg-accent"
                >
                    <Database class="h-4 w-4" />
                    <span>{{ $t('Nettoyer la table Timeslots') }}</span>
                </a>
            </div>
        </div>

        <div class="flex h-full flex-1 flex-col gap-4 rounded-xl p-4">
            <div class="grid auto-rows-min gap-4" :class="isAdmin ? 'md:grid-cols-3' : 'md:grid-cols-1'">
                <div
                    class="relative overflow-hidden rounded-xl border border-sidebar-border/70 bg-card p-4 shadow-sm transition-shadow hover:shadow-md dark:border-sidebar-border"
                >
                    <h3 class="mb-4 flex items-center gap-2 text-lg font-semibold">
                        <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#4ade80]/15">
                            <Receipt class="h-4 w-4 text-[#4ade80]" />
                        </span>
                        {{ $t('Facturation') }}
                    </h3>
                    <div class="overflow-auto rounded-lg border border-sidebar-border/70 dark:border-sidebar-border">
                        <table class="w-full">
                            <thead class="bg-muted/50">
                                <tr>
                                    <th class="px-4 py-2 text-left text-xs font-medium uppercase tracking-wide text-muted-foreground">
                                        {{ $t('Année') }}
                                    </th>
                                    <th class="px-4 py-2 text-right text-xs font-medium uppercase tracking-wide text-muted-foreground">
                                        {{ $t('Sous-total') }}
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr
                                    v-for="summary in annualSummary"
                                    :key="summary.year"
                                    class="border-t border-sidebar-border/70 transition-colors hover:bg-muted/40 dark:border-sidebar-border"
                                >
                                    <td class="px-4 py-2 text-left">
                                        <a :href="route('bills.exportYearlyCsv', summary.year)" class="font-medium text-[#4ade80] hover:underline">
                                            {{ summary.year }}
                                        </a>
                                    </td>
                                    <td class="px-4 py-2 text-right">
                                        <a :href="route('bills.exportYearlyCsv', summary.year)" class="font-medium text-[#4ade80] hover:underline">
                                            {{ summary.total_subtotal }} $
                                        </a>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <Link
                        :href="route('exports')"
                        class="mt-2 inline-flex items-center gap-1 text-sm text-muted-foreground hover:text-foreground hover:underline"
                    >
                        <FileSpreadsheet class="h-4 w-4" /> {{ $t('Tous les exports CSV') }}
                    </Link>

                    <h4 class="mb-2 mt-4 text-sm font-semibold text-muted-foreground">{{ $t('Dernières factures') }}</h4>
                    <div
                        v-for="bill in recentBills"
                        :key="bill.id"
                        class="mb-2 rounded-lg border border-sidebar-border/70 p-3 transition-colors hover:bg-muted/40 dark:border-sidebar-border"
                    >
                        <p class="text-sm font-medium">{{ bill.customer_name }}</p>
                        <div class="mt-1 grid grid-cols-2 gap-2">
                            <span class="text-xs text-muted-foreground">
                                <a
                                    :href="route('bills.download', bill.id)"
                                    target="_blank"
                                    class="hover:text-foreground hover:underline"
                                    :title="$t('Facture n° :number', { number: bill.number })"
                                    >{{ formatDate(bill.created_at) }}</a
                                >
                            </span>
                            <span class="text-right text-sm font-medium">{{ bill.subtotal }} $</span>
                        </div>
                    </div>
                </div>

                <div
                    v-if="isAdmin"
                    class="relative overflow-hidden rounded-xl border border-sidebar-border/70 bg-card p-4 shadow-sm transition-shadow hover:shadow-md dark:border-sidebar-border"
                >
                    <h3 class="mb-4 flex items-center gap-2 text-lg font-semibold">
                        <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-blue-500/15">
                            <Calendar class="h-4 w-4 text-blue-500" />
                        </span>
                        {{ $t('Rencontres à venir') }}
                    </h3>
                    <div
                        v-for="meet in meets"
                        :key="meet.id"
                        class="mb-2 rounded-lg border border-sidebar-border/70 p-3 transition-colors hover:bg-muted/40 dark:border-sidebar-border"
                    >
                        <p class="text-sm font-medium">
                            <a :href="`mailto:${meet.recipient_email}`" class="text-blue-500 hover:underline">{{ meet.recipient_fullname }}</a>
                        </p>
                        <p class="mt-1 text-xs text-muted-foreground">
                            <a :href="meet.link" class="hover:text-foreground hover:underline">
                                {{
                                    $t('le :date de :start à :end', {
                                        date: new Date(meet.start_datetime).toLocaleDateString(),
                                        start: new Date(meet.start_datetime).toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit' }),
                                        end: new Date(meet.end_datetime).toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit' }),
                                    })
                                }}
                            </a>
                        </p>
                    </div>
                </div>

                <div
                    v-if="isAdmin"
                    class="relative overflow-hidden rounded-xl border border-sidebar-border/70 bg-card p-4 shadow-sm transition-shadow hover:shadow-md dark:border-sidebar-border"
                >
                    <h3 class="mb-4 flex items-center gap-2 text-lg font-semibold">
                        <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-amber-500/15">
                            <Mail class="h-4 w-4 text-amber-500" />
                        </span>
                        {{ $t('Derniers messages') }}
                    </h3>
                    <div
                        v-for="message in messages"
                        :key="message.id"
                        class="mb-2 rounded-lg border border-sidebar-border/70 p-3 transition-colors hover:bg-muted/40 dark:border-sidebar-border"
                    >
                        <p class="text-sm font-medium">
                            <a :href="`mailto:${message.email}`" class="text-amber-500 hover:underline">{{ message.fullname }}</a>
                        </p>
                        <p class="mt-1 text-xs text-muted-foreground">{{ message.message }}</p>
                    </div>
                </div>
            </div>

            <div
                class="relative min-h-[100vh] flex-1 rounded-xl border border-sidebar-border/70 bg-card shadow-sm dark:border-sidebar-border md:min-h-min"
            >
                <SalesChart :data="last12MonthsSales" />
            </div>
        </div>
    </AppLayout>
</template>
