<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import {
    History,
    LayoutGrid,
    LogOut,
    Package,
    Settings,
    Tags,
    X,
} from '@lucide/vue';
import AppLogo from '@/components/AppLogo.vue';
import NavMain from '@/components/NavMain.vue';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarGroup,
    SidebarGroupLabel,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
    useSidebar,
} from '@/components/ui/sidebar';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import { dashboard, logout } from '@/routes';
import categories from '@/routes/categories';
import inventories from '@/routes/inventories';
import products from '@/routes/products';
import { edit as editProfile } from '@/routes/profile';
import type { NavItem } from '@/types';

const mainNavItems: NavItem[] = [
    {
        title: 'Dashboard',
        href: dashboard(),
        icon: LayoutGrid,
    },
    {
        title: 'Products',
        href: products.index(),
        icon: Package,
    },
    {
        title: 'Categories',
        href: categories.index(),
        icon: Tags,
    },
    {
        title: 'Inventory History',
        href: inventories.index(),
        icon: History,
    },
];

const { isCurrentOrParentUrl } = useCurrentUrl();
const { isMobile, setOpenMobile } = useSidebar();

function handleNavClick(): void {
    if (isMobile.value) {
        setOpenMobile(false);
    }
}

function handleLogout(): void {
    if (isMobile.value) {
        setOpenMobile(false);
    }

    router.flushAll();
}
</script>

<template>
    <Sidebar
        collapsible="icon"
        variant="sidebar"
        class="border-r border-sidebar-border bg-sidebar"
    >
        <SidebarHeader
            class="px-3 pt-4 pb-2 group-data-[collapsible=icon]:px-2"
        >
            <div class="flex items-center justify-between gap-2">
                <SidebarMenu class="flex-1">
                    <SidebarMenuItem>
                        <SidebarMenuButton
                            size="lg"
                            as-child
                            class="h-12 rounded-xl px-2 group-data-[collapsible=icon]:mx-auto group-data-[collapsible=icon]:size-10! group-data-[collapsible=icon]:justify-center group-data-[collapsible=icon]:p-0! hover:bg-muted/70"
                        >
                            <Link :href="dashboard()" @click="handleNavClick">
                                <AppLogo
                                    :subtitle="
                                        isMobile
                                            ? 'Inventory Portal'
                                            : undefined
                                    "
                                />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>

                <button
                    v-if="isMobile"
                    type="button"
                    aria-label="Close navigation menu"
                    class="inline-flex size-10 shrink-0 items-center justify-center rounded-lg text-muted-foreground transition-colors hover:bg-muted hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                    @click="setOpenMobile(false)"
                >
                    <X class="size-5" />
                </button>
            </div>
        </SidebarHeader>

        <SidebarContent class="pt-2">
            <NavMain :items="mainNavItems" label="Menu" />
        </SidebarContent>

        <SidebarFooter class="px-3 pb-4 group-data-[collapsible=icon]:px-2">
            <SidebarGroup class="p-0">
                <SidebarGroupLabel
                    class="mb-1 px-2 text-[11px] font-semibold tracking-wider text-muted-foreground/80 uppercase"
                >
                    General
                </SidebarGroupLabel>
                <SidebarMenu class="gap-1">
                    <SidebarMenuItem>
                        <SidebarMenuButton
                            as-child
                            :is-active="isCurrentOrParentUrl('/settings')"
                            tooltip="Settings"
                            class="h-10 rounded-xl px-3 text-sm font-medium text-sidebar-foreground transition-colors group-data-[collapsible=icon]:mx-auto group-data-[collapsible=icon]:size-10! group-data-[collapsible=icon]:justify-center group-data-[collapsible=icon]:p-0! hover:bg-muted/80 hover:text-foreground data-[active=true]:bg-sidebar-accent data-[active=true]:font-semibold data-[active=true]:text-sidebar-accent-foreground"
                        >
                            <Link :href="editProfile()" @click="handleNavClick">
                                <Settings class="size-[18px]" />
                                <span
                                    class="group-data-[collapsible=icon]:hidden"
                                    >Settings</span
                                >
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>

                    <SidebarMenuItem>
                        <SidebarMenuButton
                            as-child
                            tooltip="Log out"
                            class="h-10 rounded-xl px-3 text-sm font-medium text-sidebar-foreground transition-colors group-data-[collapsible=icon]:mx-auto group-data-[collapsible=icon]:size-10! group-data-[collapsible=icon]:justify-center group-data-[collapsible=icon]:p-0! hover:bg-destructive/10 hover:text-destructive"
                        >
                            <Link
                                :href="logout()"
                                method="post"
                                as="button"
                                class="w-full cursor-pointer"
                                data-test="sidebar-logout-button"
                                @click="handleLogout"
                            >
                                <LogOut class="size-[18px]" />
                                <span
                                    class="group-data-[collapsible=icon]:hidden"
                                    >Log out</span
                                >
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarGroup>
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
