
<script setup lang="ts">
const props = defineProps < {
    readyToLoad: boolean,
    schools: Array < {
        id: BigInteger,
        school: string,
        graduation: string,
        date: string,
    } > ;
} > ();
</script>

<template>
    <section v-if="props.readyToLoad" id="schools" class="pf-half px-6 py-20 bg-[var(--pf-bg)] text-[var(--pf-text)]" data-aos="flip-right">
        <h2 class="text-3xl font-bold mb-10 border-b-2 border-[var(--pf-accent)] inline-block">{{ $t('Formation') }}</h2>
        <div class="space-y-10"  v-for="school in schools" :key="school.id">
            <p class="mt-4 text-[var(--pf-muted)]">
                <span class="text-[var(--pf-accent)]">{{ new Date(school.date).toLocaleDateString($htmlLang(), { year: 'numeric' }) }}</span> - {{ school.school }} <small>{{ school.location }}</small>
                <span v-html="school.graduation"></span>
            </p>
        </div>
    </section>
</template>
