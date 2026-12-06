<script setup lang="ts">
import { ref } from 'vue';

const imageFailed = ref(false);
</script>

<template>
    <div
        class="flex h-9 w-9 shrink-0 items-center justify-center rounded-[10px] border border-emerald-200 bg-emerald-50 p-1"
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
            class="h-5 w-5 text-emerald-700"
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
