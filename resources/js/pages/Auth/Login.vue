<script setup lang="ts">
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { store as submitLogin } from '@/actions/App/Core/AuthRbac/Http/Controllers/LoginController';
import PasswordResetModal from '@/components/auth/PasswordResetModal.vue';
import {
    AppAlert,
    AppButton,
    AppCard,
    AppCheckbox,
    AppInput,
    BrandEmblem,
    FormField,
} from '@/components/design-system';
import { home } from '@/routes';
import type { LoginFormData, SharedPageProps } from '@/types';

const page = usePage<SharedPageProps>();
const showResetModal = ref(false);

const hasFlash = computed(() =>
    Boolean(
        page.props.flash.success ||
        page.props.flash.error ||
        page.props.flash.warning ||
        page.props.flash.info,
    ),
);

const form = useForm<LoginFormData>({
    identifier: '',
    password: '',
    remember: false,
});

function submit(): void {
    form.submit(submitLogin(), {
        onFinish: () => {
            form.reset('password');
        },
    });
}
</script>

<template>
    <Head title="Masuk Sistem" />

    <div
        class="flex min-h-screen flex-col items-center justify-center bg-slate-50 px-4 py-8 sm:px-6"
    >
        <AppCard spacious class="w-full max-w-md">
            <div class="flex items-center gap-3.5">
                <BrandEmblem size="lg" />
                <div class="min-w-0">
                    <p class="text-[11px] font-bold tracking-wider text-emerald-700 uppercase">
                        Portal Terintegrasi
                    </p>
                    <h1 class="truncate text-lg font-bold text-slate-900">
                        {{ page.props.school.name }}
                    </h1>
                    <p class="text-xs text-slate-500">
                        NPSN {{ page.props.school.npsn }} &bull; Jam
                        {{ page.props.school.checkInTime }}&ndash;{{
                            page.props.school.checkOutTime
                        }}
                        WIB
                    </p>
                </div>
            </div>

            <div v-if="hasFlash" class="mt-5 flex flex-col gap-3">
                <AppAlert v-if="page.props.flash.success" tone="success">
                    {{ page.props.flash.success }}
                </AppAlert>

                <AppAlert v-if="page.props.flash.error" tone="danger">
                    {{ page.props.flash.error }}
                </AppAlert>

                <AppAlert v-if="page.props.flash.warning" tone="warning">
                    {{ page.props.flash.warning }}
                </AppAlert>

                <AppAlert v-if="page.props.flash.info" tone="info">
                    {{ page.props.flash.info }}
                </AppAlert>
            </div>

            <form class="mt-5 flex flex-col gap-4" @submit.prevent="submit">
                <FormField
                    label="Email / Username / NIP / NISN"
                    for="identifier"
                    :error="form.errors.identifier"
                >
                    <AppInput
                        id="identifier"
                        v-model="form.identifier"
                        type="text"
                        autocomplete="username"
                        autofocus
                        placeholder="Masukkan email, username, NIP, atau NISN"
                        :has-error="Boolean(form.errors.identifier)"
                    />
                </FormField>

                <FormField label="Kata Sandi" for="password" :error="form.errors.password">
                    <AppInput
                        id="password"
                        v-model="form.password"
                        type="password"
                        autocomplete="current-password"
                        placeholder="Masukkan kata sandi"
                        show-password-toggle
                        :has-error="Boolean(form.errors.password)"
                    />
                </FormField>

                <div class="flex flex-wrap items-center justify-between gap-2 pt-0.5">
                    <AppCheckbox id="remember" v-model="form.remember" label="Ingat sesi saya" />

                    <AppButton
                        type="button"
                        variant="link"
                        size="sm"
                        @click="showResetModal = true"
                    >
                        Lupa kata sandi?
                    </AppButton>
                </div>

                <AppButton type="submit" variant="primary" block :loading="form.processing">
                    Masuk ke Sistem
                </AppButton>
            </form>

            <template #footer>
                <div class="flex items-center justify-between text-xs text-slate-500">
                    <span>Akun dikelola Admin / TU</span>
                    <AppButton variant="link" size="sm" :href="home.url()">
                        Kembali ke Beranda
                    </AppButton>
                </div>
            </template>
        </AppCard>

        <PasswordResetModal
            :open="showResetModal"
            :initial-identifier="form.identifier"
            @close="showResetModal = false"
        />
    </div>
</template>
