<script setup lang="ts">
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Spinner } from '@/components/ui/spinner';

withDefaults(
    defineProps<{
        open: boolean;
        title: string;
        description: string;
        confirmLabel?: string;
        cancelLabel?: string;
        processing?: boolean;
        destructive?: boolean;
    }>(),
    {
        confirmLabel: 'Confirm',
        cancelLabel: 'Cancel',
        processing: false,
        destructive: true,
    },
);

const emit = defineEmits<{
    (e: 'update:open', value: boolean): void;
    (e: 'confirm'): void;
}>();
</script>

<template>
    <Dialog :open="open" @update:open="emit('update:open', $event)">
        <DialogContent class="rounded-2xl sm:max-w-md">
            <DialogHeader class="text-left">
                <DialogTitle class="text-lg font-bold tracking-tight">
                    {{ title }}
                </DialogTitle>
                <DialogDescription class="leading-relaxed">
                    {{ description }}
                </DialogDescription>
            </DialogHeader>

            <DialogFooter class="gap-2 pt-2">
                <Button
                    type="button"
                    variant="outline"
                    class="h-10 rounded-xl"
                    :disabled="processing"
                    @click="emit('update:open', false)"
                >
                    {{ cancelLabel }}
                </Button>
                <Button
                    type="button"
                    :variant="destructive ? 'destructive' : 'default'"
                    class="h-10 rounded-xl"
                    :disabled="processing"
                    @click="emit('confirm')"
                >
                    <Spinner v-if="processing" class="size-4" />
                    {{ confirmLabel }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
