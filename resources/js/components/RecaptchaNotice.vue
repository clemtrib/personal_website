<script setup lang="ts">
/** Mention reCAPTCHA sous les formulaires protégés (informe l'utilisateur de l'envoi de données à Google) */
const enabled = !!import.meta.env.VITE_RECAPTCHA_SITE_KEY;
</script>

<template>
    <p v-if="enabled" class="text-xs text-muted-foreground">
        {{ $t('Formulaire protégé par reCAPTCHA de Google :') }}
        <a href="https://policies.google.com/privacy" target="_blank" rel="noopener noreferrer" class="underline hover:text-foreground">{{
            $t('confidentialité')
        }}</a>
        ·
        <a href="https://policies.google.com/terms" target="_blank" rel="noopener noreferrer" class="underline hover:text-foreground">{{
            $t('conditions')
        }}</a>
    </p>
</template>
