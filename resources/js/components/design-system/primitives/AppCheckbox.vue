<script setup lang="ts">
withDefaults(
    defineProps<{
        modelValue?: boolean;
        id?: string;
        name?: string;
        label?: string;
        disabled?: boolean;
        required?: boolean;
    }>(),
    {
        modelValue: false,
        id: undefined,
        name: undefined,
        label: undefined,
        disabled: false,
        required: false,
    },
);

const emit = defineEmits<{
    (e: 'update:modelValue', value: boolean): void;
}>();

function onChange(event: Event): void {
    const target = event.target as HTMLInputElement;
    emit('update:modelValue', target.checked);
}
</script>

<template>
    <label
        :for="id"
        :class="[
            disabled ? 'cursor-not-allowed opacity-60' : 'cursor-pointer',
            'inline-flex items-center gap-2 text-xs text-slate-600 select-none',
        ]"
    >
        <input
            :id="id"
            :name="name"
            :checked="modelValue"
            :disabled="disabled"
            :required="required"
            type="checkbox"
            class="h-4 w-4 rounded border-slate-300 accent-emerald-600 focus:ring-2 focus:ring-emerald-500/30 focus:outline-none disabled:cursor-not-allowed"
            @change="onChange"
        />
        <span v-if="label || $slots.default">
            <slot>{{ label }}</slot>
        </span>
    </label>
</template>
