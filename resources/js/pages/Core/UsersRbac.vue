<script setup lang="ts">
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import {
    index as usersIndexAction,
    resetPassword as resetPasswordAction,
    resolveResetRequest as resolveResetRequestAction,
    store as storeUserAction,
    toggleActive as toggleActiveAction,
    update as updateUserAction,
} from '@/actions/App/Core/AuthRbac/Http/Controllers/AdminUserRbacController';
import {
    ActionMenu,
    AppAlert,
    AppBadge,
    AppButton,
    AppCard,
    AppInput,
    AppLayout,
    AppModal,
    AppPagination,
    AppSelect,
    ConfirmDialog,
    DataTable,
    DetailList,
    EmptyState,
    FormField,
    KpiCard,
    PageHeader,
    StatusBadge,
    TabBar,
} from '@/components/design-system';
import type {
    ActionMenuItem,
    AdminUsersPageProps,
    BadgeTone,
    DetailListRow,
    InternalRole,
    PasswordResetRequestItem,
    SelectOption,
    SharedPageProps,
    TabItem,
    UserAccountItem,
    UserCreateFormData,
    UserEditFormData,
    UserResetPasswordFormData,
} from '@/types';

const props = defineProps<AdminUsersPageProps>();

const page = usePage<SharedPageProps>();
const currentUserId = computed(() => page.props.auth.user?.id ?? null);

const ROLE_BADGE_TONES: Record<InternalRole, BadgeTone> = {
    admin: 'blue',
    tu: 'emerald',
    headmaster: 'slate',
    treasurer: 'amber',
    teacher: 'blue',
    student: 'slate',
};

const activeTab = ref<'accounts' | 'reset_requests'>('accounts');
const filterSearch = ref(props.filters.search);
const filterRole = ref<string>(props.filters.role);
const filterStatus = ref<string>(props.filters.status);
const isLoadingTable = ref(false);

watch(
    () => props.filters,
    (nextFilters) => {
        filterSearch.value = nextFilters.search;
        filterRole.value = nextFilters.role;
        filterStatus.value = nextFilters.status;
    },
);

let searchTimer: ReturnType<typeof setTimeout> | null = null;

onBeforeUnmount(() => {
    if (searchTimer !== null) {
        clearTimeout(searchTimer);
    }
});

const tabs = computed<TabItem[]>(() => [
    { key: 'accounts', label: 'Daftar Akun Internal', count: props.summary.total },
    { key: 'reset_requests', label: 'Permintaan Reset Sandi', count: props.summary.pending_resets },
]);

const roleFilterOptions = computed<SelectOption[]>(() => [
    { value: '', label: 'Semua Peran (6)' },
    ...props.roleOptions,
]);

const statusFilterOptions: SelectOption[] = [
    { value: '', label: 'Semua Status' },
    { value: 'active', label: 'Aktif' },
    { value: 'inactive', label: 'Nonaktif' },
];

const accountStatusOptions: SelectOption[] = [
    { value: 'active', label: 'Aktif (Diizinkan Login)' },
    { value: 'inactive', label: 'Nonaktif (Diblokir Login)' },
];

const hasActiveFilters = computed(
    () => filterSearch.value.trim() !== '' || filterRole.value !== '' || filterStatus.value !== '',
);

function visitUsers(overrides: {
    page?: number;
    per_page?: number;
    search?: string;
    role?: string;
    status?: string;
}): void {
    const query: Record<string, string | number> = {
        per_page: overrides.per_page ?? props.filters.per_page,
    };

    const nextSearch = (overrides.search ?? filterSearch.value).trim();
    const nextRole = overrides.role ?? filterRole.value;
    const nextStatus = overrides.status ?? filterStatus.value;

    if (nextSearch !== '') {
        query.search = nextSearch;
    }

    if (nextRole !== '') {
        query.role = nextRole;
    }

    if (nextStatus !== '') {
        query.status = nextStatus;
    }

    if (overrides.page && overrides.page > 1) {
        query.page = overrides.page;
    }

    isLoadingTable.value = true;
    router.get(
        usersIndexAction.url({ query }),
        {},
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
            onFinish: () => {
                isLoadingTable.value = false;
            },
        },
    );
}

