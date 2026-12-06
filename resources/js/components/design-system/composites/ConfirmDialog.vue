<script setup lang="ts">
import {
    AlertDialogContent,
    AlertDialogDescription,
    AlertDialogOverlay,
    AlertDialogPortal,
    AlertDialogRoot,
    AlertDialogTitle,
} from 'reka-ui';
import AppButton from '@/components/design-system/primitives/AppButton.vue';

const props = withDefaults(
    defineProps<{
        open: boolean;
        title: string;
        message: string;
        confirmLabel?: string;
        cancelLabel?: string;
        tone?: 'danger' | 'primary';
        loading?: boolean;
    }>(),
    {
        confirmLabel: 'Ya, Lanjutkan',
        cancelLabel: 'Batal',
        tone: 'danger',
        loading: false,
    },
);

const emit = defineEmits<{
    (e: 'confirm'): void;
    (e: 'cancel'): void;
}>();

function handleOpenChange(nextOpen: boolean): void {
    if (!nextOpen && !props.loading) {
        emit('cancel');
    }
}

function handleEscapeKeyDown(event: KeyboardEvent): void {
    if (props.loading) {
        event.preventDefault();
    }
}

function handleCancel(): void {
    if (!props.loading) {
        emit('cancel');
    }
}
</script>

<template>
    <AlertDialogRoot :open="open" @update:open="handleOpenChange">
        <AlertDialogPortal>
            <AlertDialogOverlay class="fixed inset-0 z-[60] bg-slate-900/52 backdrop-blur-[1px]" />
            <div
                v-show="open"
                class="pointer-events-none fixed inset-0 z-[60] flex items-center justify-center p-4"
            >
                <AlertDialogContent
                    class="pointer-events-auto flex w-full max-w-[460px] flex-col overflow-hidden rounded-[14px] border border-slate-200 bg-white shadow-xl focus:outline-none"
                    @escape-key-down="handleEscapeKeyDown"
                >
                    <div class="border-b border-slate-200 px-[18px] py-[15px]">
                        <AlertDialogTitle class="text-[15.5px] font-bold text-slate-900">
                            {{ title }}
                        </AlertDialogTitle>
                    </div>

                    <div class="p-[18px]">
                        <AlertDialogDescription
                            class="text-[13.5px] leading-relaxed text-slate-700"
                        >
                            {{ message }}
                        </AlertDialogDescription>
                    </div>

                    <div
                        class="flex flex-wrap items-center justify-end gap-2 border-t border-slate-200 bg-slate-50 px-[18px] py-[13px]"
                    >
                        <AppButton variant="outline" :disabled="loading" @click="handleCancel">
                            {{ cancelLabel }}
                        </AppButton>
                        <AppButton
                            :variant="tone === 'danger' ? 'danger' : 'primary'"
                            :loading="loading"
                            @click="emit('confirm')"
                        >
                            {{ confirmLabel }}
                        </AppButton>
                    </div>
                </AlertDialogContent>
            </div>
        </AlertDialogPortal>
    </AlertDialogRoot>
</template>
