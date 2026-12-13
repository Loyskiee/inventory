<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, ChevronDown } from '@lucide/vue';
import { route } from 'ziggy-js';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import inventories from '@/routes/inventories';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Inventory History', href: inventories.index() },
            { title: 'Record Movement', href: '#' },
        ],
    },
});

defineProps<{
    products: { id: number; name: string }[];
}>();

const form = useForm({
    product_id: '',
    type: 'in',
    quantity: 1,
    reason: '',
    corrected_quantity: 0,
});

const submit = () => {
    form.transform((data) => ({
        ...data,
        quantity: data.type === 'adjustment' ? 1 : Number(data.quantity),
        corrected_quantity:
            data.type === 'adjustment' ? Number(data.corrected_quantity) : null,
    })).post(route('inventories.store'));
};
</script>

<template>
    <Head title="Record Inventory Movement" />

    <div
        class="mx-auto flex w-full max-w-xl flex-1 flex-col gap-5 px-4 py-5 sm:px-6 lg:py-8"
    >
        <div>
            <Link
                :href="route('inventories.index')"
                class="inline-flex items-center gap-1.5 text-sm font-medium text-muted-foreground transition-colors hover:text-foreground"
            >
                <ArrowLeft class="size-4" />
                <span>Back to Inventory History</span>
            </Link>
            <h1 class="mt-2 text-2xl font-bold tracking-tight text-foreground">
                Record Stock Movement
            </h1>
            <p class="mt-1 text-sm text-muted-foreground">
                Log incoming stock, outgoing stock, or a stock-count correction.
            </p>
        </div>

        <form
            class="space-y-5 rounded-2xl border border-border bg-card p-5 shadow-2xs sm:p-6"
            @submit.prevent="submit"
        >
            <div class="space-y-1.5">
                <Label for="movement-product">Product</Label>
                <div class="relative">
                    <select
                        id="movement-product"
                        v-model="form.product_id"
                        required
                        class="h-10 w-full appearance-none rounded-lg border border-input bg-card pr-9 pl-3 text-sm text-foreground focus-visible:border-ring focus-visible:ring-2 focus-visible:ring-ring/30 focus-visible:outline-none"
                    >
                        <option value="" disabled>Select a product</option>
                        <option v-for="p in products" :key="p.id" :value="p.id">
                            {{ p.name }}
                        </option>
                    </select>
                    <ChevronDown
                        class="pointer-events-none absolute top-1/2 right-3 size-4 -translate-y-1/2 text-muted-foreground"
                    />
                </div>
                <InputError :message="form.errors.product_id" />
            </div>

            <div class="space-y-1.5">
                <Label for="movement-type">Movement Type</Label>
                <div class="relative">
                    <select
                        id="movement-type"
                        v-model="form.type"
                        class="h-10 w-full appearance-none rounded-lg border border-input bg-card pr-9 pl-3 text-sm text-foreground focus-visible:border-ring focus-visible:ring-2 focus-visible:ring-ring/30 focus-visible:outline-none"
                    >
                        <option value="in">Stock In</option>
                        <option value="out">Stock Out</option>
                        <option value="adjustment">Adjustment</option>
                    </select>
                    <ChevronDown
                        class="pointer-events-none absolute top-1/2 right-3 size-4 -translate-y-1/2 text-muted-foreground"
                    />
                </div>
                <InputError :message="form.errors.type" />
            </div>

            <div class="space-y-1.5">
                <Label for="movement-qty">
                    {{
                        form.type === 'adjustment'
                            ? 'Corrected Stock Quantity'
                            : 'Quantity'
                    }}
                </Label>
                <Input
                    v-if="form.type === 'adjustment'"
                    id="movement-qty"
                    v-model.number="form.corrected_quantity"
                    type="number"
                    min="0"
                    required
                    class="h-10 tabular-nums"
                />
                <Input
                    v-else
                    id="movement-qty"
                    v-model.number="form.quantity"
                    type="number"
                    min="1"
                    required
                    class="h-10 tabular-nums"
                />
                <InputError :message="form.errors.quantity" />
                <InputError :message="form.errors.corrected_quantity" />
            </div>

            <div class="space-y-1.5">
                <Label for="movement-reason">Reason</Label>
                <textarea
                    id="movement-reason"
                    v-model="form.reason"
                    rows="3"
                    required
                    placeholder="Explain why stock changed..."
                    class="w-full rounded-lg border border-input bg-card px-3 py-2 text-sm text-foreground placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-2 focus-visible:ring-ring/30 focus-visible:outline-none"
                />
                <InputError :message="form.errors.reason" />
            </div>

            <div
                class="flex flex-col-reverse gap-2 pt-2 sm:flex-row sm:justify-end"
            >
                <Button variant="outline" as-child class="h-10 rounded-xl">
                    <Link :href="route('inventories.index')">Cancel</Link>
                </Button>
                <Button
                    type="submit"
                    class="h-10 rounded-xl"
                    :disabled="form.processing"
                >
                    <Spinner v-if="form.processing" class="size-4" />
                    {{ form.processing ? 'Saving...' : 'Record Movement' }}
                </Button>
            </div>
        </form>
    </div>
</template>
