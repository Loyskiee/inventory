<script setup lang="ts">
import { computed } from 'vue';
import { formatMovementLabel } from '@/lib/formatters';

const props = withDefaults(
    defineProps<{
        type: string;
        uppercase?: boolean;
    }>(),
    {
        uppercase: false,
    },
);

const key = computed(() => {
    if (
        props.type === 'in' ||
        props.type === 'out' ||
        props.type === 'adjustment' ||
        props.type === 'initial'
    ) {
        return props.type;
    }

    return 'initial';
});

const label = computed(() => formatMovementLabel(props.type));

const badgeStyle = computed(() => {
    const map = {
        in: {
            backgroundColor: 'var(--status-in-bg)',
            color: 'var(--status-in-fg)',
        },
        out: {
            backgroundColor: 'var(--status-out-bg)',
            color: 'var(--status-out-fg)',
        },
        adjustment: {
            backgroundColor: 'var(--status-adj-bg)',
            color: 'var(--status-adj-fg)',
        },
        initial: {
            backgroundColor: 'var(--status-init-bg)',
            color: 'var(--status-init-fg)',
        },
    };

    return map[key.value];
});

const dotColor = computed(() => {
    const map = {
        in: 'var(--status-in-dot)',
        out: 'var(--status-out-dot)',
        adjustment: 'var(--status-adj-dot)',
        initial: 'var(--status-init-dot)',
    };

    return map[key.value];
});
</script>

<template>
    <span
        class="inline-flex shrink-0 items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold whitespace-nowrap"
        :class="uppercase ? 'tracking-wide uppercase text-[11px]' : ''"
        :style="badgeStyle"
    >
        <span
            class="size-1.5 shrink-0 rounded-full"
            :style="{ backgroundColor: dotColor }"
            aria-hidden="true"
        />
        <span>{{ label }}</span>
    </span>
</template>
