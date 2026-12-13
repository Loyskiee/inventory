<script setup lang="ts">
import AppLogoIcon from '@/components/AppLogoIcon.vue';

withDefaults(
    defineProps<{
        subtitle?: string;
    }>(),
    {
        subtitle: undefined,
    },
);
</script>

<template>
    <div
        class="flex size-9 shrink-0 items-center justify-center rounded-lg border border-border/70 bg-white p-1 shadow-2xs dark:bg-card"
    >
        <AppLogoIcon class="size-7 object-contain" />
    </div>

    <div
        class="ml-1 grid flex-1 text-left leading-tight group-data-[collapsible=icon]:hidden"
    >
        <span class="truncate text-sm font-bold tracking-tight text-foreground">
            Nexus Analytics
        </span>
        <span
            v-if="subtitle"
            class="truncate text-[11px] font-medium text-muted-foreground"
        >
            {{ subtitle }}
        </span>
    </div>
</template>
