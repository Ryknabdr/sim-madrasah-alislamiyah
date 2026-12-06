<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { computed, watch } from 'vue';
import {
    update as updateProfileAction,
    updatePassword as updatePasswordAction,
} from '@/actions/App/Core/AuthRbac/Http/Controllers/ProfileController';
import {
    AppAlert,
    AppBadge,
    AppButton,
    AppCard,
    AppInput,
    AppLayout,
    DetailList,
    FormField,
    PageHeader,
    StatusBadge,
} from '@/components/design-system';
import type {
    DetailListRow,
    ProfilePageProps,
    ProfilePasswordFormData,
    ProfileUpdateFormData,
} from '@/types';

const props = defineProps<ProfilePageProps>();

const profileForm = useForm<ProfileUpdateFormData>({
    name: props.profile.name,
    email: props.profile.email,
    phone: props.profile.phone ?? '',
});

function syncProfileForm(): void {
    profileForm.name = props.profile.name;
    profileForm.email = props.profile.email;
    profileForm.phone = props.profile.phone ?? '';
}

watch(() => props.profile, syncProfileForm, { deep: true });

const passwordForm = useForm<ProfilePasswordFormData>({
    current_password: '',
    password: '',
    password_confirmation: '',
});

const accountSummaryRows = computed<DetailListRow[]>(() => [
    { label: 'Nama Lengkap', value: props.profile.name },
    { label: 'Username / NIP / NISN', value: props.profile.username ?? 'Belum ditetapkan' },
    { label: 'Alamat Email', value: props.profile.email },
    { label: 'Nomor Telepon', value: props.profile.phone ?? 'Belum diisi' },
    { label: 'Peran RBAC', value: props.profile.role_label },
    { label: 'Status Akun', value: props.profile.is_active ? 'active' : 'inactive' },
    { label: 'Diperbarui Terakhir', value: props.profile.updated_at ?? '-' },
]);

function submitProfile(): void {
    profileForm.submit(updateProfileAction(), {
        preserveScroll: true,
        onSuccess: () => {
            syncProfileForm();
        },
    });
}

function submitPassword(): void {
    passwordForm.submit(updatePasswordAction(), {
        preserveScroll: true,
        onSuccess: () => {
            passwordForm.reset();
        },
        onError: () => {
            passwordForm.reset('current_password', 'password', 'password_confirmation');
        },
    });
}
</script>

