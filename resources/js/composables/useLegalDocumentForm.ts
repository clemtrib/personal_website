import { router, type InertiaForm } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, onMounted, type Ref } from 'vue';

import { trans as t } from '@/composables/useTrans';
import { blanksCount, fromGeneric, type Clause, type ClauseLibraryData } from '@/lib/legalDocuments';

interface Options {
    contractId: number;
    /** contracts | demand-letters */
    routePrefix: string;
    readonly: Ref<boolean>;
    library: () => ClauseLibraryData;
    /** Données envoyées au serveur (ex. bill_ids pour une mise en demeure) */
    transform?: (data: any) => any;
    beforeSave?: () => void;
    flash?: (uid: string) => void;
}

/**
 * Logique commune des éditeurs de documents juridiques : enregistrement (bouton, Ctrl/Cmd+S),
 * ajout de clauses, « Insérer les indispensables », champs à compléter, alerte en quittant la page.
 */
export function useLegalDocumentForm<T extends { clauses: Clause[] }>(form: InertiaForm<T>, options: Options) {
    function save() {
        options.beforeSave?.();
        form.transform((data) => (options.transform ? options.transform(data) : data)).put(
            route(`${options.routePrefix}.update`, options.contractId),
            {
                preserveScroll: true,
                onSuccess: () => form.defaults(),
            },
        );
    }

    function append(clause: Clause) {
        form.clauses.push(clause);
        options.flash?.(clause.uid);
    }

    const usedSources = computed(() => new Set(form.clauses.map((c) => c.source).filter((s): s is string => !!s)));

    function insertEssentials() {
        const library = options.library();
        for (const key of library.essentials) {
            const clause = library.generic.find((c) => c.key === key);
            if (clause && !usedSources.value.has(`generic:${key}`)) form.clauses.push(fromGeneric(clause));
        }
    }

    const blanks = computed(() => blanksCount(form.clauses));

    // --- Raccourci clavier et modifications non enregistrées ---
    function onKeydown(e: KeyboardEvent) {
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's' && !options.readonly.value) {
            e.preventDefault();
            save();
        }
    }
    function onBeforeUnload(e: BeforeUnloadEvent) {
        if (form.isDirty && !options.readonly.value) e.preventDefault();
    }
    let removeGuard: (() => void) | null = null;
    onMounted(() => {
        window.addEventListener('keydown', onKeydown);
        window.addEventListener('beforeunload', onBeforeUnload);
        removeGuard = router.on('before', (event) => {
            const visit = event.detail.visit;
            const leaving = visit.method === 'get' && !visit.url.pathname.endsWith(`/${options.contractId}/edit`);
            if (leaving && form.isDirty && !options.readonly.value)
                return confirm(t('Des modifications ne sont pas enregistrées. Quitter quand même ?'));
        });
    });
    onBeforeUnmount(() => {
        window.removeEventListener('keydown', onKeydown);
        window.removeEventListener('beforeunload', onBeforeUnload);
        removeGuard?.();
    });

    return { save, append, insertEssentials, usedSources, blanks };
}
