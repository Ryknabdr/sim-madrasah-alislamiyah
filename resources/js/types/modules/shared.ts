export type InternalRole =
    | 'admin'
    | 'tu'
    | 'headmaster'
    | 'treasurer'
    | 'teacher'
    | 'student';

export interface AuthUser {
    id: number;
    name: string;
    username: string | null;
    email: string;
    phone: string | null;
    role: InternalRole;
    initials: string;
}

export interface FlashMessages {
    success?: string;
    error?: string;
    warning?: string;
    info?: string;
}

export interface SharedPageProps {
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
