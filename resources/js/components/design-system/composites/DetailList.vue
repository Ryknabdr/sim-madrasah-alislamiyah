<script setup lang="ts">
import type { DetailListRow } from '@/types';

defineProps<{
    rows: DetailListRow[];
}>();
</script>

<template>
    <dl class="overflow-hidden rounded-[10px] border border-slate-200 bg-slate-50">
        <div
            v-for="(row, index) in rows"
            :key="`${row.label}-${index}`"
            class="flex flex-wrap items-center justify-between gap-x-3 gap-y-1 border-b border-slate-200 bg-white px-3.5 py-2.5 text-[13px] last:border-b-0"
        >
            <dt class="font-medium text-slate-500">
                {{ row.label }}
            </dt>
            <dd class="ml-auto max-w-full text-right font-semibold break-words text-slate-900">
                <slot name="value" :row="row">
                    {{ row.value ?? '-' }}
                </slot>
            </dd>
        </div>
    </dl>
</template>
