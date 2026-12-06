<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import BrandEmblem from '@/components/design-system/layouts/BrandEmblem.vue';
import { isNavItemActive, PUBLIC_NAV_ITEMS } from '@/components/design-system/layouts/navigation';
import AppBadge from '@/components/design-system/primitives/AppBadge.vue';
import AppButton from '@/components/design-system/primitives/AppButton.vue';
import AppToast from '@/components/design-system/primitives/AppToast.vue';
import { dashboard, home, login } from '@/routes';
import type { NavItem, SharedPageProps } from '@/types';

const props = withDefaults(
    defineProps<{
        navItems?: NavItem[];
    }>(),
    {
        navItems: undefined,
    },
);

const page = usePage<SharedPageProps>();

const resolvedNavItems = computed(() => props.navItems ?? PUBLIC_NAV_ITEMS);
const isAuthenticated = computed(() => Boolean(page.props.auth.user));

function isActive(item: NavItem): boolean {
    return isNavItemActive(item, page.url);
}
</script>

<template>
    <div class="flex min-h-screen flex-col overflow-x-clip bg-slate-50">
        <header
            class="border-b border-slate-200 bg-white px-7 py-3 max-[900px]:px-3.5 max-[900px]:py-2.5"
        >
            <div class="mx-auto flex max-w-[1320px] flex-wrap items-center justify-between gap-3">
                <Link
                    :href="home.url()"
                    class="flex min-w-0 items-center gap-2.5 focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:outline-none"
                >
                    <BrandEmblem />
                    <div class="min-w-0">
                        <div class="truncate text-sm leading-tight font-bold text-slate-900">
                            {{ page.props.school.name }}
                        </div>
                        <div class="truncate text-[11px] text-slate-500">
                            Website Informasi Resmi Madrasah
                        </div>
                    </div>
                </Link>

                <nav
                    aria-label="Navigasi Website Publik"
                    class="order-3 flex w-full flex-nowrap items-center gap-2 overflow-x-auto pb-0.5 min-[901px]:order-2 min-[901px]:w-auto min-[901px]:flex-wrap min-[901px]:overflow-visible min-[901px]:pb-0"
                >
                    <template v-for="item in resolvedNavItems" :key="item.id">
                        <Link
                            v-if="item.href"
                            :href="item.href"
                            :class="[
                                isActive(item)
                                    ? 'bg-emerald-50 text-emerald-700'
                                    : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900',
                                'shrink-0 rounded-lg px-2.5 py-1.5 text-[13px] font-semibold whitespace-nowrap transition focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:outline-none',
                            ]"
                        >
                            {{ item.label }}
                        </Link>

                        <span
                            v-else
                            aria-disabled="true"
                            title="Halaman publik ini tersedia pada PUB-TSK-03"
                            class="shrink-0 cursor-not-allowed rounded-lg px-2.5 py-1.5 text-[13px] font-semibold whitespace-nowrap text-slate-400 select-none"
                        >
                            {{ item.label }}
                        </span>
                    </template>
                </nav>

                <div class="order-2 flex shrink-0 items-center gap-2 min-[901px]:order-3">
                    <AppBadge tone="slate">Non-Login</AppBadge>
                    <AppButton size="sm" :href="isAuthenticated ? dashboard.url() : login.url()">
                        {{ isAuthenticated ? 'Dashboard' : 'Portal Login' }}
                    </AppButton>
                </div>
            </div>
        </header>

        <main class="flex-1">
            <slot />
        </main>

        <footer class="bg-slate-900 px-7 py-[18px] text-[12.5px] text-slate-300 max-[900px]:px-4">
            <div class="mx-auto flex max-w-[1320px] flex-wrap items-center justify-between gap-2">
                <span>
                    &copy; 2026 {{ page.props.school.name }} &mdash; Kec. Balapulang, Kab. Tegal
                </span>
                <span>SIM Madrasah Terintegrasi &bull; Website Publik Ringkas</span>
            </div>
        </footer>

        <AppToast />
    </div>
</template>
