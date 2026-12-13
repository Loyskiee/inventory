<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import {
    AlertTriangle,
    Archive,
    Ban,
    CheckCircle2,
    History,
    Plus,
    SlidersHorizontal,
    Tag,
    Tags,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import { route } from 'ziggy-js';
import StockOperationDialog from '@/components/StockOperationDialog.vue';
import type {
    StockOperationType,
    StockProductOption,
} from '@/components/StockOperationDialog.vue';
import {
    formatFullDateTime,
    formatMovementActivityPrefix,
    formatNumber,
    formatRelativeTime,
    formatSignedDelta,
    getDeltaTone,
} from '@/lib/formatters';
import { dashboard } from '@/routes';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Dashboard',
                href: dashboard(),
            },
        ],
    },
});

interface AttentionItem {
    id: number;
    name: string;
    sku: string;
    quantity: number;
    minimum_stock: number;
    unit?: string;
    category: { name: string } | null;
}

interface ActivityItem {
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

interface TopCategoryItem {
    id: number;
    name: string;
    products_count: number;
    healthy_products_count: number;
    products_sum_quantity: number | string | null;
}

const props = defineProps<{
    stats: {
        total_products: number;
        total_quantity: number;
        low_stock: number;
        out_of_stock: number;
        categories: number;
    };
    needsAttention: AttentionItem[];
    recentActivity: { data: ActivityItem[] };
    products?: StockProductOption[];
    topCategories?: TopCategoryItem[];
}>();

const criticalCount = computed(
    () => props.stats.low_stock + props.stats.out_of_stock,
);

const stockDialogOpen = ref(false);
const activeProduct = ref<StockProductOption | null>(null);
const initialOperation = ref<StockOperationType>('in');

function openGlobalAdjust(): void {
    activeProduct.value = null;
    initialOperation.value = 'in';
    stockDialogOpen.value = true;
}

function openRestock(item: AttentionItem): void {
    activeProduct.value = {
        id: item.id,
        name: item.name,
        sku: item.sku,
        quantity: item.quantity,
        unit: item.unit,
    };
    initialOperation.value = 'in';
    stockDialogOpen.value = true;
}

function getActivityBadgeStyle(activity: ActivityItem): {
    backgroundColor: string;
    color: string;
} {
    const tone = getDeltaTone(activity);

    if (tone === 'positive') {
        return {
            backgroundColor: 'var(--status-in-bg)',
            color: 'var(--status-in-fg)',
        };
    }

    if (tone === 'negative') {
        return {
            backgroundColor: 'var(--status-out-bg)',
            color: 'var(--status-out-fg)',
        };
    }

    if (activity.type === 'adjustment') {
        return {
            backgroundColor: 'var(--status-adj-bg)',
            color: 'var(--status-adj-fg)',
        };
    }

    return {
        backgroundColor: 'var(--status-init-bg)',
        color: 'var(--status-init-fg)',
    };
}

function getCategoryHealthPercent(cat: TopCategoryItem): number | null {
    if (!cat.products_count) {
        return null;
    }

    return Math.round((cat.healthy_products_count / cat.products_count) * 100);
}
</script>

<template>
    <Head title="Dashboard" />

    <div
        class="mx-auto flex w-full max-w-7xl flex-1 flex-col gap-6 px-4 py-5 sm:px-6 lg:px-8 lg:py-7"
    >
        <!-- Page Header -->
        <div
            class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between"
        >
            <div>
                <h1
                    class="text-2xl font-bold tracking-tight text-foreground sm:text-[28px]"
                >
                    Inventory Overview
                </h1>
                <p class="mt-1 text-sm text-muted-foreground">
                    Monitor your products and stock levels.
                </p>
            </div>

