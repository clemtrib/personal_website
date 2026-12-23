import type * as Leaflet from 'leaflet';

/**
 * Chargement différé de Leaflet (bibliothèque + CSS) : seules les pages qui affichent une carte le téléchargent.
 * Fonds de carte OpenStreetMap ; l'attribution est obligatoire.
 */
export async function loadLeaflet(): Promise<typeof Leaflet> {
    const [L] = await Promise.all([import('leaflet'), import('leaflet/dist/leaflet.css')]);
    return (L as unknown as { default?: typeof Leaflet }).default ?? (L as typeof Leaflet);
}

export const TILE_URL = 'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png';
export const TILE_ATTRIBUTION = '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a>';

/** Repère en HTML/CSS (évite les images d'icône par défaut de Leaflet, mal résolues par Vite) */
export function pinIcon(L: typeof Leaflet, label = ''): Leaflet.DivIcon {
    return L.divIcon({
        className: 'pf-map-pin',
        html: `<span><b>${label}</b></span>`,
        iconSize: [30, 30],
        iconAnchor: [15, 30],
        popupAnchor: [0, -28],
    });
}
