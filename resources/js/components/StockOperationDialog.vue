<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import {
    AlertCircle,
    ArrowDownRight,
    ArrowUpRight,
    ChevronDown,
    SlidersHorizontal,
} from '@lucide/vue';
import { computed, watch } from 'vue';
import { route } from 'ziggy-js';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { formatNumber } from '@/lib/formatters';

export interface StockProductOption {
    id: number;
    name: string;
    sku?: string;
    quantity: number;
    unit?: string;
}

export type StockOperationType = 'in' | 'out' | 'adjustment';

const props = withDefaults(
    defineProps<{
        open: boolean;
        products?: StockProductOption[];
        product?: StockProductOption | null;
        initialType?: StockOperationType;
    }>(),
    {
        products: () => [],
        product: null,
        initialType: 'in',
    },
);

const emit = defineEmits<{
    (e: 'update:open', value: boolean): void;
}>();

const form = useForm<{
    product_id: number | '';
    type: StockOperationType;
    quantity: number;
    corrected_quantity: number;
    reason: string;
}>({
    product_id: '',
    type: 'in',
    quantity: 1,
    corrected_quantity: 0,
    reason: '',
});

const selectedProduct = computed<StockProductOption | null>(() => {
    if (props.product) {
        return props.product;
    }

    const id = Number(form.product_id);

    if (!id) {
        return null;
    }

    return props.products.find((item) => item.id === id) ?? null;
});

watch(
    () => props.open,
    (isOpen) => {
        if (isOpen) {
            form.clearErrors();
            const targetProduct = props.product ?? props.products[0] ?? null;
            form.product_id = targetProduct ? targetProduct.id : '';
            form.type = props.initialType;
            form.quantity = 1;
            form.corrected_quantity = targetProduct ? targetProduct.quantity : 0;
            form.reason = '';
        }
    },
);

watch(
    () => form.product_id,
    () => {
        if (selectedProduct.value && form.type === 'adjustment') {
            form.corrected_quantity = selectedProduct.value.quantity;
        }
    },
);

watch(
    () => form.type,
    (newType) => {
        form.clearErrors('quantity', 'corrected_quantity');

        if (newType === 'adjustment' && selectedProduct.value) {
            form.corrected_quantity = selectedProduct.value.quantity;
        }
    },
);

const projectedQuantity = computed<number | null>(() => {
    if (!selectedProduct.value) {
        return null;
    }

    const current = selectedProduct.value.quantity;

    if (form.type === 'in') {
        return current + Math.max(0, Number(form.quantity) || 0);
    }

    if (form.type === 'out') {
        return current - Math.max(0, Number(form.quantity) || 0);
    }

    return Math.max(0, Number(form.corrected_quantity) || 0);
});

const isStockOutInvalid = computed(
    () =>
        form.type === 'out' &&
        selectedProduct.value !== null &&
        Number(form.quantity) > selectedProduct.value.quantity,
);

const isAdjustmentUnchanged = computed(
    () =>
        form.type === 'adjustment' &&
        selectedProduct.value !== null &&
        Number(form.corrected_quantity) === selectedProduct.value.quantity,
);

const quickReasons = computed(() => {
    if (form.type === 'in') {
        return ['Restock', 'Supplier delivery', 'Customer return'];
    }

    if (form.type === 'out') {
        return ['Order fulfillment', 'Daily usage', 'Damaged'];
    }

    return ['Inventory count', 'Damaged items', 'Audit correction'];
});

const modeOptions: {
    value: StockOperationType;
    label: string;
    icon: typeof ArrowUpRight;
}[] = [
    { value: 'in', label: 'Stock In', icon: ArrowUpRight },
    { value: 'out', label: 'Stock Out', icon: ArrowDownRight },
    { value: 'adjustment', label: 'Adjust', icon: SlidersHorizontal },
];

function submit(): void {
    form.transform((data) => ({
        ...data,
        quantity: data.type === 'adjustment' ? 1 : Number(data.quantity),
        corrected_quantity:
            data.type === 'adjustment'
                ? Number(data.corrected_quantity)
                : null,
    })).post(route('inventories.store'), {
        preserveScroll: true,
        onSuccess: () => {
            emit('update:open', false);
        },
    });
}
</script>

