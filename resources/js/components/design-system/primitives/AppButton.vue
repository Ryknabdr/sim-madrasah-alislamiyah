<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import type { ButtonSize, ButtonVariant } from '@/types';

const props = withDefaults(
    defineProps<{
        variant?: ButtonVariant;
        size?: ButtonSize;
        type?: 'button' | 'submit' | 'reset';
        block?: boolean;
        loading?: boolean;
        disabled?: boolean;
        href?: string;
    }>(),
    {
        variant: 'primary',
        size: 'md',
        type: 'button',
        block: false,
        loading: false,
        disabled: false,
        href: undefined,
    },
);

const VARIANT_CLASSES: Record<ButtonVariant, string> = {
    primary:
        'border-emerald-600 bg-emerald-600 text-white shadow-xs hover:border-emerald-700 hover:bg-emerald-700 focus-visible:ring-emerald-600',
    secondary:
        'border-emerald-200 bg-emerald-50 text-emerald-700 hover:bg-emerald-100 focus-visible:ring-emerald-500',
    outline:
        'border-slate-200 bg-white text-slate-700 hover:border-slate-300 hover:bg-slate-50 focus-visible:ring-slate-400',
    danger: 'border-[#fecaca] bg-rose-50 text-rose-600 hover:bg-rose-100 focus-visible:ring-rose-500',
    link: 'border-transparent bg-transparent text-emerald-700 hover:text-emerald-800 hover:underline focus-visible:ring-emerald-600',
};

const SIZE_CLASSES: Record<ButtonSize, string> = {
    sm: 'min-h-[32px] rounded-[7px] px-2.5 py-1.5 text-xs',
    md: 'min-h-[38px] rounded-[9px] px-3.5 py-2 text-[13px]',
};

const LINK_SIZE_CLASSES: Record<ButtonSize, string> = {
    sm: 'min-h-[32px] rounded-[6px] px-0.5 py-1 text-xs',
    md: 'min-h-[36px] rounded-[6px] px-0.5 py-1 text-[13px]',
};

const isDisabled = computed(() => props.disabled || props.loading);

const buttonClasses = computed(() => [
    VARIANT_CLASSES[props.variant],
    props.variant === 'link' ? LINK_SIZE_CLASSES[props.size] : SIZE_CLASSES[props.size],
    props.block ? 'w-full' : '',
    'inline-flex cursor-pointer items-center justify-center gap-1.5 border font-semibold whitespace-nowrap transition focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:outline-none disabled:cursor-not-allowed disabled:opacity-60',
]);
</script>

<template>
    <Link v-if="href && !isDisabled" :href="href" :class="buttonClasses">
        <slot />
    </Link>

    <button v-else :type="type" :disabled="isDisabled" :class="buttonClasses">
        <svg
            v-if="loading"
            class="h-4 w-4 shrink-0 animate-spin"
            viewBox="0 0 24 24"
            fill="none"
            aria-hidden="true"
        >
            <circle
                class="opacity-25"
                cx="12"
                cy="12"
                r="10"
                stroke="currentColor"
                stroke-width="4"
            />
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z" />
        </svg>
        <slot />
    </button>
</template>
