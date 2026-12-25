import { onBeforeUnmount, onMounted, ref } from 'vue';

/** Suit le thème appliqué (classe `dark` sur <html>, posée par useAppearance) sans le modifier. */
export function useIsDark() {
    const isDark = ref(typeof document !== 'undefined' && document.documentElement.classList.contains('dark'));
    let observer: MutationObserver | undefined;

    onMounted(() => {
        observer = new MutationObserver(() => (isDark.value = document.documentElement.classList.contains('dark')));
        observer.observe(document.documentElement, { attributes: true, attributeFilter: ['class'] });
    });
    onBeforeUnmount(() => observer?.disconnect());

    return isDark;
}
