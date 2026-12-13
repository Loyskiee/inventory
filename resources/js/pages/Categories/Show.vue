<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { AlertTriangle, ArrowLeft, Package, Trash2 } from '@lucide/vue';
import { computed, ref } from 'vue';
import { route } from 'ziggy-js';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { formatNumber } from '@/lib/formatters';
import categoriesRoute from '@/routes/categories';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Categories', href: categoriesRoute.index() },
            { title: 'Edit Category', href: '#' },
        ],
    },
});

const props = defineProps<{
    category: {
        id: number;
        name: string;
        products_count?: number;
    };
}>();

const form = useForm({
    name: props.category.name,
});

const deleteDialogOpen = ref(false);
const categoryError = computed(
    () => (form.errors as Record<string, string>).category,
);

const submit = () => {
    form.put(route('categories.update', props.category.id), {
        preserveScroll: true,
    });
};

const confirmDelete = () => {
    form.delete(route('categories.destroy', props.category.id), {
        onFinish: () => {
            deleteDialogOpen.value = false;
        },
    });
};
</script>

<template>
    <Head :title="`Category: ${category.name}`" />

    <div
        class="mx-auto flex w-full max-w-lg flex-1 flex-col gap-5 px-4 py-5 sm:px-6 lg:py-8"
    >
        <div>
            <Link
                :href="route('categories.index')"
                class="inline-flex items-center gap-1.5 text-sm font-medium text-muted-foreground transition-colors hover:text-foreground"
            >
                <ArrowLeft class="size-4" />
                <span>Back to Categories</span>
            </Link>
            <h1 class="mt-2 text-2xl font-bold tracking-tight text-foreground">
                {{ category.name }}
            </h1>
            <div
                v-if="category.products_count !== undefined"
                class="mt-1 flex flex-wrap items-center justify-between gap-2"
            >
                <p
                    class="flex items-center gap-1.5 text-sm text-muted-foreground tabular-nums"
                >
                    <Package class="size-4" />
                    <span>
                        {{ formatNumber(category.products_count) }}
                        {{
                            category.products_count === 1
                                ? 'product'
                                : 'products'
                        }}
                        in this category
                    </span>
                </p>

                <Link
                    v-if="category.products_count > 0"
                    :href="
                        route('products.index', { category_id: category.id })
                    "
                    class="text-xs font-semibold text-primary-text hover:underline focus-visible:underline focus-visible:outline-none"
                >
                    View products →
                </Link>
            </div>
        </div>

        <div
            v-if="categoryError"
            role="alert"
            class="flex items-start gap-3 rounded-xl border border-surface-danger-border bg-surface-danger px-4 py-3 text-sm text-surface-danger-foreground"
        >
            <AlertTriangle class="mt-0.5 size-4 shrink-0" />
            <span>{{ categoryError }}</span>
        </div>

        <form
            class="space-y-5 rounded-2xl border border-border bg-card p-5 shadow-2xs sm:p-6"
            @submit.prevent="submit"
        >
            <div class="space-y-1.5">
                <Label for="edit-category-name">Category Name</Label>
                <Input
                    id="edit-category-name"
                    v-model="form.name"
                    type="text"
                    required
                    class="h-10"
                />
                <InputError :message="form.errors.name" />
            </div>

            <div
                class="flex flex-col-reverse gap-2 border-t border-border pt-4 sm:flex-row sm:justify-end"
            >
                <Button variant="outline" as-child class="h-10 rounded-xl">
                    <Link :href="route('categories.index')">Cancel</Link>
                </Button>
                <Button
                    type="submit"
                    class="h-10 rounded-xl"
                    :disabled="form.processing"
                >
                    <Spinner v-if="form.processing" class="size-4" />
                    {{ form.processing ? 'Saving...' : 'Save Changes' }}
                </Button>
            </div>
        </form>

        <!-- Danger Zone -->
        <section
            aria-labelledby="category-danger-heading"
            class="flex flex-col gap-3 rounded-2xl border border-surface-danger-border bg-surface-danger/60 p-5 sm:flex-row sm:items-center sm:justify-between"
        >
            <div>
                <h2
                    id="category-danger-heading"
                    class="text-sm font-bold text-surface-danger-foreground"
                >
                    Delete Category
                </h2>
                <p class="mt-0.5 text-xs text-muted-foreground">
                    Remove this category permanently from your workspace.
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

    <ConfirmDialog
        v-model:open="deleteDialogOpen"
        title="Delete category?"
        :description="
            category.products_count && category.products_count > 0
                ? `“${category.name}” currently has ${formatNumber(category.products_count)} associated ${category.products_count === 1 ? 'product' : 'products'}. Are you sure you want to proceed?`
                : `Are you sure you want to delete “${category.name}”? This action cannot be undone.`
        "
        confirm-label="Delete Category"
        :processing="form.processing"
        @confirm="confirmDelete"
    />
</template>
