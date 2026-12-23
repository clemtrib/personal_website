<script setup lang="ts">
import NavFooter from '@/components/NavFooter.vue';
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import { Sidebar, SidebarContent, SidebarFooter, SidebarHeader, SidebarMenu, SidebarMenuButton, SidebarMenuItem } from '@/components/ui/sidebar';
import { type NavItem } from '@/types';
import { Link } from '@inertiajs/vue3';
import {
    Briefcase,
    Calendar,
    Circle,
    CircleCheckBig,
    Earth,
    FileText,
    Flag,
    Folder,
    FolderKanban,
    Gamepad2,
    Gauge,
    HandPlatter,
    GraduationCap,
    LayoutGrid,
    Languages,
    Lock,
    Mail,
    Megaphone,
    MessageSquare,
    Receipt,
    ScrollText,
    Sparkles,
    User,
    Users,
} from 'lucide-vue-next';
import AppLogo from './AppLogo.vue';

import { trans as t } from '@/composables/useTrans';
const mainNavItemsAdmin: NavItem[] = [
    {
        title: t('Utilisateurs'),
        url: '/admin/users',
        icon: Users,
    },
    {
        title: t('Signalements'),
        url: '/admin/reports',
        icon: Flag,
    },
    {
        title: 'Support',
        url: '/admin/support',
        icon: MessageSquare,
    },
    {
        title: t('Pages légales'),
        url: '/admin/legal',
        icon: ScrollText,
    },
    {
        title: t("Page d'accueil"),
        url: '/admin/landing',
        icon: Sparkles,
    },
    {
        title: t('Alertes'),
        url: '/admin/alerts',
        icon: Megaphone,
    },
    {
        title: t('Langues'),
        url: '/admin/languages',
        icon: Languages,
    },
];

const mainNavItemsCms: NavItem[] = [
    {
        title: t('Tableau de bord'),
        url: '/dashboard',
        icon: LayoutGrid,
    },
    {
        title: t('Pages'),
        url: '/dashboard/pages/list',
        icon: FileText,
    },
    {
        title: t('Diplômes'),
        url: '/dashboard/education/list',
        icon: GraduationCap,
    },
    {
        title: t('Compétences'),
        url: '/dashboard/skills/list',
        icon: CircleCheckBig,
    },
    {
        title: t('Expériences'),
        url: '/dashboard/experiences/list',
        icon: Briefcase,
    },
    {
        title: t('Loisirs'),
        url: '/dashboard/hobbies/list',
        icon: Gamepad2,
    },
    {
        title: t('Messages'),
        url: '/dashboard/messages/list',
        icon: Mail,
    },
    {
        title: t('Rencontres'),
        url: '/dashboard/meets/list',
        icon: Calendar,
    },
];

const mainNavItemsCrm: NavItem[] = [
    {
        title: t('Clients'),
        url: '/dashboard/customers/list',
        icon: User,
    },
    {
        title: t('Facturation'),
        url: '/dashboard/bills/list',
        icon: Receipt,
    },
    {
        title: t('Offres de service'),
        url: '/dashboard/service-offers/list',
        icon: HandPlatter,
    },
];

const mainNavItemsBM: NavItem[] = [
    //
    {
        title: t('Tableau de bord'),
        url: '/projects_manager/dashboard',
        icon: Gauge,
    },
    {
        title: t('Contacts'),
        url: '/projects_manager/contacts',
        icon: Users,
    },
    {
        title: t('Projets'),
        url: '/projects_manager/projects',
        icon: FolderKanban,
    },
    {
        title: t('Tâches à effectuer'),
        url: '/projects_manager/tasks',
        icon: Circle,
    },
    {
        title: t('Créer une facture'),
        url: '/projects_manager/invoices/create',
        icon: Receipt,
    },
    {
        title: t('Tâches facturées'),
        url: '/projects_manager/tasks/archives',
        icon: CircleCheckBig,
    },
];

const footerNavItems: NavItem[] = [
    {
        title: t('Github Repo'),
        href: 'https://github.com/clemtrib/personal_website',
        icon: Folder,
    },
    {
        title: t('Website'),
        href: 'https://www.clementtribouillard.com',
        icon: Earth,
    },
    {
        title: t('CGU'),
        href: '/conditions-utilisation',
        icon: ScrollText,
    },
    {
        title: t('Confidentialité'),
        href: '/politique-confidentialite',
        icon: Lock,
    },
];
</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link :href="route('dashboard')">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent>
            <NavMain :itemsAdmin="mainNavItemsAdmin" :itemsCms="mainNavItemsCms" :itemsCrm="mainNavItemsCrm" :itemsBM="mainNavItemsBM" />
        </SidebarContent>

        <SidebarFooter>
            <NavFooter :items="footerNavItems" />
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
