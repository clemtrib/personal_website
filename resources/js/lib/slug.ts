/**
 * Identifiant public (URL du profil) : lettres non accentuées, chiffres et tirets uniquement.
 * Même règle que User::SLUG_REGEX côté serveur ; ici on corrige la saisie au fil de la frappe
 * (« Jean Dupré » → « Jean-Dupre »).
 */
export function sanitizeSlug(value: string): string {
    return value
        .normalize('NFD')
        .replace(/[̀-ͯ]/g, '')
        .replace(/[\s_.]+/g, '-')
        .replace(/[^A-Za-z0-9-]/g, '')
        .replace(/-{2,}/g, '-');
}
