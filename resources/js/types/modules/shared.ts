export type InternalRole = 'admin' | 'tu' | 'headmaster' | 'treasurer' | 'teacher' | 'student';

export const INTERNAL_ROLE_LABELS: Record<InternalRole, string> = {
    admin: 'Admin',
    tu: 'Tata Usaha',
    headmaster: 'Kepala Madrasah',
    treasurer: 'Bendahara',
    teacher: 'Guru',
    student: 'Siswa / Wali',
};

export interface AuthUser {
    id: number;
    name: string;
    username: string | null;
    email: string;
    phone: string | null;
    role: InternalRole | null;
    initials: string;
}

export interface FlashMessages {
    success?: string | null;
    error?: string | null;
    warning?: string | null;
    info?: string | null;
}

export interface SharedPageProps {
    [key: string]: unknown;
    auth: {
        user: AuthUser | null;
        role: InternalRole | null;
        permissions: string[];
    };
    flash: FlashMessages;
    school: {
        name: string;
        npsn: string;
        checkInTime: string;
        checkOutTime: string;
    };
    activePeriod: {
        id: number;
        name: string;
        semester: 'ganjil' | 'genap';
    } | null;
}

export interface LoginFormData {
    identifier: string;
    password: string;
    remember: boolean;
}

export interface PasswordResetRequestFormData {
    identifier: string;
    note: string;
}

export interface ForbiddenPageProps {
    status: number;
    message: string;
}

export type AuditModuleName = 'core' | 'academic' | 'attendance' | 'finance' | 'public';

export interface AuditLogEntry {
    id: number;
    user_id: number | null;
    module: AuditModuleName;
    action: string;
    target_type: string;
    target_id: number | null;
    old_values: Record<string, unknown> | null;
    new_values: Record<string, unknown> | null;
    reason: string | null;
    ip_address: string | null;
    created_at: string;
    user?: Pick<AuthUser, 'id' | 'name'> | null;
}

export interface UserAccountItem {
    id: number;
    name: string;
    username: string | null;
    email: string;
    phone: string | null;
    role: InternalRole | null;
    role_label: string;
    is_active: boolean;
    initials: string;
    created_at: string | null;
    updated_at: string | null;
}

export interface PasswordResetRequestItem {
    id: number;
    identifier: string;
    note: string | null;
    user_id: number | null;
    status: 'pending' | 'resolved';
    created_at: string | null;
    user: Pick<
        UserAccountItem,
        'id' | 'name' | 'username' | 'email' | 'role' | 'role_label' | 'is_active'
    > | null;
}

export interface ProfilePageProps {
    profile: UserAccountItem;
}

export interface AdminUsersFilterState {
    search: string;
    role: InternalRole | '';
    status: 'active' | 'inactive' | '';
    per_page: number;
}

export interface AdminUsersSummary {
    total: number;
    active: number;
    inactive: number;
    pending_resets: number;
}

export interface AdminUsersPageProps {
    users: {
        data: UserAccountItem[];
        meta: PaginationMeta;
    };
    filters: AdminUsersFilterState;
    summary: AdminUsersSummary;
    pendingResetRequests: PasswordResetRequestItem[];
    roleOptions: SelectOption[];
}

export interface ProfileUpdateFormData {
    name: string;
    email: string;
    phone: string;
}

export interface ProfilePasswordFormData {
    current_password: string;
    password: string;
    password_confirmation: string;
}

export interface UserCreateFormData {
    name: string;
    username: string;
    email: string;
    phone: string;
    role: InternalRole;
    is_active: boolean;
    password: string;
    password_confirmation: string;
}

export interface UserEditFormData {
    name: string;
    username: string;
    email: string;
    phone: string;
    role: InternalRole;
    is_active: boolean;
    reason: string;
}

export interface UserResetPasswordFormData {
    password: string;
    password_confirmation: string;
    reason: string;
    reset_request_id: number | null;
}

export interface SchoolSettingsData {
    school_name: string;
    npsn: string;
    address: string;
    email: string;
    phone: string;
    visi: string;
    misi: string;
    school_latitude: string;
    school_longitude: string;
    geofence_radius_meters: number | string;
    max_gps_accuracy_meters: number | string;
    check_in_time: string;
    check_out_time: string;
    gate_qr_token: string;
}

export interface SchoolSettingsFormData extends SchoolSettingsData {
    reason: string;
}

export interface SchoolSettingsDefaultsData {
    school_latitude: string;
    school_longitude: string;
    geofence_radius_meters: number;
    max_gps_accuracy_meters: number;
    check_in_time: string;
    check_out_time: string;
}

export interface SchoolSettingsLastUpdatedData {
    at: string | null;
    by: string | null;
}

export interface SettingsGeofencePageProps {
    settings: SchoolSettingsData;
    defaults: SchoolSettingsDefaultsData;
    lastUpdated: SchoolSettingsLastUpdatedData;
}

export type ButtonVariant = 'primary' | 'secondary' | 'outline' | 'danger' | 'link';
export type ButtonSize = 'sm' | 'md';
export type BadgeTone = 'emerald' | 'amber' | 'rose' | 'blue' | 'slate';
export type AlertTone = 'info' | 'success' | 'warning' | 'danger' | 'warn' | 'error';
export type ToastType = 'success' | 'error' | 'warning' | 'info';
export type KpiSubTone = 'emerald' | 'warn' | 'danger' | 'muted';
export type StatusBadgeDomain =
    'academic' | 'attendance' | 'method' | 'finance' | 'publish' | 'news';

export interface SelectOption {
    value: string | number;
    label: string;
    disabled?: boolean;
}

export interface ActionMenuItem {
    label: string;
    icon?: string;
    tone?: 'default' | 'primary' | 'danger';
    divider?: boolean;
    visible?: boolean;
    onClick: () => void;
}

export interface DetailListRow {
    label: string;
    value?: string | number | null;
}

export interface TabItem {
    key: string;
    label: string;
    count?: number | string;
}

export interface PaginationMeta {
    total: number;
    from: number;
    to: number;
    current_page: number;
    last_page: number;
    per_page: number;
}

export interface NavItem {
    id: string;
    label: string;
    href: string | null;
    permission?: string;
    icon?: string;
    matchPrefixes?: string[];
    badge?: string;
}

export interface NavGroup {
    group: string;
    items: NavItem[];
}

export interface ToastItem {
    id: number;
    type: ToastType;
    message: string;
}
