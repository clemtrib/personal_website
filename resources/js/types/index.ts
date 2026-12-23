import type { LucideIcon } from 'lucide-vue-next';

export interface Auth {
    user: User;
    is_admin: boolean;
    subscribed: boolean;
    on_trial: boolean;
    trial_ends_at: string | null;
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

export type BreadcrumbItemType = BreadcrumbItem;
