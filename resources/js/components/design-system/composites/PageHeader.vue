<script setup lang="ts">
defineProps<{
    title: string;
    subtitle?: string;
}>();
</script>

<template>
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div class="min-w-0">
            <h1 class="text-[20px] leading-tight font-bold text-slate-900 max-[900px]:text-[17px]">
                {{ title }}
            </h1>
            <p v-if="subtitle" class="mt-[3px] text-[13px] text-slate-500">
                {{ subtitle }}
            </p>
        </div>

        <div v-if="$slots.actions" class="flex flex-wrap items-center gap-2">
            <slot name="actions" />
        </div>
    </div>
</template>
