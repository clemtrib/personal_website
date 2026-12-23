import { Code, Gauge, Layers, Lightbulb, MessageSquare, Rocket, Search, Shield, Users, Wrench } from 'lucide-vue-next';
import type { Component } from 'vue';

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

// Correspondance avec ServiceOffer::ICONS (backend)
export const serviceOfferIcons: Record<string, { component: Component; label: string }> = {
    code: { component: Code, label: 'Code' },
    wrench: { component: Wrench, label: 'Outils / maintenance' },
    search: { component: Search, label: 'Loupe / audit' },
    rocket: { component: Rocket, label: 'Fusée / lancement' },
    layers: { component: Layers, label: 'Couches / architecture' },
    shield: { component: Shield, label: 'Bouclier / sécurité' },
    gauge: { component: Gauge, label: 'Jauge / performance' },
    users: { component: Users, label: 'Équipe / accompagnement' },
    lightbulb: { component: Lightbulb, label: 'Ampoule / conseil' },
    message: { component: MessageSquare, label: 'Message / formation' },
};

export function serviceOfferIcon(icon: string | null): Component {
    return (icon && serviceOfferIcons[icon]?.component) || Code;
}