<template>
    <Dialog :open="open" @update:open="emit('update:open', $event)">
        <DialogContent
            class="max-h-[90svh] overflow-y-auto rounded-2xl p-5 sm:max-w-md sm:p-6"
        >
            <DialogHeader class="text-left">
                <DialogTitle class="text-lg font-bold tracking-tight">
                    {{
                        product
                            ? `Update Stock — ${product.name}`
                            : 'Record Stock Movement'
                    }}
                </DialogTitle>
                <DialogDescription>
                    Every change is automatically logged to inventory history.
                </DialogDescription>
            </DialogHeader>

            <form class="mt-1 space-y-4" @submit.prevent="submit">
                <!-- Operation type segmented control -->
                <div class="space-y-1.5">
                    <span class="block text-sm font-medium text-foreground">
                        Operation
                    </span>
                    <div
                        class="grid grid-cols-3 gap-1.5 rounded-xl bg-muted p-1"
                        role="radiogroup"
                        aria-label="Stock movement type"
                    >
                        <button
                            v-for="mode in modeOptions"
                            :key="mode.value"
                            type="button"
                            role="radio"
                            :aria-checked="form.type === mode.value"
                            class="inline-flex min-h-[40px] items-center justify-center gap-1.5 rounded-lg px-2.5 text-xs font-semibold transition-all focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none sm:text-sm"
                            :class="
                                form.type === mode.value
                                    ? 'bg-card text-foreground shadow-xs'
                                    : 'text-muted-foreground hover:text-foreground'
                            "
                            @click="form.type = mode.value"
                        >
                            <component
                                :is="mode.icon"
                                class="size-4 shrink-0"
                                :class="{
                                    'text-emerald-600 dark:text-emerald-400':
                                        mode.value === 'in',
                                    'text-destructive': mode.value === 'out',
                                    'text-blue-600 dark:text-blue-400':
                                        mode.value === 'adjustment',
                                }"
                            />
                            <span>{{ mode.label }}</span>
                        </button>
                    </div>
                    <InputError :message="form.errors.type" />
                </div>

                <!-- Product selector (or locked summary) -->
                <div v-if="!product" class="space-y-1.5">
                    <Label for="stock-op-product">Product</Label>
                    <div class="relative">
                        <select
                            id="stock-op-product"
                            v-model="form.product_id"
                            required
                            class="h-10 w-full appearance-none rounded-lg border border-input bg-card pr-9 pl-3 text-sm text-foreground transition-colors focus-visible:border-ring focus-visible:ring-2 focus-visible:ring-ring/30 focus-visible:outline-none"
                        >
                            <option value="" disabled>Select a product</option>
                            <option
                                v-for="item in products"
                                :key="item.id"
                                :value="item.id"
                            >
                                {{ item.name }} ({{ formatNumber(item.quantity) }}
                                {{ item.unit ?? 'pcs' }})
                            </option>
                        </select>
                        <ChevronDown
                            class="pointer-events-none absolute top-1/2 right-3 size-4 -translate-y-1/2 text-muted-foreground"
                        />
                    </div>
                    <InputError :message="form.errors.product_id" />
                </div>

                <!-- Current -> Projected stock strip -->
                <div
                    v-if="selectedProduct"
                    class="flex items-center justify-between rounded-xl border border-surface-tint-border bg-surface-tint px-3.5 py-2.5 text-sm"
                >
                    <div>
                        <div class="text-xs font-medium text-muted-foreground">
                            Current stock
                        </div>
                        <div class="font-bold tabular-nums text-foreground">
                            {{ formatNumber(selectedProduct.quantity) }}
                            {{ selectedProduct.unit ?? 'pcs' }}
                        </div>
                    </div>

                    <div class="text-right">
                        <div class="text-xs font-medium text-muted-foreground">
                            After update
                        </div>
                        <div
                            class="font-bold tabular-nums"
                            :class="
                                isStockOutInvalid
                                    ? 'text-destructive'
                                    : projectedQuantity !== null &&
                                        projectedQuantity >
                                            selectedProduct.quantity
                                      ? 'text-emerald-700 dark:text-emerald-400'
                                      : projectedQuantity !== null &&
                                          projectedQuantity <
                                              selectedProduct.quantity
                                        ? 'text-destructive'
                                        : 'text-foreground'
                            "
                        >
                            {{
                                projectedQuantity !== null
                                    ? `${formatNumber(projectedQuantity)} ${selectedProduct.unit ?? 'pcs'}`
                                    : '—'
                            }}
                        </div>
                    </div>
                </div>

                <!-- Quantity / Corrected quantity input -->
                <div class="space-y-1.5">
                    <Label
                        :for="
                            form.type === 'adjustment'
                                ? 'stock-op-corrected'
                                : 'stock-op-quantity'
                        "
                    >
                        {{
                            form.type === 'adjustment'
                                ? 'New exact stock quantity'
                                : form.type === 'in'
                                  ? 'Quantity to add'
                                  : 'Quantity to remove'
                        }}
                    </Label>

                    <Input
                        v-if="form.type === 'adjustment'"
                        id="stock-op-corrected"
                        v-model.number="form.corrected_quantity"
                        type="number"
                        min="0"
                        step="1"
                        required
                        class="h-10 tabular-nums"
                    />
                    <Input
                        v-else
                        id="stock-op-quantity"
                        v-model.number="form.quantity"
                        type="number"
                        min="1"
                        :max="
                            form.type === 'out' && selectedProduct
                                ? selectedProduct.quantity
                                : undefined
                        "
                        step="1"
                        required
                        class="h-10 tabular-nums"
                    />

                    <p
                        v-if="isStockOutInvalid"
                        class="flex items-center gap-1.5 text-xs font-medium text-destructive"
                    >
                        <AlertCircle class="size-3.5 shrink-0" />
                        Cannot remove more than
                        {{ formatNumber(selectedProduct!.quantity) }} available
                        {{ selectedProduct!.unit ?? 'units' }}.
                    </p>
                    <p
                        v-else-if="isAdjustmentUnchanged"
                        class="text-xs text-muted-foreground"
                    >
                        Enter a quantity different from the current stock level.
                    </p>
                    <InputError :message="form.errors.quantity" />
                    <InputError :message="form.errors.corrected_quantity" />
                </div>

                <!-- Reason field + quick presets -->
                <div class="space-y-1.5">
                    <Label for="stock-op-reason">Reason</Label>
                    <textarea
                        id="stock-op-reason"
                        v-model="form.reason"
                        rows="2"
                        required
                        maxlength="1000"
                        placeholder="e.g. Supplier delivery, Order #124, Damaged item"
                        class="w-full rounded-lg border border-input bg-card px-3 py-2 text-sm text-foreground placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-2 focus-visible:ring-ring/30 focus-visible:outline-none"
                    />
                    <div class="flex flex-wrap gap-1.5 pt-0.5">
                        <button
                            v-for="preset in quickReasons"
                            :key="preset"
                            type="button"
                            class="rounded-full border border-border bg-muted/60 px-2.5 py-1 text-xs font-medium text-muted-foreground transition-colors hover:border-primary/40 hover:bg-sidebar-accent/60 hover:text-foreground"
                            @click="form.reason = preset"
                        >
                            {{ preset }}
                        </button>
                    </div>
                    <InputError :message="form.errors.reason" />
                </div>

                <DialogFooter class="gap-2 pt-2 sm:gap-2">
                    <Button
                        type="button"
                        variant="outline"
                        class="h-10 rounded-xl"
                        @click="emit('update:open', false)"
                    >
                        Cancel
                    </Button>
                    <Button
                        type="submit"
                        class="h-10 rounded-xl"
                        :disabled="
                            form.processing ||
                            !selectedProduct ||
                            isStockOutInvalid ||
                            isAdjustmentUnchanged
                        "
                    >
                        <Spinner v-if="form.processing" class="size-4" />
                        {{
                            form.processing
                                ? 'Saving...'
                                : form.type === 'in'
                                  ? 'Add Stock'
                                  : form.type === 'out'
                                    ? 'Remove Stock'
                                    : 'Apply Adjustment'
                        }}
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
