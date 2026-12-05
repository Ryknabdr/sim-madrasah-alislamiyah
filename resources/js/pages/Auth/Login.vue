<script setup lang="ts">
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { AlertCircle, CheckCircle2, Lock, User } from 'lucide-vue-next';
import { ref } from 'vue';
import { store as submitLogin } from '@/actions/App/Core/AuthRbac/Http/Controllers/LoginController';
import AuthButton from '@/components/auth/AuthButton.vue';
import AuthLogo from '@/components/auth/AuthLogo.vue';
import AuthPasswordInput from '@/components/auth/AuthPasswordInput.vue';
import PasswordResetModal from '@/components/auth/PasswordResetModal.vue';
import { home } from '@/routes';
import type { LoginFormData } from '@/types';

const page = usePage();
const showResetModal = ref(false);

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
        <div
            class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8"
        >
            <div class="flex items-center gap-3.5">
                <AuthLogo size="lg" />
                <div class="min-w-0">
                    <p class="text-[11px] font-bold tracking-wider text-emerald-700 uppercase">
                        Portal Terintegrasi
                    </p>
                    <h1 class="truncate text-lg font-bold text-slate-900">
                        {{ page.props.school.name }}
                    </h1>
                    <p class="text-xs text-slate-500">
                        NPSN {{ page.props.school.npsn }} • Jam
                        {{ page.props.school.checkInTime }}–{{ page.props.school.checkOutTime }}
                        WIB
                    </p>
                </div>
            </div>

            <div
                v-if="page.props.flash.success"
                class="mt-5 flex items-start gap-2.5 rounded-xl border border-emerald-200 bg-emerald-50 px-3.5 py-3 text-xs leading-relaxed text-emerald-800"
                role="status"
            >
                <CheckCircle2 class="mt-0.5 h-4 w-4 shrink-0 text-emerald-600" />
                <span>{{ page.props.flash.success }}</span>
            </div>

            <div
                v-if="page.props.flash.error"
                class="mt-5 flex items-start gap-2.5 rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-3 text-xs leading-relaxed text-rose-800"
                role="alert"
            >
                <AlertCircle class="mt-0.5 h-4 w-4 shrink-0 text-rose-600" />
                <span>{{ page.props.flash.error }}</span>
            </div>

            <div
                v-if="page.props.flash.warning"
                class="mt-5 flex items-start gap-2.5 rounded-xl border border-amber-200 bg-amber-50 px-3.5 py-3 text-xs leading-relaxed text-amber-800"
                role="status"
            >
                <AlertCircle class="mt-0.5 h-4 w-4 shrink-0 text-amber-600" />
                <span>{{ page.props.flash.warning }}</span>
            </div>

            <form class="mt-6 space-y-4" @submit.prevent="submit">
                <div>
                    <label
                        for="identifier"
                        class="mb-1.5 flex items-center gap-1.5 text-sm font-medium text-slate-700"
                    >
                        <User class="h-3.5 w-3.5 text-slate-400" />
                        <span>Email / Username / NIP / NISN</span>
                    </label>
                    <input
                        id="identifier"
                        v-model="form.identifier"
                        type="text"
                        autocomplete="username"
                        autofocus
                        placeholder="Masukkan email, username, NIP, atau NISN"
                        :class="[
                            form.errors.identifier
                                ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-200'
                                : 'border-slate-300 focus:border-emerald-600 focus:ring-emerald-100',
                            'block min-h-[42px] w-full rounded-lg border bg-white px-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:ring-3 focus:outline-none',
                        ]"
                    />
                    <p v-if="form.errors.identifier" class="mt-1.5 text-xs text-rose-600">
                        {{ form.errors.identifier }}
                    </p>
                </div>

                <div>
                    <label
                        for="password"
                        class="mb-1.5 flex items-center gap-1.5 text-sm font-medium text-slate-700"
                    >
                        <Lock class="h-3.5 w-3.5 text-slate-400" />
                        <span>Kata Sandi</span>
                    </label>
                    <AuthPasswordInput
                        id="password"
                        v-model="form.password"
                        autocomplete="current-password"
                        placeholder="Masukkan kata sandi"
                        :has-error="Boolean(form.errors.password)"
                    />
                    <p v-if="form.errors.password" class="mt-1.5 text-xs text-rose-600">
                        {{ form.errors.password }}
                    </p>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                    <label
                        class="inline-flex cursor-pointer items-center gap-2 text-xs text-slate-600"
                    >
                        <input
                            v-model="form.remember"
                            type="checkbox"
                            class="h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500"
                        />
                        <span>Ingat sesi saya</span>
                    </label>

                    <AuthButton variant="ghost" @click="showResetModal = true">
                        Lupa kata sandi?
                    </AuthButton>
                </div>

                <AuthButton type="submit" block :loading="form.processing">
                    Masuk ke Sistem
                </AuthButton>
            </form>

            <div
                class="mt-6 flex items-center justify-between border-t border-slate-200 pt-4 text-xs text-slate-500"
            >
                <span>Akun dikelola Admin / TU</span>
                <Link
                    :href="home.url()"
                    class="font-semibold text-emerald-700 hover:text-emerald-800 hover:underline"
                >
                    Kembali ke Beranda
                </Link>
            </div>
        </div>

        <PasswordResetModal
            :open="showResetModal"
            :initial-identifier="form.identifier"
            @close="showResetModal = false"
        />
    </div>
</template>