            <div
                class="grid grid-cols-2 gap-2.5 sm:flex sm:shrink-0 sm:items-center"
            >
                <button
                    v-if="products && products.length > 0"
                    type="button"
                    class="inline-flex min-h-[42px] shrink-0 items-center justify-center gap-2 rounded-xl border border-surface-tint-border bg-surface-tint px-4 py-2 text-sm font-semibold whitespace-nowrap text-foreground transition-colors hover:bg-accent focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none sm:rounded-full sm:px-5"
                    @click="openGlobalAdjust"
                >
                    <SlidersHorizontal class="size-4 sm:hidden" />
                    <span class="sm:hidden">Adjust</span>
                    <span class="hidden sm:inline">Adjust Stock</span>
                </button>
                <Link
                    v-else
                    :href="route('inventories.index')"
                    class="inline-flex min-h-[42px] shrink-0 items-center justify-center gap-2 rounded-xl border border-surface-tint-border bg-surface-tint px-4 py-2 text-sm font-semibold whitespace-nowrap text-foreground transition-colors hover:bg-accent focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none sm:rounded-full sm:px-5"
                >
                    <span class="sm:hidden">History</span>
                    <span class="hidden sm:inline">View History</span>
                </Link>

                <Link
                    :href="route('products.create')"
                    class="inline-flex min-h-[42px] shrink-0 items-center justify-center gap-1.5 rounded-xl bg-primary px-4 py-2 text-sm font-semibold whitespace-nowrap text-primary-foreground shadow-xs transition-colors hover:bg-primary/90 focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:outline-none sm:rounded-full sm:px-5"
                >
                    <Plus class="size-4" />
                    <span class="sm:hidden">Add</span>
                    <span class="hidden sm:inline">Add Product</span>
                </Link>
            </div>
        </div>

        <!-- KPI Stat Cards -->
        <section
            aria-label="Inventory summary metrics"
            class="grid grid-cols-2 gap-3 sm:gap-3.5 lg:grid-cols-4 lg:gap-4"
        >
            <!-- Total Products (Hero Brand Card) -->
            <Link
                :href="route('products.index')"
                class="group col-span-2 flex flex-col justify-between gap-2.5 rounded-2xl bg-primary p-4 text-primary-foreground shadow-xs transition-all hover:bg-primary/95 focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:outline-none sm:col-span-1 sm:gap-3 sm:p-5"
            >
                <div class="flex items-center justify-between">
                    <span
                        class="text-[11px] font-semibold tracking-wider text-emerald-100/85 uppercase"
                    >
                        Total
                    </span>
                    <Archive
                        class="size-4 text-emerald-100/80 transition-transform group-hover:scale-105"
                    />
                </div>

                <div
                    class="text-3xl font-bold tracking-tight text-white tabular-nums sm:text-4xl"
                >
                    {{ formatNumber(stats.total_products) }}
                </div>

                <div
                    class="text-xs font-medium text-emerald-100/85 tabular-nums"
                >
                    {{ formatNumber(stats.total_quantity) }} total units in
                    stock
                </div>
            </Link>

            <!-- Low Stock -->
            <Link
                :href="route('products.index', { stock_status: 'low' })"
                class="group flex flex-col justify-between gap-2.5 rounded-2xl border p-4 transition-all hover:shadow-xs focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none sm:gap-3 sm:p-5"
                :class="
                    stats.low_stock > 0
                        ? 'border-surface-danger-border bg-surface-danger'
                        : 'border-border bg-card'
                "
            >
                <div class="flex items-center justify-between">
                    <span
                        class="text-[11px] font-semibold tracking-wider uppercase"
                        :class="
                            stats.low_stock > 0
                                ? 'text-surface-danger-foreground'
                                : 'text-muted-foreground'
                        "
                    >
                        Low Stock
                    </span>
                    <AlertTriangle
                        class="size-4 transition-transform group-hover:scale-105"
                        :class="
                            stats.low_stock > 0
                                ? 'text-surface-danger-foreground'
                                : 'text-muted-foreground'
                        "
                    />
                </div>

                <div
                    class="text-3xl font-bold tracking-tight tabular-nums sm:text-4xl"
                    :class="
                        stats.low_stock > 0
                            ? 'text-surface-danger-foreground'
                            : 'text-foreground'
                    "
                >
                    {{ formatNumber(stats.low_stock) }}
                </div>

