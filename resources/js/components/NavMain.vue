<script setup lang="ts">
import { Collapsible, CollapsibleContent, CollapsibleTrigger } from '@/components/ui/collapsible';
import { SidebarGroup, SidebarGroupLabel, SidebarMenu, SidebarMenuButton, SidebarMenuItem, useSidebar } from '@/components/ui/sidebar';
import { type MenuGroup, type MenuItem, type SharedData } from '@/types';
import { Link, usePage } from '@inertiajs/vue3';
import { ChevronRight } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';

const props = defineProps<{
    /** Entrées hors groupe, toujours visibles (ex. Tableau de bord) */
    items?: MenuItem[];
    groups: MenuGroup[];
}>();

const page = usePage<SharedData>();
const isAdmin = computed(() => page.props.auth?.is_admin ?? false);
const { state, isMobile } = useSidebar();
// En mode icônes, les groupes ne se replient pas : toutes les icônes restent accessibles
const iconMode = computed(() => state.value === 'collapsed' && !isMobile.value);

const visibleGroups = computed(() => props.groups.filter((group) => !group.adminOnly || isAdmin.value));

// --- Entrée active : l'URL de menu la plus longue qui préfixe la page courante ---
// « /dashboard/bills/list » reste active sur « /dashboard/bills/create » ou « /dashboard/bills/12/edit ».
const path = computed(() => page.url.split('?')[0]);
const allItems = computed(() => [...(props.items ?? []), ...visibleGroups.value.flatMap((group) => group.items)]);

function base(url: string): string {
    return url.replace(/\/list$/, '');
}

const activeUrl = computed(() => {
    let best: string | null = null;
    for (const item of allItems.value) {
        const b = base(item.url);
        const matches = path.value === item.url || path.value === b || path.value.startsWith(`${b}/`);
        if (matches && (!best || b.length > base(best).length)) best = item.url;
    }
    return best;
});

// --- Accordéon : un seul groupe ouvert à la fois ---
// À chaque navigation, le groupe de la page courante s'ouvre et les autres se ferment.
// Le dernier groupe ouvert est mémorisé pour les pages hors groupe (ex. Tableau de bord).
const STORAGE_KEY = 'sidebar:group';

const openKey = ref<string | null>(localStorage.getItem(STORAGE_KEY));

function groupIsCurrent(group: MenuGroup): boolean {
    return group.items.some((item) => item.url === activeUrl.value);
}

watch(
    activeUrl,
    () => {
        const current = visibleGroups.value.find(groupIsCurrent);
        if (current) openKey.value = current.key;
    },
    { immediate: true },
);

function setOpen(key: string, value: boolean) {
    openKey.value = value ? key : openKey.value === key ? null : openKey.value;
    if (openKey.value) localStorage.setItem(STORAGE_KEY, openKey.value);
    else localStorage.removeItem(STORAGE_KEY);
}
</script>

<template>
    <SidebarGroup v-if="items?.length" class="px-2 pb-0">
        <SidebarMenu>
            <SidebarMenuItem v-for="item in items" :key="item.url">
                <SidebarMenuButton as-child :is-active="item.url === activeUrl" :tooltip="item.title">
                    <Link :href="item.url">
                        <component :is="item.icon" />
                        <span>{{ item.title }}</span>
                    </Link>
                </SidebarMenuButton>
            </SidebarMenuItem>
        </SidebarMenu>
    </SidebarGroup>

    <Collapsible
        v-for="group in visibleGroups"
        :key="group.key"
        :open="iconMode || openKey === group.key"
        class="group/collapsible"
        @update:open="(value: boolean) => setOpen(group.key, value)"
    >
        <SidebarGroup class="px-2 py-0">
            <SidebarGroupLabel
                v-if="!iconMode"
                as-child
                class="cursor-pointer select-none hover:bg-sidebar-accent hover:text-sidebar-accent-foreground"
            >
                <CollapsibleTrigger class="flex w-full items-center">
                    <span>{{ group.label }}</span>
                    <span
                        v-if="openKey !== group.key && groupIsCurrent(group)"
                        class="ml-2 h-1.5 w-1.5 rounded-full bg-primary"
                        :title="$t('Page en cours')"
                    />
                    <ChevronRight class="ml-auto h-4 w-4 transition-transform duration-200 group-data-[state=open]/collapsible:rotate-90" />
                </CollapsibleTrigger>
            </SidebarGroupLabel>
            <CollapsibleContent>
                <SidebarMenu>
                    <SidebarMenuItem v-for="item in group.items" :key="item.url">
                        <SidebarMenuButton as-child :is-active="item.url === activeUrl" :tooltip="item.title">
                            <Link :href="item.url">
                                <component :is="item.icon" />
                                <span>{{ item.title }}</span>
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </CollapsibleContent>
        </SidebarGroup>
    </Collapsible>
</template>
