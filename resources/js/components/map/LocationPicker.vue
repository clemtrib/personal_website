<script setup lang="ts">
import type * as Leaflet from 'leaflet';
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';

import { loadLeaflet, pinIcon, TILE_ATTRIBUTION, TILE_URL } from '@/lib/leaflet';

/**
 * Aperçu de la position du freelance : clic sur la carte ou glisser-déposer du repère pour l'ajuster.
 * La position est arrondie côté serveur (~1 km) : niveau ville, jamais l'adresse.
 */
const props = defineProps<{ latitude: number | null; longitude: number | null }>();
const emit = defineEmits<{ (e: 'update', position: { latitude: number; longitude: number }): void }>();

const el = ref<HTMLElement | null>(null);
let L: typeof Leaflet | null = null;
let map: Leaflet.Map | null = null;
let marker: Leaflet.Marker | null = null;

const DEFAULT_VIEW: [number, number] = [46.8, -71.2]; // Québec, vue d'ensemble

function round(v: number) {
    return Math.round(v * 100) / 100;
}

function place(lat: number, lng: number, recenter: boolean) {
    if (!L || !map) return;
    if (!marker) {
        marker = L.marker([lat, lng], { draggable: true, icon: pinIcon(L) }).addTo(map);
        marker.on('dragend', () => {
            const p = marker!.getLatLng();
            emit('update', { latitude: round(p.lat), longitude: round(p.lng) });
        });
    } else {
        marker.setLatLng([lat, lng]);
    }
    if (recenter) map.setView([lat, lng], Math.max(map.getZoom(), 10));
}

onMounted(async () => {
    L = await loadLeaflet();
    if (!el.value) return;
    const hasPosition = props.latitude !== null && props.longitude !== null;
    map = L.map(el.value, { scrollWheelZoom: false }).setView(hasPosition ? [props.latitude!, props.longitude!] : DEFAULT_VIEW, hasPosition ? 10 : 5);
    L.tileLayer(TILE_URL, { attribution: TILE_ATTRIBUTION, maxZoom: 18 }).addTo(map);
    if (hasPosition) place(props.latitude!, props.longitude!, false);
    map.on('click', (e: Leaflet.LeafletMouseEvent) => {
        place(e.latlng.lat, e.latlng.lng, false);
        emit('update', { latitude: round(e.latlng.lat), longitude: round(e.latlng.lng) });
    });
});

// Position changée de l'extérieur (bouton « Localiser ») : on déplace le repère et on recentre
watch(
    () => [props.latitude, props.longitude],
    ([lat, lng]) => {
        if (lat === null || lng === null) {
            marker?.remove();
            marker = null;
            return;
        }
        const current = marker?.getLatLng();
        if (!current || round(current.lat) !== lat || round(current.lng) !== lng) place(lat, lng, true);
    },
);

onBeforeUnmount(() => map?.remove());

/** Les onglets masquent la carte (v-show) : à recalculer quand elle redevient visible */
defineExpose({ refresh: () => map?.invalidateSize() });
</script>

<template>
    <div ref="el" class="pf-leaflet h-64 w-full overflow-hidden rounded-lg border" />
</template>
