<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    ChevronDown,
    Eye,
    History,
    MoreHorizontal,
    MoreVertical,
    Package,
    Plus,
    RotateCcw,
    Search,
    SlidersHorizontal,
    Trash2,
} from '@lucide/vue';
import { computed, nextTick, onMounted, ref, watch } from 'vue';
import { route } from 'ziggy-js';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import Pagination from '@/components/Pagination.vue';
import type { PaginationLink } from '@/components/Pagination.vue';
import ProductThumbnail from '@/components/ProductThumbnail.vue';
import StockBadge from '@/components/StockBadge.vue';
import StockOperationDialog from '@/components/StockOperationDialog.vue';
import type {StockProductOption} from '@/components/StockOperationDialog.vue';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { formatNumber } from '@/lib/formatters';
import productsRoute from '@/routes/products';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Products',
                href: productsRoute.index(),
            },
        ],
    },
});

interface ProductRow {
    id: number;
    name: string;
    sku: string;
    quantity: number;
    minimum_stock: number;
    unit: string;
    image?: string | null;
    category?: { id: number; name: string } | null;
}

const props = defineProps<{
    products: {
        data: ProductRow[];
        links: PaginationLink[];
        from: number | null;
        to: number | null;
        total: number;
        per_page: number;
    };
    categories: { id: number; name: string }[];
    filters?: {
        search?: string;
        category_id?: string | number;
        stock_status?: string;
        per_page?: number;
    };
}>();

const searchInput = ref<HTMLInputElement | null>(null);
const mobileSearchInput = ref<HTMLInputElement | null>(null);

const search = ref(props.filters?.search ?? '');
const categoryId = ref(String(props.filters?.category_id ?? ''));
const stockStatus = ref(props.filters?.stock_status ?? '');
const perPage = ref<number>(
    Number(props.filters?.per_page ?? props.products.per_page ?? 10),
);

const stockDialogOpen = ref(false);
const activeStockProduct = ref<StockProductOption | null>(null);

const deleteDialogOpen = ref(false);
const productToDelete = ref<ProductRow | null>(null);
const deleting = ref(false);

const hasActiveFilters = computed(() =>
    Boolean(search.value.trim() || categoryId.value || stockStatus.value),
);

let debounceTimer: ReturnType<typeof setTimeout> | undefined;

function fetchProducts(): void {
    router.get(
        route('products.index'),
        {
            search: search.value.trim() || undefined,
            category_id: categoryId.value || undefined,
            stock_status: stockStatus.value || undefined,
            per_page: perPage.value !== 10 ? perPage.value : undefined,
        },
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        },
    );
}

watch([search, categoryId, stockStatus], () => {
    clearTimeout(debounceTimer);
    debounceTimer = setTimeout(fetchProducts, 280);
});

function handlePerPageChange(value: number): void {
    perPage.value = value;
    clearTimeout(debounceTimer);
    fetchProducts();
}

function clearFilters(): void {
    search.value = '';
    categoryId.value = '';
    stockStatus.value = '';
    clearTimeout(debounceTimer);
    router.get(
        route('products.index'),
        {
            per_page: perPage.value !== 10 ? perPage.value : undefined,
        },
        {
            preserveState: true,
            replace: true,
        },
    );
}

function openStockDialog(product: ProductRow): void {
    activeStockProduct.value = {
        id: product.id,
        name: product.name,
        sku: product.sku,
        quantity: product.quantity,
        unit: product.unit,
    };
    stockDialogOpen.value = true;
}

function requestDelete(product: ProductRow): void {
    productToDelete.value = product;
    deleteDialogOpen.value = true;
}

function confirmDelete(): void {
    if (!productToDelete.value) {
        return;
    }

    deleting.value = true;
    router.delete(route('products.destroy', productToDelete.value.id), {
        preserveScroll: true,
        onFinish: () => {
            deleting.value = false;
            deleteDialogOpen.value = false;
            productToDelete.value = null;
        },
    });
}

onMounted(() => {
    const params = new URLSearchParams(window.location.search);

    if (params.get('focus') === 'search') {
        nextTick(() => {
            if (window.innerWidth < 768) {
                mobileSearchInput.value?.focus();
            } else {
                searchInput.value?.focus();
            }
        });
    }
});
</script>

