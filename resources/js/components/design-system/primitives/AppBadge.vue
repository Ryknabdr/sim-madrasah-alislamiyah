<script setup lang="ts">
import { computed } from 'vue';
import type { BadgeTone } from '@/types';

const props = withDefaults(
    defineProps<{
        tone?: BadgeTone;
        size?: 'sm' | 'md';
    }>(),
    {
        tone: 'slate',
        size: 'md',
    },
);

const TONE_CLASSES: Record<BadgeTone, string> = {
    emerald: 'border-emerald-200 bg-emerald-50 text-emerald-700',
    amber: 'border-[#fde68a] bg-amber-50 text-amber-700',
    rose: 'border-[#fecaca] bg-rose-50 text-rose-700',
    blue: 'border-[#bfdbfe] bg-blue-50 text-blue-700',
    slate: 'border-slate-200 bg-slate-100 text-slate-700',
};

const SIZE_CLASSES: Record<'sm' | 'md', string> = {
    sm: 'px-2 py-0.5 text-[11px]',
    md: 'px-[9px] py-[3px] text-[11.5px]',
};

const badgeClasses = computed(() => [
    TONE_CLASSES[props.tone],
    SIZE_CLASSES[props.size],
    'inline-flex items-center gap-1 rounded-full border font-semibold whitespace-nowrap',
]);
</script>

<template>
    <span :class="badgeClasses">
        <slot />
    </span>
</template>
