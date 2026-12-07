import { dashboard, home } from '@/routes';
import { show as adminSettingsShow } from '@/routes/admin/settings';
import { index as adminUsersIndex } from '@/routes/admin/users';
import { show as profileShow } from '@/routes/profile';
import type { InternalRole, NavGroup, NavItem } from '@/types';

const ROLE_DASHBOARD_LABELS: Record<InternalRole, string> = {
    admin: 'Dashboard Admin',
    tu: 'Dashboard Tata Usaha',
    headmaster: 'Dashboard Pimpinan',
    treasurer: 'Dashboard Bendahara',
    teacher: 'Dashboard Guru',
    student: 'Beranda Siswa / Wali',
};

function buildPrimaryGroup(role: InternalRole): NavGroup {
    return {
        group: 'Utama',
        items: [
            {
                id: 'dashboard',
                label: ROLE_DASHBOARD_LABELS[role],
                href: dashboard.url(),
                icon: 'dashboard',
            },
            {
                id: 'my_profile',
                label: 'Profil & Password Saya',
                href: profileShow.url(),
                permission: 'core.profile.update',
                icon: 'profile',
                matchPrefixes: ['/profile'],
            },
        ],
    };
}

/**
 * Role navigation definitions aligned with UI_Mockup_SIM_Madrasah and RolePermissionSeeder.
 * Future module routes remain `href: null` during Phase 0 until their backend routes are
 * registered so Wayfinder type-checking and Vite builds stay 100% error-free.
 */
const ROLE_EXTRA_GROUPS: Record<InternalRole, NavGroup[]> = {
    admin: [
        {
            group: 'Shared Core',
            items: [
                {
                    id: 'admin_rbac',
                    label: 'Manajemen Akun & RBAC',
                    href: adminUsersIndex.url(),
                    permission: 'core.users.manage',
                    icon: 'users',
                    matchPrefixes: ['/admin/users'],
                },
                {
                    id: 'admin_settings',
                    label: 'Profil & Geofencing GPS',
                    href: adminSettingsShow.url(),
                    permission: 'core.settings.manage',
                    icon: 'geofence',
                    matchPrefixes: ['/admin/settings'],
                },
            ],
        },
    ],
    tu: [
        {
            group: 'Akademik Dasar',
            items: [
                {
                    id: 'tu_master',
                    label: 'Data Induk & Tahun Ajaran',
                    href: null,
                    permission: 'academic.master.manage',
                    icon: 'master',
                },
                {
                    id: 'tu_jadwal',
                    label: 'Penyusunan Jadwal',
                    href: null,
                    permission: 'academic.schedule.manage',
                    icon: 'schedule',
                },
                {
                    id: 'tu_qr',
                    label: 'Generate & Cetak QR',
                    href: null,
                    permission: 'academic.qr.manage',
                    icon: 'qr',
                },
            ],
        },
        {
            group: 'Presensi (Inti #1)',
            items: [
                {
                    id: 'rekap_presensi',
                    label: 'Rekap Presensi (Siswa & Guru)',
                    href: null,
                    permission: 'attendance.recap.view',
                    icon: 'recap',
                },
            ],
        },
        {
            group: 'Publik',
            items: [
                {
                    id: 'tu_cms',
                    label: 'Kelola Website Publik',
                    href: null,
                    permission: 'public.cms.manage',
                    icon: 'cms',
                },
            ],
        },
    ],
    headmaster: [
        {
            group: 'Pemantauan (Read-Only)',
            items: [
                {
                    id: 'rekap_presensi',
                    label: 'Rekap Presensi (Siswa & Guru)',
                    href: null,
                    permission: 'attendance.recap.view',
                    icon: 'recap',
                },
                {
                    id: 'kepsek_keuangan',
                    label: 'Laporan Keuangan & Tunggakan',
                    href: null,
                    permission: 'finance.report.view',
                    icon: 'report',
                },
            ],
        },
    ],
    treasurer: [
        {
            group: 'Keuangan Simpel (Inti #2)',
            items: [
                {
                    id: 'bendahara_tarif',
                    label: 'Jenis & Generate Tagihan',
                    href: null,
                    permission: 'finance.fee_type.manage',
                    icon: 'fee',
                },
                {
                    id: 'bendahara_bayar',
                    label: 'Daftar Tagihan & Catat Bayar',
                    href: null,
                    permission: 'finance.payment.record',
                    icon: 'receipt',
                },
            ],
        },
    ],
    teacher: [
        {
            group: 'Akademik',
            items: [
                {
                    id: 'lihat_jadwal',
                    label: 'Jadwal Mengajar',
                    href: null,
                    permission: 'academic.schedule.view',
                    icon: 'schedule',
                },
            ],
        },
        {
            group: 'Presensi (Inti #1)',
            items: [
                {
                    id: 'presensi_harian',
                    label: 'Presensi Masuk / Pulang',
                    href: null,
                    permission: 'attendance.daily.submit',
                    icon: 'checkin',
                },
                {
                    id: 'piket_qr',
                    label: 'Scan QR Piket & Surat*',
                    href: null,
                    permission: 'attendance.piket.scan',
                    icon: 'scan',
                },
                {
                    id: 'presensi_mapel',
                    label: 'Input Presensi Per Mapel',
                    href: null,
                    permission: 'attendance.lesson.submit',
                    icon: 'lesson',
                },
                {
                    id: 'riwayat_saya',
                    label: 'Riwayat Kehadiran Saya',
                    href: null,
                    permission: 'attendance.history.view',
                    icon: 'history',
                },
            ],
        },
    ],
    student: [
        {
            group: 'Akademik & Presensi',
            items: [
                {
                    id: 'lihat_jadwal',
                    label: 'Jadwal Pelajaran',
                    href: null,
                    permission: 'academic.schedule.view',
                    icon: 'schedule',
                },
                {
                    id: 'presensi_harian',
                    label: 'Presensi Masuk / Pulang',
                    href: null,
                    permission: 'attendance.daily.submit',
                    icon: 'checkin',
                },
                {
                    id: 'riwayat_saya',
                    label: 'Riwayat Kehadiran Saya',
                    href: null,
                    permission: 'attendance.history.view',
                    icon: 'history',
                },
            ],
        },
        {
            group: 'Keuangan (Inti #2)',
            items: [
                {
                    id: 'portal_tagihan',
                    label: 'Tagihan & Tunggakan SPP',
                    href: null,
                    permission: 'finance.portal.view',
                    icon: 'receipt',
                },
            ],
        },
    ],
};

