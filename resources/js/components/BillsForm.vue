<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { DateRangeInput } from '@/components/ui/date-range-input';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { LoaderCircle } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';
import Toast from '../components/Toast.vue';

interface Customer {
    id: number;
    name: string;
    address_line_1: string;
    address_line_2: string;
    tjm: number | null;
}

const props = defineProps<{
    customers: Customer[];
    default_label?: string | null;
}>();

const form = useForm({
    customer_id: null as number | null,
    label: props.default_label ?? '',
    hours: null as number | null,
    rate: null as number | null,
    date_range: null as string[] | null,
});

// Auto-remplir le taux quand le client change
watch(() => form.customer_id, (id) => {
    const customer = props.customers.find(c => c.id === id);
    if (customer?.tjm) {
        form.rate = customer.tjm;
    }
});

const selectedCustomer = computed(() => props.customers.find(c => c.id === form.customer_id));

const subtotal = computed(() => {
    if (form.hours && form.rate) return (form.hours * form.rate).toFixed(2);
    return null;
});

const onSubmit = () => {
    form.post(route('bills.store'), { preserveScroll: true });
};

const page = usePage();
</script>

<template>
    <Toast :flash="page.props.flash" />
    <Head title="Nouvelle facture" />

    <div class="rounded-lg bg-white p-6 shadow dark:bg-gray-800">
        <form @submit.prevent="onSubmit">
            <!-- Période de facturation -->
            <div class="mb-4">
                <Label for="date_range" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Période de facturation</Label>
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
            <div class="mb-4">
                <Label for="customer_id" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Client</Label>
                <select
                    id="customer_id"
                    required
                    v-model="form.customer_id"
                    class="mt-1 block h-[42px] w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring focus:ring-indigo-200 focus:ring-opacity-50 dark:border-gray-600 dark:bg-gray-700 dark:text-white"
                >
                    <option :value="null" disabled>Sélectionner un client</option>
                    <option v-for="customer in customers" :key="customer.id" :value="customer.id">{{ customer.name }}</option>
                </select>
            </div>

            <!-- Libellé -->
            <div class="mb-4">
                <Label for="label" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Libellé produit</Label>
                <Input
                    id="label"
                    type="text"
                    required
                    tabindex="2"
                    v-model="form.label"
                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-300 focus:ring focus:ring-indigo-200 focus:ring-opacity-50 dark:border-gray-600 dark:bg-gray-700 dark:text-white"
                />
                <p v-if="form.errors.label" class="mt-1 text-sm text-red-600">{{ form.errors.label }}</p>
            </div>

            <!-- Heures -->
            <div class="mb-4">
                <Label for="hours" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Nombre d'heures travaillées</Label>
                <Input
                    id="hours"
                    type="number"
                    min="0"
                    step="1"
                    required
                    tabindex="3"
                    v-model="form.hours"
                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-300 focus:ring focus:ring-indigo-200 focus:ring-opacity-50 dark:border-gray-600 dark:bg-gray-700 dark:text-white"
                />
                <p v-if="form.errors.hours" class="mt-1 text-sm text-red-600">{{ form.errors.hours }}</p>
            </div>

            <!-- Taux horaire -->
            <div class="mb-4">
                <Label for="rate" class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                    Taux horaire ($/h)
                    <span v-if="selectedCustomer?.tjm" class="ml-1 text-xs text-gray-400">— taux actuel du client : {{ selectedCustomer.tjm }} $</span>
                </Label>
                <Input
                    id="rate"
                    type="number"
                    min="0"
                    step=".25"
                    required
                    tabindex="4"
                    v-model="form.rate"
                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-300 focus:ring focus:ring-indigo-200 focus:ring-opacity-50 dark:border-gray-600 dark:bg-gray-700 dark:text-white"
                />
                <p class="mt-1 text-xs text-gray-400">Pré-rempli à partir du taux du client. Modifiable pour cette facture uniquement.</p>
                <p v-if="form.errors.rate" class="mt-1 text-sm text-red-600">{{ form.errors.rate }}</p>
            </div>

            <!-- Sous-total estimé -->
            <div v-if="subtotal" class="mb-6 rounded-lg border border-blue-100 bg-blue-50 px-4 py-3 text-sm dark:border-blue-800 dark:bg-blue-900/20">
                <span class="text-gray-600 dark:text-gray-300">Sous-total estimé : </span>
                <strong class="text-gray-900 dark:text-white">{{ subtotal }} $</strong>
            </div>

            <!-- Bouton -->
            <div class="mt-6">
                <Button type="submit" class="mt-2 w-full" tabindex="5" :disabled="form.processing">
                    <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin" />
                    Créer la facture
                </Button>
            </div>
        </form>
    </div>
</template>
