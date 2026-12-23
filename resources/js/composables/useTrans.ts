import { usePage } from '@inertiajs/vue3';

/**
 * Traduction de l'interface, sans dépendance (voir plans/multilingue.md).
 * Les clés sont les textes source en français (même convention que les fichiers lang/*.json de Laravel).
 * Le serveur partage `translations` (lang/{locale}.json) : une clé absente retombe sur le texte source.
 *
 *   t('Bonjour :name', { name: 'Alice' })
 *
 * Dans les gabarits, `$t(...)` est disponible globalement (voir app.ts).
 */

export type Replacements = Record<string, string | number | null | undefined>;

export interface LocaleInfo {
    code: string;
    native_name: string;
    url_prefix: string;
    html_lang: string;
}

// Traductions fournies hors d'Inertia (ex. réponse /api/spa/list) : prioritaires sur celles de la page
let override: Record<string, string> | null = null;
let page: ReturnType<typeof usePage> | null = null;

function currentPage() {
    try {
        page ??= usePage();
    } catch {
        page = null;
    }
    return page;
}

function dictionary(): Record<string, string> {
    if (override) return override;
    return ((currentPage()?.props as Record<string, unknown> | undefined)?.translations as Record<string, string>) ?? {};
}

export function setTranslations(translations: Record<string, string> | null | undefined): void {
    override = translations && Object.keys(translations).length ? translations : null;
}

function capitalize(value: string): string {
    return value.charAt(0).toUpperCase() + value.slice(1);
}

/** Remplace :name, :Name et :NAME comme le fait Laravel (clés les plus longues d'abord). */
export function replace(line: string, replacements?: Replacements): string {
    if (!replacements) return line;

    return Object.keys(replacements)
        .sort((a, b) => b.length - a.length)
        .reduce((result, key) => {
            const value = String(replacements[key] ?? '');
            return result
                .replaceAll(`:${key.toUpperCase()}`, value.toUpperCase())
                .replaceAll(`:${capitalize(key)}`, capitalize(value))
                .replaceAll(`:${key}`, value);
        }, line);
}

export function trans(key: string, replacements?: Replacements): string {
    const line = dictionary()[key];
    return replace(typeof line === 'string' && line !== '' ? line : key, replacements);
}

/**
 * Choix singulier / pluriel : « :count client|:count clients ».
 * Comme en français, 0 et 1 prennent le singulier.
 */
export function transChoice(key: string, count: number, replacements?: Replacements): string {
    const forms = trans(key, { count, ...replacements }).split('|');
    if (forms.length < 2) return forms[0];
    return Math.abs(count) <= 1 ? forms[0] : forms[1];
}

/**
 * Marque une clé à traduire plus tard, à l'affichage (constantes de module) : renvoie la clé telle quelle.
 * Permet à `php artisan lang:check` de la trouver.
 */
export function transKey(key: string): string {
    return key;
}

export function currentLocale(): string {
    return ((currentPage()?.props as Record<string, unknown> | undefined)?.locale as string) ?? 'fr_CA';
}

export function currentHtmlLang(): string {
    return currentLocale().replace('_', '-');
}

export function useTrans() {
    const p = currentPage();

    return {
        t: trans,
        tc: transChoice,
        locale: currentLocale,
        htmlLang: currentHtmlLang,
        locales: (): LocaleInfo[] => ((p?.props as Record<string, unknown> | undefined)?.locales as LocaleInfo[]) ?? [],
    };
}
