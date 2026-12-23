import { transKey } from '@/composables/useTrans';

/**
 * Templates de page publique : portfolio /me (admin) et profils /freelancers/{slug} (abonnés).
 * Chaque template combine une mise en page (classes CSS de PortfolioLayout.vue) et une palette.
 * Correspondance avec User::PORTFOLIO_TEMPLATES (backend).
 *
 * Couleurs des blocs : deux tons alternés (--pf-tone-0 / --pf-tone-1), attribués selon le rang du bloc
 * parmi les blocs AFFICHÉS : deux blocs voisins n'ont jamais la même couleur, même si un bloc est masqué.
 */
export type PortfolioTemplateId = 'classic' | 'column' | 'mosaic';

export interface PortfolioTemplate {
    id: PortfolioTemplateId;
    name: string;
    description: string;
    palette: Record<string, string>;
}

export const portfolioTemplates: PortfolioTemplate[] = [
    {
        id: 'classic',
        name: transKey('Classique'),
        description: transKey('Sections pleine largeur, accueil plein écran, tons marine.'),
        palette: {
            '--pf-page': '#0a192f',
            '--pf-tone-0': '#112240',
            '--pf-tone-1': '#0a192f',
            '--pf-text': '#ccd6f6',
            '--pf-heading': '#ffffff',
            '--pf-muted': '#8892b0',
            '--pf-accent': '#4ade80',
            '--pf-accent-soft': '#166534',
            '--pf-on-accent': '#0a192f',
            '--pf-border': '#233554',
            '--pf-nav': '#0a192f',
            '--pf-footer': '#000000',
            '--pf-footer-text': '#ffffff',
        },
    },
    {
        id: 'column',
        name: transKey('Colonne'),
        description: transKey('Une colonne centrée et compacte, façon CV, sur fond clair.'),
        palette: {
            '--pf-page': '#e9edf2',
            '--pf-tone-0': '#ffffff',
            '--pf-tone-1': '#f4f6f9',
            '--pf-text': '#334155',
            '--pf-heading': '#0f172a',
            '--pf-muted': '#64748b',
            '--pf-accent': '#0f766e',
            '--pf-accent-soft': '#ccfbf1',
            '--pf-on-accent': '#ffffff',
            '--pf-border': '#dde3ea',
            '--pf-nav': '#ffffff',
            '--pf-footer': '#0f172a',
            '--pf-footer-text': '#e2e8f0',
        },
    },
    {
        id: 'mosaic',
        name: transKey('Mosaïque'),
        description: transKey('Blocs en cartes arrondies disposés en grille, tons nuit et violet.'),
        palette: {
            '--pf-page': '#0b0e1a',
            '--pf-tone-0': '#161b2e',
            '--pf-tone-1': '#1f2642',
            '--pf-text': '#d4d8f0',
            '--pf-heading': '#ffffff',
            '--pf-muted': '#9aa3c7',
            '--pf-accent': '#a78bfa',
            '--pf-accent-soft': '#3b2f6b',
            '--pf-on-accent': '#120f24',
            '--pf-border': '#2e3658',
            '--pf-nav': '#0b0e1a',
            '--pf-footer': '#0b0e1a',
            '--pf-footer-text': '#9aa3c7',
        },
    },
];

export function findPortfolioTemplate(id: string | null | undefined): PortfolioTemplate {
    return portfolioTemplates.find((template) => template.id === id) ?? portfolioTemplates[0];
}
