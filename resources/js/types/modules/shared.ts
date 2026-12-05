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
    success?: string;
    error?: string;
    warning?: string;
    info?: string;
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
