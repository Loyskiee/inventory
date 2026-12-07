<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, ChevronDown } from '@lucide/vue';
import { route } from 'ziggy-js';
import InputError from '@/components/InputError.vue';
import ProductThumbnail from '@/components/ProductThumbnail.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import productsRoute from '@/routes/products';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Products', href: productsRoute.index() },
            { title: 'Add Product', href: '#' },
        ],
    },
});

defineProps<{
    categories: { id: number; name: string }[];
}>();

const units = ['pcs', 'kg', 'g', 'L', 'ml', 'box', 'pack', 'm'];

const form = useForm({
    name: '',
    category_id: '',
    description: '',
    quantity: 0,
    minimum_stock: 5,
    unit: 'pcs',
    image: '',
});

const submit = () => form.post(route('products.store'));
</script>

<template>
    <Head title="Add Product" />

    <div
        class="mx-auto flex w-full max-w-2xl flex-1 flex-col gap-5 px-4 py-5 sm:px-6 lg:py-8"
    >
        <div>
            <Link
                :href="route('products.index')"
                class="inline-flex items-center gap-1.5 text-sm font-medium text-muted-foreground transition-colors hover:text-foreground"
            >
                <ArrowLeft class="size-4" />
                <span>Back to Products</span>
            </Link>
            <h1 class="mt-2 text-2xl font-bold tracking-tight text-foreground">
                Add New Product
            </h1>
            <p class="mt-1 text-sm text-muted-foreground">
                Create a catalog item with an initial stock balance and
                low-stock alert level.
            </p>
        </div>

        <form
            class="space-y-6 rounded-2xl border border-border bg-card p-5 shadow-2xs sm:p-6"
            @submit.prevent="submit"
        >
            <!-- Basic Details -->
            <div class="space-y-4">
                <h2 class="text-sm font-bold text-foreground">
                    Basic Information
                </h2>

                <div class="space-y-1.5">
                    <Label for="create-product-name">Product Name</Label>
                    <Input
                        id="create-product-name"
                        v-model="form.name"
                        type="text"
                        required
                        placeholder="e.g. Organic Arabica Coffee Beans"
                        class="h-10"
                    />
                    <InputError :message="form.errors.name" />
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="space-y-1.5">
                        <Label for="create-product-category">Category</Label>
                        <div class="relative">
                            <select
                                id="create-product-category"
                                v-model="form.category_id"
                                required
                                class="h-10 w-full appearance-none rounded-lg border border-input bg-card pr-9 pl-3 text-sm text-foreground focus-visible:border-ring focus-visible:ring-2 focus-visible:ring-ring/30 focus-visible:outline-none"
                            >
                                <option value="" disabled>
                                    Select category
                                </option>
                                <option
                                    v-for="c in categories"
                                    :key="c.id"
                                    :value="c.id"
                                >
                                    {{ c.name }}
                                </option>
                            </select>
                            <ChevronDown
                                class="pointer-events-none absolute top-1/2 right-3 size-4 -translate-y-1/2 text-muted-foreground"
                            />
                        </div>
                        <p
                            v-if="categories.length === 0"
                            class="text-xs text-muted-foreground"
                        >
                            No categories yet.
                            <Link
                                :href="route('categories.create')"
                                class="font-semibold text-primary hover:underline"
                            >
                                Create a category first
                            </Link>
                        </p>
                        <InputError :message="form.errors.category_id" />
                    </div>

                    <div class="space-y-1.5">
                        <Label for="create-product-unit">Unit</Label>
                        <div class="relative">
                            <select
                                id="create-product-unit"
                                v-model="form.unit"
                                required
                                class="h-10 w-full appearance-none rounded-lg border border-input bg-card pr-9 pl-3 text-sm text-foreground focus-visible:border-ring focus-visible:ring-2 focus-visible:ring-ring/30 focus-visible:outline-none"
                            >
                                <option v-for="u in units" :key="u" :value="u">
                                    {{ u }}
                                </option>
                            </select>
                            <ChevronDown
                                class="pointer-events-none absolute top-1/2 right-3 size-4 -translate-y-1/2 text-muted-foreground"
                            />
                        </div>
                        <InputError :message="form.errors.unit" />
                    </div>
                </div>

                <div class="space-y-1.5">
                    <Label for="create-product-image">
                        Image URL or Path
                        <span class="font-normal text-muted-foreground"
                            >(optional)</span
                        >
                    </Label>
                    <div class="flex items-center gap-3">
                        <ProductThumbnail
                            :src="form.image"
                            :alt="form.name || 'Product preview'"
                            size="sm"
                        />
                        <Input
                            id="create-product-image"
                            v-model="form.image"
                            type="text"
                            placeholder="https://example.com/product.jpg"
                            class="h-10"
                        />
                    </div>
                    <InputError :message="form.errors.image" />
                </div>

                <div class="space-y-1.5">
                    <Label for="create-product-description">
                        Description
                        <span class="font-normal text-muted-foreground"
                            >(optional)</span
                        >
                    </Label>
                    <textarea
                        id="create-product-description"
                        v-model="form.description"
                        rows="3"
                        placeholder="Key product details, packaging size, or notes..."
                        class="w-full rounded-lg border border-input bg-card px-3 py-2 text-sm text-foreground placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-2 focus-visible:ring-ring/30 focus-visible:outline-none"
                    />
                    <InputError :message="form.errors.description" />
                </div>
            </div>

            <!-- Stock & Thresholds -->
            <div class="space-y-4 border-t border-border pt-5">
                <h2 class="text-sm font-bold text-foreground">
                    Initial Stock &amp; Alert Threshold
                </h2>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="space-y-1.5">
                        <Label for="create-product-quantity">
                            Initial Quantity
                        </Label>
                        <Input
                            id="create-product-quantity"
                            v-model.number="form.quantity"
                            type="number"
                            min="0"
                            step="1"
                            class="h-10 tabular-nums"
                        />
                        <p class="text-xs text-muted-foreground">
                            Recorded automatically as an initial stock movement.
                        </p>
                        <InputError :message="form.errors.quantity" />
                    </div>

                    <div class="space-y-1.5">
                        <Label for="create-product-min">
                            Minimum Stock Level
                        </Label>
                        <Input
                            id="create-product-min"
                            v-model.number="form.minimum_stock"
                            type="number"
                            min="0"
                            step="1"
                            required
                            class="h-10 tabular-nums"
                        />
                        <p class="text-xs text-muted-foreground">
                            Flags the product as Low Stock at or below this
                            level.
                        </p>
                        <InputError :message="form.errors.minimum_stock" />
                    </div>
                </div>
            </div>

            <div
                class="flex flex-col-reverse gap-2 border-t border-border pt-4 sm:flex-row sm:justify-end"
            >
                <Button variant="outline" as-child class="h-10 rounded-xl">
                    <Link :href="route('products.index')">Cancel</Link>
                </Button>
                <Button
                    type="submit"
                    class="h-10 rounded-xl"
                    :disabled="form.processing || categories.length === 0"
                >
                    <Spinner v-if="form.processing" class="size-4" />
                    {{ form.processing ? 'Creating...' : 'Create Product' }}
                </Button>
            </div>
        </form>
    </div>
</template>
