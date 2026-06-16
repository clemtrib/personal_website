const SITE_KEY = import.meta.env.VITE_RECAPTCHA_SITE_KEY as string | undefined;

function loadScript(): Promise<void> {
    if (!SITE_KEY || typeof window.grecaptcha !== 'undefined') return Promise.resolve();

    return new Promise((resolve) => {
        const script = document.createElement('script');
        script.src = `https://www.google.com/recaptcha/api.js?render=${SITE_KEY}`;
        script.async = true;
        script.defer = true;
        script.onload = () => resolve();
        document.head.appendChild(script);
    });
}

export function useRecaptcha() {
    async function executeRecaptcha(action: string): Promise<string> {
        if (!SITE_KEY) return '';
        await loadScript();
        return new Promise((resolve) => {
            window.grecaptcha.ready(() => {
                window.grecaptcha.execute(SITE_KEY, { action }).then(resolve);
            });
        });
    }

    return { executeRecaptcha };
}
