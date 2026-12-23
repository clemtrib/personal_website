import { ref } from 'vue';

// État partagé : permet à une section (ex. Services) de pré-remplir le formulaire de contact
const prefill = ref<{ message: string; at: number } | null>(null);

export function useContactPrefill() {
    const requestContact = (message: string) => {
        prefill.value = { message, at: Date.now() };
        document.getElementById('contact')?.scrollIntoView({ behavior: 'smooth' });
    };

    return { prefill, requestContact };
}
