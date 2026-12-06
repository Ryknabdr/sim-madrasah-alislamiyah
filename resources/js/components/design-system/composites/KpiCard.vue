<script setup lang="ts">
import { computed } from 'vue';
import type { KpiSubTone } from '@/types';

const props = withDefaults(
    defineProps<{
        label: string;
        value: string | number;
        sub?: string;
        subTone?: KpiSubTone;
    }>(),
    {
        sub: undefined,
        subTone: 'emerald',
    },
);

const SUB_TONE_CLASSES: Record<KpiSubTone, string> = {
    emerald: 'text-emerald-700',
    warn: 'text-amber-700',
    danger: 'text-rose-600',
    muted: 'text-slate-500',
};

const subToneClass = computed(() => SUB_TONE_CLASSES[props.subTone]);
</script>

<template>
    <div
        class="flex flex-col gap-1 rounded-xl border border-slate-200 bg-white px-4 py-[15px] shadow-xs"
    >
        <div class="flex items-center justify-between gap-2">
            <span class="text-xs font-semibold text-slate-500">{{ label }}</span>
            <slot name="icon" />
        </div>
        <div class="text-[22px] leading-tight font-bold text-slate-900">
            {{ value }}
        </div>
        <div v-if="sub" :class="[subToneClass, 'text-[11.5px] font-semibold']">
            {{ sub }}
        </div>
        <slot />
    </div>
</template>
