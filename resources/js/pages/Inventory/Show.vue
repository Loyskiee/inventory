<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft } from '@lucide/vue';
import { route } from 'ziggy-js';
import MovementBadge from '@/components/MovementBadge.vue';
import {
    formatFullDateTime,
    formatSignedDelta,
    getDeltaTone,
} from '@/lib/formatters';
import inventories from '@/routes/inventories';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Inventory History', href: inventories.index() },
            { title: 'Movement Details', href: '#' },
        ],
    },
});

defineProps<{
    inventory: {
        id: number;
        type: string;
        quantity: number;
        before_quantity: number;
        after_quantity: number;
        reason: string;
        created_at: string;
        product: { id: number; name: string; sku: string };
        user: { name: string };
    };
}>();
</script>

<template>
    <Head :title="`Movement #${inventory.id}`" />

    <div
        class="mx-auto flex w-full max-w-2xl flex-1 flex-col gap-5 px-4 py-5 sm:px-6 lg:py-8"
    >
        <div>
            <Link
                :href="route('inventories.index')"
                class="inline-flex items-center gap-1.5 text-sm font-medium text-muted-foreground transition-colors hover:text-foreground"
            >
                <ArrowLeft class="size-4" />
                <span>Back to Inventory History</span>
            </Link>

            <div class="mt-2 flex flex-wrap items-center gap-3">
                <h1 class="text-2xl font-bold tracking-tight text-foreground">
                    Movement #{{ inventory.id }}
                </h1>
                <MovementBadge :type="inventory.type" />
            </div>
        </div>

        <dl
            class="divide-y divide-border rounded-2xl border border-border bg-card shadow-2xs"
        >
            <div
                class="flex flex-col gap-1 px-5 py-4 sm:flex-row sm:items-center sm:justify-between"
            >
                <dt class="text-sm font-medium text-muted-foreground">
                    Product
                </dt>
                <dd class="text-sm font-semibold text-foreground">
                    <Link
                        :href="route('products.show', inventory.product.id)"
                        class="text-primary-text hover:underline"
                    >
                        {{ inventory.product.name }}
                    </Link>
                    <span
                        class="ml-1.5 font-mono text-xs text-muted-foreground"
                    >
                        {{ inventory.product.sku }}
                    </span>
                </dd>
            </div>

            <div
                class="flex flex-col gap-1 px-5 py-4 sm:flex-row sm:items-center sm:justify-between"
            >
                <dt class="text-sm font-medium text-muted-foreground">
                    Quantity Change
                </dt>
                <dd class="text-sm font-semibold text-foreground tabular-nums">
                    <span
                        :class="
                            getDeltaTone(inventory) === 'positive'
                                ? 'text-emerald-700 dark:text-emerald-400'
                                : getDeltaTone(inventory) === 'negative'
                                  ? 'text-destructive'
                                  : 'text-foreground'
                        "
                    >
                        {{ formatSignedDelta(inventory) }}
                    </span>
                    <span class="ml-1.5 font-normal text-muted-foreground">
                        ({{ inventory.before_quantity }} →
                        {{ inventory.after_quantity }})
                    </span>
                </dd>
            </div>

            <div
                class="flex flex-col gap-1 px-5 py-4 sm:flex-row sm:items-center sm:justify-between"
            >
                <dt class="text-sm font-medium text-muted-foreground">
                    Reason
                </dt>
                <dd class="text-sm text-foreground sm:text-right">
                    {{ inventory.reason }}
                </dd>
            </div>

            <div
                class="flex flex-col gap-1 px-5 py-4 sm:flex-row sm:items-center sm:justify-between"
            >
                <dt class="text-sm font-medium text-muted-foreground">
                    Recorded By
                </dt>
                <dd class="text-sm text-foreground">
                    {{ inventory.user.name }}
                </dd>
            </div>

            <div
                class="flex flex-col gap-1 px-5 py-4 sm:flex-row sm:items-center sm:justify-between"
            >
                <dt class="text-sm font-medium text-muted-foreground">Date</dt>
                <dd class="text-sm text-foreground tabular-nums">
                    {{ formatFullDateTime(inventory.created_at) }}
                </dd>
            </div>
        </dl>
    </div>
</template>
