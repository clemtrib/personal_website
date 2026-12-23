<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ref, onMounted } from 'vue';

const visible = ref(false);

onMounted(() => {
    if (!localStorage.getItem('cookie_consent')) {
        visible.value = true;
    }
});

function accept() {
    localStorage.setItem('cookie_consent', 'accepted');
    visible.value = false;
}

function decline() {
    localStorage.setItem('cookie_consent', 'declined');
    visible.value = false;
}
</script>

<template>
    <Transition enter-active-class="transition duration-300 ease-out" enter-from-class="translate-y-4 opacity-0" enter-to-class="translate-y-0 opacity-100" leave-active-class="transition duration-200 ease-in" leave-from-class="translate-y-0 opacity-100" leave-to-class="translate-y-4 opacity-0">
        <div v-if="visible" class="fixed bottom-0 left-0 right-0 z-50 border-t bg-background/95 px-4 py-4 backdrop-blur-sm shadow-lg">
            <div class="mx-auto flex max-w-5xl flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <p class="text-sm text-muted-foreground">
                    {{ $t('Ce site utilise des cookies techniques nécessaires à son fonctionnement, ainsi que des outils de monitoring (Sentry) et de protection anti-spam (reCAPTCHA).') }}
                    <Link href="/politique-confidentialite" class="underline hover:text-foreground">{{ $t('En savoir plus') }}</Link>.
                </p>
                <div class="flex shrink-0 gap-2">
                    <button @click="decline" class="rounded-md border px-4 py-1.5 text-sm font-medium hover:bg-muted">
                        {{ $t('Refuser') }}
                    </button>
                    <button @click="accept" class="rounded-md bg-[#4ade80] px-4 py-1.5 text-sm font-semibold text-[#0a192f] hover:bg-[#22c55e]">
                        {{ $t('Accepter') }}
                    </button>
                </div>
            </div>
        </div>
    </Transition>
</template>
