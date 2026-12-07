<script setup lang="ts">
import { computed } from 'vue';

const props = withDefaults(
    defineProps<{
        quantity: number;
        minimum_stock: number;
        size?: 'sm' | 'md';
    }>(),
    {
        size: 'sm',
    },
);

const status = computed(() =>
    props.quantity === 0
        ? 'out'
        : props.quantity > 0 && props.quantity <= props.minimum_stock
          ? 'low'
          : 'in',
);

const label = computed(
    () =>
        ({
            out: 'Out of Stock',
            low: 'Low Stock',
            in: 'In Stock',
        })[status.value],
);

const badgeStyle = computed(() => {
    const styles = {
        in: {
            backgroundColor: 'var(--status-in-bg)',
            color: 'var(--status-in-fg)',
        },
        low: {
            backgroundColor: 'var(--status-low-bg)',
            color: 'var(--status-low-fg)',
        },
        out: {
            backgroundColor: 'var(--status-out-bg)',
            color: 'var(--status-out-fg)',
        },
    };

    return styles[status.value];
});

const dotColor = computed(() => {
    const colors = {
        in: 'var(--status-in-dot)',
        low: 'var(--status-low-dot)',
        out: 'var(--status-out-dot)',
    };

    return colors[status.value];
});
</script>

<template>
    <span
        class="inline-flex shrink-0 items-center gap-1.5 rounded-full font-semibold whitespace-nowrap"
        :class="size === 'md' ? 'px-3 py-1 text-xs' : 'px-2.5 py-0.5 text-xs'"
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
