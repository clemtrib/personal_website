<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import FormActions from '@/components/form/FormActions.vue';
import FormSection from '@/components/form/FormSection.vue';
import { DateRangeInput } from '@/components/ui/date-range-input';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { NativeSelect } from '@/components/ui/native-select';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { GripVertical, Plus, Trash2 } from 'lucide-vue-next';
import { computed, watch } from 'vue';
import draggable from 'vuedraggable';
import Toast from '../components/Toast.vue';

interface Customer {
    id: number;
    name: string;
    address_line_1: string;
    address_line_2: string;
    tjm: number | null;
}

interface Line {
    label: string;
    quantity: number | null;
    rate: number | null;
}

const props = defineProps<{
    customers: Customer[];
    default_label?: string | null;
    /** Conversion d'une soumission : client et lignes préremplis */
    prefill?: { quote_id: number; quote_reference: string; customer_id: number | null; lines: Line[] } | null;
}>();

const form = useForm({
    customer_id: (props.prefill?.customer_id ?? null) as number | null,
    date_range: null as string[] | null,
    lines: (props.prefill?.lines.length
        ? props.prefill.lines.map((l) => ({ ...l }))
        : [{ label: props.default_label ?? '', quantity: null, rate: null }]) as Line[],
    quote_id: props.prefill?.quote_id ?? null,
});

// Auto-remplir le taux uniquement sur la première ligne
watch(
    () => form.customer_id,
    (id) => {
        const customer = props.customers.find((c) => c.id === id);
        if (customer?.tjm && !form.lines[0].rate) {
            form.lines[0].rate = customer.tjm;
        }
    },
);

const selectedCustomer = computed(() => props.customers.find((c) => c.id === form.customer_id));

// Clé stable par ligne pour le glisser-déposer (les lignes n'ont pas d'identifiant)
const keys = new WeakMap<Line, number>();
let nextKey = 0;
const keyOf = (line: Line) => keys.get(line) ?? (keys.set(line, ++nextKey), nextKey);

function addLine() {
    form.lines.push({ label: '', quantity: null, rate: null });
}

function removeLine(index: number) {
    if (form.lines.length > 1) form.lines.splice(index, 1);
}

function lineTotal(line: Line): number | null {
    if (line.quantity && line.rate) return line.quantity * line.rate;
    return null;
}

const subtotal = computed(() => {
    const total = form.lines.reduce((sum, l) => {
        const t = lineTotal(l);
        return sum + (t ?? 0);
    }, 0);
    return total > 0 ? total.toFixed(2) : null;
});

const onSubmit = () => {
    form.post(route('bills.store'), { preserveScroll: true });
};

const page = usePage();
</script>