                <div
                    class="text-xs font-medium"
                    :class="
                        stats.low_stock > 0
                            ? 'text-surface-danger-foreground/85'
                            : 'text-muted-foreground'
                    "
                >
                    {{
                        stats.low_stock === 0
                            ? 'All stock levels healthy'
                            : `${formatNumber(stats.low_stock)} ${stats.low_stock === 1 ? 'item needs' : 'items need'} attention`
                    }}
                </div>
            </Link>

            <!-- Out of Stock -->
            <Link
                :href="route('products.index', { stock_status: 'out' })"
                class="group flex flex-col justify-between gap-2.5 rounded-2xl border border-surface-tint-border bg-surface-tint p-4 transition-all hover:border-primary/30 hover:shadow-xs focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none sm:gap-3 sm:p-5"
            >
                <div class="flex items-center justify-between">
                    <span
                        class="text-[11px] font-semibold tracking-wider text-muted-foreground uppercase"
                    >
                        Out
                    </span>
                    <Ban
                        class="size-4 transition-transform group-hover:scale-105"
                        :class="
                            stats.out_of_stock > 0
                                ? 'text-destructive'
                                : 'text-muted-foreground'
                        "
                    />
                </div>

                <div
                    class="text-3xl font-bold tracking-tight text-foreground tabular-nums sm:text-4xl"
                >
                    {{ formatNumber(stats.out_of_stock) }}
                </div>

                <div class="text-xs font-medium text-muted-foreground">
                    Out of stock items
                </div>
            </Link>

            <!-- Categories -->
            <Link
                :href="route('categories.index')"
                class="group col-span-2 flex items-center justify-between gap-3 rounded-2xl border border-surface-tint-border bg-surface-tint px-4 py-3.5 transition-all hover:border-primary/30 hover:shadow-xs focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none sm:col-span-1 sm:flex-col sm:items-stretch sm:p-5"
            >
                <div class="flex items-center gap-2 sm:justify-between">
                    <Tags
                        class="size-4 shrink-0 text-primary-text transition-transform group-hover:scale-105 sm:order-2"
                    />
                    <span
                        class="text-[11px] font-semibold tracking-wider text-muted-foreground uppercase sm:order-1"
                    >
                        Categories
                    </span>
                </div>

                <div class="flex items-baseline gap-2 sm:flex-col sm:gap-3">
                    <div
                        class="text-2xl font-bold tracking-tight text-foreground tabular-nums sm:text-4xl"
                    >
                        {{ formatNumber(stats.categories) }}
                    </div>

                    <div class="text-xs font-medium text-muted-foreground">
                        Active product groups
                    </div>
                </div>
            </Link>
        </section>

        <!-- Lower Two-Column Workspace -->
        <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">
            <!-- Needs Attention -->
            <section
                aria-labelledby="needs-attention-heading"
                class="flex flex-col rounded-2xl border border-border bg-card p-5"
            >
                <div class="mb-4 flex items-center justify-between gap-2">
                    <h2
                        id="needs-attention-heading"
                        class="text-base font-bold tracking-tight text-foreground"
                    >
                        Needs Attention
                    </h2>
                    <span
                        class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold tabular-nums"
                        :style="
                            criticalCount > 0
                                ? {
                                      backgroundColor: 'var(--status-out-bg)',
                                      color: 'var(--status-out-fg)',
                                  }
                                : {
                                      backgroundColor: 'var(--status-in-bg)',
                                      color: 'var(--status-in-fg)',
                                  }
                        "
                    >
                        {{
                            criticalCount > 0
                                ? `${formatNumber(criticalCount)} Critical`
                                : 'All clear'
                        }}
                    </span>
                </div>

                <div
                    v-if="needsAttention.length === 0"
                    class="flex flex-1 flex-col items-center justify-center rounded-xl border border-dashed border-border bg-muted/30 px-6 py-10 text-center"
                >
                    <div
                        class="mb-3 flex size-10 items-center justify-center rounded-full bg-sidebar-accent text-sidebar-accent-foreground"
                    >
                        <CheckCircle2 class="size-5" />
                    </div>
                    <p class="text-sm font-semibold text-foreground">
                        All products are healthy
                    </p>
                    <p class="mt-1 max-w-xs text-xs text-muted-foreground">
                        No items are currently out of stock or below their
                        minimum threshold.
                    </p>
                </div>

