<script setup lang="ts">
withDefaults(
    defineProps<{
        title?: string;
        subtitle?: string;
        padded?: boolean;
        muted?: boolean;
    }>(),
    {
        title: undefined,
        subtitle: undefined,
        padded: true,
        muted: false,
    },
);
</script>

<template>
    <section
        :class="[
            muted ? 'bg-slate-50 shadow-none' : 'bg-white shadow-xs',
            padded ? 'p-[18px] max-[900px]:p-3.5' : '',
            'rounded-xl border border-slate-200',
        ]"
    >
        <div
            v-if="title || subtitle || $slots.header || $slots.actions"
            class="mb-3.5 flex flex-wrap items-center justify-between gap-2.5"
        >
            <slot name="header">
                <div class="min-w-0">
                    <h2 v-if="title" class="text-[15px] font-bold text-slate-900">
                        {{ title }}
                    </h2>
                    <p v-if="subtitle" class="mt-0.5 text-xs text-slate-500">
                        {{ subtitle }}
                    </p>
                </div>
            </slot>

            <div v-if="$slots.actions" class="flex flex-wrap items-center gap-2">
                <slot name="actions" />
            </div>
        </div>

        <slot />

        <div v-if="$slots.footer" class="mt-4 border-t border-slate-200 pt-3.5">
            <slot name="footer" />
        </div>
    </section>
</template>
