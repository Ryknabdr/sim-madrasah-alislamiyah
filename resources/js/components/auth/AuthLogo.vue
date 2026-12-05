<script setup lang="ts">
import { computed, ref } from 'vue';

const props = withDefaults(
    defineProps<{
        size?: 'md' | 'lg';
    }>(),
    {
        size: 'md',
    },
);

const imageFailed = ref(false);

const boxClass = computed(() =>
    props.size === 'lg' ? 'h-14 w-14 rounded-2xl p-1.5' : 'h-10 w-10 rounded-xl p-1',
);
</script>

<template>
    <div
        :class="[
            boxClass,
            'flex shrink-0 items-center justify-center border border-emerald-200 bg-emerald-50',
        ]"
    >
        <img
            v-if="!imageFailed"
            src="/images/logo-madrasah.png"
            alt="Logo MA Al-Islamiyah Danawarih"
            class="h-full w-full object-contain"
            @error="imageFailed = true"
        />
        <svg
            v-else
            viewBox="0 0 36 36"
            class="h-full w-full text-emerald-700"
            fill="none"
            aria-hidden="true"
        >
            <rect width="36" height="36" rx="9" fill="currentColor" fill-opacity="0.12" />
            <path
                d="M18 6L28 11V19C28 24.8 23.7 29.4 18 31C12.3 29.4 8 24.8 8 19V11L18 6Z"
                stroke="currentColor"
                stroke-width="2"
                stroke-linejoin="round"
            />
            <path
                d="M13.5 18.5L16.5 21.5L22.5 15"
                stroke="currentColor"
                stroke-width="2.2"
                stroke-linecap="round"
                stroke-linejoin="round"
            />
        </svg>
    </div>
</template>
