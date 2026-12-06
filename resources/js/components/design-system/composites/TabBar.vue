<script setup lang="ts">
import { ref } from 'vue';
import type { TabItem } from '@/types';

const props = defineProps<{
    tabs: TabItem[];
    modelValue: string;
}>();

const emit = defineEmits<{
    (e: 'update:modelValue', key: string): void;
}>();

const tabRefs = ref<HTMLButtonElement[]>([]);

function selectTab(key: string): void {
    if (key !== props.modelValue) {
        emit('update:modelValue', key);
    }
}

function handleKeydown(event: KeyboardEvent, index: number): void {
    const total = props.tabs.length;

    if (total === 0) {
        return;
    }

    let nextIndex: number | null = null;

    if (event.key === 'ArrowRight') {
        nextIndex = (index + 1) % total;
    } else if (event.key === 'ArrowLeft') {
        nextIndex = (index - 1 + total) % total;
    } else if (event.key === 'Home') {
        nextIndex = 0;
    } else if (event.key === 'End') {
        nextIndex = total - 1;
    }

    if (nextIndex !== null) {
        event.preventDefault();
        const target = props.tabs[nextIndex];
        selectTab(target.key);
        tabRefs.value[nextIndex]?.focus();
    }
}
</script>

<template>
    <div
        role="tablist"
        aria-label="Navigasi tab"
        class="flex flex-wrap gap-1.5 border-b border-slate-200 pb-2.5"
    >
        <button
            v-for="(tab, index) in tabs"
            :key="tab.key"
            ref="tabRefs"
            type="button"
            role="tab"
            :aria-selected="modelValue === tab.key"
            :tabindex="modelValue === tab.key ? 0 : -1"
            :class="[
                modelValue === tab.key
                    ? 'border-emerald-600 bg-emerald-600 text-white'
                    : 'border-slate-200 bg-white text-slate-600 hover:border-slate-300 hover:bg-slate-50',
                'rounded-[9px] border px-3.5 py-[7px] text-[13px] font-semibold transition focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:outline-none',
            ]"
            @click="selectTab(tab.key)"
            @keydown="handleKeydown($event, index)"
        >
            <span>{{ tab.label }}</span>
            <span v-if="tab.count !== undefined" class="ml-1 opacity-85">({{ tab.count }})</span>
        </button>
    </div>
</template>
