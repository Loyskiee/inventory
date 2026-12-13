<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    ChevronDown,
    History,
    Plus,
    RotateCcw,
    Search,
    SlidersHorizontal,
    X,
} from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import { route } from 'ziggy-js';
import MovementBadge from '@/components/MovementBadge.vue';
import Pagination from '@/components/Pagination.vue';
import type { PaginationLink } from '@/components/Pagination.vue';
import StockOperationDialog from '@/components/StockOperationDialog.vue';
import type { StockProductOption } from '@/components/StockOperationDialog.vue';
import { Spinner } from '@/components/ui/spinner';
import {
    formatFullDateTime,
    formatShortDate,
    formatSignedDelta,
    getDeltaTone,
} from '@/lib/formatters';
import inventories from '@/routes/inventories';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Inventory History',
                href: inventories.index(),
            },
        ],
    },
});

interface MovementRow {
    id: number;
    type: string;
    quantity: number;
    reason: string;
    before_quantity: number;
    after_quantity: number;
    created_at: string;
    product: { id: number; name: string; sku: string };
    user: { name: string };
}

const props = defineProps<{
    movements: {
        data: MovementRow[];
        links: PaginationLink[];
        from: number | null;
        to: number | null;
        total: number;
        per_page: number;
    };
    products?: StockProductOption[];
    filters?: {
        search?: string;
        type?: string;
        product_id?: string | number;
        per_page?: number;
    };
}>();

const search = ref(props.filters?.search ?? '');
const type = ref(props.filters?.type ?? '');
const perPage = ref<number>(
    Number(props.filters?.per_page ?? props.movements.per_page ?? 10),
);

const stockDialogOpen = ref(false);
const isFiltering = ref(false);

const filteredProduct = computed(() => {
    const id = Number(props.filters?.product_id);

    if (!id || !props.products) {
        return null;
    }

    return props.products.find((p) => p.id === id) ?? null;
});

const hasActiveFilters = computed(() =>
    Boolean(search.value.trim() || type.value || props.filters?.product_id),
);

let debounceTimer: ReturnType<typeof setTimeout> | undefined;

function fetchHistory(overrideProductId?: string | number | undefined): void {
    const targetProductId =
        overrideProductId === undefined
            ? props.filters?.product_id || undefined
            : overrideProductId || undefined;

    router.get(
        route('inventories.index'),
        {
            search: search.value.trim() || undefined,
            type: type.value || undefined,
            product_id: targetProductId,
            per_page: perPage.value !== 10 ? perPage.value : undefined,
        },
        {
            only: ['movements', 'filters'],
            preserveState: true,
            preserveScroll: true,
            replace: true,
            onStart: () => {
                isFiltering.value = true;
            },
            onFinish: () => {
                isFiltering.value = false;
            },
        },
    );
}

watch([search, type], () => {
    clearTimeout(debounceTimer);
    debounceTimer = setTimeout(() => fetchHistory(), 280);
});

function handlePerPageChange(value: number): void {
    perPage.value = value;
    clearTimeout(debounceTimer);
    fetchHistory();
}

function clearProductFilter(): void {
    clearTimeout(debounceTimer);
    fetchHistory('');
}

function clearFilters(): void {
    search.value = '';
    type.value = '';
    clearTimeout(debounceTimer);
    router.get(
        route('inventories.index'),
        {
            per_page: perPage.value !== 10 ? perPage.value : undefined,
        },
        {
            only: ['movements', 'filters'],
            preserveState: true,
            replace: true,
            onStart: () => {
                isFiltering.value = true;
            },
            onFinish: () => {
                isFiltering.value = false;
            },
        },
    );
}

