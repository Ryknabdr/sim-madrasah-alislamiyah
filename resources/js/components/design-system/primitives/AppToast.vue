<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { AlertCircle, AlertTriangle, CheckCircle2, Info, X } from 'lucide-vue-next';
import { computed, onBeforeUnmount, onMounted, ref, watch, type Component } from 'vue';
import type { FlashMessages, SharedPageProps, ToastItem, ToastType } from '@/types';

const props = withDefaults(
    defineProps<{
        flash?: FlashMessages;
        duration?: number;
    }>(),
    {
        flash: undefined,
        duration: 4000,
    },
);

const page = usePage<SharedPageProps>();
const toasts = ref<ToastItem[]>([]);
const timers = new Map<number, ReturnType<typeof setTimeout>>();
let nextToastId = 1;
let detachRouterListeners: Array<() => void> = [];
let readyForVisitFlash = false;
let visitIncludesFlash = true;

const hasExplicitFlashProp = computed(() => props.flash !== undefined);

const TOAST_BORDER_CLASSES: Record<ToastType, string> = {
    success: 'border-l-4 border-l-emerald-500',
    error: 'border-l-4 border-l-rose-600',
    warning: 'border-l-4 border-l-amber-600',
    info: 'border-l-4 border-l-blue-500',
};

const TOAST_ICON_CLASSES: Record<ToastType, string> = {
    success: 'text-emerald-400',
    error: 'text-rose-400',
    warning: 'text-amber-400',
    info: 'text-blue-400',
};

const TOAST_ICONS: Record<ToastType, Component> = {
    success: CheckCircle2,
    error: AlertCircle,
    warning: AlertTriangle,
    info: Info,
};

function dismissToast(id: number): void {
    const existingTimer = timers.get(id);

    if (existingTimer) {
        clearTimeout(existingTimer);
        timers.delete(id);
    }

    toasts.value = toasts.value.filter((item) => item.id !== id);
}

function scheduleDismiss(id: number): void {
    if (props.duration <= 0) {
        return;
    }

    const existingTimer = timers.get(id);

    if (existingTimer) {
        clearTimeout(existingTimer);
    }

    timers.set(
        id,
        setTimeout(() => {
            dismissToast(id);
        }, props.duration),
    );
}

function pauseTimer(id: number): void {
    const existingTimer = timers.get(id);

    if (existingTimer) {
        clearTimeout(existingTimer);
        timers.delete(id);
    }
}

function enqueueFlash(flash: FlashMessages): void {
    const types: ToastType[] = ['success', 'error', 'warning', 'info'];

    for (const type of types) {
        const message = flash[type];

        if (typeof message === 'string' && message.trim() !== '') {
            const id = nextToastId++;
            toasts.value.push({
                id,
                type,
                message: message.trim(),
            });
            scheduleDismiss(id);
        }
    }
}

if (hasExplicitFlashProp.value) {
    watch(
        () => props.flash,
        (nextFlash) => {
            if (nextFlash) {
                enqueueFlash(nextFlash);
            }
        },
        { immediate: true, deep: true },
    );
}

onMounted(() => {
    if (hasExplicitFlashProp.value) {
        return;
    }

    enqueueFlash(page.props.flash ?? {});

    detachRouterListeners = [
        router.on('start', (event) => {
            const only = event.detail.visit.only ?? [];
            visitIncludesFlash = only.length === 0 || only.includes('flash');
            readyForVisitFlash = false;
        }),
        router.on('beforeUpdate', () => {
            readyForVisitFlash = true;
        }),
        router.on('success', (event) => {
            if (!readyForVisitFlash || !visitIncludesFlash) {
                return;
            }

            readyForVisitFlash = false;
            const nextFlash = (event.detail.page.props as Partial<SharedPageProps>).flash;

            if (nextFlash) {
                enqueueFlash(nextFlash);
            }
        }),
        router.on('error', (event) => {
            if (!readyForVisitFlash || !visitIncludesFlash) {
                return;
            }

            readyForVisitFlash = false;
            const nextFlash = ((event.detail.page?.props ?? page.props) as Partial<SharedPageProps>)
                .flash;

            if (nextFlash) {
                enqueueFlash(nextFlash);
            }
        }),
    ];
});

onBeforeUnmount(() => {
    detachRouterListeners.forEach((detach) => detach());
    detachRouterListeners = [];
    timers.forEach((timer) => clearTimeout(timer));
    timers.clear();
});
</script>

<template>
    <Teleport to="body">
        <div
            v-if="toasts.length > 0"
            class="pointer-events-none fixed bottom-5 left-1/2 z-[70] flex w-full max-w-[calc(100vw-1.5rem)] -translate-x-1/2 flex-col items-center gap-2 sm:max-w-md"
            aria-live="polite"
            aria-atomic="false"
        >
            <div
                v-for="toast in toasts"
                :key="toast.id"
                :role="toast.type === 'error' ? 'alert' : 'status'"
                :class="[
                    TOAST_BORDER_CLASSES[toast.type],
                    'pointer-events-auto flex w-full items-center justify-between gap-3 rounded-[10px] bg-slate-900 px-4 py-2.5 text-[13px] font-semibold text-white shadow-xl',
                ]"
                @mouseenter="pauseTimer(toast.id)"
                @mouseleave="scheduleDismiss(toast.id)"
            >
                <div class="flex min-w-0 items-center gap-2.5">
                    <component
                        :is="TOAST_ICONS[toast.type]"
                        :class="[TOAST_ICON_CLASSES[toast.type], 'h-4 w-4 shrink-0']"
                        aria-hidden="true"
                    />
                    <span class="break-words">{{ toast.message }}</span>
                </div>

                <button
                    type="button"
                    class="shrink-0 rounded-md p-0.5 text-slate-400 transition hover:text-white focus-visible:ring-2 focus-visible:ring-white focus-visible:outline-none"
                    aria-label="Tutup notifikasi"
                    @click="dismissToast(toast.id)"
                >
                    <X class="h-4 w-4" aria-hidden="true" />
                </button>
            </div>
        </div>
    </Teleport>
</template>