                <div v-else class="flex flex-col gap-2.5">
                    <div
                        v-for="item in needsAttention"
                        :key="item.id"
                        class="flex items-center gap-3.5 rounded-xl border border-surface-tint-border/70 bg-surface-tint px-3.5 py-3 transition-colors hover:border-primary/25"
                    >
                        <div
                            class="flex size-10 shrink-0 items-center justify-center rounded-xl"
                            :style="
                                item.quantity === 0
                                    ? {
                                          backgroundColor:
                                              'var(--status-out-bg)',
                                          color: 'var(--status-out-fg)',
                                      }
                                    : {
                                          backgroundColor:
                                              'var(--status-low-bg)',
                                          color: 'var(--status-low-fg)',
                                      }
                            "
                        >
                            <Ban v-if="item.quantity === 0" class="size-4" />
                            <AlertTriangle v-else class="size-4" />
                        </div>

                        <div class="min-w-0 flex-1">
                            <Link
                                :href="route('products.show', item.id)"
                                class="block truncate text-sm font-semibold text-foreground transition-colors hover:text-primary-text hover:underline focus-visible:text-primary-text focus-visible:underline focus-visible:outline-none"
                            >
                                {{ item.name }}
                            </Link>
                            <div
                                class="mt-0.5 flex flex-col gap-0.5 text-xs font-medium tabular-nums sm:flex-row sm:flex-wrap sm:items-center sm:gap-x-1.5"
                            >
                                <span
                                    :class="
                                        item.quantity === 0
                                            ? 'text-destructive'
                                            : 'text-muted-foreground'
                                    "
                                >
                                    {{
                                        item.quantity === 0
                                            ? 'Out of stock'
                                            : `${formatNumber(item.quantity)} ${item.unit ?? 'units'} left`
                                    }}
                                </span>
                                <span
                                    v-if="item.sku"
                                    class="hidden text-muted-foreground/60 sm:inline"
                                    aria-hidden="true"
                                    >·</span
                                >
                                <span
                                    v-if="item.sku"
                                    class="truncate font-mono text-[11px] font-normal text-muted-foreground"
                                >
                                    {{ item.sku }}
                                </span>
                            </div>
                        </div>

                        <button
                            type="button"
                            class="inline-flex min-h-[36px] shrink-0 items-center justify-center rounded-lg px-3 py-1.5 text-xs font-semibold text-primary-text transition-colors hover:bg-sidebar-accent hover:text-sidebar-accent-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                            @click="openRestock(item)"
                        >
                            Restock
                        </button>
                    </div>
                </div>
            </section>

            <!-- Recent Inventory Activity -->
            <section
                aria-labelledby="recent-activity-heading"
                class="flex flex-col rounded-2xl border border-border bg-card p-5"
            >
                <div class="mb-4 flex items-center justify-between gap-2">
                    <h2
                        id="recent-activity-heading"
                        class="text-base font-bold tracking-tight text-foreground"
                    >
                        Recent Inventory Activity
                    </h2>
                    <Link
                        :href="route('inventories.index')"
                        class="text-sm font-semibold text-primary-text hover:underline focus-visible:underline focus-visible:outline-none"
                    >
                        View All
                    </Link>
                </div>

                <div
                    v-if="recentActivity.data.length === 0"
                    class="flex flex-1 flex-col items-center justify-center rounded-xl border border-dashed border-border bg-muted/30 px-6 py-10 text-center"
                >
                    <div
                        class="mb-3 flex size-10 items-center justify-center rounded-full bg-muted text-muted-foreground"
                    >
                        <History class="size-5" />
                    </div>
                    <p class="text-sm font-semibold text-foreground">
                        No inventory activity yet
                    </p>
                    <p class="mt-1 max-w-xs text-xs text-muted-foreground">
                        Stock-ins, stock-outs, and adjustments will appear here
                        automatically.
                    </p>
                </div>

