import { currentHtmlLang } from './useTrans';

/**
 * Formats dépendant de la langue courante (dates, montants, nombres).
 * Remplace les 'fr-CA' en dur : la langue vient du serveur (prop partagée `locale`).
 */

type DateInput = string | number | Date | null | undefined;

function toDate(value: DateInput): Date | null {
    if (value === null || value === undefined || value === '') return null;
    // Une date seule (AAAA-MM-JJ) est interprétée en heure locale, pas en UTC
    if (typeof value === 'string' && /^\d{4}-\d{2}-\d{2}$/.test(value)) {
        const [y, m, d] = value.split('-').map(Number);
        return new Date(y, m - 1, d);
    }
    const date = value instanceof Date ? value : new Date(value);
    return isNaN(date.getTime()) ? null : date;
}

export function formatDate(value: DateInput, options: Intl.DateTimeFormatOptions = { dateStyle: 'medium' }, fallback = '—'): string {
    const date = toDate(value);
    return date ? date.toLocaleDateString(currentHtmlLang(), options) : fallback;
}

export function formatDateTime(
    value: DateInput,
    options: Intl.DateTimeFormatOptions = { dateStyle: 'medium', timeStyle: 'short' },
    fallback = '—',
): string {
    const date = toDate(value);
    return date ? date.toLocaleString(currentHtmlLang(), options) : fallback;
}

export function formatTime(value: DateInput, options: Intl.DateTimeFormatOptions = { hour: '2-digit', minute: '2-digit' }, fallback = '—'): string {
    const date = toDate(value);
    return date ? date.toLocaleTimeString(currentHtmlLang(), options) : fallback;
}

export function formatNumber(value: number | string | null | undefined, options: Intl.NumberFormatOptions = {}): string {
    const number = Number(value ?? 0);
    return new Intl.NumberFormat(currentHtmlLang(), options).format(isNaN(number) ? 0 : number);
}

export function formatMoney(value: number | string | null | undefined, currency = 'CAD', options: Intl.NumberFormatOptions = {}): string {
    return formatNumber(value, { style: 'currency', currency, ...options });
}

export function useFormat() {
    return { formatDate, formatDateTime, formatTime, formatNumber, formatMoney, locale: currentHtmlLang };
}
