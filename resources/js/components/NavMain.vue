<script setup lang="ts">
import { SidebarGroup, SidebarGroupLabel, SidebarMenu, SidebarMenuButton, SidebarMenuItem } from '@/components/ui/sidebar';
import { type SharedData } from '@/types';
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import type { Component } from 'vue';

interface NavItemAdmin {
    title: string;
    url: string;
    icon: Component;
}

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
    itemsAdmin: NavItemAdmin[];
    itemsCms: NavItemCms[];
    itemsCrm: NavItemCrm[];
    itemsBM: NavItemBM[];
}>();

const page = usePage<SharedData>();
const isAdmin = computed(() => page.props.auth?.is_admin ?? false);
</script>

<template>
    <SidebarGroup v-if="isAdmin" class="px-2 py-0">
        <SidebarGroupLabel>{{ $t('Admin') }}</SidebarGroupLabel>
        <SidebarMenu>
            <SidebarMenuItem v-for="item in itemsAdmin" :key="item.title">
                <SidebarMenuButton as-child :is-active="page.url.startsWith(item.url)">
                    <Link :href="item.url">
                        <component :is="item.icon" />
                        <span>{{ item.title }}</span>
                    </Link>
                </SidebarMenuButton>
            </SidebarMenuItem>
        </SidebarMenu>
    </SidebarGroup>
    <SidebarGroup class="px-2 py-0">
        <SidebarGroupLabel>{{ $t('Page personnelle') }}</SidebarGroupLabel>
        <SidebarMenu>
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
        <SidebarGroupLabel>{{ $t('Projets') }}</SidebarGroupLabel>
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
