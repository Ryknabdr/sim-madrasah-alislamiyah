<script setup lang="ts">
import { Head, usePage } from '@inertiajs/vue3';
import { ArrowLeft, Home, LogIn, ShieldAlert } from 'lucide-vue-next';
import { computed } from 'vue';
import AuthButton from '@/components/auth/AuthButton.vue';
import AuthLogo from '@/components/auth/AuthLogo.vue';
import { dashboard, home, login } from '@/routes';
import { type ForbiddenPageProps, INTERNAL_ROLE_LABELS } from '@/types';

const props = withDefaults(defineProps<ForbiddenPageProps>(), {
    status: 403,
    message: 'Anda tidak memiliki izin untuk membuka halaman atau melakukan tindakan ini.',
});

const page = usePage();

const roleLabel = computed(() => {
    const role = page.props.auth.role;

    return role ? INTERNAL_ROLE_LABELS[role] : null;
});
</script>

<template>
    <Head title="Akses Ditolak (403)" />

    <div
        class="flex min-h-screen flex-col items-center justify-center bg-slate-50 px-4 py-10 sm:px-6"
    >
        <div
            class="w-full max-w-lg rounded-2xl border border-slate-200 bg-white p-6 text-center shadow-sm sm:p-8"
        >
            <div class="flex justify-center">
                <AuthLogo size="md" />
            </div>

            <div
                class="mx-auto mt-5 inline-flex items-center gap-2 rounded-full border border-rose-200 bg-rose-50 px-3.5 py-1 text-xs font-bold tracking-wide text-rose-700 uppercase"
            >
                <ShieldAlert class="h-4 w-4 text-rose-600" />
                <span>HTTP {{ props.status }} Forbidden</span>
            </div>

            <h1 class="mt-4 text-2xl font-bold text-slate-900">Akses Ditolak</h1>

            <p class="mt-2 text-sm leading-relaxed text-slate-600">
                {{ props.message }}
            </p>

            <div
                v-if="page.props.auth.user"
                class="mt-5 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-left text-xs text-slate-600"
            >
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span class="font-semibold text-slate-800">
                        {{ page.props.auth.user.name }}
                    </span>
                    <span
                        v-if="roleLabel"
                        class="inline-flex items-center rounded-full border border-slate-300 bg-white px-2.5 py-0.5 text-[11px] font-semibold text-slate-700"
                    >
                        Peran: {{ roleLabel }} ({{ page.props.auth.role }})
                    </span>
                </div>
                <p class="mt-1 text-slate-500">
                    Jika Anda memerlukan akses fitur ini, hubungi Admin Madrasah.
                </p>
            </div>

            <div class="mt-6 flex flex-col gap-2.5 sm:flex-row sm:justify-center">
                <AuthButton v-if="page.props.auth.user" :href="dashboard.url()">
                    <ArrowLeft class="h-4 w-4" />
                    <span>Kembali ke Dashboard</span>
                </AuthButton>

                <AuthButton v-else :href="login.url()">
                    <LogIn class="h-4 w-4" />
                    <span>Masuk ke Sistem</span>
                </AuthButton>

                <AuthButton variant="outline" :href="home.url()">
                    <Home class="h-4 w-4" />
                    <span>Ke Beranda</span>
                </AuthButton>
            </div>
        </div>
    </div>
</template>
