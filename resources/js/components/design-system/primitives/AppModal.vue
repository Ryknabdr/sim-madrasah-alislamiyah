<script setup lang="ts">
import { X } from 'lucide-vue-next';
import {
    DialogClose,
    DialogContent,
    DialogOverlay,
    DialogPortal,
    DialogRoot,
    DialogTitle,
} from 'reka-ui';

const props = withDefaults(
    defineProps<{
        open: boolean;
        title: string;
        wide?: boolean;
        closeOnBackdrop?: boolean;
    }>(),
    {
        wide: false,
        closeOnBackdrop: true,
    },
);

const emit = defineEmits<{
    (e: 'close'): void;
}>();

function handleOpenChange(nextOpen: boolean): void {
    if (!nextOpen) {
        emit('close');
    }
}

function handleInteractOutside(event: Event): void {
    if (!props.closeOnBackdrop) {
        event.preventDefault();
    }
}
</script>

<template>
    <DialogRoot :open="open" @update:open="handleOpenChange">
        <DialogPortal>
            <DialogOverlay class="fixed inset-0 z-50 bg-slate-900/52 backdrop-blur-[1px]" />
            <div
                v-show="open"
                class="pointer-events-none fixed inset-0 z-50 flex items-center justify-center p-4"
            >
                <DialogContent
                    :aria-describedby="undefined"
                    :class="[
                        wide ? 'max-w-[780px]' : 'max-w-[560px]',
                        'pointer-events-auto flex max-h-[90vh] w-full flex-col overflow-hidden rounded-[14px] border border-slate-200 bg-white shadow-xl focus:outline-none',
                    ]"
                    @pointer-down-outside="handleInteractOutside"
                    @interact-outside="handleInteractOutside"
                >
                    <div
                        class="flex shrink-0 items-center justify-between gap-3 border-b border-slate-200 px-[18px] py-[15px]"
                    >
                        <DialogTitle class="text-[15.5px] font-bold text-slate-900">
                            {{ title }}
                        </DialogTitle>
                        <DialogClose as-child>
                            <button
                                type="button"
                                class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-[7px] border border-slate-200 bg-white text-slate-600 transition hover:bg-slate-100 hover:text-slate-900 focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:outline-none"
                                aria-label="Tutup modal"
                            >
                                <X class="h-4 w-4" aria-hidden="true" />
                            </button>
                        </DialogClose>
                    </div>

                    <div class="flex flex-1 flex-col gap-3.5 overflow-y-auto p-[18px]">
                        <slot />
                    </div>

                    <div
                        v-if="$slots.footer"
                        class="flex shrink-0 flex-wrap items-center justify-end gap-2 border-t border-slate-200 bg-slate-50 px-[18px] py-[13px]"
                    >
                        <slot name="footer" />
                    </div>
                </DialogContent>
            </div>
        </DialogPortal>
    </DialogRoot>
</template>
