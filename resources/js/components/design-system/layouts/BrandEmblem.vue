<script setup lang="ts">
import { computed, ref } from 'vue';

const props = withDefaults(
    defineProps<{
        size?: 'sm' | 'md' | 'lg';
    }>(),
    {
        size: 'sm',
    },
);

const imageFailed = ref(false);

const boxClass = computed(() => {
    switch (props.size) {
        case 'lg':
            return 'h-14 w-14 rounded-2xl p-1.5';
        case 'md':
            return 'h-10 w-10 rounded-xl p-1';
        default:
            return 'h-9 w-9 rounded-[10px] p-1';
    }
});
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
            viewBox="0 0 24 24"
            class="h-full w-full text-emerald-700"
            fill="none"
            aria-hidden="true"
        >
            <path
                d="M12 3C9.5 6 7 8 7 11V20H17V11C17 8 14.5 6 12 3Z"
                stroke="currentColor"
                stroke-width="2"
                stroke-linejoin="round"
            />
            <path
                d="M4 20H20M9 20V15C9 13.8 10.3 13 12 13C13.7 13 15 13.8 15 15V20"
                stroke="currentColor"
                stroke-width="2"
                stroke-linecap="round"
            />
        </svg>
    </div>
</template>
