<script setup lang="ts" generic="T extends string | number | null | undefined = string">
import { computed, ref } from 'vue';
import type { SelectOption } from '@/types';

const props = withDefaults(
    defineProps<{
        modelValue?: T;
        id?: string;
        options?: SelectOption[];
        placeholder?: string;
        disabled?: boolean;
        required?: boolean;
        hasError?: boolean;
    }>(),
    {
        modelValue: undefined,
        id: undefined,
        options: undefined,
        placeholder: undefined,
        disabled: false,
        required: false,
        hasError: false,
    },
);

const emit = defineEmits<{
    (e: 'update:modelValue', value: T): void;
}>();

const selectEl = ref<HTMLSelectElement | null>(null);

const selectClasses = computed(() => [
    props.hasError
        ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-200'
        : 'border-slate-300 focus:border-emerald-600 focus:ring-emerald-200',
    props.disabled ? 'cursor-not-allowed bg-slate-100 text-slate-500' : 'bg-white text-slate-900',
    'block min-h-[38px] w-full rounded-lg border px-3 py-2 text-[13px] focus:ring-2 focus:outline-none',
]);

function handleChange(event: Event): void {
    const raw = (event.target as HTMLSelectElement).value;

    if (typeof props.modelValue === 'number' && raw !== '' && !Number.isNaN(Number(raw))) {
        emit('update:modelValue', Number(raw) as T);

        return;
    }

    emit('update:modelValue', raw as T);
}

defineExpose({
    focus: (): void => selectEl.value?.focus(),
});
</script>

<template>
    <select
        :id="id"
        ref="selectEl"
        :value="modelValue ?? ''"
        :disabled="disabled"
        :required="required"
        :aria-invalid="hasError || undefined"
        :class="selectClasses"
        @change="handleChange"
    >
        <option v-if="placeholder" value="" disabled>
            {{ placeholder }}
        </option>
        <template v-if="options">
            <option
                v-for="opt in options"
                :key="String(opt.value)"
                :value="opt.value"
                :disabled="opt.disabled"
            >
                {{ opt.label }}
            </option>
        </template>
        <slot />
    </select>
</template>