function handleSearchInput(nextValue: string | number | null | undefined): void {
    filterSearch.value = String(nextValue ?? '');

    if (searchTimer !== null) {
        clearTimeout(searchTimer);
    }

    searchTimer = setTimeout(() => {
        visitUsers({ page: 1 });
    }, 300);
}

function handleRoleFilterChange(nextValue: string | number | null | undefined): void {
    filterRole.value = String(nextValue ?? '');
    visitUsers({ page: 1, role: filterRole.value });
}

function handleStatusFilterChange(nextValue: string | number | null | undefined): void {
    filterStatus.value = String(nextValue ?? '');
    visitUsers({ page: 1, status: filterStatus.value });
}

function resetFilters(): void {
    if (searchTimer !== null) {
        clearTimeout(searchTimer);
    }

    filterSearch.value = '';
    filterRole.value = '';
    filterStatus.value = '';
    visitUsers({ page: 1, search: '', role: '', status: '' });
}

function handlePageChange(nextPage: number): void {
    visitUsers({ page: nextPage });
}

function handlePerPageChange(nextSize: number): void {
    visitUsers({ page: 1, per_page: nextSize });
}

// Modal & Dialog state
const detailUser = ref<UserAccountItem | null>(null);
const showCreateModal = ref(false);
const editingUser = ref<UserAccountItem | null>(null);
const resetTargetUser = ref<UserAccountItem | null>(null);
const toggleTargetUser = ref<UserAccountItem | null>(null);
const resolveTargetRequest = ref<PasswordResetRequestItem | null>(null);
const actionErrorMessage = ref<string | null>(null);

const createForm = useForm<UserCreateFormData>({
    name: '',
    username: '',
    email: '',
    phone: '',
    role: 'teacher',
    is_active: true,
    password: '',
    password_confirmation: '',
});

const editForm = useForm<UserEditFormData>({
    name: '',
    username: '',
    email: '',
    phone: '',
    role: 'teacher',
    is_active: true,
    reason: '',
});

const resetPasswordForm = useForm<UserResetPasswordFormData>({
    password: '',
    password_confirmation: '',
    reason: '',
    reset_request_id: null,
});

const toggleStatusForm = useForm<{ reason: string }>({
    reason: '',
});

const resolveRequestForm = useForm<{ reason: string }>({
    reason: '',
});

const createStatusProxy = computed<string>({
    get: () => (createForm.is_active ? 'active' : 'inactive'),
    set: (val: string) => {
        createForm.is_active = val === 'active';
    },
});

const editStatusProxy = computed<string>({
    get: () => (editForm.is_active ? 'active' : 'inactive'),
    set: (val: string) => {
        editForm.is_active = val === 'active';
    },
});

const isEditingSelf = computed(
    () => editingUser.value !== null && editingUser.value.id === currentUserId.value,
);

const detailRows = computed<DetailListRow[]>(() => {
    const user = detailUser.value;

    if (!user) {
        return [];
    }

    return [
        { label: 'Nama Lengkap', value: user.name },
        { label: 'Username / NIP / NISN', value: user.username ?? 'Belum ditetapkan' },
        { label: 'Alamat Email', value: user.email },
        { label: 'Nomor Telepon', value: user.phone ?? 'Belum diisi' },
        { label: 'Peran RBAC', value: user.role_label },
        { label: 'Status Akun', value: user.is_active ? 'active' : 'inactive' },
        { label: 'Terdaftar Pada', value: user.created_at ?? '-' },
        { label: 'Diperbarui Terakhir', value: user.updated_at ?? '-' },
    ];
});

function openCreateModal(): void {
    createForm.reset();
    createForm.clearErrors();
    createForm.role = 'teacher';
    createForm.is_active = true;
    showCreateModal.value = true;
}

function closeCreateModal(): void {
    showCreateModal.value = false;
    createForm.clearErrors();
}

function submitCreate(): void {
    createForm.submit(storeUserAction(), {
        preserveScroll: true,
        onSuccess: () => {
            showCreateModal.value = false;
            createForm.reset();
        },
    });
}

function openEditModal(user: UserAccountItem): void {
    editForm.clearErrors();
    editForm.name = user.name;
    editForm.username = user.username ?? '';
    editForm.email = user.email;
    editForm.phone = user.phone ?? '';
    editForm.role = user.role ?? 'student';
    editForm.is_active = user.is_active;
    editForm.reason = '';
    editingUser.value = user;
}

