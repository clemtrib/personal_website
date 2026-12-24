<script setup lang="ts">
import NavFooter from '@/components/NavFooter.vue';
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import { Sidebar, SidebarContent, SidebarFooter, SidebarHeader, SidebarMenu, SidebarMenuButton, SidebarMenuItem } from '@/components/ui/sidebar';
import { type MenuGroup, type MenuItem, type NavItem } from '@/types';
import { Link } from '@inertiajs/vue3';
import {
    Briefcase,
    Calculator,
    Calendar,
    Circle,
    CircleCheckBig,
    Earth,
    FilePlus2,
    FileSignature,
    FileSpreadsheet,
    FileText,
    Flag,
    Folder,
    FolderKanban,
    Gamepad2,
    Gauge,
    Gavel,
    GraduationCap,
    HandPlatter,
    Languages,
    LayoutGrid,
    Lock,
    Mail,
    Megaphone,
    MessageSquare,
    Receipt,
    ScrollText,
    ShieldCheck,
    Sparkles,
    User,
    Users,
} from 'lucide-vue-next';
import AppLogo from './AppLogo.vue';

import { trans as t } from '@/composables/useTrans';
// Entrées de premier niveau, toujours visibles
const topItems: MenuItem[] = [
    {
        title: t('Tableau de bord'),
        url: '/dashboard',
        icon: LayoutGrid,
    },
];

// Groupes repliables, du plus utilisé au moins utilisé (voir NavMain)
const groups: MenuGroup[] = [
    {
        key: 'crm',
        label: t('CRM'),
        items: [
            {
                title: t('Offres de service'),
                url: '/dashboard/service-offers/list',
                icon: HandPlatter,
            },
            {
                title: t('Clients'),
                url: '/dashboard/customers/list',
                icon: User,
            },
            {
                title: t('Soumissions'),
                url: '/dashboard/quotes/list',
                icon: Calculator,
            },
            {
                title: t('Contrats'),
                url: '/dashboard/contracts/list',
                icon: FileSignature,
            },
            {
                title: t('Avenants'),
                url: '/dashboard/amendments/list',
                icon: FilePlus2,
            },
            {
                title: t('Ententes de confidentialité'),
                url: '/dashboard/ndas/list',
                icon: ShieldCheck,
            },
            {
                title: t('Facturation'),
                url: '/dashboard/bills/list',
                icon: Receipt,
            },
            {
                title: t('Exports comptables'),
                url: '/dashboard/exports',
                icon: FileSpreadsheet,
            },
            {
                title: t('Mises en demeure'),
                url: '/dashboard/demand-letters/list',
                icon: Gavel,
            },
        ],
    },
    {
        key: 'projects',
        label: t('Projets'),
        items: [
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
        ],
    },
    {
        // Contenu du portfolio : routes réservées à l'admin
        key: 'cms',
        label: t('Page personnelle'),
        adminOnly: true,
        items: [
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
        ],
    },
    {
        key: 'admin',
        label: t('Admin'),
        adminOnly: true,
        items: [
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
                title: t("Page d'accueil"),
                url: '/admin/landing',
                icon: Sparkles,
            },
            {
                title: t('Pages légales'),
                url: '/admin/legal',
                icon: ScrollText,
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
        ],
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
            <NavMain :items="topItems" :groups="groups" />
        </SidebarContent>

        <SidebarFooter>
            <NavFooter :items="footerNavItems" />
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
