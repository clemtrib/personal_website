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

const mainNavItemsAdmin: NavItem[] = [
    {
        title: 'Utilisateurs',
        url: '/admin/users',
        icon: Users,
    },
    {
        title: 'Signalements',
        url: '/admin/reports',
        icon: Flag,
    },
    {
        title: 'Support',
        url: '/admin/support',
        icon: MessageSquare,
    },
    {
        title: 'Pages légales',
        url: '/admin/legal',
        icon: ScrollText,
    },
    {
        title: "Page d'accueil",
        url: '/admin/landing',
        icon: Sparkles,
    },
    {
        title: 'Alertes',
        url: '/admin/alerts',
        icon: Megaphone,
    },
];

const mainNavItemsCms: NavItem[] = [
    {
        title: 'Tableau de bord',
        url: '/dashboard',
        icon: LayoutGrid,
    },
    {
        title: 'Pages',
        url: '/dashboard/pages/list',
        icon: FileText,
    },
    {
        title: 'Diplômes',
        url: '/dashboard/education/list',
        icon: GraduationCap,
    },
    {
        title: 'Compétences',
        url: '/dashboard/skills/list',
        icon: CircleCheckBig,
    },
    {
        title: 'Expériences',
        url: '/dashboard/experiences/list',
        icon: Briefcase,
    },
    {
        title: 'Loisirs',
        url: '/dashboard/hobbies/list',
        icon: Gamepad2,
    },
    {
        title: 'Messages',
        url: '/dashboard/messages/list',
        icon: Mail,
    },
    {
        title: 'Rencontres',
        url: '/dashboard/meets/list',
        icon: Calendar,
    },
];

const mainNavItemsCrm: NavItem[] = [
    {
        title: 'Clients',
        url: '/dashboard/customers/list',
        icon: User,
    },
    {
        title: 'Facturation',
        url: '/dashboard/bills/list',
        icon: Receipt,
    },
    {
        title: 'Offres de service',
        url: '/dashboard/service-offers/list',
        icon: HandPlatter,
    },
];

const mainNavItemsBM: NavItem[] = [
    //
    {
        title: 'Tableau de bord',
        url: '/projects_manager/dashboard',
        icon: Gauge,
    },
    {
        title: 'Contacts',
        url: '/projects_manager/contacts',
        icon: Users,
    },
    {
        title: 'Projets',
        url: '/projects_manager/projects',
        icon: FolderKanban,
    },
    {
        title: 'Tâches à effectuer',
        url: '/projects_manager/tasks',
        icon: Circle,
    },
    {
        title: 'Créer une facture',
        url: '/projects_manager/invoices/create',
        icon: Receipt,
    },
    {
        title: 'Tâches facturées',
        url: '/projects_manager/tasks/archives',
        icon: CircleCheckBig,
    },
];

const footerNavItems: NavItem[] = [
    {
        title: 'Github Repo',
        href: 'https://github.com/clemtrib/personal_website',
        icon: Folder,
    },
    {
        title: 'Website',
        href: 'https://www.clementtribouillard.com',
        icon: Earth,
    },
    {
        title: 'CGU',
        href: '/conditions-utilisation',
        icon: ScrollText,
    },
    {
        title: 'Confidentialité',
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
