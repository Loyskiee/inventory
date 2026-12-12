<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { watch } from 'vue';
import { toast } from 'vue-sonner';
import AppContent from '@/components/AppContent.vue';
import AppShell from '@/components/AppShell.vue';
import AppSidebar from '@/components/AppSidebar.vue';
import AppSidebarHeader from '@/components/AppSidebarHeader.vue';
import MobileBottomNav from '@/components/MobileBottomNav.vue';
import { Toaster } from '@/components/ui/sonner';
import type { BreadcrumbItem } from '@/types';

const page = usePage();

watch(
    () => (page.props as Record<string, any>).flash?.success,
    (msg) => {
        if (msg) {
            toast.success(msg);
        }
    },
);

watch(
    () => (page.props as Record<string, any>).flash?.error,
    (msg) => {
        if (msg) {
            toast.error(msg);
        }
    },
);

type Props = {
    breadcrumbs?: BreadcrumbItem[];
};

withDefaults(defineProps<Props>(), {
    breadcrumbs: () => [],
});
</script>

<template>
    <AppShell variant="sidebar">
        <AppSidebar />
        <AppContent
            variant="sidebar"
            class="min-h-svh overflow-x-hidden bg-background md:border md:border-border/70 md:shadow-xs"
        >
            <AppSidebarHeader :breadcrumbs="breadcrumbs" />
            <div class="flex flex-1 flex-col pb-20 md:pb-0">
                <slot />
            </div>
        </AppContent>
        <MobileBottomNav />
        <Toaster position="top-right" rich-colors />
    </AppShell>
</template>