<template>
    <Head title="Products" />

    <div
        class="mx-auto flex w-full max-w-7xl flex-1 flex-col gap-5 px-4 py-5 sm:px-6 lg:px-8 lg:py-7"
    >
        <!-- Page Header (Desktop / Tablet context) -->
        <div
            class="hidden items-end justify-between gap-4 md:flex"
        >
            <div>
                <h1
                    class="text-[28px] font-bold tracking-tight text-foreground"
                >
                    Products
                </h1>
                <p class="mt-1 text-sm text-muted-foreground">
                    Manage your catalog, SKU records, and stock thresholds.
                </p>
            </div>
        </div>

        <!-- Unified Card Surface on Desktop, Clean Flow on Mobile -->
        <div
            class="flex flex-col gap-4 md:gap-0 md:overflow-hidden md:rounded-2xl md:border md:border-border md:bg-card md:shadow-2xs"
        >
            <!-- Mobile Toolbar (Matches mobile-product-list reference) -->
            <div class="flex flex-col gap-2.5 md:hidden">
                <div class="flex items-center gap-2">
                    <div class="relative flex-1">
                        <Search
                            class="pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-muted-foreground"
                        />
                        <input
                            ref="mobileSearchInput"
                            v-model="search"
                            type="search"
                            aria-label="Search products by name or SKU"
                            placeholder="Search products..."
                            class="h-11 w-full rounded-xl border border-input bg-card pr-3 pl-10 text-sm text-foreground placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-2 focus-visible:ring-ring/30 focus-visible:outline-none"
                        />
                    </div>

                    <Link
                        :href="route('products.create')"
                        class="inline-flex h-11 shrink-0 items-center justify-center gap-1 rounded-xl bg-primary px-4 text-sm font-semibold text-primary-foreground shadow-xs transition-colors hover:bg-primary/90 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                    >
                        <Plus class="size-4" />
                        <span>Add</span>
                    </Link>
                </div>

                <div class="grid grid-cols-2 gap-2">
                    <div class="relative">
                        <select
                            v-model="categoryId"
                            aria-label="Filter by category"
                            class="h-10 w-full appearance-none rounded-xl border border-input bg-card pr-8 pl-3 text-sm font-medium text-foreground focus-visible:border-ring focus-visible:ring-2 focus-visible:ring-ring/30 focus-visible:outline-none"
                        >
                            <option value="">All Categories</option>
                            <option
                                v-for="category in categories"
                                :key="category.id"
                                :value="String(category.id)"
                            >
                                {{ category.name }}
                            </option>
                        </select>
                        <ChevronDown
                            class="pointer-events-none absolute top-1/2 right-2.5 size-4 -translate-y-1/2 text-muted-foreground"
                        />
                    </div>

                    <div class="relative">
                        <select
                            v-model="stockStatus"
                            aria-label="Filter by stock status"
                            class="h-10 w-full appearance-none rounded-xl border border-input bg-card pr-8 pl-3 text-sm font-medium text-foreground focus-visible:border-ring focus-visible:ring-2 focus-visible:ring-ring/30 focus-visible:outline-none"
                        >
                            <option value="">All Stock</option>
                            <option value="in">In Stock</option>
                            <option value="low">Low Stock</option>
                            <option value="out">Out of Stock</option>
                        </select>
                        <ChevronDown
                            class="pointer-events-none absolute top-1/2 right-2.5 size-4 -translate-y-1/2 text-muted-foreground"
                        />
                    </div>
                </div>

                <button
                    v-if="hasActiveFilters"
                    type="button"
                    class="inline-flex h-9 items-center justify-center gap-1.5 self-start rounded-lg px-2 text-xs font-semibold text-primary hover:underline"
                    @click="clearFilters"
                >
                    <RotateCcw class="size-3.5" />
                    <span>Clear active filters</span>
                </button>
            </div>

            <!-- Desktop / Tablet Toolbar -->
            <div
                class="hidden flex-wrap items-center justify-between gap-3 border-b border-border px-5 py-4 md:flex"
            >
                <div class="relative min-w-[220px] flex-1 lg:max-w-xs">
                    <Search
                        class="pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-muted-foreground"
                    />
                    <input
                        ref="searchInput"
                        v-model="search"
                        type="search"
                        aria-label="Search products by name or SKU"
                        placeholder="Search products or SKU..."
                        class="h-10 w-full rounded-xl border border-input bg-card pr-3 pl-10 text-sm text-foreground placeholder:text-muted-foreground transition-colors focus-visible:border-ring focus-visible:ring-2 focus-visible:ring-ring/30 focus-visible:outline-none"
                    />
                </div>

                <div class="flex flex-wrap items-center gap-2.5">
                    <div class="relative">
                        <select
                            v-model="categoryId"
                            aria-label="Filter by category"
                            class="h-10 appearance-none rounded-xl border border-input bg-card pr-9 pl-3.5 text-sm font-medium text-foreground transition-colors hover:border-ring/50 focus-visible:border-ring focus-visible:ring-2 focus-visible:ring-ring/30 focus-visible:outline-none"
                        >
                            <option value="">All Categories</option>
                            <option
                                v-for="category in categories"
                                :key="category.id"
                                :value="String(category.id)"
                            >
                                {{ category.name }}
                            </option>
                        </select>
                        <ChevronDown
                            class="pointer-events-none absolute top-1/2 right-3 size-4 -translate-y-1/2 text-muted-foreground"
                        />
                    </div>

                    <div class="relative">
                        <select
                            v-model="stockStatus"
                            aria-label="Filter by stock status"
                            class="h-10 appearance-none rounded-xl border border-input bg-card pr-9 pl-3.5 text-sm font-medium text-foreground transition-colors hover:border-ring/50 focus-visible:border-ring focus-visible:ring-2 focus-visible:ring-ring/30 focus-visible:outline-none"
                        >
                            <option value="">All Stock</option>
                            <option value="in">In Stock</option>
                            <option value="low">Low Stock</option>
                            <option value="out">Out of Stock</option>
                        </select>
                        <ChevronDown
                            class="pointer-events-none absolute top-1/2 right-3 size-4 -translate-y-1/2 text-muted-foreground"
                        />
                    </div>

                    <button
                        v-if="hasActiveFilters"
                        type="button"
                        aria-label="Reset filters"
                        class="inline-flex h-10 items-center gap-1.5 rounded-xl border border-border bg-card px-3 text-sm font-medium text-muted-foreground transition-colors hover:bg-muted hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                        @click="clearFilters"
                    >
                        <RotateCcw class="size-3.5" />
                        <span>Reset</span>
                    </button>

                    <Link
                        :href="route('products.create')"
                        class="inline-flex h-10 shrink-0 items-center gap-1.5 rounded-xl bg-primary px-4 text-sm font-semibold text-primary-foreground shadow-xs transition-colors hover:bg-primary/90 focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:outline-none"
                    >
                        <Plus class="size-4" />
                        <span>Add Product</span>
                    </Link>
                </div>
            </div>

            <!-- Empty State -->
            <div
                v-if="products.data.length === 0"
                class="flex flex-col items-center justify-center rounded-2xl border border-dashed border-border bg-card px-6 py-14 text-center md:rounded-none md:border-0"
            >
                <div
                    class="mb-3 flex size-12 items-center justify-center rounded-2xl bg-muted text-muted-foreground"
                >
                    <Package class="size-5" />
                </div>
                <h2 class="text-base font-semibold text-foreground">
                    {{
                        hasActiveFilters
                            ? 'No products match your filters'
                            : 'No products in your catalog yet'
                    }}
                </h2>
                <p class="mt-1 max-w-sm text-sm text-muted-foreground">
                    {{
                        hasActiveFilters
                            ? 'Try broadening your search term or clearing the category and stock filters.'
                            : 'Add your first product to start tracking stock levels and inventory movements.'
                    }}
                </p>

                <button
                    v-if="hasActiveFilters"
                    type="button"
                    class="mt-4 inline-flex h-10 items-center gap-1.5 rounded-xl border border-border bg-card px-4 text-sm font-semibold text-foreground transition-colors hover:bg-muted"
                    @click="clearFilters"
                >
                    <RotateCcw class="size-4" />
                    <span>Clear filters</span>
                </button>
                <Link
                    v-else
                    :href="route('products.create')"
                    class="mt-4 inline-flex h-10 items-center gap-1.5 rounded-xl bg-primary px-4 text-sm font-semibold text-primary-foreground transition-colors hover:bg-primary/90"
                >
                    <Plus class="size-4" />
                    <span>Add First Product</span>
                </Link>
            </div>

            <!-- Desktop Table -->
            <div v-else class="hidden overflow-x-auto md:block">
                <table class="min-w-full border-collapse text-sm">
                    <thead
                        class="border-b border-border bg-surface-tint/80 text-xs font-semibold tracking-wider text-muted-foreground uppercase"
                    >
                        <tr>
                            <th class="px-5 py-3.5 text-left">Product</th>
                            <th class="px-5 py-3.5 text-left">SKU</th>
                            <th class="px-5 py-3.5 text-left">Category</th>
                            <th class="px-5 py-3.5 text-left">Stock</th>
                            <th class="px-5 py-3.5 text-right">Action</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-border">
                        <tr
                            v-for="p in products.data"
                            :key="p.id"
                            class="transition-colors hover:bg-muted/40"
                        >
                            <td class="px-5 py-3.5">
                                <Link
                                    :href="route('products.show', p.id)"
                                    class="group flex items-center gap-3.5 focus-visible:outline-none"
                                >
                                    <ProductThumbnail
                                        :src="p.image"
                                        :alt="p.name"
                                        size="sm"
                                    />
                                    <span
                                        class="font-semibold text-foreground transition-colors group-hover:text-primary group-hover:underline"
                                    >
                                        {{ p.name }}
                                    </span>
                                </Link>
                            </td>

                            <td
                                class="px-5 py-3.5 font-mono text-xs text-muted-foreground whitespace-nowrap"
                            >
                                {{ p.sku }}
                            </td>

                            <td
                                class="px-5 py-3.5 whitespace-nowrap text-muted-foreground"
                            >
                                {{ p.category?.name ?? 'Uncategorized' }}
                            </td>

                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <div class="flex items-center gap-2.5">
                                    <span
                                        class="min-w-[3ch] font-bold tabular-nums text-foreground"
                                    >
                                        {{ formatNumber(p.quantity) }}
                                    </span>
                                    <StockBadge
                                        :quantity="p.quantity"
                                        :minimum_stock="p.minimum_stock"
                                    />
                                </div>
                            </td>

                            <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                <DropdownMenu>
                                    <DropdownMenuTrigger as-child>
                                        <button
                                            type="button"
                                            :aria-label="`Actions for ${p.name}`"
                                            class="inline-flex size-9 items-center justify-center rounded-lg text-muted-foreground transition-colors hover:bg-muted hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                                        >
                                            <MoreHorizontal class="size-4" />
                                        </button>
                                    </DropdownMenuTrigger>
                                    <DropdownMenuContent
                                        align="end"
                                        class="w-48 rounded-xl"
                                    >
                                        <DropdownMenuItem as-child>
                                            <Link
                                                :href="
                                                    route('products.show', p.id)
                                                "
                                                class="cursor-pointer"
                                            >
                                                <Eye class="size-4" />
                                                <span>View &amp; Edit</span>
                                            </Link>
                                        </DropdownMenuItem>
                                        <DropdownMenuItem
                                            class="cursor-pointer"
                                            @click="openStockDialog(p)"
                                        >
                                            <SlidersHorizontal class="size-4" />
                                            <span>Update Stock</span>
                                        </DropdownMenuItem>
                                        <DropdownMenuItem as-child>
                                            <Link
                                                :href="
                                                    route('inventories.index', {
                                                        product_id: p.id,
                                                    })
                                                "
                                                class="cursor-pointer"
                                            >
                                                <History class="size-4" />
                                                <span>Stock History</span>
                                            </Link>
                                        </DropdownMenuItem>
                                        <DropdownMenuSeparator />
                                        <DropdownMenuItem
                                            class="cursor-pointer text-destructive focus:text-destructive"
                                            @click="requestDelete(p)"
                                        >
                                            <Trash2 class="size-4" />
                                            <span>Delete Product</span>
                                        </DropdownMenuItem>
                                    </DropdownMenuContent>
                                </DropdownMenu>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Mobile Product Cards (Matches mobile-product-list reference) -->
            <div v-if="products.data.length > 0" class="space-y-3 md:hidden">
                <article
                    v-for="p in products.data"
                    :key="p.id"
                    class="flex items-center gap-3.5 rounded-2xl border border-border bg-card p-3.5 shadow-2xs"
                >
                    <Link
                        :href="route('products.show', p.id)"
                        class="shrink-0"
                    >
                        <ProductThumbnail
                            :src="p.image"
                            :alt="p.name"
                            size="md"
                        />
                    </Link>

                    <div class="min-w-0 flex-1">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <Link
                                    :href="route('products.show', p.id)"
                                    class="block truncate text-sm font-bold text-foreground hover:text-primary"
                                >
                                    {{ p.name }}
                                </Link>
                                <p
                                    class="mt-0.5 truncate text-xs text-muted-foreground"
                                >
                                    <span class="font-mono">{{ p.sku }}</span> •
                                    {{ p.category?.name ?? 'Uncategorized' }}
                                </p>
                            </div>

                            <DropdownMenu>
                                <DropdownMenuTrigger as-child>
                                    <button
                                        type="button"
                                        :aria-label="`Actions for ${p.name}`"
                                        class="-mt-1 -mr-1.5 inline-flex size-9 shrink-0 items-center justify-center rounded-lg text-muted-foreground transition-colors hover:bg-muted hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                                    >
                                        <MoreVertical class="size-4" />
                                    </button>
                                </DropdownMenuTrigger>
                                <DropdownMenuContent
                                    align="end"
                                    class="w-48 rounded-xl"
                                >
                                    <DropdownMenuItem as-child>
                                        <Link
                                            :href="route('products.show', p.id)"
                                            class="cursor-pointer"
                                        >
                                            <Eye class="size-4" />
                                            <span>View &amp; Edit</span>
                                        </Link>
                                    </DropdownMenuItem>
                                    <DropdownMenuItem
                                        class="cursor-pointer"
                                        @click="openStockDialog(p)"
                                    >
                                        <SlidersHorizontal class="size-4" />
                                        <span>Update Stock</span>
                                    </DropdownMenuItem>
                                    <DropdownMenuItem as-child>
                                        <Link
                                            :href="
                                                route('inventories.index', {
                                                    product_id: p.id,
                                                })
                                            "
                                            class="cursor-pointer"
                                        >
                                            <History class="size-4" />
                                            <span>Stock History</span>
                                        </Link>
                                    </DropdownMenuItem>
                                    <DropdownMenuSeparator />
                                    <DropdownMenuItem
                                        class="cursor-pointer text-destructive focus:text-destructive"
                                        @click="requestDelete(p)"
                                    >
                                        <Trash2 class="size-4" />
                                        <span>Delete Product</span>
                                    </DropdownMenuItem>
                                </DropdownMenuContent>
                            </DropdownMenu>
                        </div>

                        <div
                            class="mt-2.5 flex items-center justify-between gap-2"
                        >
                            <StockBadge
                                :quantity="p.quantity"
                                :minimum_stock="p.minimum_stock"
                            />
                            <span
                                class="text-sm font-semibold tabular-nums text-foreground"
                            >
                                {{ formatNumber(p.quantity) }}
                                <span
                                    class="text-xs font-normal text-muted-foreground"
                                    >{{ p.unit || 'qty' }}</span
                                >
                            </span>
                        </div>
                    </div>
                </article>
            </div>

            <!-- Pagination Footer -->
            <div
                v-if="products.data.length > 0"
                class="pt-1 md:border-t md:border-border md:px-5 md:py-3.5"
            >
                <Pagination
                    :links="products.links"
                    :from="products.from"
                    :to="products.to"
                    :total="products.total"
                    :per-page="perPage"
                    @update:per-page="handlePerPageChange"
                />
            </div>
        </div>
    </div>

    <StockOperationDialog
        v-model:open="stockDialogOpen"
        :product="activeStockProduct"
    />

    <ConfirmDialog
        v-model:open="deleteDialogOpen"
        title="Delete product?"
        :description="
            productToDelete
                ? `Are you sure you want to delete “${productToDelete.name}”? Products with recorded inventory history cannot be deleted.`
                : ''
        "
        confirm-label="Delete Product"
        :processing="deleting"
        @confirm="confirmDelete"
    />
</template>
