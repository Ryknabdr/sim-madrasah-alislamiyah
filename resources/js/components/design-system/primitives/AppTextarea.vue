<script setup lang="ts">
import { computed, ref } from 'vue';

const props = withDefaults(
    defineProps<{
        modelValue?: string | null;
        id?: string;
        rows?: number;
        placeholder?: string;
        disabled?: boolean;
        readonly?: boolean;
        required?: boolean;
        hasError?: boolean;
    }>(),
    {
        modelValue: '',
        id: undefined,
        rows: 3,
        placeholder: undefined,
        disabled: false,
        readonly: false,
        required: false,
        hasError: false,
    },
);

const emit = defineEmits<{
    (e: 'update:modelValue', value: string): void;
}>();

const textareaEl = ref<HTMLTextAreaElement | null>(null);

const textareaClasses = computed(() => [
    props.hasError
        ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-200'
        : 'border-slate-300 focus:border-emerald-600 focus:ring-emerald-200',
    props.disabled ? 'cursor-not-allowed bg-slate-100 text-slate-500' : 'bg-white text-slate-900',
    'block w-full rounded-lg border px-3 py-2 text-[13px] placeholder:text-slate-400 focus:ring-2 focus:outline-none',
]);

defineExpose({
    focus: (): void => textareaEl.value?.focus(),
});
</script>

<template>
    <textarea
        :id="id"
        ref="textareaEl"
        :rows="rows"
        :value="modelValue ?? ''"
        :placeholder="placeholder"
        :disabled="disabled"
        :readonly="readonly"
        :required="required"
        :aria-invalid="hasError || undefined"
        :class="textareaClasses"
        @input="emit('update:modelValue', ($event.target as HTMLTextAreaElement).value)"
    />
</template>