<template>
    <Head title="Profil & Kata Sandi Saya" />

    <AppLayout breadcrumb="Profil & Password Saya">
        <PageHeader
            title="Profil & Kata Sandi Saya"
            subtitle="Perbarui informasi kontak pribadi dan keamanan kata sandi akun internal Anda."
        >
            <template #actions>
                <AppBadge tone="emerald">{{ profile.role_label }}</AppBadge>
                <StatusBadge
                    :status="profile.is_active ? 'active' : 'inactive'"
                    domain="academic"
                />
            </template>
        </PageHeader>

        <AppCard
            title="Ringkasan Identitas Akun"
            subtitle="Pengenal login (Username/NIP/NISN) dan peran RBAC dikelola terpusat oleh Admin atau Tata Usaha."
        >
            <template #actions>
                <AppBadge tone="blue">{{ profile.initials }}</AppBadge>
            </template>

            <DetailList :rows="accountSummaryRows">
                <template #value="{ row }">
                    <StatusBadge
                        v-if="row.label === 'Status Akun'"
                        :status="String(row.value ?? 'inactive')"
                        domain="academic"
                    />
                    <AppBadge v-else-if="row.label === 'Peran RBAC'" tone="emerald">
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
        </AppCard>

        <div class="grid-2">
            <AppCard
                title="Informasi Kontak & Nama"
                subtitle="Nama tampilan, email login, dan nomor telepon yang dapat dihubungi."
            >
                <form class="flex flex-col gap-4" @submit.prevent="submitProfile">
                    <FormField
                        label="Nama Lengkap"
                        for="profile-name"
                        :error="profileForm.errors.name"
                        required
                    >
                        <AppInput
                            id="profile-name"
                            v-model="profileForm.name"
                            type="text"
                            autocomplete="name"
                            placeholder="Nama lengkap beserta gelar bila ada"
                            :has-error="Boolean(profileForm.errors.name)"
                            required
                        />
                    </FormField>

                    <FormField
                        label="Username / NIP / NISN"
                        for="profile-username-readonly"
                        hint="Pengenal login akademik disinkronkan dari Data Induk / Admin RBAC."
                    >
                        <AppInput
                            id="profile-username-readonly"
                            :model-value="profile.username ?? 'Belum ditetapkan'"
                            type="text"
                            disabled
                            readonly
                        />
                    </FormField>

                    <FormField
                        label="Alamat Email"
                        for="profile-email"
                        :error="profileForm.errors.email"
                        required
                    >
                        <AppInput
                            id="profile-email"
                            v-model="profileForm.email"
                            type="email"
                            autocomplete="email"
                            placeholder="nama@maalislamiyah.sch.id"
                            :has-error="Boolean(profileForm.errors.email)"
                            required
                        />
                    </FormField>

                    <FormField
                        label="Nomor Telepon / WhatsApp"
                        for="profile-phone"
                        :error="profileForm.errors.phone"
                        hint="Opsional — digunakan untuk kontak darurat madrasah."
                    >
                        <AppInput
                            id="profile-phone"
                            v-model="profileForm.phone"
                            type="tel"
                            autocomplete="tel"
                            placeholder="08xxxxxxxxxx"
                            :has-error="Boolean(profileForm.errors.phone)"
                        />
                    </FormField>

                    <div class="flex items-center justify-end pt-1">
                        <AppButton
                            type="submit"
                            variant="primary"
                            :loading="profileForm.processing"
                        >
                            Simpan Perubahan Profil
                        </AppButton>
                    </div>
                </form>
            </AppCard>

            <AppCard
                title="Keamanan Kata Sandi"
                subtitle="Ganti kata sandi akun Anda secara berkala dengan kombinasi minimal 8 karakter."
            >
                <form class="flex flex-col gap-4" @submit.prevent="submitPassword">
                    <AppAlert tone="info">
                        Demi keamanan akun, masukkan kata sandi yang sedang berlaku sebelum
                        menetapkan kata sandi baru.
                    </AppAlert>

                    <FormField
                        label="Kata Sandi Saat Ini"
                        for="current-password"
                        :error="passwordForm.errors.current_password"
                        required
                    >
                        <AppInput
                            id="current-password"
                            v-model="passwordForm.current_password"
                            type="password"
                            autocomplete="current-password"
                            placeholder="Masukkan kata sandi saat ini"
                            :has-error="Boolean(passwordForm.errors.current_password)"
                            required
                        />
                    </FormField>

                    <FormField
                        label="Kata Sandi Baru"
                        for="new-password"
                        :error="passwordForm.errors.password"
                        hint="Minimal 8 karakter."
                        required
                    >
                        <AppInput
                            id="new-password"
                            v-model="passwordForm.password"
                            type="password"
                            autocomplete="new-password"
                            placeholder="Minimal 8 karakter"
                            :has-error="Boolean(passwordForm.errors.password)"
                            required
                        />
                    </FormField>

                    <FormField
                        label="Konfirmasi Kata Sandi Baru"
                        for="new-password-confirmation"
                        :error="passwordForm.errors.password_confirmation"
                        required
                    >
                        <AppInput
                            id="new-password-confirmation"
                            v-model="passwordForm.password_confirmation"
                            type="password"
                            autocomplete="new-password"
                            placeholder="Ulangi kata sandi baru"
                            :has-error="Boolean(passwordForm.errors.password_confirmation)"
                            required
                        />
                    </FormField>

                    <div class="flex items-center justify-end pt-1">
                        <AppButton
                            type="submit"
                            variant="secondary"
                            :loading="passwordForm.processing"
                        >
                            Perbarui Kata Sandi
                        </AppButton>
                    </div>
                </form>
            </AppCard>
        </div>
    </AppLayout>
</template>
