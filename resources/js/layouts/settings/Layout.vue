<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Palette, Shield, User } from '@lucide/vue';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import { toUrl } from '@/lib/utils';
import { edit as editAppearance } from '@/routes/appearance';
import { edit as editProfile } from '@/routes/profile';
import { edit as editSecurity } from '@/routes/security';
import type { NavItem } from '@/types';

const sidebarNavItems: NavItem[] = [
    {
        title: 'Profile',
        href: editProfile(),
        icon: User,
    },
    {
        title: 'Security',
        href: editSecurity(),
        icon: Shield,
    },
    {
        title: 'Appearance',
        href: editAppearance(),
        icon: Palette,
    },
];

const { isCurrentOrParentUrl } = useCurrentUrl();
</script>

<template>
    <div
        class="mx-auto flex w-full max-w-5xl flex-1 flex-col gap-6 px-4 py-5 sm:px-6 lg:px-8 lg:py-7"
    >
        <div>
            <h1
                class="text-2xl font-bold tracking-tight text-foreground sm:text-[28px]"
            >
                Settings
            </h1>
            <p class="mt-1 text-sm text-muted-foreground">
                Manage your profile, account security, and theme preferences.
            </p>
        </div>

        <div class="flex flex-col gap-6 lg:flex-row lg:items-start lg:gap-8">
            <aside class="w-full lg:w-52 lg:shrink-0">
                <nav
                    class="flex gap-1.5 overflow-x-auto pb-1 lg:flex-col lg:gap-1 lg:overflow-visible lg:pb-0"
                    aria-label="Settings sections"
                >
                    <Link
                        v-for="item in sidebarNavItems"
                        :key="toUrl(item.href)"
                        :href="item.href"
                        class="inline-flex min-h-[40px] shrink-0 items-center gap-2 rounded-xl px-3.5 py-2 text-sm font-medium transition-colors focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none lg:w-full"
                        :class="
                            isCurrentOrParentUrl(item.href)
                                ? 'bg-sidebar-accent font-semibold text-sidebar-accent-foreground'
                                : 'text-muted-foreground hover:bg-muted hover:text-foreground'
                        "
                        :aria-current="
                            isCurrentOrParentUrl(item.href) ? 'page' : undefined
                        "
                    >
                        <component
                            :is="item.icon"
                            v-if="item.icon"
                            class="size-4 shrink-0"
                        />
                        <span>{{ item.title }}</span>
                    </Link>
                </nav>
            </aside>

            <div class="min-w-0 flex-1">
                <section
                    class="space-y-10 rounded-2xl border border-border bg-card p-5 shadow-2xs sm:p-6"
                >
                    <slot />
                </section>
            </div>
        </div>
    </div>
</template>