<template>
    <Toast :flash="page.props.flash" />
    <Head :title="$t('Nouvelle facture')" />

    <div class="mx-auto flex w-full max-w-4xl flex-col gap-4 p-4">
        <div>
            <h1 class="text-xl font-bold">{{ $t('Nouvelle facture') }}</h1>
            <p class="text-sm text-muted-foreground">
                {{ $t('Une facture envoyée ne se modifie plus : toute correction passe ensuite par une note de crédit.') }}
            </p>
        </div>

        <p v-if="prefill" class="rounded-md bg-sky-50 p-3 text-sm text-sky-900 dark:bg-sky-950/40 dark:text-sky-200">
            {{
                $t(
                    'Facture préremplie à partir de la soumission :reference : choisissez la période de facturation, vérifiez les lignes, puis créez la facture.',
                    { reference: prefill.quote_reference },
                )
            }}
        </p>

        <form class="flex flex-col gap-4" @submit.prevent="onSubmit">
            <FormSection :title="$t('Facture')">
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="grid content-start gap-2">
                        <Label for="customer_id">{{ $t('Client') }} *</Label>
                        <NativeSelect id="customer_id" v-model="form.customer_id" required>
                            <option :value="null" disabled>{{ $t('Sélectionner un client') }}</option>
                            <option v-for="customer in customers" :key="customer.id" :value="customer.id">{{ customer.name }}</option>
                        </NativeSelect>
                        <InputError :message="form.errors.customer_id" />
                    </div>
                    <div class="grid content-start gap-2">
                        <Label for="date_range">{{ $t('Période de facturation') }} *</Label>
                        <DateRangeInput id="date_range" v-model="form.date_range" type="text" required />
                        <InputError :message="form.errors.date_range" />
                    </div>
                </div>
            </FormSection>

            <FormSection :title="$t('Lignes de facturation')">
                <div class="hidden grid-cols-[20px_1fr_100px_120px_90px_32px] gap-2 text-xs font-medium uppercase text-muted-foreground sm:grid">
                    <span></span>
                    <span>{{ $t('Libellé') }}</span>
                    <span>{{ $t('Quantité') }}</span>
                    <span>{{ $t('Taux ($/unité)') }}</span>
                    <span class="text-right">{{ $t('Sous-total') }}</span>
                    <span></span>
                </div>

                <draggable
                    v-model="form.lines"
                    :item-key="keyOf"
                    handle=".line-handle"
                    ghost-class="line-ghost"
                    :animation="150"
                    class="flex flex-col gap-2"
                >
                    <template #item="{ element: line, index }">
                        <div class="grid grid-cols-1 gap-2 sm:grid-cols-[20px_1fr_100px_120px_90px_32px] sm:items-start">
                            <span
                                class="line-handle hidden h-10 cursor-grab items-center text-muted-foreground hover:text-foreground sm:flex"
                                :title="$t('Déplacer la ligne')"
                            >
                                <GripVertical class="h-4 w-4" />
                            </span>
                            <div>
                                <Input
                                    v-model="line.label"
                                    required
                                    :aria-label="$t('Libellé')"
                                    :placeholder="
                                        index === 0 ? default_label || $t('Libellé du produit / service') : $t('Libellé du produit / service')
                                    "
                                />
                                <InputError :message="(form.errors as any)[`lines.${index}.label`]" />
                            </div>
                            <div>
                                <Input
                                    v-model.number="line.quantity"
                                    type="number"
                                    min="0"
                                    step="0.5"
                                    required
                                    :aria-label="$t('Quantité')"
                                    :placeholder="$t('ex. 8')"
                                />
                                <InputError :message="(form.errors as any)[`lines.${index}.quantity`]" />
                            </div>
                            <div>
                                <Input
                                    v-model.number="line.rate"
                                    type="number"
                                    min="0"
                                    step="0.25"
                                    required
                                    :aria-label="$t('Taux ($/unité)')"
                                    :placeholder="selectedCustomer?.tjm ? `${selectedCustomer.tjm} $` : $t('ex. 95')"
                                />
                                <InputError :message="(form.errors as any)[`lines.${index}.rate`]" />
                            </div>
                            <div class="flex h-10 items-center justify-end text-sm font-medium">
                                <span v-if="lineTotal(line)">{{ lineTotal(line)!.toFixed(2) }} $</span>
                                <span v-else class="text-muted-foreground">—</span>
                            </div>
                            <button
                                type="button"
                                :disabled="form.lines.length === 1"
                                class="flex h-10 items-center justify-center rounded-md text-muted-foreground hover:text-red-600 disabled:opacity-30"
                                :title="$t('Supprimer cette ligne')"
                                @click="removeLine(index)"
                            >
                                <Trash2 class="h-4 w-4" />
                            </button>
                        </div>
                    </template>
                </draggable>

                <button type="button" class="flex w-fit items-center gap-1 text-sm text-primary hover:underline" @click="addLine">
                    <Plus class="h-4 w-4" /> {{ $t('Ajouter une ligne') }}
                </button>

                <div v-if="subtotal" class="flex flex-wrap items-baseline justify-end gap-2 border-t pt-3 text-sm">
                    <span class="text-muted-foreground">{{ $t('Sous-total estimé :') }}</span>
                    <strong class="text-base">{{ subtotal }} $</strong>
                    <span v-if="selectedCustomer?.tjm" class="text-xs text-muted-foreground">
                        {{ $t('— taux client : :tjm $/h', { tjm: selectedCustomer.tjm }) }}
                    </span>
                </div>
            </FormSection>

            <FormActions :label="$t('Créer la facture')" :processing="form.processing" :cancel-href="route('bills')" />
        </form>
    </div>
</template>
