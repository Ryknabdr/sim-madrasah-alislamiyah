<script setup lang="ts">
import EmptyState from '@/components/design-system/composites/EmptyState.vue';

withDefaults(
    defineProps<{
        loading?: boolean;
        isEmpty?: boolean;
        colspan: number;
    }>(),
    {
        loading: false,
        isEmpty: false,
    },
);
</script>

<template>
    <div>
        <div v-if="$slots.filters" class="mb-3 flex flex-wrap items-center justify-between gap-2.5">
            <slot name="filters" />
        </div>

        <div
            class="relative w-full overflow-x-auto rounded-[10px] border border-slate-200 bg-white"
            :aria-busy="loading || undefined"
        >
            <div
                v-if="loading"
                class="pointer-events-none absolute inset-0 z-10 flex items-center justify-center bg-white/70 backdrop-blur-[1px]"
            >
                <span
                    class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-600 shadow-xs"
                >
                    Memuat data...
                </span>
            </div>

            <table class="sim-table">
                <thead>
                    <slot name="head" />
                </thead>

                <tbody>
                    <tr v-if="isEmpty">
                        <td :colspan="colspan" class="p-0!">
                            <slot name="empty">
                                <EmptyState :show-reset="false" />
                            </slot>
                        </td>
                    </tr>

                    <slot v-else name="body" />
                </tbody>
            </table>
        </div>

        <div v-if="$slots.footer">
            <slot name="footer" />
        </div>
    </div>
</template>
