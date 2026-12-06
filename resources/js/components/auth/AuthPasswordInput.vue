<script setup lang="ts">
import { Eye, EyeOff } from 'lucide-vue-next';
import { ref } from 'vue';

defineProps<{
    id: string;
    modelValue: string;
    placeholder?: string;
    autocomplete?: string;
    hasError?: boolean;
}>();

const emit = defineEmits<{
    (e: 'update:modelValue', value: string): void;
}>();

const visible = ref(false);
</script>

<template>
    <div class="relative">
        <input
            :id="id"
            :type="visible ? 'text' : 'password'"
            :value="modelValue"
            :placeholder="placeholder"
            :autocomplete="autocomplete"
            :class="[
                hasError
                    ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-200'
                    : 'border-slate-300 focus:border-emerald-600 focus:ring-emerald-100',
                'block min-h-[42px] w-full rounded-lg border bg-white py-2 pr-10 pl-3.5 text-sm text-slate-900 placeholder:text-slate-400 focus:ring-3 focus:outline-none',
            ]"
            @input="emit('update:modelValue', ($event.target as HTMLInputElement).value)"
        />
        <button
            type="button"
            class="absolute inset-y-0 right-0 flex items-center px-3 text-slate-400 hover:text-slate-600 focus:outline-none"
            :aria-label="visible ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
            @click="visible = !visible"
        >
            <EyeOff v-if="visible" class="h-4 w-4" />
            <Eye v-else class="h-4 w-4" />
        </button>
    </div>
</template>
