<script setup lang="ts">
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { CheckCircle2, LogOut, ShieldCheck } from 'lucide-vue-next';
import { computed } from 'vue';
import { destroy as logoutAction } from '@/actions/App/Core/AuthRbac/Http/Controllers/LoginController';
import AuthButton from '@/components/auth/AuthButton.vue';
import AuthLogo from '@/components/auth/AuthLogo.vue';
import { entry as adminEntry } from '@/routes/admin';
import { INTERNAL_ROLE_LABELS } from '@/types';

const page = usePage();
const logoutForm = useForm({});

const roleLabel = computed(() => {
    const role = page.props.auth.role;

    return role ? INTERNAL_ROLE_LABELS[role] : 'Belum Ditugaskan';
});

function logout(): void {
    logoutForm.submit(logoutAction());
}
</script>

<template>
    <Head title="Dashboard" />

    <div class="min-h-screen bg-slate-50 px-4 py-8 sm:px-6">
        <div class="mx-auto max-w-3xl space-y-5">
            <header
                class="flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"
            >
                <div class="flex items-center gap-3">
                    <AuthLogo />
                    <div>
                        <p class="text-xs font-semibold tracking-wide text-emerald-700 uppercase">
                            {{ page.props.school.name }}
                        </p>
                        <h1 class="text-lg font-bold text-slate-900">
                            Dashboard Internal (Fase 0)
                        </h1>
                    </div>
                </div>

                <form @submit.prevent="logout">
                    <AuthButton variant="outline" type="submit" :loading="logoutForm.processing">
                        <LogOut class="h-4 w-4" />
                        <span>Keluar</span>
                    </AuthButton>
                </form>
            </header>

            <div
                v-if="page.props.flash.success"
                class="flex items-start gap-2.5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800"
                role="status"
            >
                <CheckCircle2 class="mt-0.5 h-4 w-4 shrink-0 text-emerald-600" />
                <span>{{ page.props.flash.success }}</span>
            </div>

            <div
                v-if="page.props.auth.user"
                class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm"
            >
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div class="flex items-center gap-3.5">
                        <div
                            class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-sm font-bold text-emerald-800"
                        >
                            {{ page.props.auth.user.initials }}
                        </div>
                        <div>
                            <h2 class="text-base font-bold text-slate-900">
                                {{ page.props.auth.user.name }}
                            </h2>
                            <p class="text-xs text-slate-500">
                                {{ page.props.auth.user.email }}
                                <span v-if="page.props.auth.user.username">
                                    • NIP/NISN: {{ page.props.auth.user.username }}
                                </span>
                            </p>
                        </div>
                    </div>

                    <span
                        class="inline-flex items-center gap-1.5 rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-800"
                    >
                        <ShieldCheck class="h-3.5 w-3.5" />
                        <span>{{ roleLabel }} ({{ page.props.auth.role }})</span>
                    </span>
                </div>

                <div
                    class="mt-5 grid grid-cols-1 gap-3 rounded-xl border border-slate-200 bg-slate-50 p-4 text-xs text-slate-600 sm:grid-cols-2"
                >
                    <div>
                        <span class="font-semibold text-slate-800">Hak Akses Aktif:</span>
                        {{ page.props.auth.permissions.length }} permission
                    </div>
                    <div>
                        <span class="font-semibold text-slate-800">Jam Madrasah:</span>
                        {{ page.props.school.checkInTime }}–{{ page.props.school.checkOutTime }}
                        WIB
                    </div>
                </div>

                <div
                    class="mt-5 flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 pt-4 text-xs"
                >
                    <span class="text-slate-500">
                        Placeholder dashboard Fase 0 — akan diisi KPI 6 peran pada PUB-TSK-04.
                    </span>
                    <Link
                        :href="adminEntry.url()"
                        class="font-semibold text-emerald-700 hover:text-emerald-800 hover:underline"
                    >
                        Uji Rute Khusus Admin (/admin)
                    </Link>
                </div>
            </div>
        </div>
    </div>
</template>
