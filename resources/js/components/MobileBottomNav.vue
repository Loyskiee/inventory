<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Ellipsis, History, Home, Package } from '@lucide/vue';
import { computed } from 'vue';
import { useSidebar } from '@/components/ui/sidebar/utils';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import { dashboard } from '@/routes';
import inventories from '@/routes/inventories';
import products from '@/routes/products';

const { isCurrentUrl, isCurrentOrParentUrl } = useCurrentUrl();
const { openMobile, setOpenMobile } = useSidebar();

const isHomeActive = computed(() => isCurrentUrl(dashboard()));
const isProductsActive = computed(() => isCurrentOrParentUrl(products.index()));
const isHistoryActive = computed(() =>
    isCurrentOrParentUrl(inventories.index()),
);
const isMoreActive = computed(
    () =>
        openMobile.value ||
        isCurrentOrParentUrl('/categories') ||
        isCurrentOrParentUrl('/settings'),
);
</script>

<template>
    <nav
        aria-label="Primary mobile navigation"
        class="pb-safe fixed inset-x-0 bottom-0 z-30 border-t border-border bg-card/95 backdrop-blur-sm md:hidden"
    >
        <div class="grid grid-cols-4 gap-1 px-2 pt-1.5">
            <Link
                :href="dashboard()"
                class="flex min-h-[48px] flex-col items-center justify-center gap-0.5 rounded-xl px-2 py-1 text-[11px] font-medium transition-colors focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                :class="
                    isHomeActive
                        ? 'bg-sidebar-accent/70 font-semibold text-sidebar-accent-foreground'
                        : 'text-muted-foreground hover:text-foreground'
                "
                :aria-current="isHomeActive ? 'page' : undefined"
            >
                <Home class="size-5" />
                <span>Home</span>
            </Link>

            <Link
                :href="products.index()"
                class="flex min-h-[48px] flex-col items-center justify-center gap-0.5 rounded-xl px-2 py-1 text-[11px] font-medium transition-colors focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                :class="
                    isProductsActive
                        ? 'bg-sidebar-accent/70 font-semibold text-sidebar-accent-foreground'
                        : 'text-muted-foreground hover:text-foreground'
                "
                :aria-current="isProductsActive ? 'page' : undefined"
            >
                <Package class="size-5" />
                <span>Products</span>
            </Link>

            <Link
                :href="inventories.index()"
                class="flex min-h-[48px] flex-col items-center justify-center gap-0.5 rounded-xl px-2 py-1 text-[11px] font-medium transition-colors focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                :class="
                    isHistoryActive
                        ? 'bg-sidebar-accent/70 font-semibold text-sidebar-accent-foreground'
                        : 'text-muted-foreground hover:text-foreground'
                "
                :aria-current="isHistoryActive ? 'page' : undefined"
            >
                <History class="size-5" />
                <span>History</span>
            </Link>

            <button
                type="button"
                class="flex min-h-[48px] flex-col items-center justify-center gap-0.5 rounded-xl px-2 py-1 text-[11px] font-medium transition-colors focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                :class="
                    isMoreActive
                        ? 'bg-sidebar-accent/70 font-semibold text-sidebar-accent-foreground'
                        : 'text-muted-foreground hover:text-foreground'
                "
                :aria-expanded="openMobile"
                aria-label="Open more navigation options"
                @click="setOpenMobile(true)"
            >
                <Ellipsis class="size-5" />
                <span>More</span>
            </button>
        </div>
    </nav>
</template>