function closeEditModal(): void {
    editingUser.value = null;
    editForm.clearErrors();
}

function submitEdit(): void {
    if (!editingUser.value) {
        return;
    }

    editForm.submit(updateUserAction(editingUser.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            editingUser.value = null;
        },
    });
}

function openResetPasswordModal(user: UserAccountItem, resetRequestId: number | null = null): void {
    resetPasswordForm.reset();
    resetPasswordForm.clearErrors();
    resetPasswordForm.reset_request_id = resetRequestId;
    resetTargetUser.value = user;
}

function openResetFromRequest(req: PasswordResetRequestItem): void {
    if (!req.user) {
        return;
    }

    openResetPasswordModal(
        {
            id: req.user.id,
            name: req.user.name,
            username: req.user.username,
            email: req.user.email,
            phone: null,
            role: req.user.role,
            role_label: req.user.role_label,
            is_active: req.user.is_active,
            initials: req.user.name.slice(0, 2).toUpperCase(),
            created_at: null,
            updated_at: null,
        },
        req.id,
    );
}

function closeResetPasswordModal(): void {
    resetTargetUser.value = null;
    resetPasswordForm.reset();
    resetPasswordForm.clearErrors();
}

function submitResetPassword(): void {
    if (!resetTargetUser.value) {
        return;
    }

    resetPasswordForm.submit(resetPasswordAction(resetTargetUser.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            closeResetPasswordModal();
        },
    });
}

function confirmToggleActive(): void {
    if (!toggleTargetUser.value) {
        return;
    }

    actionErrorMessage.value = null;
    toggleStatusForm.reason = '';
    toggleStatusForm.submit(toggleActiveAction(toggleTargetUser.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            toggleTargetUser.value = null;
        },
        onError: (errors) => {
            toggleTargetUser.value = null;
            actionErrorMessage.value =
                Object.values(errors)[0] ?? 'Status aktif akun tidak dapat diperbarui.';
        },
    });
}

function confirmResolveResetRequest(): void {
    if (!resolveTargetRequest.value) {
        return;
    }

    actionErrorMessage.value = null;
    resolveRequestForm.reason = '';
    resolveRequestForm.submit(resolveResetRequestAction(resolveTargetRequest.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            resolveTargetRequest.value = null;
        },
        onError: (errors) => {
            resolveTargetRequest.value = null;
            actionErrorMessage.value =
                Object.values(errors)[0] ?? 'Permintaan reset sandi gagal ditandai selesai.';
        },
    });
}

function buildUserActions(user: UserAccountItem): ActionMenuItem[] {
    const isSelf = user.id === currentUserId.value;

    return [
        {
            label: 'Detail Akun',
            onClick: () => {
                detailUser.value = user;
            },
        },
        {
            label: 'Edit Akun & Peran',
            onClick: () => openEditModal(user),
        },
        {
            label: 'Reset Kata Sandi',
            onClick: () => openResetPasswordModal(user),
        },
        {
            label: user.is_active ? 'Nonaktifkan Akun' : 'Aktifkan Akun',
            tone: user.is_active ? 'danger' : 'primary',
            divider: true,
            visible: !isSelf,
            onClick: () => {
                toggleTargetUser.value = user;
            },
        },
    ];
}

function buildResetRequestActions(req: PasswordResetRequestItem): ActionMenuItem[] {
    return [
        {
            label: 'Reset Sandi Akun Terkait',
            tone: 'primary',
            visible: req.user !== null,
            onClick: () => openResetFromRequest(req),
        },
        {
            label: 'Tandai Selesai',
            tone: 'danger',
            divider: req.user !== null,
            onClick: () => {
                resolveTargetRequest.value = req;
            },
        },
    ];
}

function handleTabChange(nextTab: string): void {
    activeTab.value = nextTab === 'reset_requests' ? 'reset_requests' : 'accounts';
}
</script>

