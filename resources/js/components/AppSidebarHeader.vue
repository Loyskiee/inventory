<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { Menu, Search } from '@lucide/vue';
import { computed } from 'vue';
import Breadcrumbs from '@/components/Breadcrumbs.vue';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Separator } from '@/components/ui/separator';
import { SidebarTrigger } from '@/components/ui/sidebar';
import { useSidebar } from '@/components/ui/sidebar/utils';
import UserMenuContent from '@/components/UserMenuContent.vue';
import { useInitials } from '@/composables/useInitials';
import products from '@/routes/products';
import type { BreadcrumbItem } from '@/types';

const props = withDefaults(
    defineProps<{
        breadcrumbs?: BreadcrumbItem[];
    }>(),
    {
        breadcrumbs: () => [],
    },
);

const page = usePage();
const user = computed(() => page.props.auth.user);
const { toggleSidebar } = useSidebar();
const { getInitials } = useInitials();

const showAvatar = computed(() =>
    Boolean(user.value?.avatar && user.value.avatar !== ''),
);

const mobileTitle = computed(() => {
    if (props.breadcrumbs && props.breadcrumbs.length > 0) {
        return props.breadcrumbs[props.breadcrumbs.length - 1].title;
    }

    const url = page.url.split('?')[0];

    if (url.startsWith('/products')) {
        return 'Products';
    }

    if (url.startsWith('/categories')) {
        return 'Categories';
    }

    if (url.startsWith('/inventories')) {
        return 'Inventory History';
    }

    if (url.startsWith('/settings')) {
        return 'Settings';
    }

    return 'Inventory';
});
</script>

<template>
    <!-- Mobile sticky header -->
    <header
        class="sticky top-0 z-30 flex h-14 shrink-0 items-center justify-between border-b border-border/80 bg-card/95 px-3 backdrop-blur-sm md:hidden"
    >
        <button
            type="button"
            aria-label="Open navigation menu"
            class="inline-flex size-10 items-center justify-center rounded-lg text-foreground transition-colors hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
            @click="toggleSidebar"
        >
            <Menu class="size-5" />
        </button>

        <span
            class="truncate px-2 text-base font-bold tracking-tight text-primary-text"
        >
            {{ mobileTitle }}
        </span>

        <Link
            :href="products.index({ query: { focus: 'search' } })"
            aria-label="Search products"
            class="inline-flex size-10 items-center justify-center rounded-lg text-foreground transition-colors hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
        >
            <Search class="size-5" />
        </Link>
    </header>

    <!-- Desktop header -->
    <header
        class="hidden h-15 shrink-0 items-center justify-between gap-4 border-b border-border/80 bg-card px-5 transition-[width,height] ease-linear group-has-data-[collapsible=icon]/sidebar-wrapper:h-14 md:flex lg:px-6"
    >
        <div class="flex min-w-0 items-center gap-3">
            <SidebarTrigger
                class="-ml-1 text-muted-foreground hover:text-foreground"
            />
            <Separator
                v-if="breadcrumbs && breadcrumbs.length > 0"
                orientation="vertical"
                class="h-4 bg-border"
            />
            <template v-if="breadcrumbs && breadcrumbs.length > 0">
                <Breadcrumbs :breadcrumbs="breadcrumbs" />
            </template>
        </div>

        <div v-if="user" class="flex shrink-0 items-center gap-3">
            <DropdownMenu>
                <DropdownMenuTrigger as-child>
                    <button
                        type="button"
                        class="flex items-center gap-3 rounded-xl px-2 py-1.5 text-right transition-colors hover:bg-muted/80 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                        data-test="header-user-menu-button"
                    >
                        <div class="hidden min-w-0 leading-tight lg:block">
                            <div
                                class="max-w-[160px] truncate text-sm font-semibold text-foreground"
                            >
                                {{ user.name }}
                            </div>
                            <div
                                class="max-w-[180px] truncate text-xs text-muted-foreground"
                            >
                                {{ user.email }}
                            </div>
                        </div>

                        <Avatar
                            class="size-9 rounded-full border border-sidebar-accent bg-sidebar-accent text-sidebar-accent-foreground"
                        >
                            <AvatarImage
                                v-if="showAvatar"
                                :src="user.avatar!"
                                :alt="user.name"
                            />
                            <AvatarFallback
                                class="rounded-full bg-sidebar-accent text-xs font-semibold text-sidebar-accent-foreground"
                            >
                                {{ getInitials(user.name) }}
                            </AvatarFallback>
                        </Avatar>
                    </button>
                </DropdownMenuTrigger>
                <DropdownMenuContent
                    class="w-56 rounded-xl"
                    align="end"
                    :side-offset="8"
                >
                    <UserMenuContent :user="user" />
                </DropdownMenuContent>
            </DropdownMenu>
        </div>
    </header>
</template>
