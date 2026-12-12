<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft } from '@lucide/vue';
import { route } from 'ziggy-js';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import categoriesRoute from '@/routes/categories';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Categories', href: categoriesRoute.index() },
            { title: 'Add Category', href: '#' },
        ],
    },
});

const form = useForm({
    name: '',
});

const submit = () => {
    form.post(route('categories.store'));
};
</script>

<template>
    <Head title="Add Category" />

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
                Create Category
            </h1>
            <p class="mt-1 text-sm text-muted-foreground">
                Add a new group to organize your inventory items.
            </p>
        </div>

        <form
            class="space-y-5 rounded-2xl border border-border bg-card p-5 shadow-2xs sm:p-6"
            @submit.prevent="submit"
        >
            <div class="space-y-1.5">
                <Label for="category-name">Category Name</Label>
                <Input
                    id="category-name"
                    v-model="form.name"
                    type="text"
                    required
                    autofocus
                    placeholder="e.g. Beverages, Packaging, Electronics"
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
                    {{ form.processing ? 'Creating...' : 'Create Category' }}
                </Button>
            </div>
        </form>
    </div>
</template>
