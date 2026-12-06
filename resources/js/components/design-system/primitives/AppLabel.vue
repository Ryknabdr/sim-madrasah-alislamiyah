<script setup lang="ts">
withDefaults(
    defineProps<{
        for?: string;
        required?: boolean;
        text?: string;
    }>(),
    {
        for: undefined,
        required: false,
        text: undefined,
    },
);
</script>

<template>
    <label :for="$props.for" class="block text-xs font-semibold text-slate-700">
        <slot>{{ text }}</slot>
        <span v-if="required" class="ml-0.5 text-rose-600" aria-hidden="true">*</span>
    </label>
</template>
