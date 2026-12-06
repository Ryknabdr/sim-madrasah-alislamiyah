<script setup lang="ts">
import { ChevronLeft, ChevronRight } from 'lucide-vue-next';
import { computed, useId } from 'vue';

const props = withDefaults(
    defineProps<{
        total: number;
        from: number;
        to: number;
        currentPage: number;
        lastPage: number;
        perPage: number;
        perPageOptions?: number[];
        scaleHint?: string;
    }>(),
    {
        perPageOptions: () => [5, 10, 25],
        scaleHint: undefined,
    },
);

const perPageSelectId = useId();

const emit = defineEmits<{
    (e: 'page-change', page: number): void;
    (e: 'per-page-change', size: number): void;
}>();

const resolvedPerPageOptions = computed(() => {
    const base = new Set(props.perPageOptions);
    base.add(props.perPage);

    return Array.from(base).sort((a, b) => a - b);
});

const visiblePages = computed<Array<number | 'ellipsis-left' | 'ellipsis-right'>>(() => {
    const last = Math.max(1, props.lastPage);
    const current = Math.min(Math.max(1, props.currentPage), last);

    if (last <= 7) {
        return Array.from({ length: last }, (_, idx) => idx + 1);
    }

    const items: Array<number | 'ellipsis-left' | 'ellipsis-right'> = [1];
    const windowStart = Math.max(2, current - 1);
    const windowEnd = Math.min(last - 1, current + 1);

    if (windowStart > 2) {
        items.push('ellipsis-left');
    }

    for (let page = windowStart; page <= windowEnd; page++) {
        items.push(page);
    }

    if (windowEnd < last - 1) {
        items.push('ellipsis-right');
    }

    items.push(last);

    return items;
});

function handlePerPageChange(event: Event): void {
    const nextSize = Number((event.target as HTMLSelectElement).value);

    if (!Number.isNaN(nextSize) && nextSize > 0) {
        emit('per-page-change', nextSize);
    }
}
</script>

<template>
    <div
        v-if="total > 0"
        class="mt-0.5 flex flex-wrap items-center justify-between gap-2.5 pt-3 text-[12.5px] text-slate-500"
    >
        <div>
            Menampilkan
            <strong class="text-slate-800">{{ from }}–{{ to }}</strong>
            dari
            <strong class="text-slate-800">{{ total }}</strong>
            entri
            <span v-if="scaleHint" class="text-slate-400"> ({{ scaleHint }})</span>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <label
                :for="perPageSelectId"
                class="inline-flex items-center gap-1.5 text-xs text-slate-600"
            >
                <span>Per hal:</span>
                <select
                    :id="perPageSelectId"
                    name="per_page"
                    :value="perPage"
                    aria-label="Jumlah baris per halaman"
                    class="w-[68px] rounded-md border border-slate-300 bg-white px-1.5 py-1 text-xs font-medium text-slate-800 focus:border-emerald-600 focus:ring-2 focus:ring-emerald-200 focus:outline-none"
                    @change="handlePerPageChange"
                >
                    <option v-for="option in resolvedPerPageOptions" :key="option" :value="option">
                        {{ option }}
                    </option>
                </select>
            </label>

            <nav class="inline-flex items-center gap-[5px]" aria-label="Navigasi halaman">
                <button
                    type="button"
                    :disabled="currentPage <= 1"
                    aria-label="Halaman sebelumnya"
                    class="inline-flex h-[30px] min-w-[30px] items-center justify-center rounded-[7px] border border-slate-200 bg-white px-2 text-xs font-semibold text-slate-700 transition hover:border-slate-300 hover:bg-slate-100 disabled:cursor-not-allowed disabled:opacity-45"
                    @click="emit('page-change', currentPage - 1)"
                >
                    <ChevronLeft class="h-3.5 w-3.5" aria-hidden="true" />
                </button>

                <template v-for="item in visiblePages" :key="String(item)">
                    <span
                        v-if="typeof item !== 'number'"
                        class="inline-flex h-[30px] min-w-[24px] items-center justify-center text-xs text-slate-400 select-none"
                    >
                        ...
                    </span>
                    <button
                        v-else
                        type="button"
                        :aria-label="`Halaman ${item}`"
                        :aria-current="item === currentPage ? 'page' : undefined"
                        :class="[
                            item === currentPage
                                ? 'border-emerald-600 bg-emerald-600 text-white'
                                : 'border-slate-200 bg-white text-slate-700 hover:border-slate-300 hover:bg-slate-100',
                            'inline-flex h-[30px] min-w-[30px] items-center justify-center rounded-[7px] border px-[9px] text-xs font-semibold transition focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:outline-none',
                        ]"
                        @click="emit('page-change', item)"
                    >
                        {{ item }}
                    </button>
                </template>

                <button
                    type="button"
                    :disabled="currentPage >= lastPage"
                    aria-label="Halaman berikutnya"
                    class="inline-flex h-[30px] min-w-[30px] items-center justify-center rounded-[7px] border border-slate-200 bg-white px-2 text-xs font-semibold text-slate-700 transition hover:border-slate-300 hover:bg-slate-100 disabled:cursor-not-allowed disabled:opacity-45"
                    @click="emit('page-change', currentPage + 1)"
                >
                    <ChevronRight class="h-3.5 w-3.5" aria-hidden="true" />
                </button>
            </nav>
        </div>
    </div>
</template>
