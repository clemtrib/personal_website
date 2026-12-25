import type { LucideIcon } from 'lucide-vue-next';
import type { Component } from 'vue';

export interface Auth {
    user: User;
    is_admin: boolean;
    subscribed: boolean;
    on_trial: boolean;
    trial_ends_at: string | null;
    subscription_access?: 'full' | 'past_due' | 'read_only' | 'none' | null;
    subscription_pending?: boolean;
}

export interface BreadcrumbItem {
    title: string;
    href: string;
}

export interface NavItem {
    title: string;
    href: string;
    icon?: LucideIcon;
    isActive?: boolean;
}

export interface SharedData {
    name: string;
    quote: { message: string; author: string };
    auth: Auth;
    alerts?: Array<{ id: number; content: string; scope: 'all' | 'crm' }>;
    locale: string;
    htmlLang: string;
    locales: Array<{ code: string; native_name: string; url_prefix: string; html_lang: string }>;
    translations: Record<string, string>;
    ziggy: {
        location: string;
        url: string;
        port: null | number;
        defaults: Record<string, unknown>;
        routes: Record<string, string>;
    };
}

export interface User {
    id: number;
    name: string;
    email: string;
    avatar?: string;
    email_verified_at: string | null;
    created_at: string;
    updated_at: string;
}

/** Entrée du menu latéral */
export interface MenuItem {
    title: string;
    url: string;
    icon: Component;
}

/** Groupe repliable du menu latéral (adminOnly : visible seulement pour l'admin) */
export interface MenuGroup {
    key: string;
    label: string;
    items: MenuItem[];
    adminOnly?: boolean;
}

export type BreadcrumbItemType = BreadcrumbItem;
