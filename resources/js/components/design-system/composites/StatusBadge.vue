<script setup lang="ts">
import { computed } from 'vue';
import AppBadge from '@/components/design-system/primitives/AppBadge.vue';
import type { BadgeTone, StatusBadgeDomain } from '@/types';

interface StatusBadgeMeta {
    label: string;
    tone: BadgeTone;
}

const props = withDefaults(
    defineProps<{
        status: string;
        domain?: StatusBadgeDomain;
        tone?: BadgeTone;
        size?: 'sm' | 'md';
    }>(),
    {
        domain: undefined,
        tone: undefined,
        size: 'md',
    },
);

const DOMAIN_MAPS: Record<StatusBadgeDomain, Record<string, StatusBadgeMeta>> = {
    academic: {
        active: { label: 'Aktif', tone: 'emerald' },
        graduated: { label: 'Lulus', tone: 'blue' },
        mutated: { label: 'Mutasi', tone: 'amber' },
        on_leave: { label: 'Cuti', tone: 'amber' },
        inactive: { label: 'Nonaktif', tone: 'rose' },
        mobile_gps: { label: 'mobile_gps', tone: 'emerald' },
        qr_piket: { label: 'qr_piket', tone: 'amber' },
    },
    attendance: {
        present: { label: 'Hadir', tone: 'emerald' },
        late: { label: 'Terlambat', tone: 'amber' },
        excused: { label: 'Izin*', tone: 'amber' },
        sick: { label: 'Sakit*', tone: 'amber' },
        absent: { label: 'Alpha', tone: 'rose' },
    },
    method: {
        mobile_gps: { label: 'mobile_gps', tone: 'emerald' },
        qr_piket: { label: 'qr_piket', tone: 'blue' },
        manual_piket: { label: 'manual_piket', tone: 'amber' },
    },
    finance: {
        paid: { label: 'Lunas', tone: 'emerald' },
        partial: { label: 'Cicil', tone: 'amber' },
        unpaid: { label: 'Belum Lunas', tone: 'rose' },
    },
    publish: {
        published: { label: 'Terbit', tone: 'emerald' },
        draft: { label: 'Draft', tone: 'slate' },
    },
    news: {
        achievement: { label: 'Prestasi', tone: 'emerald' },
        activity: { label: 'Kegiatan', tone: 'amber' },
        announcement: { label: 'Pengumuman', tone: 'blue' },
    },
};

const UNIFIED_MAP: Record<string, StatusBadgeMeta> = {
    ...DOMAIN_MAPS.academic,
    ...DOMAIN_MAPS.attendance,
    ...DOMAIN_MAPS.method,
    ...DOMAIN_MAPS.finance,
    ...DOMAIN_MAPS.publish,
    ...DOMAIN_MAPS.news,
};

const resolvedMeta = computed<StatusBadgeMeta>(() => {
    const key = props.status.trim().toLowerCase();
    const mapped =
        (props.domain ? DOMAIN_MAPS[props.domain]?.[key] : undefined) ?? UNIFIED_MAP[key];

    if (mapped) {
        return {
            label: mapped.label,
            tone: props.tone ?? mapped.tone,
        };
    }

    return {
        label: props.status,
        tone: props.tone ?? 'slate',
    };
});
</script>

<template>
    <AppBadge :tone="resolvedMeta.tone" :size="size">
        {{ resolvedMeta.label }}
    </AppBadge>
</template>