                <ol v-else class="flex flex-col gap-2.5">
                    <li
                        v-for="activity in recentActivity.data"
                        :key="activity.id"
                        class="flex items-center justify-between gap-3 rounded-xl border border-surface-tint-border/70 bg-surface-tint px-3.5 py-3 transition-colors hover:border-primary/25"
                    >
                        <div class="min-w-0 flex-1">
                            <div
                                class="truncate text-sm font-semibold text-foreground"
                            >
                                {{
                                    formatMovementActivityPrefix(activity.type)
                                }}:
                                <Link
                                    :href="
                                        route(
                                            'products.show',
                                            activity.product.id,
                                        )
                                    "
                                    class="transition-colors hover:text-primary-text hover:underline focus-visible:text-primary-text focus-visible:underline focus-visible:outline-none"
                                >
                                    {{ activity.product.name }}
                                </Link>
                            </div>
                            <div
                                class="mt-0.5 truncate text-xs text-muted-foreground tabular-nums"
                                :title="formatFullDateTime(activity.created_at)"
                            >
                                {{ activity.user.name }} ·
                                {{ formatRelativeTime(activity.created_at) }}
                                <template v-if="activity.reason">
                                    · {{ activity.reason }}
                                </template>
                            </div>
                        </div>

                        <span
                            class="inline-flex shrink-0 items-center rounded-full px-2.5 py-1 text-xs font-semibold whitespace-nowrap tabular-nums"
                            :style="getActivityBadgeStyle(activity)"
                        >
                            {{ formatSignedDelta(activity) }} units
                        </span>
                    </li>
                </ol>
            </section>
        </div>

        <!-- Product Categories Overview -->
        <section
            v-if="topCategories && topCategories.length > 0"
            aria-labelledby="dashboard-categories-heading"
            class="flex flex-col gap-3.5"
        >
            <div class="flex items-center justify-between gap-2">
                <h2
                    id="dashboard-categories-heading"
                    class="text-base font-bold tracking-tight text-foreground"
                >
                    Product Categories
                </h2>
                <Link
                    :href="route('categories.index')"
                    class="text-sm font-semibold text-primary-text hover:underline focus-visible:underline focus-visible:outline-none"
                >
                    Manage Categories
                </Link>
            </div>

            <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-2 lg:grid-cols-4">
                <Link
                    v-for="cat in topCategories"
                    :key="cat.id"
                    :href="route('products.index', { category_id: cat.id })"
                    class="group flex flex-col justify-between gap-3 rounded-2xl border border-surface-tint-border bg-surface-tint p-4 transition-all hover:border-primary/35 hover:bg-card hover:shadow-xs focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                >
                    <div class="flex items-center justify-between gap-2.5">
                        <div class="flex min-w-0 items-center gap-2.5">
                            <span
                                class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-sidebar-accent text-sidebar-accent-foreground"
                            >
                                <Tag class="size-4" />
                            </span>
                            <span
                                class="truncate text-sm font-semibold text-foreground transition-colors group-hover:text-primary-text"
                            >
                                {{ cat.name }}
                            </span>
                        </div>

                        <span
                            v-if="getCategoryHealthPercent(cat) !== null"
                            class="shrink-0 text-xs font-semibold tabular-nums"
                            :class="
                                getCategoryHealthPercent(cat)! < 85
                                    ? 'text-amber-700 dark:text-amber-400'
                                    : 'text-primary-text'
                            "
                            title="Share of products above minimum stock"
                        >
                            {{ getCategoryHealthPercent(cat) }}%
                        </span>
                    </div>

                    <div class="text-xs text-muted-foreground tabular-nums">
                        {{ formatNumber(cat.products_count) }}
                        {{ cat.products_count === 1 ? 'SKU' : 'SKUs' }} ·
                        {{
                            formatNumber(Number(cat.products_sum_quantity ?? 0))
                        }}
                        units
                    </div>
                </Link>
            </div>
        </section>
    </div>

    <StockOperationDialog
        v-model:open="stockDialogOpen"
        :products="products"
        :product="activeProduct"
        :initial-type="initialOperation"
    />
</template>
