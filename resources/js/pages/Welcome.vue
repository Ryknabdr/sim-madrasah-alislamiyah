<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { computed } from 'vue';
import { AppBadge, AppButton, AppCard, DetailList, PublicLayout } from '@/components/design-system';
import { login } from '@/routes';
import type { DetailListRow } from '@/types';

const props = defineProps<{
    appName: string;
    timezone: string;
}>();

const infoRows = computed<DetailListRow[]>(() => [
    { label: 'Nama Aplikasi', value: props.appName },
    { label: 'Zona Waktu Sistem', value: props.timezone },
    { label: 'Arsitektur', value: 'Single-School Modular Monolith' },
    { label: 'Status Tahap', value: 'Fase 0 — Core & Design System Lite Siap' },
]);
</script>

<template>
    <Head title="Beranda" />

    <PublicLayout>
        <section
            class="bg-gradient-to-br from-emerald-900 to-emerald-700 px-7 py-9 text-white max-[900px]:px-4 max-[900px]:py-6"
        >
            <div class="mx-auto max-w-[1320px]">
                <div class="split-7-5 items-center">
                    <div class="flex flex-col gap-3">
                        <div>
                            <AppBadge tone="emerald">Madrasah Aliyah • Kab. Tegal</AppBadge>
                        </div>
                        <h1 class="text-[28px] leading-tight font-bold max-[900px]:text-[22px]">
                            {{ appName }}
                        </h1>
                        <p class="text-sm leading-relaxed text-emerald-100">
                            Kerangka Laravel 12, Inertia.js v3, Vue 3 TypeScript, Tailwind CSS v4,
                            Wayfinder, Pest PHP, dan Design System Lite terpadu.
                        </p>
                        <div class="mt-1 flex flex-wrap gap-2.5">
                            <AppButton variant="secondary" :href="login.url()">
                                Masuk ke Portal Login
                            </AppButton>
                        </div>
                    </div>

                    <div
                        class="flex flex-col gap-2 rounded-[14px] border border-white/25 bg-white/10 p-[18px] text-[13px] text-emerald-50"
                    >
                        <div class="text-[15px] font-bold text-white">
                            Profil Singkat Implementasi
                        </div>
                        <div>
                            &bull; Skala target: <strong>284</strong> Siswa,
                            <strong>28</strong> GTK, <strong>8</strong> Rombel
                        </div>
                        <div>
                            &bull; Zona waktu terkonfigurasi: <strong>{{ timezone }}</strong>
                        </div>
                        <div>
                            &bull; Portal Publik lengkap akan diaktifkan pada
                            <strong class="whitespace-nowrap">PUB-TSK-03</strong>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <div class="mx-auto max-w-[1320px] px-6 py-6 max-[900px]:p-3.5">
            <AppCard
                title="Status Fondasi Sistem (Fase 0)"
                subtitle="Halaman awal terintegrasi dengan PublicLayout sebelum modul Website Publik aktif"
            >
                <template #actions>
                    <AppBadge tone="emerald">Siap</AppBadge>
                </template>
                <DetailList :rows="infoRows" />
            </AppCard>
        </div>
    </PublicLayout>
</template>
