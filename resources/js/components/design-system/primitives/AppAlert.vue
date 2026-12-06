<script setup lang="ts">
import { AlertCircle, AlertTriangle, CheckCircle2, Info, X } from 'lucide-vue-next';
import { computed, type Component } from 'vue';
import type { AlertTone } from '@/types';

type NormalizedAlertTone = 'info' | 'success' | 'warning' | 'danger';

const props = withDefaults(
    defineProps<{
        tone?: AlertTone;
        title?: string;
        dismissible?: boolean;
    }>(),
    {
        tone: 'info',
        title: undefined,
        dismissible: false,
    },
);

const emit = defineEmits<{
    (e: 'dismiss'): void;
}>();

const TONE_ALIAS: Record<AlertTone, NormalizedAlertTone> = {
    info: 'info',
    success: 'success',
    warning: 'warning',
    warn: 'warning',
    danger: 'danger',
    error: 'danger',
};

const TONE_CLASSES: Record<NormalizedAlertTone, string> = {
    info: 'border-[#bfdbfe] bg-blue-50 text-blue-700',
    success: 'border-emerald-200 bg-emerald-50 text-emerald-800',
    warning: 'border-[#fcd34d] bg-amber-50 text-[#92400e]',
    danger: 'border-[#fecaca] bg-rose-50 text-rose-700',
};

const TONE_ICONS: Record<NormalizedAlertTone, Component> = {
    info: Info,
    success: CheckCircle2,
    warning: AlertTriangle,
    danger: AlertCircle,
};

const normalizedTone = computed(() => TONE_ALIAS[props.tone]);
const iconComponent = computed(() => TONE_ICONS[normalizedTone.value]);
</script>

<template>
    <div
        :role="normalizedTone === 'danger' ? 'alert' : 'status'"
        :class="[
            TONE_CLASSES[normalizedTone],
            'flex items-start justify-between gap-3 rounded-[10px] border px-3.5 py-[11px] text-[13px] leading-relaxed',
        ]"
    >
        <div class="flex min-w-0 flex-1 items-start gap-2.5">
            <component :is="iconComponent" class="mt-0.5 h-4 w-4 shrink-0" aria-hidden="true" />
            <div class="min-w-0 flex-1">
                <p v-if="title" class="font-bold">
                    {{ title }}
                </p>
                <div>
                    <slot />
                </div>
            </div>
        </div>

        <div class="flex shrink-0 items-center gap-2">
            <slot name="actions" />
            <button
                v-if="dismissible"
                type="button"
                class="rounded-md p-0.5 opacity-75 transition hover:opacity-100 focus-visible:ring-2 focus-visible:ring-current focus-visible:outline-none"
                aria-label="Tutup pemberitahuan"
                @click="emit('dismiss')"
            >
                <X class="h-4 w-4" aria-hidden="true" />
            </button>
        </div>
    </div>
</template>
