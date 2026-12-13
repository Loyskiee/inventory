<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import {
    ArrowLeft,
    ArrowRight,
    ChevronDown,
    ChevronLeft,
    ChevronRight,
} from '@lucide/vue';
import { computed } from 'vue';
import { formatNumber } from '@/lib/formatters';

export interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

const props = withDefaults(
    defineProps<{
        links: PaginationLink[];
        from?: number | null;
        to?: number | null;
        total?: number | null;
        perPage?: number | null;
        perPageOptions?: number[];
    }>(),
    {
        from: null,
        to: null,
        total: null,
        perPage: null,
        perPageOptions: () => [10, 25, 50],
    },
);

const emit = defineEmits<{
    (e: 'update:perPage', value: number): void;
}>();

const prevLink = computed(() => props.links[0] ?? null);
const nextLink = computed(() =>
    props.links.length > 1 ? props.links[props.links.length - 1] : null,
);
const pageLinks = computed(() =>
    props.links.length > 2 ? props.links.slice(1, -1) : [],
);

const hasSummary = computed(
    () =>
        typeof props.from === 'number' &&
        typeof props.to === 'number' &&
        typeof props.total === 'number',
);

const showPagination = computed(
    () => props.links.length > 3 || hasSummary.value,
);

const compactDesktopLinks = computed<PaginationLink[]>(() => {
    const pages = pageLinks.value;

    if (pages.length <= 7) {
        return pages;
    }

    const activeIdx = Math.max(
        0,
        pages.findIndex((link) => link.active),
    );
    const keep = new Set<number>([
        0,
        pages.length - 1,
        activeIdx,
        Math.max(0, activeIdx - 1),
        Math.min(pages.length - 1, activeIdx + 1),
    ]);

    if (activeIdx <= 2) {
        keep.add(1);
        keep.add(2);
        keep.add(3);
    }

    if (activeIdx >= pages.length - 3) {
        keep.add(pages.length - 2);
        keep.add(pages.length - 3);
        keep.add(pages.length - 4);
    }

    const result: PaginationLink[] = [];
    let lastIncluded = -1;

    pages.forEach((link, idx) => {
        if (!keep.has(idx)) {
            return;
        }

        if (lastIncluded !== -1 && idx - lastIncluded > 1) {
            result.push({ url: null, label: '...', active: false });
        }

        result.push(link);
        lastIncluded = idx;
    });

    return result;
});

const mobilePageLinks = computed(() => {
    if (pageLinks.value.length <= 5) {
        return pageLinks.value;
    }

    const activeIdx = pageLinks.value.findIndex((link) => link.active);

    if (activeIdx === -1) {
        return pageLinks.value.slice(0, 4);
    }

    const start = Math.max(0, activeIdx - 1);
    const end = Math.min(pageLinks.value.length, activeIdx + 2);
    const slice = pageLinks.value.slice(start, end);

    if (end < pageLinks.value.length) {
        slice.push({ url: null, label: '...', active: false });
    }

    return slice;
});

function handlePerPageChange(event: Event): void {
    const value = Number((event.target as HTMLSelectElement).value);

    if (!Number.isNaN(value)) {
        emit('update:perPage', value);
    }
}
</script>

