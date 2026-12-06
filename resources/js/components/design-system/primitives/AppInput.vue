<script setup lang="ts" generic="T extends string | number | null | undefined = string">
import { Eye, EyeOff } from 'lucide-vue-next';
import { computed, ref, useAttrs } from 'vue';

defineOptions({
    inheritAttrs: false,
});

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
        showPasswordToggle?: boolean;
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
        showPasswordToggle: false,
        min: undefined,
        max: undefined,
        step: undefined,
    },
);

const emit = defineEmits<{
    (e: 'update:modelValue', value: T): void;
}>();

const attrs = useAttrs();
const inputEl = ref<HTMLInputElement | null>(null);
const passwordVisible = ref(false);

const wrapperClass = computed(() => attrs.class);
const inputAttrs = computed(() =>
    Object.fromEntries(Object.entries(attrs).filter(([key]) => key !== 'class')),
);

const hasToggle = computed(() => props.type === 'password' && props.showPasswordToggle);

const resolvedType = computed(() => {
    if (hasToggle.value) {
        return passwordVisible.value ? 'text' : 'password';
    }

    return props.type;
});

const inputClasses = computed(() => [
    props.hasError
        ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-200'
        : 'border-slate-300 focus:border-emerald-600 focus:ring-emerald-200',
    props.disabled ? 'cursor-not-allowed bg-slate-100 text-slate-500' : 'bg-white text-slate-900',
    hasToggle.value ? 'pr-10' : '',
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
    <div v-if="hasToggle" :class="['relative', wrapperClass]">
        <input
            v-bind="inputAttrs"
            :id="id"
            ref="inputEl"
            :type="resolvedType"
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
        <button
            type="button"
            :disabled="disabled"
            :aria-pressed="passwordVisible"
            class="absolute inset-y-0 right-0 flex cursor-pointer items-center px-3 text-slate-400 hover:text-slate-600 focus-visible:text-emerald-700 focus-visible:outline-none disabled:cursor-not-allowed disabled:opacity-50"
            :aria-label="passwordVisible ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
            @click="passwordVisible = !passwordVisible"
        >
            <EyeOff v-if="passwordVisible" class="h-4 w-4" aria-hidden="true" />
            <Eye v-else class="h-4 w-4" aria-hidden="true" />
        </button>
    </div>

    <input
        v-else
        v-bind="$attrs"
        :id="id"
        ref="inputEl"
        :type="resolvedType"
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
