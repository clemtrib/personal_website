import { Code, Gauge, Layers, Lightbulb, MessageSquare, Rocket, Search, Shield, Users, Wrench } from 'lucide-vue-next';
import type { Component } from 'vue';

import { transKey } from '@/composables/useTrans';
export interface ServiceOffer {
    id: number;
    title: string;
    audience: string | null;
    summary: string;
    deliverables: string[] | null;
    process: string | null;
    icon: string | null;
    is_featured: boolean;
    is_visible?: boolean;
    order?: number;
}

// Correspondance avec ServiceOffer::ICONS (backend). Libellés traduits à l'affichage avec $t().
export const serviceOfferIcons: Record<string, { component: Component; label: string }> = {
    code: { component: Code, label: 'Code' },
    wrench: { component: Wrench, label: transKey('Outils / maintenance') },
    search: { component: Search, label: transKey('Loupe / audit') },
    rocket: { component: Rocket, label: transKey('Fusée / lancement') },
    layers: { component: Layers, label: transKey('Couches / architecture') },
    shield: { component: Shield, label: transKey('Bouclier / sécurité') },
    gauge: { component: Gauge, label: transKey('Jauge / performance') },
    users: { component: Users, label: transKey('Équipe / accompagnement') },
    lightbulb: { component: Lightbulb, label: transKey('Ampoule / conseil') },
    message: { component: MessageSquare, label: transKey('Message / formation') },
};

export function serviceOfferIcon(icon: string | null): Component {
    return (icon && serviceOfferIcons[icon]?.component) || Code;
}
