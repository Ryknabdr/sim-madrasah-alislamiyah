<script setup lang="ts">
import AppInputError from '@/components/design-system/primitives/AppInputError.vue';
import AppLabel from '@/components/design-system/primitives/AppLabel.vue';

const props = withDefaults(
    defineProps<{
        label: string;
        for?: string;
        error?: string | null;
        required?: boolean;
        hint?: string;
    }>(),
    {
        for: undefined,
        error: undefined,
        required: false,
        hint: undefined,
    },
);
</script>

<template>
    <div class="flex flex-col gap-[5px]">
        <AppLabel :for="props.for" :required="required">
            {{ label }}
        </AppLabel>
        <slot />
        <p v-if="hint" class="text-[11.5px] text-slate-500">
            {{ hint }}
        </p>
        <AppInputError :message="error" />
    </div>
</template>
