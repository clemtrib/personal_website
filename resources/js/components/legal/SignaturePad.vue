<script setup lang="ts">
import { Eraser } from 'lucide-vue-next';
import { onBeforeUnmount, onMounted, ref } from 'vue';

/**
 * Zone de signature manuscrite (canvas natif, souris / doigt / stylet).
 * v-model : image PNG en data URL, ou null tant que rien n'est tracé.
 */
const model = defineModel<string | null>({ default: null });

const canvas = ref<HTMLCanvasElement | null>(null);
let ctx: CanvasRenderingContext2D | null = null;
let drawing = false;
let last: { x: number; y: number } | null = null;
let resizeObserver: ResizeObserver | null = null;

function setup() {
    const el = canvas.value;
    if (!el) return;
    const ratio = Math.max(window.devicePixelRatio || 1, 1);
    const { width, height } = el.getBoundingClientRect();
    el.width = Math.round(width * ratio);
    el.height = Math.round(height * ratio);
    ctx = el.getContext('2d');
    if (!ctx) return;
    ctx.scale(ratio, ratio);
    ctx.lineWidth = 2.2;
    ctx.lineCap = 'round';
    ctx.lineJoin = 'round';
    ctx.strokeStyle = '#111827';
    model.value = null; // redimensionner efface le tracé
}

function point(e: PointerEvent) {
    const rect = canvas.value!.getBoundingClientRect();
    return { x: e.clientX - rect.left, y: e.clientY - rect.top };
}

function down(e: PointerEvent) {
    if (!ctx) return;
    drawing = true;
    last = point(e);
    canvas.value!.setPointerCapture(e.pointerId);
    ctx.beginPath();
    ctx.arc(last.x, last.y, 1, 0, Math.PI * 2);
    ctx.fillStyle = '#111827';
    ctx.fill();
}

function move(e: PointerEvent) {
    if (!drawing || !ctx || !last) return;
    const p = point(e);
    ctx.beginPath();
    ctx.moveTo(last.x, last.y);
    ctx.lineTo(p.x, p.y);
    ctx.stroke();
    last = p;
}

function up() {
    if (!drawing) return;
    drawing = false;
    last = null;
    model.value = canvas.value!.toDataURL('image/png');
}

function clear() {
    if (!ctx || !canvas.value) return;
    ctx.save();
    ctx.setTransform(1, 0, 0, 1, 0, 0);
    ctx.clearRect(0, 0, canvas.value.width, canvas.value.height);
    ctx.restore();
    model.value = null;
}

onMounted(() => {
    setup();
    resizeObserver = new ResizeObserver(() => setup());
    if (canvas.value) resizeObserver.observe(canvas.value);
});
onBeforeUnmount(() => resizeObserver?.disconnect());

defineExpose({ clear });
</script>

<template>
    <div class="relative">
        <canvas
            ref="canvas"
            class="h-36 w-full touch-none rounded-md border border-dashed border-neutral-400 bg-white"
            :aria-label="$t('Zone de signature')"
            @pointerdown.prevent="down"
            @pointermove.prevent="move"
            @pointerup="up"
            @pointercancel="up"
            @pointerleave="up"
        />
        <span v-if="!model" class="pointer-events-none absolute inset-0 flex items-center justify-center text-sm text-neutral-400">{{
            $t('Tracez votre signature ici (facultatif)')
        }}</span>
        <button
            v-else
            type="button"
            class="absolute right-2 top-2 inline-flex items-center gap-1 rounded bg-white/90 px-2 py-1 text-xs text-neutral-600 shadow hover:bg-neutral-100"
            @click="clear"
        >
            <Eraser class="h-3.5 w-3.5" /> {{ $t('Effacer') }}
        </button>
    </div>
</template>
