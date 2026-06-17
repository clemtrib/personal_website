<script setup lang="ts">
import { SidebarGroup, SidebarGroupLabel, SidebarMenu, SidebarMenuButton, SidebarMenuItem } from '@/components/ui/sidebar';
import { type SharedData } from '@/types';
import { Link, usePage } from '@inertiajs/vue3';
import { Users, Flag, ScrollText, MessageSquare } from 'lucide-vue-next';
import { computed } from 'vue';
import type { Component } from 'vue';

interface NavItemCms {
    title: string;
    url: string;
    icon: Component;
}

interface NavItemCrm {
    title: string;
    url: string;
    icon: Component;
}

interface NavItemBM {
    title: string;
    url: string;
    icon: Component;
}

defineProps<{
    itemsCms: NavItemCms[];
    itemsCrm: NavItemCrm[];
    itemsBM: NavItemBM[];
}>();

const page = usePage<SharedData>();
const isAdmin = computed(() => page.props.auth?.is_admin ?? false);
</script>

<template>
    <SidebarGroup v-if="isAdmin" class="px-2 py-0">
        <SidebarGroupLabel>Admin</SidebarGroupLabel>
        <SidebarMenu>
            <SidebarMenuItem>
                <SidebarMenuButton as-child :is-active="page.url.startsWith('/admin/users')">
                    <Link href="/admin/users">
                        <Users />
                        <span>Utilisateurs</span>
                    </Link>
                </SidebarMenuButton>
            </SidebarMenuItem>
            <SidebarMenuItem>
                <SidebarMenuButton as-child :is-active="page.url.startsWith('/admin/reports')">
                    <Link href="/admin/reports">
                        <Flag />
                        <span>Signalements</span>
                    </Link>
                </SidebarMenuButton>
            </SidebarMenuItem>
            <SidebarMenuItem>
                <SidebarMenuButton as-child :is-active="page.url.startsWith('/admin/support')">
                    <Link href="/admin/support">
                        <MessageSquare />
                        <span>Support</span>
                    </Link>
                </SidebarMenuButton>
            </SidebarMenuItem>
            <SidebarMenuItem>
                <SidebarMenuButton as-child :is-active="page.url.startsWith('/admin/legal')">
                    <Link href="/admin/legal">
                        <ScrollText />
                        <span>Pages légales</span>
                    </Link>
                </SidebarMenuButton>
            </SidebarMenuItem>
            <SidebarMenuItem v-for="item in itemsCms" :key="item.title">
                <SidebarMenuButton as-child :is-active="item.url === page.url">
                    <Link :href="item.url">
                        <component :is="item.icon" />
                        <span>{{ item.title }}</span>
                    </Link>
                </SidebarMenuButton>
            </SidebarMenuItem>
        </SidebarMenu>
    </SidebarGroup>
    <SidebarGroup>
        <SidebarGroupLabel>CRM</SidebarGroupLabel>
        <SidebarMenu>
            <SidebarMenuItem v-for="item in itemsCrm" :key="item.title">
                <SidebarMenuButton as-child :is-active="item.url === page.url">
                    <Link :href="item.url">
                        <component :is="item.icon" />
                        <span>{{ item.title }}</span>
                    </Link>
                </SidebarMenuButton>
            </SidebarMenuItem>
        </SidebarMenu>
    </SidebarGroup>
    <SidebarGroup>
        <SidebarGroupLabel>Projets</SidebarGroupLabel>
        <SidebarMenu>
            <SidebarMenuItem v-for="item in itemsBM" :key="item.title">
                <SidebarMenuButton as-child :is-active="item.url === page.url">
                    <Link :href="item.url">
                        <component :is="item.icon" />
                        <span>{{ item.title }}</span>
                    </Link>
                </SidebarMenuButton>
            </SidebarMenuItem>
        </SidebarMenu>
    </SidebarGroup>
</template>