function getQuantityToneClass(movement: MovementRow): string {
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
    <Head title="Inventory History" />

    <div
        class="mx-auto flex w-full max-w-7xl flex-1 flex-col gap-5 px-4 py-5 sm:px-6 lg:px-8 lg:py-7"
    >
        <!-- Page Header -->
        <div class="flex items-center justify-between gap-3 sm:items-end">
            <div class="min-w-0">
                <h1
                    class="hidden text-2xl font-bold tracking-tight text-foreground md:block md:text-[28px]"
                >
                    Inventory History
                </h1>
                <p class="text-sm text-muted-foreground md:mt-1">
                    View the chronological log of all stock movements.
                </p>
            </div>

            <button
                v-if="products && products.length > 0"
                type="button"
                class="inline-flex min-h-[42px] shrink-0 items-center justify-center gap-1.5 rounded-xl bg-primary px-4 py-2 text-sm font-semibold whitespace-nowrap text-primary-foreground shadow-xs transition-colors hover:bg-primary/90 focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:outline-none sm:rounded-full sm:px-5"
                @click="stockDialogOpen = true"
            >
                <Plus class="size-4" />
                <span class="sm:hidden">Record</span>
                <span class="hidden sm:inline">Record Movement</span>
            </button>
        </div>

        <!-- Unified Card Surface on Desktop, Clean Flow on Mobile & Tablet -->
        <div
            class="flex flex-col gap-4 lg:gap-0 lg:overflow-hidden lg:rounded-2xl lg:border lg:border-border lg:bg-card lg:shadow-2xs"
        >
            <!-- Filter Toolbar -->
            <div
                class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between lg:border-b lg:border-border lg:px-5 lg:py-4"
            >
                <div class="relative w-full flex-1">
                    <Search
                        class="pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-muted-foreground"
                    />
                    <input
                        v-model="search"
                        type="search"
                        aria-label="Search products or reasons"
                        placeholder="Search products, SKU, or reason..."
                        class="h-10 w-full rounded-xl border border-input bg-card pr-9 pl-10 text-sm text-foreground transition-colors placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-2 focus-visible:ring-ring/30 focus-visible:outline-none"
                    />
                    <Spinner
                        v-if="isFiltering"
                        class="pointer-events-none absolute top-1/2 right-3 size-4 -translate-y-1/2 text-muted-foreground"
                    />
                </div>

                <div class="flex shrink-0 items-center gap-2">
                    <div class="relative flex-1 sm:flex-initial">
                        <SlidersHorizontal
                            class="pointer-events-none absolute top-1/2 left-3 size-3.5 -translate-y-1/2 text-muted-foreground"
                        />
                        <select
                            v-model="type"
                            aria-label="Filter by movement type"
                            class="h-10 w-full appearance-none rounded-xl border border-input bg-card pr-9 pl-8 text-sm font-medium text-foreground transition-colors hover:border-ring/50 focus-visible:border-ring focus-visible:ring-2 focus-visible:ring-ring/30 focus-visible:outline-none sm:w-44"
                        >
                            <option value="">All types</option>
                            <option value="in">Stock In</option>
                            <option value="out">Stock Out</option>
                            <option value="adjustment">Adjustment</option>
                            <option value="initial">Initial Stock</option>
                        </select>
                        <ChevronDown
                            class="pointer-events-none absolute top-1/2 right-3 size-4 -translate-y-1/2 text-muted-foreground"
                        />
                    </div>

                    <button
                        v-if="hasActiveFilters"
                        type="button"
                        class="inline-flex h-10 shrink-0 items-center gap-1.5 rounded-xl border border-border bg-card px-3 text-sm font-medium text-muted-foreground transition-colors hover:bg-muted hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                        @click="clearFilters"
                    >
                        <RotateCcw class="size-3.5" />
                        <span>Reset</span>
                    </button>
                </div>
            </div>

            <!-- Active Product Filter Indicator -->
            <div
                v-if="filteredProduct"
                class="flex items-center gap-2 lg:border-b lg:border-border lg:bg-surface-tint/40 lg:px-5 lg:py-2.5"
            >
                <span
                    class="inline-flex items-center gap-1.5 rounded-full border border-sidebar-accent bg-sidebar-accent/60 py-1 pr-2 pl-3 text-xs font-medium text-sidebar-accent-foreground"
                >
                    <span>Product:</span>
                    <strong class="font-semibold">{{
                        filteredProduct.name
                    }}</strong>
                    <button
                        type="button"
                        aria-label="Clear product filter"
                        class="ml-0.5 inline-flex size-4 items-center justify-center rounded-full transition-colors hover:bg-sidebar-accent focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                        @click="clearProductFilter"
                    >
                        <X class="size-3" />
                    </button>
                </span>
            </div>

            <!-- Empty State -->
            <div
                v-if="movements.data.length === 0"
                class="flex flex-col items-center justify-center rounded-2xl border border-dashed border-border bg-card px-6 py-14 text-center lg:rounded-none lg:border-0"
            >
                <div
                    class="mb-3 flex size-12 items-center justify-center rounded-2xl bg-muted text-muted-foreground"
                >
                    <History class="size-5" />
                </div>
                <h2 class="text-base font-semibold text-foreground">
                    {{
                        hasActiveFilters
                            ? 'No matching movements'
                            : 'No inventory history yet'
                    }}
                </h2>
                <p class="mt-1 max-w-sm text-sm text-muted-foreground">
                    {{
                        hasActiveFilters
                            ? 'Try adjusting your search query or clearing the movement type filter.'
                            : 'Once you add products or record stock changes, a full audit trail will appear here.'
                    }}
                </p>

                <button
                    v-if="hasActiveFilters"
                    type="button"
                    class="mt-4 inline-flex h-10 items-center gap-1.5 rounded-xl border border-border bg-card px-4 text-sm font-semibold text-foreground transition-colors hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                    @click="clearFilters"
                >
                    <RotateCcw class="size-4" />
                    <span>Clear filters</span>
                </button>
                <button
                    v-else-if="products && products.length > 0"
                    type="button"
                    class="mt-4 inline-flex h-10 items-center gap-1.5 rounded-full bg-primary px-5 text-sm font-semibold text-primary-foreground transition-colors hover:bg-primary/90 focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:outline-none"
                    @click="stockDialogOpen = true"
                >
                    <Plus class="size-4" />
                    <span>Record First Movement</span>
                </button>
            </div>

            <!-- Desktop Table -->
            <div
                v-else
                class="hidden overflow-x-auto transition-opacity lg:block"
                :class="isFiltering ? 'pointer-events-none opacity-60' : ''"
                :aria-busy="isFiltering"
            >
                <table class="min-w-full border-collapse text-sm">
                    <thead
                        class="border-b border-border bg-surface-tint/70 text-xs font-semibold tracking-wider text-muted-foreground uppercase"
                    >
                        <tr>
                            <th class="px-5 py-3.5 text-left">Date</th>
                            <th class="px-5 py-3.5 text-left">Product</th>
                            <th class="px-5 py-3.5 text-left">Type</th>
                            <th class="px-5 py-3.5 text-right">Quantity</th>
                            <th class="px-5 py-3.5 text-left">Reason</th>
                            <th class="px-5 py-3.5 text-left">User</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-border">
                        <tr
                            v-for="m in movements.data"
                            :key="m.id"
                            class="transition-colors hover:bg-muted/40"
                        >
                            <td
                                class="px-5 py-3.5 whitespace-nowrap text-muted-foreground tabular-nums"
                                :title="formatFullDateTime(m.created_at)"
                            >
                                {{ formatShortDate(m.created_at) }}
                            </td>

                            <td class="px-5 py-3.5">
                                <Link
                                    :href="route('products.show', m.product.id)"
                                    class="font-semibold text-foreground transition-colors hover:text-primary-text hover:underline focus-visible:text-primary-text focus-visible:underline focus-visible:outline-none"
                                >
                                    {{ m.product.name }}
                                </Link>
                                <div
                                    class="font-mono text-xs text-muted-foreground"
                                >
                                    {{ m.product.sku }}
                                </div>
                            </td>

                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <MovementBadge :type="m.type" />
                            </td>

                            <td
                                class="px-5 py-3.5 text-right whitespace-nowrap"
                            >
                                <div
                                    class="font-bold tabular-nums"
                                    :class="getQuantityToneClass(m)"
                                >
                                    {{ formatSignedDelta(m) }}
                                </div>
                                <div
                                    class="text-xs text-muted-foreground tabular-nums"
                                >
                                    {{ m.before_quantity }} →
                                    {{ m.after_quantity }}
                                </div>
                            </td>

                            <td class="max-w-xs px-5 py-3.5 text-foreground">
                                <span class="line-clamp-2">{{ m.reason }}</span>
                            </td>

                            <td
                                class="px-5 py-3.5 whitespace-nowrap text-muted-foreground"
                            >
                                {{ m.user.name }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Mobile & Tablet Movement Cards -->
            <div
                v-if="movements.data.length > 0"
                class="flex flex-col gap-3 transition-opacity lg:hidden"
                :class="isFiltering ? 'pointer-events-none opacity-60' : ''"
                :aria-busy="isFiltering"
            >
                <article
                    v-for="m in movements.data"
                    :key="m.id"
                    class="flex flex-col justify-between rounded-2xl border border-border bg-card p-4 shadow-2xs"
                >
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0 flex-1">
                            <p
                                class="truncate text-xs font-medium text-muted-foreground"
                                :title="formatFullDateTime(m.created_at)"
                            >
                                {{ formatShortDate(m.created_at) }} ·
                                {{ m.reason }}
                            </p>
                            <Link
                                :href="route('products.show', m.product.id)"
                                class="mt-1 block truncate text-base font-bold text-foreground transition-colors hover:text-primary-text hover:underline focus-visible:text-primary-text focus-visible:underline focus-visible:outline-none"
                            >
                                {{ m.product.name }}
                            </Link>
                            <p
                                class="mt-0.5 truncate font-mono text-[11px] text-muted-foreground"
                            >
                                {{ m.product.sku }}
                            </p>
                        </div>

                        <div class="shrink-0 text-right">
                            <div
                                class="text-base font-bold tabular-nums"
                                :class="getQuantityToneClass(m)"
                            >
                                {{ formatSignedDelta(m) }}
                            </div>
                            <div
                                class="text-[11px] text-muted-foreground tabular-nums"
                            >
                                {{ m.before_quantity }} → {{ m.after_quantity }}
                            </div>
                        </div>
                    </div>

                    <div
                        class="mt-3 flex items-center justify-between gap-2 border-t border-border/60 pt-2.5"
                    >
                        <MovementBadge :type="m.type" />
                        <span class="truncate text-xs text-muted-foreground">
                            By {{ m.user.name }}
                        </span>
                    </div>
                </article>
            </div>

            <!-- Pagination Footer -->
            <div
                v-if="movements.data.length > 0"
                class="pt-1 lg:border-t lg:border-border lg:px-5 lg:py-3.5"
            >
                <Pagination
                    :links="movements.links"
                    :from="movements.from"
                    :to="movements.to"
                    :total="movements.total"
                    :per-page="perPage"
                    @update:per-page="handlePerPageChange"
                />
            </div>
        </div>
    </div>

    <StockOperationDialog v-model:open="stockDialogOpen" :products="products" />
</template>
