<script setup lang="ts" generic="T extends string | number | null | undefined = string">
import { computed, ref } from 'vue';

const props = withDefaults(
    defineProps<{
        modelValue?: T;
        id?: string;
        type?: string;
        placeholder?: string;
        disabled?: boolean;
        readonly?: boolean;
        required?: boolean;
        autocomplete?: string;
        hasError?: boolean;
        min?: string | number;
        max?: string | number;
        step?: string | number;
    }>(),
    {
        modelValue: undefined,
        id: undefined,
        type: 'text',
        placeholder: undefined,
        disabled: false,
        readonly: false,
        required: false,
        autocomplete: undefined,
        hasError: false,
        min: undefined,
        max: undefined,
        step: undefined,
    },
);

const emit = defineEmits<{
    (e: 'update:modelValue', value: T): void;
}>();

const inputEl = ref<HTMLInputElement | null>(null);

const inputClasses = computed(() => [
    props.hasError
        ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-200'
        : 'border-slate-300 focus:border-emerald-600 focus:ring-emerald-200',
    props.disabled ? 'cursor-not-allowed bg-slate-100 text-slate-500' : 'bg-white text-slate-900',
    'block min-h-[38px] w-full rounded-lg border px-3 py-2 text-[13px] placeholder:text-slate-400 focus:ring-2 focus:outline-none',
]);

function handleInput(event: Event): void {
    const raw = (event.target as HTMLInputElement).value;

    if (props.type === 'number' && typeof props.modelValue === 'number') {
        const parsed = raw === '' ? '' : Number(raw);
        emit('update:modelValue', parsed as T);

        return;
    }

    emit('update:modelValue', raw as T);
}

defineExpose({
    focus: (): void => inputEl.value?.focus(),
});
</script>

<template>
    <input
        :id="id"
        ref="inputEl"
        :type="type"
        :value="modelValue ?? ''"
        :placeholder="placeholder"
        :disabled="disabled"
        :readonly="readonly"
        :required="required"
        :autocomplete="autocomplete"
        :min="min"
        :max="max"
        :step="step"
        :aria-invalid="hasError || undefined"
        :class="inputClasses"
        @input="handleInput"
    />
</template>
