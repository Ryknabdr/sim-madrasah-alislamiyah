<script setup lang="ts">
import { Head, usePage } from '@inertiajs/vue3';
import { ArrowLeft, Home, LogIn, ShieldAlert } from 'lucide-vue-next';
import { computed } from 'vue';
import { AppBadge, AppButton, AppCard, BrandEmblem } from '@/components/design-system';
import { dashboard, home, login } from '@/routes';
import { type ForbiddenPageProps, INTERNAL_ROLE_LABELS, type SharedPageProps } from '@/types';

const props = withDefaults(defineProps<ForbiddenPageProps>(), {
    status: 403,
    message: 'Anda tidak memiliki izin untuk membuka halaman atau melakukan tindakan ini.',
});

const page = usePage<SharedPageProps>();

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
        <AppCard spacious class="w-full max-w-lg text-center">
            <div class="flex justify-center">
                <BrandEmblem size="md" />
            </div>

            <div class="mt-5 flex justify-center">
                <AppBadge tone="rose" size="md">
                    <ShieldAlert class="h-3.5 w-3.5" aria-hidden="true" />
                    <span class="tracking-wide uppercase">HTTP {{ props.status }} Forbidden</span>
                </AppBadge>
            </div>

            <h1 class="mt-4 text-2xl font-bold text-slate-900">Akses Ditolak</h1>

            <p class="mt-2 text-sm leading-relaxed text-slate-600">
                {{ props.message }}
            </p>

            <AppCard
                v-if="page.props.auth.user"
                muted
                class="mt-5 text-left text-xs text-slate-600"
            >
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span class="font-semibold text-slate-800">
                        {{ page.props.auth.user.name }}
                    </span>
                    <AppBadge v-if="roleLabel" tone="slate" size="sm">
                        Peran: {{ roleLabel }} ({{ page.props.auth.role }})
                    </AppBadge>
                </div>
                <p class="mt-1.5 text-slate-500">
                    Jika Anda memerlukan akses fitur ini, hubungi Admin Madrasah.
                </p>
            </AppCard>

            <template #footer>
                <div class="flex flex-col gap-2.5 sm:flex-row sm:justify-center">
                    <AppButton
                        v-if="page.props.auth.user"
                        variant="primary"
                        :href="dashboard.url()"
                    >
                        <ArrowLeft class="h-4 w-4" aria-hidden="true" />
                        <span>Kembali ke Dashboard</span>
                    </AppButton>

                    <AppButton v-else variant="primary" :href="login.url()">
                        <LogIn class="h-4 w-4" aria-hidden="true" />
                        <span>Masuk ke Sistem</span>
                    </AppButton>

                    <AppButton variant="outline" :href="home.url()">
                        <Home class="h-4 w-4" aria-hidden="true" />
                        <span>Ke Beranda</span>
                    </AppButton>
                </div>
            </template>
        </AppCard>
    </div>
</template>
