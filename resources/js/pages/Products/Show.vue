<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import {
    AlertTriangle,
    ArrowDownRight,
    ArrowLeft,
    ArrowUpRight,
    ChevronDown,
    History,
    SlidersHorizontal,
    Trash2,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import { route } from 'ziggy-js';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import InputError from '@/components/InputError.vue';
import MovementBadge from '@/components/MovementBadge.vue';
import ProductThumbnail from '@/components/ProductThumbnail.vue';
import StockBadge from '@/components/StockBadge.vue';
import StockOperationDialog from '@/components/StockOperationDialog.vue';
import type { StockOperationType } from '@/components/StockOperationDialog.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import {
    formatFullDateTime,
    formatNumber,
    formatRelativeTime,
    formatSignedDelta,
    getDeltaTone,
} from '@/lib/formatters';
import productsRoute from '@/routes/products';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Products', href: productsRoute.index() },
            { title: 'Product Details', href: '#' },
        ],
    },
});

interface MovementItem {
    id: number;
    type: string;
    quantity: number;
    before_quantity: number;
    after_quantity: number;
    reason: string;
    created_at: string;
    user?: { id: number; name: string } | null;
}

interface ProductDetail {
    id: number;
    name: string;
    sku: string;
    category_id: number | null;
    category?: { id: number; name: string } | null;
    description: string | null;
    quantity: number;
    minimum_stock: number;
    unit: string;
    image: string | null;
    inventory_movements?: MovementItem[];
}

const props = defineProps<{
    product: ProductDetail;
    categories: { id: number; name: string }[];
}>();

const units = ['pcs', 'kg', 'g', 'L', 'ml', 'box', 'pack', 'm'];

const form = useForm({
    name: props.product.name,
    sku: props.product.sku,
    category_id: props.product.category_id ?? '',
    description: props.product.description ?? '',
    minimum_stock: props.product.minimum_stock,
    unit: props.product.unit,
    image: props.product.image ?? '',
});

const stockDialogOpen = ref(false);
const stockOperationType = ref<StockOperationType>('in');
const deleteDialogOpen = ref(false);
const productError = computed(
    () => (form.errors as Record<string, string>).product,
);

function openStockOperation(type: StockOperationType): void {
    stockOperationType.value = type;
    stockDialogOpen.value = true;
}

function submit(): void {
    form.put(route('products.update', props.product.id), {
        preserveScroll: true,
    });
}

function confirmDelete(): void {
    form.delete(route('products.destroy', props.product.id), {
        onFinish: () => {
            deleteDialogOpen.value = false;
        },
    });
}

function getDeltaToneClass(movement: MovementItem): string {
    const tone = getDeltaTone(movement);

    if (tone === 'positive') {
        return 'text-emerald-700 dark:text-emerald-400';
    }

    if (tone === 'negative') {
        return 'text-destructive';
    }

    return 'text-foreground';
}
</script>