<template>
    <Head title="Manajemen Akun & RBAC" />

    <AppLayout breadcrumb="Manajemen Akun & RBAC">
        <PageHeader
            title="Manajemen Akun & RBAC"
            subtitle="Kelola pengguna internal 6 peran, reset kata sandi, dan status aktif akun beserta pencatatan Audit Log."
        >
            <template #actions>
                <AppButton variant="primary" @click="openCreateModal">Tambah Akun</AppButton>
            </template>
        </PageHeader>

        <div class="grid-4">
            <KpiCard
                label="Total Akun Internal"
                :value="summary.total"
                sub="Terdaftar di Shared Core"
                sub-tone="muted"
            />
            <KpiCard
                label="Akun Berstatus Aktif"
                :value="summary.active"
                sub="Diizinkan login sistem"
                sub-tone="emerald"
            />
            <KpiCard
                label="Akun Nonaktif"
                :value="summary.inactive"
                sub="Diblokir otomatis saat login"
                :sub-tone="summary.inactive > 0 ? 'danger' : 'muted'"
            />
            <KpiCard
                label="Antrean Lupa Sandi"
                :value="summary.pending_resets"
                sub="Permintaan berstatus pending"
                :sub-tone="summary.pending_resets > 0 ? 'warn' : 'muted'"
            />
        </div>

        <AppAlert
            v-if="actionErrorMessage"
            tone="danger"
            title="Tindakan Tidak Dapat Diproses"
            dismissible
            @dismiss="actionErrorMessage = null"
        >
            {{ actionErrorMessage }}
        </AppAlert>

        <AppAlert
            v-if="summary.pending_resets > 0 && activeTab !== 'reset_requests'"
            tone="warning"
            title="Ada permintaan bantuan lupa kata sandi yang menunggu tindak lanjut"
        >
            <div class="flex flex-wrap items-center justify-between gap-2.5 pt-0.5">
                <span>
                    Terdapat <strong>{{ summary.pending_resets }}</strong> permintaan lupa kata
                    sandi dari layar login. Reset kata sandi akan otomatis menandai antrean selesai.
                </span>
                <AppButton size="sm" variant="secondary" @click="activeTab = 'reset_requests'">
                    Lihat Antrean ({{ summary.pending_resets }})
                </AppButton>
            </div>
        </AppAlert>

        <AppCard>
            <div class="mb-4">
                <TabBar
                    :tabs="tabs"
                    :model-value="activeTab"
                    @update:model-value="handleTabChange"
                />
            </div>

            <DataTable
                v-if="activeTab === 'accounts'"
                :loading="isLoadingTable"
                :is-empty="users.data.length === 0"
                :colspan="6"
            >
                <template #filters>
                    <div class="flex flex-1 flex-wrap items-center gap-2">
                        <div class="min-w-[220px] flex-1 sm:max-w-[300px]">
                            <AppInput
                                id="users-search"
                                :model-value="filterSearch"
                                type="search"
                                placeholder="Cari nama, email, NIP, atau NISN..."
                                @update:model-value="handleSearchInput"
                                @keyup.enter="visitUsers({ page: 1 })"
                            />
                        </div>

                        <div class="w-full sm:w-[190px]">
                            <AppSelect
                                id="users-role-filter"
                                :model-value="filterRole"
                                :options="roleFilterOptions"
                                @update:model-value="handleRoleFilterChange"
                            />
                        </div>

                        <div class="w-full sm:w-[160px]">
                            <AppSelect
                                id="users-status-filter"
                                :model-value="filterStatus"
                                :options="statusFilterOptions"
                                @update:model-value="handleStatusFilterChange"
                            />
                        </div>

                        <AppButton
                            v-if="hasActiveFilters"
                            size="sm"
                            variant="outline"
                            @click="resetFilters"
                        >
                            Reset Filter
                        </AppButton>
                    </div>

                    <AppBadge tone="slate">{{ users.meta.total }} akun</AppBadge>
                </template>

                <template #head>
                    <tr>
                        <th>Pengguna</th>
                        <th>Username / NIP / NISN</th>
                        <th>Email &amp; Kontak</th>
                        <th>Peran RBAC</th>
                        <th>Status</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </template>

                <template #body>
                    <tr v-for="user in users.data" :key="user.id">
                        <td>
                            <div class="flex items-center gap-2.5">
                                <span
                                    class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-emerald-100 text-[11px] font-bold text-emerald-800"
                                >
                                    {{ user.initials }}
                                </span>
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="font-semibold text-slate-900">
                                            {{ user.name }}
                                        </span>
                                        <AppBadge
                                            v-if="user.id === currentUserId"
                                            size="sm"
                                            tone="blue"
                                        >
                                            Anda
                                        </AppBadge>
                                    </div>
                                </div>
                            </div>
                        </td>

                        <td>
                            <code
                                v-if="user.username"
                                class="rounded bg-slate-100 px-1.5 py-0.5 font-mono text-xs text-slate-800"
                            >
                                {{ user.username }}
                            </code>
                            <span v-else class="text-xs text-slate-400">—</span>
                        </td>

                        <td>
                            <div class="text-[13px] font-medium text-slate-800">
                                {{ user.email }}
                            </div>
                            <div class="text-[11.5px] text-slate-500">
                                {{ user.phone ?? 'No. telepon belum diisi' }}
                            </div>
                        </td>

                        <td>
                            <AppBadge :tone="user.role ? ROLE_BADGE_TONES[user.role] : 'slate'">
                                {{ user.role_label }}
                            </AppBadge>
                        </td>

                        <td>
                            <StatusBadge
                                :status="user.is_active ? 'active' : 'inactive'"
                                domain="academic"
                            />
                        </td>

                        <td class="text-right">
                            <ActionMenu :items="buildUserActions(user)" />
                        </td>
                    </tr>
                </template>

                <template #empty>
                    <EmptyState
                        title="Tidak ada akun pengguna yang cocok"
                        subtitle="Ubah kata kunci pencarian atau pilih ulang filter peran/status."
                        :show-reset="hasActiveFilters"
                        @reset="resetFilters"
                    />
                </template>

                <template #footer>
                    <AppPagination
                        :total="users.meta.total"
                        :from="users.meta.from"
                        :to="users.meta.to"
                        :current-page="users.meta.current_page"
                        :last-page="users.meta.last_page"
                        :per-page="users.meta.per_page"
                        @page-change="handlePageChange"
                        @per-page-change="handlePerPageChange"
                    />
                </template>
            </DataTable>

            <DataTable v-else :is-empty="pendingResetRequests.length === 0" :colspan="5">
                <template #head>
                    <tr>
                        <th>Pengenal Input</th>
                        <th>Akun Cocok</th>
                        <th>Catatan Pemohon</th>
                        <th>Diajukan Pada</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </template>

                <template #body>
                    <tr v-for="req in pendingResetRequests" :key="req.id">
                        <td>
                            <code
                                class="rounded bg-slate-100 px-1.5 py-0.5 font-mono text-xs text-slate-800"
                            >
                                {{ req.identifier }}
                            </code>
                        </td>

                        <td>
                            <template v-if="req.user">
                                <div class="font-semibold text-slate-900">
                                    {{ req.user.name }}
                                </div>
                                <div class="mt-0.5 flex flex-wrap items-center gap-1.5 text-xs">
                                    <AppBadge size="sm" tone="blue">
                                        {{ req.user.role_label }}
                                    </AppBadge>
                                    <StatusBadge
                                        size="sm"
                                        :status="req.user.is_active ? 'active' : 'inactive'"
                                        domain="academic"
                                    />
                                </div>
                            </template>
                            <span v-else class="text-xs font-medium text-amber-700">
                                Tidak ditemukan di tabel users (kemungkinan salah ketik)
                            </span>
                        </td>

                        <td>
                            <span class="text-[12.5px] text-slate-600">
                                {{ req.note ?? '—' }}
                            </span>
                        </td>

                        <td>
                            <span class="text-xs text-slate-500">
                                {{ req.created_at ?? '-' }}
                            </span>
                        </td>

                        <td class="text-right">
                            <ActionMenu :items="buildResetRequestActions(req)" />
                        </td>
                    </tr>
                </template>

                <template #empty>
                    <EmptyState
                        title="Antrean reset kata sandi kosong"
                        subtitle="Belum ada permintaan bantuan lupa sandi berstatus pending."
                        :show-reset="false"
                    />
                </template>
            </DataTable>
        </AppCard>

        <!-- Detail Akun Modal -->
        <AppModal
            :open="detailUser !== null"
            title="Detail Akun Pengguna"
            @close="detailUser = null"
        >
            <DetailList :rows="detailRows">
                <template #value="{ row }">
                    <StatusBadge
                        v-if="row.label === 'Status Akun'"
                        :status="String(row.value ?? 'inactive')"
                        domain="academic"
                    />
                    <AppBadge
                        v-else-if="row.label === 'Peran RBAC'"
                        :tone="detailUser?.role ? ROLE_BADGE_TONES[detailUser.role] : 'slate'"
                    >
                        {{ row.value }}
                    </AppBadge>
                    <code
                        v-else-if="row.label === 'Username / NIP / NISN'"
                        class="rounded bg-slate-100 px-1.5 py-0.5 font-mono text-xs text-slate-800"
                    >
                        {{ row.value }}
                    </code>
                    <span v-else>{{ row.value ?? '-' }}</span>
                </template>
            </DetailList>

            <template #footer>
                <AppButton variant="outline" @click="detailUser = null">Tutup</AppButton>
            </template>
        </AppModal>

        <!-- Create Akun Modal -->
        <AppModal
            :open="showCreateModal"
            title="Tambah Akun Internal Baru"
            wide
            @close="closeCreateModal"
        >
            <form
                id="create-user-form"
                class="flex flex-col gap-3.5"
                @submit.prevent="submitCreate"
            >
                <div class="grid-2">
                    <FormField
                        label="Nama Lengkap"
                        for="create-name"
                        :error="createForm.errors.name"
                        required
                    >
                        <AppInput
                            id="create-name"
                            v-model="createForm.name"
                            type="text"
                            placeholder="Nama lengkap pengguna"
                            :has-error="Boolean(createForm.errors.name)"
                            required
                        />
                    </FormField>

                    <FormField
                        label="Username / NIP / NISN"
                        for="create-username"
                        :error="createForm.errors.username"
                        hint="Opsional — diisi NIP atau NISN untuk login non-email."
                    >
                        <AppInput
                            id="create-username"
                            v-model="createForm.username"
                            type="text"
                            placeholder="Contoh: 198501012010011001"
                            :has-error="Boolean(createForm.errors.username)"
                        />
                    </FormField>
                </div>

                <div class="grid-2">
                    <FormField
                        label="Alamat Email"
                        for="create-email"
                        :error="createForm.errors.email"
                        required
                    >
                        <AppInput
                            id="create-email"
                            v-model="createForm.email"
                            type="email"
                            placeholder="nama@maalislamiyah.sch.id"
                            :has-error="Boolean(createForm.errors.email)"
                            required
                        />
                    </FormField>

                    <FormField
                        label="Nomor Telepon"
                        for="create-phone"
                        :error="createForm.errors.phone"
                    >
                        <AppInput
                            id="create-phone"
                            v-model="createForm.phone"
                            type="tel"
                            placeholder="08xxxxxxxxxx"
                            :has-error="Boolean(createForm.errors.phone)"
                        />
                    </FormField>
                </div>

                <div class="grid-2">
                    <FormField
                        label="Peran RBAC (Role Tunggal)"
                        for="create-role"
                        :error="createForm.errors.role"
                        required
                    >
                        <AppSelect
                            id="create-role"
                            v-model="createForm.role"
                            :options="roleOptions"
                            :has-error="Boolean(createForm.errors.role)"
                            required
                        />
                    </FormField>

                    <FormField
                        label="Status Awal Akun"
                        for="create-status"
                        :error="createForm.errors.is_active"
                    >
                        <AppSelect
                            id="create-status"
                            v-model="createStatusProxy"
                            :options="accountStatusOptions"
                        />
                    </FormField>
                </div>

                <div class="grid-2">
                    <FormField
                        label="Kata Sandi Awal"
                        for="create-password"
                        :error="createForm.errors.password"
                        hint="Minimal 8 karakter."
                        required
                    >
                        <AppInput
                            id="create-password"
                            v-model="createForm.password"
                            type="password"
                            autocomplete="new-password"
                            placeholder="Minimal 8 karakter"
                            :has-error="Boolean(createForm.errors.password)"
                            required
                        />
                    </FormField>

                    <FormField
                        label="Konfirmasi Kata Sandi"
                        for="create-password-confirmation"
                        :error="createForm.errors.password_confirmation"
                        required
                    >
                        <AppInput
                            id="create-password-confirmation"
                            v-model="createForm.password_confirmation"
                            type="password"
                            autocomplete="new-password"
                            placeholder="Ulangi kata sandi awal"
                            :has-error="Boolean(createForm.errors.password_confirmation)"
                            required
                        />
                    </FormField>
                </div>
            </form>

            <template #footer>
                <AppButton
                    variant="outline"
                    :disabled="createForm.processing"
                    @click="closeCreateModal"
                >
                    Batal
                </AppButton>
                <AppButton
                    type="submit"
                    form="create-user-form"
                    variant="primary"
                    :loading="createForm.processing"
                >
                    Simpan Akun Baru
                </AppButton>
            </template>
        </AppModal>

        <!-- Edit Akun & RBAC Modal -->
        <AppModal
            :open="editingUser !== null"
            title="Edit Akun & Peran RBAC"
            wide
            @close="closeEditModal"
        >
            <form id="edit-user-form" class="flex flex-col gap-3.5" @submit.prevent="submitEdit">
                <AppAlert v-if="isEditingSelf" tone="info">
                    Anda sedang menyunting akun sendiri: perubahan peran Admin dan penonaktifan akun
                    dikunci untuk mencegah terkunci dari sistem.
                </AppAlert>

                <div class="grid-2">
                    <FormField
                        label="Nama Lengkap"
                        for="edit-name"
                        :error="editForm.errors.name"
                        required
                    >
                        <AppInput
                            id="edit-name"
                            v-model="editForm.name"
                            type="text"
                            :has-error="Boolean(editForm.errors.name)"
                            required
                        />
                    </FormField>

                    <FormField
                        label="Username / NIP / NISN"
                        for="edit-username"
                        :error="editForm.errors.username"
                    >
                        <AppInput
                            id="edit-username"
                            v-model="editForm.username"
                            type="text"
                            placeholder="Opsional (NIP / NISN)"
                            :has-error="Boolean(editForm.errors.username)"
                        />
                    </FormField>
                </div>

                <div class="grid-2">
                    <FormField
                        label="Alamat Email"
                        for="edit-email"
                        :error="editForm.errors.email"
                        required
                    >
                        <AppInput
                            id="edit-email"
                            v-model="editForm.email"
                            type="email"
                            :has-error="Boolean(editForm.errors.email)"
                            required
                        />
                    </FormField>

                    <FormField
                        label="Nomor Telepon"
                        for="edit-phone"
                        :error="editForm.errors.phone"
                    >
                        <AppInput
                            id="edit-phone"
                            v-model="editForm.phone"
                            type="tel"
                            placeholder="08xxxxxxxxxx"
                            :has-error="Boolean(editForm.errors.phone)"
                        />
                    </FormField>
                </div>

                <div class="grid-2">
                    <FormField
                        label="Peran RBAC (Role Tunggal)"
                        for="edit-role"
                        :error="editForm.errors.role"
                        required
                    >
                        <AppSelect
                            id="edit-role"
                            v-model="editForm.role"
                            :options="roleOptions"
                            :disabled="isEditingSelf"
                            :has-error="Boolean(editForm.errors.role)"
                            required
                        />
                    </FormField>

                    <FormField
                        label="Status Akun"
                        for="edit-status"
                        :error="editForm.errors.is_active"
                    >
                        <AppSelect
                            id="edit-status"
                            v-model="editStatusProxy"
                            :options="accountStatusOptions"
                            :disabled="isEditingSelf"
                            :has-error="Boolean(editForm.errors.is_active)"
                        />
                    </FormField>
                </div>

                <FormField
                    label="Catatan / Alasan Perubahan (Audit Log)"
                    for="edit-reason"
                    :error="editForm.errors.reason"
                >
                    <AppInput
                        id="edit-reason"
                        v-model="editForm.reason"
                        type="text"
                        placeholder="Opsional — mis. Mutasi tugas bendahara semester baru"
                        :has-error="Boolean(editForm.errors.reason)"
                    />
                </FormField>
            </form>

            <template #footer>
                <AppButton
                    variant="outline"
                    :disabled="editForm.processing"
                    @click="closeEditModal"
                >
                    Batal
                </AppButton>
                <AppButton
                    type="submit"
                    form="edit-user-form"
                    variant="primary"
                    :loading="editForm.processing"
                >
                    Simpan Perubahan
                </AppButton>
            </template>
        </AppModal>

        <!-- Reset Kata Sandi Modal -->
        <AppModal
            :open="resetTargetUser !== null"
            :title="`Reset Kata Sandi: ${resetTargetUser?.name ?? ''}`"
            @close="closeResetPasswordModal"
        >
            <form
                id="reset-password-form"
                class="flex flex-col gap-3.5"
                @submit.prevent="submitResetPassword"
            >
                <AppAlert tone="warning">
                    Kata sandi lama akan diganti seketika, token pengingat sesi (<em
                        >remember token</em
                    >) lama dicabut, dan tindakan ini dicatat ke Audit Log.
                </AppAlert>

                <FormField
                    label="Kata Sandi Baru Sementara"
                    for="reset-password-input"
                    :error="resetPasswordForm.errors.password"
                    hint="Minimal 8 karakter."
                    required
                >
                    <AppInput
                        id="reset-password-input"
                        v-model="resetPasswordForm.password"
                        type="password"
                        autocomplete="new-password"
                        placeholder="Minimal 8 karakter"
                        :has-error="Boolean(resetPasswordForm.errors.password)"
                        required
                    />
                </FormField>

                <FormField
                    label="Konfirmasi Kata Sandi Baru"
                    for="reset-password-confirm-input"
                    :error="resetPasswordForm.errors.password_confirmation"
                    required
                >
                    <AppInput
                        id="reset-password-confirm-input"
                        v-model="resetPasswordForm.password_confirmation"
                        type="password"
                        autocomplete="new-password"
                        placeholder="Ulangi kata sandi baru"
                        :has-error="Boolean(resetPasswordForm.errors.password_confirmation)"
                        required
                    />
                </FormField>

                <FormField
                    label="Catatan Alasan (Audit Log)"
                    for="reset-password-reason"
                    :error="resetPasswordForm.errors.reason"
                >
                    <AppInput
                        id="reset-password-reason"
                        v-model="resetPasswordForm.reason"
                        type="text"
                        placeholder="Opsional — mis. Permintaan verifikasi tatap muka di ruang Admin"
                        :has-error="Boolean(resetPasswordForm.errors.reason)"
                    />
                </FormField>
            </form>

            <template #footer>
                <AppButton
                    variant="outline"
                    :disabled="resetPasswordForm.processing"
                    @click="closeResetPasswordModal"
                >
                    Batal
                </AppButton>
                <AppButton
                    type="submit"
                    form="reset-password-form"
                    variant="primary"
                    :loading="resetPasswordForm.processing"
                >
                    Terapkan Kata Sandi Baru
                </AppButton>
            </template>
        </AppModal>

        <!-- Confirm Toggle Active Dialog -->
        <ConfirmDialog
            :open="toggleTargetUser !== null"
            :title="
                toggleTargetUser?.is_active
                    ? 'Nonaktifkan Akun Pengguna?'
                    : 'Aktifkan Kembali Akun?'
            "
            :message="
                toggleTargetUser?.is_active
                    ? `Akun ${toggleTargetUser.name} (${toggleTargetUser.email}) akan langsung diblokir saat login maupun saat mengakses rute internal. Tindakan ini dicatat ke Audit Log.`
                    : `Akun ${toggleTargetUser?.name ?? ''} (${toggleTargetUser?.email ?? ''}) akan diaktifkan kembali sehingga dapat masuk ke sistem.`
            "
            :confirm-label="toggleTargetUser?.is_active ? 'Ya, Nonaktifkan' : 'Ya, Aktifkan Akun'"
            :tone="toggleTargetUser?.is_active ? 'danger' : 'primary'"
            :loading="toggleStatusForm.processing"
            @cancel="toggleTargetUser = null"
            @confirm="confirmToggleActive"
        />

        <!-- Confirm Resolve Orphan Reset Request Dialog -->
        <ConfirmDialog
            :open="resolveTargetRequest !== null"
            title="Tandai Permintaan Selesai?"
            :message="`Permintaan lupa sandi untuk '${resolveTargetRequest?.identifier ?? ''}' akan dipindahkan ke status selesai dan dicatat di Audit Log.`"
            confirm-label="Ya, Tandai Selesai"
            tone="danger"
            :loading="resolveRequestForm.processing"
            @cancel="resolveTargetRequest = null"
            @confirm="confirmResolveResetRequest"
        />
    </AppLayout>
</template>
