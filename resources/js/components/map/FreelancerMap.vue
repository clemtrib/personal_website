<script setup lang="ts">
import type * as Leaflet from 'leaflet';
import { onBeforeUnmount, onMounted, ref } from 'vue';

import { trans as t } from '@/composables/useTrans';
import { loadLeaflet, pinIcon, TILE_ATTRIBUTION, TILE_URL } from '@/lib/leaflet';

export interface MapFreelancer {
    name: string;
    slug: string;
    headline: string | null;
    freelancer_location: string | null;
    latitude: number;
    longitude: number;
}

/**
 * Carte du répertoire. Les positions sont arrondies au niveau de la ville : les freelances d'une même ville
 * partagent un repère (avec leur nombre) dont la bulle liste les profils.
 */
const props = defineProps<{ freelancers: MapFreelancer[] }>();

const el = ref<HTMLElement | null>(null);
let map: Leaflet.Map | null = null;

function escape(s: string | null): string {
    const div = document.createElement('div');
    div.textContent = s ?? '';
    return div.innerHTML;
}

onMounted(async () => {
    const L = await loadLeaflet();
    if (!el.value) return;
    map = L.map(el.value, { scrollWheelZoom: false });
    L.tileLayer(TILE_URL, { attribution: TILE_ATTRIBUTION, maxZoom: 18 }).addTo(map);

    const groups = new Map<string, MapFreelancer[]>();
    for (const f of props.freelancers) {
        const key = `${f.latitude},${f.longitude}`;
        groups.set(key, [...(groups.get(key) ?? []), f]);
    }

    const bounds: [number, number][] = [];
    for (const members of groups.values()) {
        const { latitude, longitude } = members[0];
        bounds.push([latitude, longitude]);
        const place = escape(members[0].freelancer_location);
        const list = members
            .map(
                (f) =>
                    `<li><a href="/freelancers/${encodeURIComponent(f.slug)}"><strong>${escape(f.name)}</strong></a>${f.headline ? `<br><span>${escape(f.headline)}</span>` : ''}</li>`,
            )
            .join('');
        L.marker([latitude, longitude], {
            icon: pinIcon(L, members.length > 1 ? String(members.length) : ''),
            title: members.map((f) => f.name).join(', '),
        })
            .bindPopup(`<div class="pf-map-popup">${place ? `<p>${place}</p>` : ''}<ul>${list}</ul></div>`)
            .addTo(map);
    }

    if (bounds.length === 1) map.setView(bounds[0], 10);
    else map.fitBounds(bounds, { padding: [40, 40], maxZoom: 10 });
});

onBeforeUnmount(() => map?.remove());
</script>

<template>
    <div ref="el" class="pf-leaflet h-80 w-full overflow-hidden rounded-xl border" :aria-label="t('Carte des freelancers')" role="region" />
</template>
