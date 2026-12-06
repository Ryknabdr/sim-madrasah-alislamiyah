<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = withDefaults(
    defineProps<{
        variant?: 'primary' | 'outline' | 'ghost';
        type?: 'button' | 'submit' | 'reset';
        block?: boolean;
        loading?: boolean;
        disabled?: boolean;
        href?: string;
    }>(),
    {
        variant: 'primary',
        type: 'button',
        block: false,
        loading: false,
        disabled: false,
        href: undefined,
    },
);

const variantClasses = computed(() => {
    switch (props.variant) {
        case 'outline':
            return 'border border-slate-300 bg-white text-slate-700 hover:bg-slate-50 focus-visible:ring-slate-400';
        case 'ghost':
            return 'border border-transparent bg-transparent text-emerald-700 hover:bg-emerald-50 focus-visible:ring-emerald-500';
        default:
            return 'border border-emerald-600 bg-emerald-600 text-white shadow-xs hover:bg-emerald-700 focus-visible:ring-emerald-600';
    }
});

const baseClasses = computed(() => [
    variantClasses.value,
    props.block ? 'w-full' : '',
    'inline-flex min-h-[42px] cursor-pointer items-center justify-center gap-2 rounded-lg px-4 py-2 text-sm font-semibold transition focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:outline-none disabled:cursor-not-allowed disabled:opacity-60',
]);
</script>

<template>
    <Link v-if="href" :href="href" :class="baseClasses">
        <slot />
    </Link>

    <button v-else :type="type" :disabled="disabled || loading" :class="baseClasses">
        <svg
            v-if="loading"
            class="h-4 w-4 animate-spin"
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
