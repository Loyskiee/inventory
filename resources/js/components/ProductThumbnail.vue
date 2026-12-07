<script setup lang="ts">
import { Package } from '@lucide/vue';
import { computed, ref, watch } from 'vue';

const props = withDefaults(
    defineProps<{
        src?: string | null;
        alt: string;
        size?: 'sm' | 'md' | 'lg';
    }>(),
    {
        src: null,
        size: 'sm',
    },
);

const failed = ref(false);

watch(
    () => props.src,
    () => {
        failed.value = false;
    },
);

const showImage = computed(() => Boolean(props.src?.trim()) && !failed.value);

const boxClass = computed(() => {
    switch (props.size) {
        case 'lg':
            return 'size-14 rounded-2xl';
        case 'md':
            return 'size-14 rounded-xl';
        default:
            return 'size-10 rounded-lg';
    }
});

const iconClass = computed(() => {
    switch (props.size) {
        case 'lg':
            return 'size-6';
        case 'md':
            return 'size-5';
        default:
            return 'size-4';
    }
});
</script>

<template>
    <div
        class="flex shrink-0 items-center justify-center overflow-hidden border border-surface-tint-border bg-surface-tint"
        :class="boxClass"
    >
        <img
            v-if="showImage"
            :src="src!"
            :alt="alt"
            class="size-full object-cover"
            loading="lazy"
            @error="failed = true"
        />
        <Package
            v-else
            class="text-muted-foreground/70"
            :class="iconClass"
            aria-hidden="true"
        />
    </div>
</template>
