import type { Replacements } from '@/composables/useTrans';

declare module 'vue' {
    interface ComponentCustomProperties {
        $t: (key: string, replacements?: Replacements) => string;
        $tc: (key: string, count: number, replacements?: Replacements) => string;
        $htmlLang: () => string;
    }
}

export {};