<template>
    <nav
        v-if="showPagination"
        aria-label="Pagination"
        class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between"
    >
        <!-- Summary & optional per-page selector -->
        <div
            class="flex flex-wrap items-center justify-center gap-3 text-sm text-muted-foreground lg:justify-start"
        >
            <span v-if="hasSummary" class="whitespace-nowrap tabular-nums">
                Showing
                <span class="font-medium text-foreground">{{
                    formatNumber(from!)
                }}</span>
                –
                <span class="font-medium text-foreground">{{
                    formatNumber(to!)
                }}</span>
                of
                <span class="font-medium text-foreground">{{
                    formatNumber(total!)
                }}</span>
            </span>

            <div v-if="perPage !== null" class="relative hidden sm:inline-flex">
                <select
                    :value="perPage"
                    aria-label="Results per page"
                    class="h-8 appearance-none rounded-lg border border-input bg-card pr-7 pl-2.5 text-xs font-medium text-foreground transition-colors hover:border-ring/50 focus-visible:border-ring focus-visible:ring-2 focus-visible:ring-ring/30 focus-visible:outline-none"
                    @change="handlePerPageChange"
                >
                    <option
                        v-for="option in perPageOptions"
                        :key="option"
                        :value="option"
                    >
                        {{ option }} / page
                    </option>
                </select>
                <ChevronDown
                    class="pointer-events-none absolute top-1/2 right-2 size-3.5 -translate-y-1/2 text-muted-foreground"
                />
            </div>
        </div>

        <!-- Desktop / Tablet page controls -->
        <div
            v-if="links.length > 3"
            class="hidden shrink-0 items-center justify-center gap-1 sm:flex lg:justify-end"
        >
            <Link
                v-if="prevLink?.url"
                :href="prevLink.url"
                preserve-scroll
                aria-label="Previous page"
                class="inline-flex h-9 items-center gap-1 rounded-lg border border-border bg-card px-2.5 text-sm font-medium text-foreground transition-colors hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none lg:px-3"
            >
                <ChevronLeft class="size-4" />
                <span class="hidden lg:inline">Previous</span>
            </Link>
            <span
                v-else
                aria-disabled="true"
                class="inline-flex h-9 cursor-not-allowed items-center gap-1 rounded-lg border border-border/60 bg-muted/40 px-2.5 text-sm font-medium text-muted-foreground/50 lg:px-3"
            >
                <ChevronLeft class="size-4" />
                <span class="hidden lg:inline">Previous</span>
            </span>

            <template v-for="(link, idx) in compactDesktopLinks" :key="idx">
                <span
                    v-if="!link.url"
                    class="inline-flex size-9 items-center justify-center text-sm text-muted-foreground select-none"
                >
                    {{ link.label }}
                </span>
                <Link
                    v-else
                    :href="link.url"
                    preserve-scroll
                    :aria-current="link.active ? 'page' : undefined"
                    class="inline-flex size-9 items-center justify-center rounded-lg text-sm font-medium tabular-nums transition-colors focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                    :class="
                        link.active
                            ? 'bg-primary font-semibold text-primary-foreground shadow-2xs'
                            : 'text-foreground hover:bg-muted'
                    "
                >
                    {{ link.label }}
                </Link>
            </template>

            <Link
                v-if="nextLink?.url"
                :href="nextLink.url"
                preserve-scroll
                aria-label="Next page"
                class="inline-flex h-9 items-center gap-1 rounded-lg border border-border bg-card px-2.5 text-sm font-medium text-foreground transition-colors hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none lg:px-3"
            >
                <span class="hidden lg:inline">Next</span>
                <ChevronRight class="size-4" />
            </Link>
            <span
                v-else
                aria-disabled="true"
                class="inline-flex h-9 cursor-not-allowed items-center gap-1 rounded-lg border border-border/60 bg-muted/40 px-2.5 text-sm font-medium text-muted-foreground/50 lg:px-3"
            >
                <span class="hidden lg:inline">Next</span>
                <ChevronRight class="size-4" />
            </span>
        </div>

        <!-- Mobile touch-first page controls -->
        <div
            v-if="links.length > 3"
            class="flex items-center justify-between gap-2 sm:hidden"
        >
            <Link
                v-if="prevLink?.url"
                :href="prevLink.url"
                preserve-scroll
                class="inline-flex h-10 flex-1 items-center justify-center gap-1.5 rounded-xl border border-border bg-card px-3 text-sm font-medium text-foreground transition-colors hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none active:bg-muted"
            >
                <ArrowLeft class="size-4" />
                <span>Prev</span>
            </Link>
            <span
                v-else
                aria-disabled="true"
                class="inline-flex h-10 flex-1 cursor-not-allowed items-center justify-center gap-1.5 rounded-xl border border-border/60 bg-muted/40 px-3 text-sm font-medium text-muted-foreground/50"
            >
                <ArrowLeft class="size-4" />
                <span>Prev</span>
            </span>

            <div class="flex items-center gap-1">
                <template v-for="(link, idx) in mobilePageLinks" :key="idx">
                    <span
                        v-if="!link.url"
                        class="inline-flex size-9 items-center justify-center text-sm text-muted-foreground"
                    >
                        {{ link.label }}
                    </span>
                    <Link
                        v-else
                        :href="link.url"
                        preserve-scroll
                        :aria-current="link.active ? 'page' : undefined"
                        class="inline-flex size-10 items-center justify-center rounded-xl text-sm font-medium tabular-nums transition-colors focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                        :class="
                            link.active
                                ? 'bg-primary font-semibold text-primary-foreground'
                                : 'text-foreground hover:bg-muted'
                        "
                    >
                        {{ link.label }}
                    </Link>
                </template>
            </div>

            <Link
                v-if="nextLink?.url"
                :href="nextLink.url"
                preserve-scroll
                class="inline-flex h-10 flex-1 items-center justify-center gap-1.5 rounded-xl border border-border bg-card px-3 text-sm font-medium text-foreground transition-colors hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none active:bg-muted"
            >
                <span>Next</span>
                <ArrowRight class="size-4" />
            </Link>
            <span
                v-else
                aria-disabled="true"
                class="inline-flex h-10 flex-1 cursor-not-allowed items-center justify-center gap-1.5 rounded-xl border border-border/60 bg-muted/40 px-3 text-sm font-medium text-muted-foreground/50"
            >
                <span>Next</span>
                <ArrowRight class="size-4" />
            </span>
        </div>
    </nav>
</template>
