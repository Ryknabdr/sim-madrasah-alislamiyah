<script setup lang="ts">
import { SearchX } from 'lucide-vue-next';
import AppButton from '@/components/design-system/primitives/AppButton.vue';

withDefaults(
    defineProps<{
        title?: string;
        subtitle?: string;
        resetLabel?: string;
        showReset?: boolean;
    }>(),
    {
        title: 'Tidak ada data yang cocok',
        subtitle: 'Ubah kata kunci pencarian atau setel ulang filter untuk melihat seluruh data.',
        resetLabel: 'Reset Filter',
        showReset: true,
    },
);

const emit = defineEmits<{
    (e: 'reset'): void;
}>();
</script>

<template>
    <div class="px-[18px] py-9 text-center text-slate-500">
        <div
            class="mb-2.5 inline-grid h-11 w-11 place-items-center rounded-xl bg-slate-100 text-slate-500"
        >
            <slot name="icon">
                <SearchX class="h-5 w-5" aria-hidden="true" />
            </slot>
        </div>

        <p class="mb-1 text-sm font-bold text-slate-800">
            {{ title }}
        </p>

        <p v-if="subtitle" class="mx-auto mb-3 max-w-md text-[12.5px] text-slate-500">
            {{ subtitle }}
        </p>

        <div class="flex flex-wrap items-center justify-center gap-2">
            <AppButton v-if="showReset" variant="outline" size="sm" @click="emit('reset')">
                {{ resetLabel }}
            </AppButton>
            <slot name="actions" />
        </div>
    </div>
</template>