<template>
    <Head :title="product.name" />

    <div
        class="mx-auto flex w-full max-w-6xl flex-1 flex-col gap-6 px-4 py-5 sm:px-6 lg:px-8 lg:py-7"
    >
        <!-- Top Header & Quick Stock Operations -->
        <div class="flex flex-col gap-4">
            <Link
                :href="route('products.index')"
                class="inline-flex w-fit items-center gap-1.5 text-sm font-medium text-muted-foreground transition-colors hover:text-foreground"
            >
                <ArrowLeft class="size-4" />
                <span>Back to Products</span>
            </Link>

            <div
                class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between"
            >
                <div class="flex items-center gap-3.5">
                    <ProductThumbnail
                        :src="product.image"
                        :alt="product.name"
                        size="lg"
                    />

                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2.5">
                            <h1
                                class="truncate text-2xl font-bold tracking-tight text-foreground"
                            >
                                {{ product.name }}
                            </h1>
                            <StockBadge
                                :quantity="product.quantity"
                                :minimum_stock="product.minimum_stock"
                                size="md"
                            />
                        </div>
                        <p class="mt-0.5 text-xs text-muted-foreground">
                            SKU:
                            <span
                                class="font-mono font-medium text-foreground"
                                >{{ product.sku }}</span
                            >
                            <template v-if="product.category">
                                • {{ product.category.name }}
                            </template>
                        </p>
                    </div>
                </div>

                <!-- Primary Inventory Operations -->
                <div class="grid grid-cols-3 gap-2 sm:flex sm:shrink-0">
                    <button
                        type="button"
                        class="inline-flex min-h-[42px] items-center justify-center gap-1.5 rounded-xl bg-primary px-3.5 text-xs font-semibold whitespace-nowrap text-primary-foreground shadow-xs transition-colors hover:bg-primary/90 focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:outline-none sm:rounded-full sm:px-4 sm:text-sm"
                        @click="openStockOperation('in')"
                    >
                        <ArrowUpRight class="size-4 shrink-0" />
                        <span>Stock In</span>
                    </button>

                    <button
                        type="button"
                        :disabled="product.quantity === 0"
                        :title="
                            product.quantity === 0
                                ? 'No stock available to remove'
                                : undefined
                        "
                        class="inline-flex min-h-[42px] items-center justify-center gap-1.5 rounded-xl border border-border bg-card px-3.5 text-xs font-semibold whitespace-nowrap text-foreground transition-colors hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none disabled:pointer-events-none disabled:opacity-50 sm:rounded-full sm:px-4 sm:text-sm"
                        @click="openStockOperation('out')"
                    >
                        <ArrowDownRight
                            class="size-4 shrink-0 text-destructive"
                        />
                        <span>Stock Out</span>
                    </button>

                    <button
                        type="button"
                        class="inline-flex min-h-[42px] items-center justify-center gap-1.5 rounded-xl border border-border bg-card px-3.5 text-xs font-semibold whitespace-nowrap text-foreground transition-colors hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none sm:rounded-full sm:px-4 sm:text-sm"
                        @click="openStockOperation('adjustment')"
                    >
                        <SlidersHorizontal
                            class="size-4 shrink-0 text-muted-foreground"
                        />
                        <span>Adjust</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- Product Deletion Error Banner (e.g. product has movement history) -->
        <div
            v-if="productError"
            role="alert"
            class="flex items-start gap-3 rounded-xl border border-surface-danger-border bg-surface-danger px-4 py-3 text-sm text-surface-danger-foreground"
        >
            <AlertTriangle class="mt-0.5 size-4 shrink-0" />
            <span>{{ productError }}</span>
        </div>

        <!-- Compact Inventory Snapshot Strip -->
        <section
            aria-label="Current stock metrics"
            class="grid grid-cols-2 gap-px overflow-hidden rounded-2xl border border-border bg-border shadow-2xs lg:grid-cols-4"
        >
            <div class="bg-card p-4">
                <div
                    class="text-[11px] font-semibold tracking-wider text-muted-foreground uppercase"
                >
                    Current Stock
                </div>
                <div
                    class="mt-1 text-2xl font-bold tabular-nums"
                    :class="
                        product.quantity === 0
                            ? 'text-destructive'
                            : product.quantity <= product.minimum_stock
                              ? 'text-amber-700 dark:text-amber-400'
                              : 'text-foreground'
                    "
                >
                    {{ formatNumber(product.quantity) }}
                    <span class="text-sm font-normal text-muted-foreground">{{
                        product.unit
                    }}</span>
                </div>
            </div>

            <div class="bg-card p-4">
                <div
                    class="text-[11px] font-semibold tracking-wider text-muted-foreground uppercase"
                >
                    Minimum Stock
                </div>
                <div
                    class="mt-1 text-2xl font-bold text-foreground tabular-nums"
                >
                    {{ formatNumber(product.minimum_stock) }}
                    <span class="text-sm font-normal text-muted-foreground">{{
                        product.unit
                    }}</span>
                </div>
            </div>

            <div class="bg-card p-4">
                <div
                    class="text-[11px] font-semibold tracking-wider text-muted-foreground uppercase"
                >
                    Category
                </div>
                <div
                    class="mt-1.5 truncate text-sm font-semibold text-foreground"
                >
                    {{ product.category?.name ?? 'Uncategorized' }}
                </div>
            </div>

            <div class="bg-card p-4">
                <div
                    class="text-[11px] font-semibold tracking-wider text-muted-foreground uppercase"
                >
                    Tracking Rule
                </div>
                <div class="mt-1.5 text-xs text-muted-foreground">
                    Quantity updates require a logged stock movement.
                </div>
            </div>
        </section>

        <!-- Main Two-Column Content -->
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3 lg:items-start">
            <!-- Edit Product Form -->
            <div class="space-y-6 lg:col-span-2">
                <form
                    class="space-y-5 rounded-2xl border border-border bg-card p-5 shadow-2xs sm:p-6"
                    @submit.prevent="submit"
                >
                    <div>
                        <h2
                            class="text-base font-bold tracking-tight text-foreground"
                        >
                            Product Information
                        </h2>
                        <p class="mt-0.5 text-xs text-muted-foreground">
                            Update catalog metadata and low-stock alert
                            threshold.
                        </p>
                    </div>

                    <div class="space-y-4">
                        <div class="space-y-1.5">
                            <Label for="product-name">Product Name</Label>
                            <Input
                                id="product-name"
                                v-model="form.name"
                                type="text"
                                required
                                class="h-10"
                            />
                            <InputError :message="form.errors.name" />
                        </div>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div class="space-y-1.5">
                                <Label for="product-sku">SKU</Label>
                                <Input
                                    id="product-sku"
                                    v-model="form.sku"
                                    type="text"
                                    required
                                    class="h-10 font-mono text-sm"
                                />
                                <InputError :message="form.errors.sku" />
                            </div>

                            <div class="space-y-1.5">
                                <Label for="product-category">Category</Label>
                                <div class="relative">
                                    <select
                                        id="product-category"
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
                                <InputError
                                    :message="form.errors.category_id"
                                />
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div class="space-y-1.5">
                                <Label for="product-min-stock">
                                    Minimum Stock Threshold
                                </Label>
                                <Input
                                    id="product-min-stock"
                                    v-model.number="form.minimum_stock"
                                    type="number"
                                    min="0"
                                    required
                                    class="h-10 tabular-nums"
                                />
                                <InputError
                                    :message="form.errors.minimum_stock"
                                />
                            </div>

                            <div class="space-y-1.5">
                                <Label for="product-unit">Unit</Label>
                                <div class="relative">
                                    <select
                                        id="product-unit"
                                        v-model="form.unit"
                                        required
                                        class="h-10 w-full appearance-none rounded-lg border border-input bg-card pr-9 pl-3 text-sm text-foreground focus-visible:border-ring focus-visible:ring-2 focus-visible:ring-ring/30 focus-visible:outline-none"
                                    >
                                        <option
                                            v-for="u in units"
                                            :key="u"
                                            :value="u"
                                        >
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
                            <Label for="product-image">
                                Image URL or Path
                                <span class="font-normal text-muted-foreground"
                                    >(optional)</span
                                >
                            </Label>
                            <div class="flex items-center gap-3">
                                <ProductThumbnail
                                    :src="form.image"
                                    :alt="form.name || product.name"
                                    size="sm"
                                />
                                <Input
                                    id="product-image"
                                    v-model="form.image"
                                    type="text"
                                    placeholder="https://example.com/product.jpg"
                                    class="h-10"
                                />
                            </div>
                            <InputError :message="form.errors.image" />
                        </div>

                        <div class="space-y-1.5">
                            <Label for="product-description">Description</Label>
                            <textarea
                                id="product-description"
                                v-model="form.description"
                                rows="3"
                                placeholder="Add product notes, specs, or storage instructions..."
                                class="w-full rounded-lg border border-input bg-card px-3 py-2 text-sm text-foreground placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-2 focus-visible:ring-ring/30 focus-visible:outline-none"
                            />
                            <InputError :message="form.errors.description" />
                        </div>
                    </div>

                    <div
                        class="flex flex-col-reverse gap-2 border-t border-border pt-4 sm:flex-row sm:items-center sm:justify-end"
                    >
                        <Button
                            variant="outline"
                            as-child
                            class="h-10 rounded-xl"
                        >
                            <Link :href="route('products.index')">Cancel</Link>
                        </Button>
                        <Button
                            type="submit"
                            class="h-10 rounded-xl"
                            :disabled="form.processing"
                        >
                            <Spinner v-if="form.processing" class="size-4" />
                            {{
                                form.processing
                                    ? 'Saving changes...'
                                    : 'Save Changes'
                            }}
                        </Button>
                    </div>
                </form>

                <!-- Danger Zone -->
                <section
                    aria-labelledby="danger-zone-heading"
                    class="flex flex-col gap-3 rounded-2xl border border-surface-danger-border bg-surface-danger/60 p-5 sm:flex-row sm:items-center sm:justify-between"
                >
                    <div>
                        <h2
                            id="danger-zone-heading"
                            class="text-sm font-bold text-surface-danger-foreground"
                        >
                            Delete Product
                        </h2>
                        <p class="mt-0.5 text-xs text-muted-foreground">
                            Permanently remove this product. Products with
                            recorded stock history are protected from deletion.
                        </p>
                    </div>

                    <Button
                        type="button"
                        variant="destructive"
                        class="h-10 shrink-0 rounded-xl"
                        @click="deleteDialogOpen = true"
                    >
                        <Trash2 class="size-4" />
                        <span>Delete</span>
                    </Button>
                </section>
            </div>

            <!-- Right Column: Recent Movements Timeline -->
            <aside
                aria-labelledby="product-movements-heading"
                class="flex flex-col rounded-2xl border border-border bg-card p-5 shadow-2xs lg:sticky lg:top-6"
            >
                <div class="mb-4 flex items-center justify-between gap-2">
                    <h2
                        id="product-movements-heading"
                        class="text-base font-bold tracking-tight text-foreground"
                    >
                        Recent Movements
                    </h2>
                    <Link
                        :href="
                            route('inventories.index', {
                                product_id: product.id,
                            })
                        "
                        class="text-xs font-semibold text-primary-text hover:underline focus-visible:underline focus-visible:outline-none"
                    >
                        View All
                    </Link>
                </div>

                <div
                    v-if="
                        !product.inventory_movements ||
                        product.inventory_movements.length === 0
                    "
                    class="flex flex-1 flex-col items-center justify-center rounded-xl border border-dashed border-border bg-muted/30 px-4 py-10 text-center"
                >
                    <History class="mb-2 size-5 text-muted-foreground" />
                    <p class="text-sm font-semibold text-foreground">
                        No movements recorded
                    </p>
                    <p class="mt-1 text-xs text-muted-foreground">
                        Use Stock In, Stock Out, or Adjust above to log your
                        first movement.
                    </p>
                </div>

                <ol v-else class="divide-y divide-border">
                    <li
                        v-for="m in product.inventory_movements"
                        :key="m.id"
                        class="py-3.5 first:pt-0 last:pb-0"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <MovementBadge :type="m.type" />
                            <span
                                class="text-sm font-bold tabular-nums"
                                :class="getDeltaToneClass(m)"
                            >
                                {{ formatSignedDelta(m) }}
                            </span>
                        </div>

                        <p class="mt-1.5 text-sm text-foreground">
                            {{ m.reason }}
                        </p>

                        <div
                            class="mt-1 flex flex-wrap items-center justify-between gap-1 text-xs text-muted-foreground tabular-nums"
                            :title="formatFullDateTime(m.created_at)"
                        >
                            <span>
                                {{ m.before_quantity }} → {{ m.after_quantity }}
                                <template v-if="m.user">
                                    • {{ m.user.name }}
                                </template>
                            </span>
                            <span>{{ formatRelativeTime(m.created_at) }}</span>
                        </div>
                    </li>
                </ol>
            </aside>
        </div>
    </div>

    <StockOperationDialog
        v-model:open="stockDialogOpen"
        :product="{
            id: product.id,
            name: product.name,
            sku: product.sku,
            quantity: product.quantity,
            unit: product.unit,
        }"
        :initial-type="stockOperationType"
    />

    <ConfirmDialog
        v-model:open="deleteDialogOpen"
        title="Delete this product?"
        :description="`Are you sure you want to delete “${product.name}”? This action cannot be undone, and products with existing stock movements cannot be removed.`"
        confirm-label="Delete Product"
        :processing="form.processing"
        @confirm="confirmDelete"
    />
</template>
