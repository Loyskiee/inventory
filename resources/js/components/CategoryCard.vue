<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ChevronRight, Tag } from '@lucide/vue';
import { route } from 'ziggy-js';
import { formatNumber } from '@/lib/formatters';

defineProps<{
    category: {
        id: number;
        name: string;
        description?: string | null;
        products_count?: number;
    };
}>();
</script>

<template>
    <Link
        :href="route('categories.show', category.id)"
        class="group flex items-center gap-3.5 rounded-2xl border border-border bg-card p-3.5 transition-all hover:border-primary/40 hover:bg-surface-tint/60 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none sm:p-4"
    >
        <div
            class="flex size-10 shrink-0 items-center justify-center rounded-full border border-surface-tint-border/80 bg-surface-tint text-foreground/75 transition-colors group-hover:border-sidebar-accent group-hover:bg-sidebar-accent group-hover:text-sidebar-accent-foreground"
        >
            <Tag class="size-4" />
        </div>

        <div class="min-w-0 flex-1">
            <h3
                class="truncate text-sm font-semibold text-foreground transition-colors group-hover:text-primary-text"
            >
                {{ category.name }}
            </h3>
            <p
                v-if="category.products_count !== undefined"
                class="mt-0.5 text-xs text-muted-foreground tabular-nums"
            >
                {{ formatNumber(category.products_count) }}
                {{ category.products_count === 1 ? 'product' : 'products' }}
            </p>
        </div>

        <ChevronRight
            class="size-4 shrink-0 text-muted-foreground/60 transition-transform group-hover:translate-x-0.5 group-hover:text-primary-text"
        />
    </Link>
</template>
