<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Plus, Tags } from '@lucide/vue';
import { route } from 'ziggy-js';
import CategoryCard from '@/components/CategoryCard.vue';
import Pagination from '@/components/Pagination.vue';
import type { PaginationLink } from '@/components/Pagination.vue';
import categoriesRoute from '@/routes/categories';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Categories',
                href: categoriesRoute.index(),
            },
        ],
    },
});

defineProps<{
    categories: {
        data: {
            id: number;
            name: string;
            description?: string | null;
            products_count?: number;
        }[];
        links: PaginationLink[];
        from: number | null;
        to: number | null;
        total: number;
    };
}>();
</script>

<template>
    <Head title="Categories" />

    <div
        class="mx-auto flex w-full max-w-7xl flex-1 flex-col gap-6 px-4 py-5 sm:px-6 lg:px-8 lg:py-7"
    >
        <!-- Page Header -->
        <div class="flex items-center justify-between gap-3 sm:items-end">
            <div class="min-w-0">
                <h1
                    class="hidden text-2xl font-bold tracking-tight text-foreground md:block md:text-[28px]"
                >
                    Categories
                </h1>
                <p class="text-sm text-muted-foreground md:mt-1">
                    Organize your products into clean, scannable groups.
                </p>
            </div>

            <Link
                :href="route('categories.create')"
                class="inline-flex min-h-[42px] shrink-0 items-center justify-center gap-1.5 rounded-xl bg-primary px-4 py-2 text-sm font-semibold whitespace-nowrap text-primary-foreground shadow-xs transition-colors hover:bg-primary/90 focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:outline-none sm:rounded-full sm:px-5"
            >
                <Plus class="size-4" />
                <span class="sm:hidden">Add</span>
                <span class="hidden sm:inline">Add Category</span>
            </Link>
        </div>

        <!-- Empty State -->
        <div
            v-if="categories.data.length === 0"
            class="flex flex-col items-center justify-center rounded-2xl border border-dashed border-border bg-card px-6 py-16 text-center"
        >
            <div
                class="mb-3 flex size-12 items-center justify-center rounded-2xl bg-muted text-muted-foreground"
            >
                <Tags class="size-5" />
            </div>
            <h2 class="text-base font-semibold text-foreground">
                No categories yet
            </h2>
            <p class="mt-1 max-w-sm text-sm text-muted-foreground">
                Group related products together to make filtering, restocking,
                and reporting effortless.
            </p>
            <Link
                :href="route('categories.create')"
                class="mt-4 inline-flex h-10 items-center gap-1.5 rounded-full bg-primary px-5 text-sm font-semibold text-primary-foreground transition-colors hover:bg-primary/90 focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:outline-none"
            >
                <Plus class="size-4" />
                <span>Create First Category</span>
            </Link>
        </div>

        <!-- Category Grid -->
        <template v-else>
            <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-2 lg:grid-cols-3">
                <CategoryCard
                    v-for="category in categories.data"
                    :key="category.id"
                    :category="category"
                />
            </div>

            <Pagination
                :links="categories.links"
                :from="categories.from"
                :to="categories.to"
                :total="categories.total"
            />
        </template>
    </div>
</template>
