/**
 * Documents juridiques (contrats, mises en demeure) : types et utilitaires partagés par les éditeurs.
 * Voir App\Models\Contract et les bibliothèques App\Support\ContractClauses / DemandLetterClauses.
 */

/** draft → finalized → signed (contrats signés électroniquement par les deux parties) */
export type DocumentStatus = 'draft' | 'finalized' | 'signed';

export interface Party {
    person_name: string | null;
    company: string | null;
    neq: string | null;
    address_line_1: string | null;
    address_line_2: string | null;
    city: string | null;
    province: string | null;
    zip_code: string | null;
    email: string | null;
    phone?: string | null;
    tps?: string | null;
    tvq?: string | null;
}

/** Clause ou paragraphe du document (texte propre au document) */
export interface Clause {
    uid: string;
    title: string;
    body: string;
    source: string | null;
    /** Élément spécial sans texte, ex. 'bills' : tableau des factures impayées */
    block?: string | null;
}

export interface GenericClause {
    key: string;
    category: string;
    title: string;
    body: string;
    hint: string | null;
    block?: string;
}

export interface CustomClause {
    id: number;
    title: string;
    body: string;
}

export interface ClauseLibraryData {
    categories: Record<string, string>;
    essentials: string[];
    generic: GenericClause[];
    custom: CustomClause[];
    watchList: { title: string; text: string }[];
    variables: Record<string, string>;
}

export function uid(): string {
    return typeof crypto !== 'undefined' && 'randomUUID' in crypto ? crypto.randomUUID() : `${Date.now()}-${Math.random().toString(36).slice(2)}`;
}

export function fromGeneric(c: GenericClause): Clause {
    return { uid: uid(), title: c.title, body: c.body, source: `generic:${c.key}`, ...(c.block ? { block: c.block } : {}) };
}

export function fromCustom(c: CustomClause): Clause {
    return { uid: uid(), title: c.title, body: c.body, source: `custom:${c.id}` };
}

export function stripTags(html: string): string {
    return html.replace(/<[^>]+>/g, ' ');
}

/** Passages à compléter : [ … ] */
export const BLANK = /\[([^[\]<>]{1,80})\]/g;

export function blanksCount(clauses: Clause[]): number {
    return clauses.reduce((n, c) => n + (stripTags(c.body).match(BLANK)?.length ?? 0), 0);
}

function escapeHtml(s: string): string {
    return s.replace(/[&<>"']/g, (ch) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[ch]!);
}

/** Affichage d'un corps de clause : variables {{…}} remplacées, passages [ … ] surlignés */
export function renderClause(html: string, variables: Record<string, string> = {}): string {
    return html
        .replace(/\{\{\s*([a-z_]+)\s*\}\}/g, (m, name) => (name in variables ? `<span class="doc-var">${escapeHtml(variables[name])}</span>` : m))
        .replace(BLANK, '<mark class="contract-blank">[$1]</mark>');
}

export function partyLines(p: Party, labels: { representedBy: (name: string) => string; neq: (neq: string) => string }): string[] {
    const name = p.company || p.person_name;
    return [
        p.company && p.person_name ? labels.representedBy(p.person_name) : null,
        p.neq ? labels.neq(p.neq) : null,
        p.address_line_1,
        p.address_line_2,
        [p.city, p.province, p.zip_code].filter(Boolean).join(' ') || null,
        p.email,
        p.phone ?? null,
    ].filter((l): l is string => !!l && l !== name);
}

export const emptyParty = (): Party => ({
    person_name: null,
    company: null,
    neq: null,
    address_line_1: null,
    address_line_2: null,
    city: null,
    province: null,
    zip_code: null,
    email: null,
});

// --- Signature électronique et envois ---

export interface SignatureSummary {
    id: number;
    role: 'provider' | 'customer';
    name: string;
    email: string;
    status: 'pending' | 'signed' | 'cancelled' | 'expired';
    sent_at: string | null;
    token_expires_at: string | null;
    signed_at: string | null;
    signed_name: string | null;
    ip: string | null;
    has_image: boolean;
}

export interface SigningState {
    signatures: SignatureSummary[];
    document_sha256: string | null;
    signed_at: string | null;
    signed_sha256: string | null;
    defaults: { name: string; email: string; provider_name: string };
}

export interface DocumentSendRow {
    id: number;
    kind: 'document' | 'signature_request' | 'signed_copy';
    to: string;
    cc: string | null;
    subject: string;
    created_at: string;
}

// --- Types de documents ---

export type LegalType = 'contract' | 'demand_letter' | 'nda' | 'amendment' | 'quote';

/** Préfixe des noms de route Laravel (contracts.edit, ndas.store, …) */
export const LEGAL_ROUTES: Record<LegalType, string> = {
    contract: 'contracts',
    demand_letter: 'demand-letters',
    nda: 'ndas',
    amendment: 'amendments',
    quote: 'quotes',
};

/** Soumission : ligne chiffrée */
export interface QuoteLine {
    label: string;
    quantity: number | null;
    rate: number | null;
}

/** Mêmes règles que les factures : TPS 5 % et TVQ 9,975 % si le prestataire a ses deux numéros */
export function quoteTotals(lines: QuoteLine[], taxed: boolean) {
    const round = (n: number) => Math.round(n * 100) / 100;
    const subtotal = round(lines.reduce((sum, l) => sum + (Number(l.quantity) || 0) * (Number(l.rate) || 0), 0));
    const tps = taxed ? round(subtotal * 0.05) : null;
    const tvq = taxed ? round(subtotal * 0.09975) : null;
    return { subtotal, tps, tvq, total: round(subtotal + (tps ?? 0) + (tvq ?? 0)) };
}
