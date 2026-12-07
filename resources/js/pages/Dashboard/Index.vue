<script setup lang="ts">
import { Head, usePage } from '@inertiajs/vue3';
import { ShieldCheck } from 'lucide-vue-next';
import { computed } from 'vue';
import {
    AppAlert,
    AppBadge,
    AppButton,
    AppCard,
    AppLayout,
    DetailList,
    KpiCard,
    PageHeader,
} from '@/components/design-system';
import { entry as adminEntry } from '@/routes/admin';
import { show as adminSettingsShow } from '@/routes/admin/settings';
import { INTERNAL_ROLE_LABELS, type DetailListRow, type SharedPageProps } from '@/types';

const page = usePage<SharedPageProps>();

const roleLabel = computed(() => {
    const role = page.props.auth.role;

    return role ? INTERNAL_ROLE_LABELS[role] : 'Belum Ditugaskan';
});

const accountRows = computed<DetailListRow[]>(() => {
    const user = page.props.auth.user;

    return [
        { label: 'Nama Lengkap', value: user?.name ?? '-' },
        { label: 'Email', value: user?.email ?? '-' },
        { label: 'Username / NIP / NISN', value: user?.username ?? '-' },
        { label: 'Peran RBAC', value: `${roleLabel.value} (${page.props.auth.role ?? '-'})` },
        {
            label: 'Jam Madrasah',
            value: `${page.props.school.checkInTime}–${page.props.school.checkOutTime} WIB`,
        },
    ];
});
</script>

<template>
    <Head title="Dashboard" />

    <AppLayout breadcrumb="Dashboard">
        <PageHeader
            title="Dashboard Internal (Fase 0)"
            :subtitle="`${page.props.school.name} (NPSN ${page.props.school.npsn}) — Kerangka Design System & RBAC aktif.`"
        >
            <template #actions>
                <AppBadge tone="emerald">
                    <ShieldCheck class="h-3.5 w-3.5" aria-hidden="true" />
                    <span>{{ roleLabel }}</span>
                </AppBadge>
                <AppButton variant="outline" size="sm" :href="adminEntry.url()">
                    Uji Rute Khusus Admin (/admin)
                </AppButton>
                <AppButton
                    v-if="page.props.auth.permissions.includes('core.settings.manage')"
                    variant="outline"
                    size="sm"
                    :href="adminSettingsShow.url()"
                >
                    Profil &amp; Geofencing GPS
                </AppButton>
            </template>
        </PageHeader>

        <div class="grid-3">
            <KpiCard
                label="Peran Aktif"
                :value="roleLabel"
                :sub="`Role key: ${page.props.auth.role ?? '-'}`"
                sub-tone="emerald"
            />
            <KpiCard
                label="Hak Akses Aktif"
                :value="`${page.props.auth.permissions.length} Permission`"
                sub="Tervalidasi Spatie RBAC"
                sub-tone="muted"
            />
            <KpiCard
                label="Jam Operasional"
                :value="`${page.props.school.checkInTime} – ${page.props.school.checkOutTime}`"
                sub="WIB • Senin – Sabtu"
                sub-tone="emerald"
            />
        </div>

        <AppAlert tone="info">
            Kerangka antarmuka <strong>Design System Lite</strong> aktif pada Fase 0. KPI
            operasional per 6 peran akan dihubungkan ke modul Akademik, Presensi, Keuangan, dan
            Website Publik pada <code>PUB-TSK-04</code>.
        </AppAlert>

        <AppCard
            v-if="page.props.auth.user"
            title="Ringkasan Akun Terautentikasi"
            subtitle="Data sesi dari Inertia Shared Props (HandleInertiaRequests)"
        >
            <template #actions>
                <AppBadge tone="blue">{{ page.props.auth.user.initials }}</AppBadge>
            </template>

            <DetailList :rows="accountRows" />
        </AppCard>
    </AppLayout>
</template>
