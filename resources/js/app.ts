import '../css/app.css';

import * as Sentry from '@sentry/vue';
import { createInertiaApp } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import type { DefineComponent } from 'vue';
import { createApp, h } from 'vue';
import AlertBanner from './components/AlertBanner.vue';
import CookieNotice from './components/CookieNotice.vue';
/*import { ZiggyVue } from '../../vendor/tightenco/ziggy';*/
import { ZiggyVue } from 'ziggy-js';

import { initializeTheme } from './composables/useAppearance';
import { currentHtmlLang, trans, transChoice } from './composables/useTrans';
import Toast from 'vue-toastification';
import 'vue-toastification/dist/index.css';
import AOS from 'aos';
import 'aos/dist/aos.css';

import VCalendar from 'v-calendar';
import 'v-calendar/style.css';

// Extend ImportMeta interface for Vite...
declare module 'vite/client' {
    interface ImportMetaEnv {
        readonly VITE_APP_NAME: string;
        [key: string]: string | boolean | undefined;
    }

    interface ImportMeta {
        readonly env: ImportMetaEnv;
        readonly glob: <T>(pattern: string) => Record<string, () => Promise<T>>;
    }
}

const appName = import.meta.env.VITE_APP_NAME || '';

createInertiaApp({
    title: (title) => `${title} - ${appName}`,
    resolve: (name) => resolvePageComponent(`./pages/${name}.vue`, import.meta.glob<DefineComponent>('./pages/**/*.vue')),
    setup({ el, App, props, plugin }) {
        const app = createApp({ render: () => [h(App, props), h(AlertBanner), h(CookieNotice)] })
            .use(plugin)
            .use(ZiggyVue)
            .use(Toast, {
                position: "top-right",
                timeout: 5000
            })
            .use(VCalendar, {});

        // Traduction de l'interface : $t('Texte source') dans les gabarits
        app.config.globalProperties.$t = trans;
        app.config.globalProperties.$tc = transChoice;
        app.config.globalProperties.$htmlLang = currentHtmlLang;

        Sentry.init({
            app,
            dsn: import.meta.env.VITE_SENTRY_DSN as string,
            environment: import.meta.env.MODE,
            enabled: !!import.meta.env.VITE_SENTRY_DSN,
            // Pas de rejeu de session (enregistrement de l'écran) : seulement les erreurs et un échantillon de performance
            integrations: [Sentry.browserTracingIntegration()],
            tracesSampleRate: 0.2,
            sendDefaultPii: false,
        });

        app.mount(el);

        AOS.init({
            duration: 800,
            once: true,
        })
    },
    progress: {
        color: '#4B5563',
    },
});

// This will set light / dark mode on page load...
initializeTheme();
