<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import AuthButton from '@/components/auth/AuthButton.vue';
import AuthLogo from '@/components/auth/AuthLogo.vue';
import { login } from '@/routes';

defineProps<{
    appName: string;
    timezone: string;
}>();
</script>

<template>
    <Head title="Beranda" />

    <div class="flex min-h-screen flex-col items-center justify-center bg-slate-50 px-4 py-10">
        <div class="w-full max-w-xl rounded-2xl border border-slate-200 bg-white p-8 shadow-sm">
            <div class="flex items-center gap-4">
                <AuthLogo size="lg" />
                <div>
                    <p class="text-xs font-semibold tracking-wider text-emerald-700 uppercase">
                        Single-School Modular Monolith
                    </p>
                    <h1 class="text-xl font-bold text-slate-900">
                        {{ appName }}
                    </h1>
                </div>
            </div>

            <p class="mt-5 text-sm leading-relaxed text-slate-600">
                Kerangka dasar Laravel 12, Inertia.js v3, Vue 3 TypeScript, Tailwind CSS v4,
                Wayfinder, Pest PHP, dan Spatie Permission telah terpasang dengan struktur modular.
            </p>

            <div
                class="mt-6 grid grid-cols-1 gap-3 rounded-xl border border-slate-200 bg-slate-50 p-4 text-xs text-slate-600 sm:grid-cols-2"
            >
                <div>
                    <span class="font-semibold text-slate-800">Zona Waktu:</span>
                    {{ timezone }}
                </div>
                <div>
                    <span class="font-semibold text-slate-800">Status Fase:</span>
                    CORE-TSK-02 Siap
                </div>
            </div>

            <div class="mt-6 flex justify-end">
                <AuthButton :href="login.url()"> Portal Login </AuthButton>
            </div>
        </div>
    </div>
</template>
