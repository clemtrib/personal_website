<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { DateRangeInput } from '@/components/ui/date-range-input';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { LoaderCircle, Plus, Trash2 } from 'lucide-vue-next';
import { computed, watch } from 'vue';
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

    <div class="rounded-lg bg-white p-6 shadow dark:bg-gray-800">
        <form @submit.prevent="onSubmit">
            <!-- Période de facturation -->
            <div class="mb-4">
                <Label for="date_range" class="block text-sm font-medium text-gray-700 dark:text-gray-300">{{ $t('Période de facturation') }}</Label>
                <DateRangeInput
                    id="date_range"
                    type="text"
                    required
                    autofocus
                    tabindex="1"
                    v-model="form.date_range"
                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring focus:ring-indigo-200 focus:ring-opacity-50 dark:border-gray-600 dark:bg-gray-700 dark:text-white"
                />
                <p v-if="form.errors.date_range" class="mt-1 text-sm text-red-600">{{ form.errors.date_range }}</p>
            </div>

            <!-- Client -->
            <div class="mb-6">
                <Label for="customer_id" class="block text-sm font-medium text-gray-700 dark:text-gray-300">{{ $t('Client') }}</Label>
                <select
                    id="customer_id"
                    required
                    v-model="form.customer_id"
                    class="mt-1 block h-[42px] w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring focus:ring-indigo-200 focus:ring-opacity-50 dark:border-gray-600 dark:bg-gray-700 dark:text-white"
                >
                    <option :value="null" disabled>{{ $t('Sélectionner un client') }}</option>
                    <option v-for="customer in customers" :key="customer.id" :value="customer.id">{{ customer.name }}</option>
                </select>
            </div>

            <!-- Lignes de facturation -->
            <div class="mb-2">
                <Label class="block text-sm font-medium text-gray-700 dark:text-gray-300">{{ $t('Lignes de facturation') }}</Label>
            </div>

            <!-- En-tête colonnes -->
            <div class="mb-1 hidden grid-cols-[1fr_100px_120px_90px_32px] gap-2 text-xs font-medium text-gray-500 dark:text-gray-400 sm:grid">
                <span>{{ $t('Libellé') }}</span>
                <span>{{ $t('Quantité') }}</span>
                <span>{{ $t('Taux ($/unité)') }}</span>
                <span class="text-right">{{ $t('Sous-total') }}</span>
                <span></span>
            </div>

            <div
                v-for="(line, index) in form.lines"
                :key="index"
                class="mb-2 grid grid-cols-1 gap-2 sm:grid-cols-[1fr_100px_120px_90px_32px] sm:items-center"
            >
                <!-- Libellé -->
                <div>
                    <Input
                        :placeholder="index === 0 ? default_label || $t('Libellé du produit / service') : $t('Libellé du produit / service')"
                        v-model="line.label"
                        required
                        class="w-full text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white"
                    />
                    <p v-if="(form.errors as any)[`lines.${index}.label`]" class="mt-0.5 text-xs text-red-600">
                        {{ (form.errors as any)[`lines.${index}.label`] }}
                    </p>
                </div>

                <!-- Quantité -->
                <div>
                    <Input
                        type="number"
                        min="0"
                        step="0.5"
                        :placeholder="$t('ex. 8')"
                        v-model.number="line.quantity"
                        required
                        class="w-full text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white"
                    />
                    <p v-if="(form.errors as any)[`lines.${index}.quantity`]" class="mt-0.5 text-xs text-red-600">
                        {{ (form.errors as any)[`lines.${index}.quantity`] }}
                    </p>
                </div>

                <!-- Taux -->
                <div>
                    <Input
                        type="number"
                        min="0"
                        step="0.25"
                        :placeholder="selectedCustomer?.tjm ? `${selectedCustomer.tjm} $` : $t('ex. 95')"
                        v-model.number="line.rate"
                        required
                        class="w-full text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white"
                    />
                    <p v-if="(form.errors as any)[`lines.${index}.rate`]" class="mt-0.5 text-xs text-red-600">
                        {{ (form.errors as any)[`lines.${index}.rate`] }}
                    </p>
                </div>

                <!-- Sous-total ligne -->
                <div class="text-right text-sm font-medium text-gray-700 dark:text-gray-300">
                    <span v-if="lineTotal(line)">{{ lineTotal(line)!.toFixed(2) }} $</span>
                    <span v-else class="text-gray-400">—</span>
                </div>

                <!-- Supprimer -->
                <button
                    type="button"
                    :disabled="form.lines.length === 1"
                    class="flex items-center justify-center rounded-md p-1 text-gray-400 hover:text-red-500 disabled:opacity-30"
                    @click="removeLine(index)"
                    :title="$t('Supprimer cette ligne')"
                >
                    <Trash2 class="h-4 w-4" />
                </button>
            </div>

            <!-- Ajouter une ligne -->
            <button
                type="button"
                class="mb-5 mt-1 flex items-center gap-1 text-sm text-indigo-600 hover:text-indigo-800 dark:text-indigo-400"
                @click="addLine"
            >
                <Plus class="h-4 w-4" />
                {{ $t('Ajouter une ligne') }}
            </button>

            <!-- Sous-total estimé -->
            <div v-if="subtotal" class="mb-6 rounded-lg border border-blue-100 bg-blue-50 px-4 py-3 text-sm dark:border-blue-800 dark:bg-blue-900/20">
                <span class="text-gray-600 dark:text-gray-300">{{ $t('Sous-total estimé :') }} </span>
                <strong class="text-gray-900 dark:text-white">{{ subtotal }} $</strong>
                <span v-if="selectedCustomer?.tjm" class="ml-2 text-xs text-gray-400">
                    {{ $t('— taux client : :tjm $/h', { tjm: selectedCustomer.tjm }) }}
                </span>
            </div>

            <!-- Bouton -->
            <div class="mt-2">
                <Button type="submit" class="w-full" :disabled="form.processing">
                    <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin" />
                    {{ $t('Créer la facture') }}
                </Button>
            </div>
        </form>
    </div>
</template>