export const PUBLIC_NAV_ITEMS: NavItem[] = [
    {
        id: 'pub_home',
        label: 'Beranda',
        href: home.url(),
    },
    {
        id: 'pub_profile',
        label: 'Profil & Visi Misi',
        href: null,
    },
    {
        id: 'pub_gtk',
        label: 'Direktori GTK',
        href: null,
    },
    {
        id: 'pub_news',
        label: 'Berita & Info',
        href: null,
        matchPrefixes: ['/berita'],
    },
    {
        id: 'pub_map',
        label: 'Peta Lokasi',
        href: null,
    },
];

export function resolveRoleNavigation(
    role: InternalRole | null,
    permissions: string[],
): NavGroup[] {
    if (!role) {
        return [
            {
                group: 'Utama',
                items: [
                    {
                        id: 'dashboard',
                        label: 'Dashboard',
                        href: dashboard.url(),
                        icon: 'dashboard',
                    },
                ],
            },
        ];
    }

    const permissionSet = new Set(permissions);
    const groups = [buildPrimaryGroup(role), ...(ROLE_EXTRA_GROUPS[role] ?? [])];

    return groups
        .map((group) => ({
            group: group.group,
            items: group.items.filter(
                (item) => !item.permission || permissionSet.has(item.permission),
            ),
        }))
        .filter((group) => group.items.length > 0);
}

export function isNavItemActive(item: NavItem, currentUrl: string): boolean {
    if (!item.href) {
        return false;
    }

    const cleanCurrent = currentUrl.split('?')[0].replace(/\/+$/, '') || '/';
    const cleanTarget = item.href.split('?')[0].replace(/\/+$/, '') || '/';

    if (cleanCurrent === cleanTarget) {
        return true;
    }

    if (item.matchPrefixes && item.matchPrefixes.length > 0) {
        return item.matchPrefixes.some(
            (prefix) => cleanCurrent === prefix || cleanCurrent.startsWith(`${prefix}/`),
        );
    }

    return false;
}
