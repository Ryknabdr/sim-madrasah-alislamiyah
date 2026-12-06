<script setup lang="ts">
import { Link, router, useForm, usePage } from '@inertiajs/vue3';
import {
    BarChart3,
    BookOpenCheck,
    CalendarClock,
    ClipboardCheck,
    Database,
    Fingerprint,
    Globe,
    History,
    LayoutDashboard,
    LogOut,
    MapPin,
    Menu,
    QrCode,
    Receipt,
    ScanLine,
    UserCog,
    Users,
    Wallet,
    X,
} from 'lucide-vue-next';
import { computed, onBeforeUnmount, onMounted, ref, type Component } from 'vue';
import { destroy as logoutAction } from '@/actions/App/Core/AuthRbac/Http/Controllers/LoginController';
import BrandEmblem from '@/components/design-system/layouts/BrandEmblem.vue';
import {
    isNavItemActive,
    resolveRoleNavigation,
} from '@/components/design-system/layouts/navigation';
import AppBadge from '@/components/design-system/primitives/AppBadge.vue';
import AppButton from '@/components/design-system/primitives/AppButton.vue';
import AppToast from '@/components/design-system/primitives/AppToast.vue';
import { show as profileShow } from '@/routes/profile';
import { INTERNAL_ROLE_LABELS, type NavGroup, type NavItem, type SharedPageProps } from '@/types';

const props = withDefaults(
    defineProps<{
        breadcrumb?: string;
        navGroups?: NavGroup[];
    }>(),
    {
        breadcrumb: undefined,
        navGroups: undefined,
    },
);

const page = usePage<SharedPageProps>();
const mobileMenuOpen = ref(false);
const logoutForm = useForm({});

const ICON_COMPONENTS: Record<string, Component> = {
    dashboard: LayoutDashboard,
    profile: UserCog,
    users: Users,
    geofence: MapPin,
    master: Database,
    schedule: CalendarClock,
    qr: QrCode,
    recap: ClipboardCheck,
    cms: Globe,
    report: BarChart3,
    fee: Wallet,
    receipt: Receipt,
    checkin: Fingerprint,
    scan: ScanLine,
    lesson: BookOpenCheck,
    history: History,
};

const resolvedNavGroups = computed<NavGroup[]>(
    () =>
        props.navGroups ?? resolveRoleNavigation(page.props.auth.role, page.props.auth.permissions),
);

const roleCode = computed(() => page.props.auth.role ?? 'guest');

const roleLabel = computed(() => {
    const role = page.props.auth.role;

    return role ? INTERNAL_ROLE_LABELS[role] : 'Belum Ditugaskan';
});

const canAccessProfile = computed(() =>
    page.props.auth.permissions.includes('core.profile.update'),
);

const activeBreadcrumb = computed(() => {
    if (props.breadcrumb) {
        return props.breadcrumb;
    }

    const activeItem = resolvedNavGroups.value
        .flatMap((group) => group.items)
        .find((item) => isNavItemActive(item, page.url));

    return activeItem?.label ?? 'Dashboard';
});

function resolveNavIcon(icon?: string): Component {
    if (icon && ICON_COMPONENTS[icon]) {
        return ICON_COMPONENTS[icon];
    }

    return LayoutDashboard;
}

function isActive(item: NavItem): boolean {
    return isNavItemActive(item, page.url);
}

function handleLogout(): void {
    mobileMenuOpen.value = false;
    logoutForm.submit(logoutAction());
}

function handleKeydown(event: KeyboardEvent): void {
    if (event.key === 'Escape' && mobileMenuOpen.value) {
        mobileMenuOpen.value = false;
    }
}

let removeNavigateListener: (() => void) | null = null;

onMounted(() => {
    window.addEventListener('keydown', handleKeydown);
    removeNavigateListener = router.on('navigate', () => {
        mobileMenuOpen.value = false;
    });
});

onBeforeUnmount(() => {
    window.removeEventListener('keydown', handleKeydown);
    removeNavigateListener?.();
});
</script>

<template>
    <div class="flex min-h-screen bg-slate-50 max-[900px]:flex-col">
        <aside
            class="hidden w-[260px] shrink-0 flex-col gap-[18px] border-r border-slate-200 bg-white px-3.5 py-[18px] min-[901px]:flex"
            aria-label="Navigasi Utama"
        >
            <div class="flex items-center gap-2.5 px-1.5 py-1">
                <BrandEmblem />
                <div class="min-w-0">
                    <div class="text-sm leading-tight font-bold text-slate-900">SIM MADRASAH</div>
                    <div class="truncate text-[11px] text-slate-500">
                        {{ page.props.school.name }}
                    </div>
                </div>
            </div>

            <div
                v-if="page.props.activePeriod"
                class="rounded-lg border border-emerald-200 bg-emerald-50 px-2.5 py-1.5 text-[11px] font-semibold text-emerald-800"
            >
                TA {{ page.props.activePeriod.name }} ({{ page.props.activePeriod.semester }})
            </div>

            <nav class="flex flex-1 flex-col gap-[18px] overflow-y-auto" aria-label="Menu Peran">
                <div v-for="group in resolvedNavGroups" :key="group.group">
                    <div
                        class="px-2 pb-1.5 text-[10.5px] font-bold tracking-[0.05em] text-slate-400 uppercase"
                    >
                        {{ group.group }}
                    </div>
                    <div class="flex flex-col gap-[3px]">
                        <template v-for="item in group.items" :key="item.id">
                            <Link
                                v-if="item.href"
                                :href="item.href"
                                :class="[
                                    isActive(item)
                                        ? 'bg-emerald-50 font-bold text-emerald-700'
                                        : 'font-medium text-slate-700 hover:bg-slate-100 hover:text-slate-900',
                                    'flex w-full items-center gap-[9px] rounded-lg px-2.5 py-2 text-left text-[13px] transition focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:outline-none',
                                ]"
                            >
                                <component
                                    :is="resolveNavIcon(item.icon)"
                                    class="h-4 w-4 shrink-0"
                                    aria-hidden="true"
                                />
                                <span class="min-w-0 flex-1 truncate">{{ item.label }}</span>
                            </Link>

                            <span
                                v-else
                                aria-disabled="true"
                                title="Modul tersedia pada tahap pengembangan berikutnya"
                                class="flex w-full cursor-not-allowed items-center justify-between gap-2 rounded-lg px-2.5 py-2 text-[13px] font-medium text-slate-400 select-none"
                            >
                                <span class="flex min-w-0 items-center gap-[9px]">
                                    <component
                                        :is="resolveNavIcon(item.icon)"
                                        class="h-4 w-4 shrink-0"
                                        aria-hidden="true"
                                    />
                                    <span class="truncate">{{ item.label }}</span>
                                </span>
                                <span
                                    v-if="item.badge"
                                    class="shrink-0 rounded-full border border-slate-200 bg-slate-50 px-1.5 py-0.5 text-[10px] font-semibold text-slate-400"
                                >
                                    {{ item.badge }}
                                </span>
                            </span>
                        </template>
                    </div>
                </div>
            </nav>

            <form class="mt-auto border-t border-slate-200 pt-3" @submit.prevent="handleLogout">
                <AppButton
                    type="submit"
                    variant="outline"
                    size="sm"
                    block
                    :loading="logoutForm.processing"
                >
                    <LogOut class="h-3.5 w-3.5" aria-hidden="true" />
                    <span>Keluar (Logout)</span>
                </AppButton>
            </form>
        </aside>

        <div class="flex min-w-0 flex-1 flex-col">
            <header
                class="flex h-[62px] items-center justify-between gap-3 border-b border-slate-200 bg-white px-6 max-[900px]:h-[54px] max-[900px]:px-3"
            >
                <div class="flex min-w-0 items-center gap-2.5">
                    <button
                        type="button"
                        :aria-expanded="mobileMenuOpen"
                        aria-controls="mobile-nav-drawer"
                        aria-label="Buka menu navigasi"
                        class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-50 focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:outline-none min-[901px]:hidden"
                        @click="mobileMenuOpen = !mobileMenuOpen"
                    >
                        <X v-if="mobileMenuOpen" class="h-4 w-4" aria-hidden="true" />
                        <Menu v-else class="h-4 w-4" aria-hidden="true" />
                        <span>Menu</span>
                    </button>

                    <div class="truncate text-[12.5px] text-slate-500">
                        Portal {{ roleLabel }} /
                        <strong class="text-slate-800">{{ activeBreadcrumb }}</strong>
                    </div>
                </div>

                <div class="flex shrink-0 items-center gap-2.5">
                    <AppBadge tone="emerald">{{ roleCode }}</AppBadge>

                    <Link
                        v-if="page.props.auth.user && canAccessProfile"
                        :href="profileShow.url()"
                        :title="`Profil & Password: ${page.props.auth.user.name}`"
                        class="inline-flex items-center gap-2 rounded-full border border-slate-200 bg-white py-1 pr-2.5 pl-[5px] text-[12.5px] font-semibold text-slate-800 transition hover:border-emerald-300 hover:bg-emerald-50/40 focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:outline-none max-[900px]:p-[3px]"
                    >
                        <span
                            class="grid h-[26px] w-[26px] shrink-0 place-items-center rounded-full bg-emerald-100 text-[11px] font-bold text-emerald-800"
                        >
                            {{ page.props.auth.user.initials }}
                        </span>
                        <span class="max-w-[180px] truncate max-[900px]:hidden">
                            {{ page.props.auth.user.name }}
                        </span>
                    </Link>

                    <div
                        v-else-if="page.props.auth.user"
                        :title="page.props.auth.user.name"
                        class="inline-flex items-center gap-2 rounded-full border border-slate-200 bg-white py-1 pr-2.5 pl-[5px] text-[12.5px] font-semibold text-slate-800 max-[900px]:p-[3px]"
                    >
                        <span
                            class="grid h-[26px] w-[26px] shrink-0 place-items-center rounded-full bg-emerald-100 text-[11px] font-bold text-emerald-800"
                        >
                            {{ page.props.auth.user.initials }}
                        </span>
                        <span class="max-w-[180px] truncate max-[900px]:hidden">
                            {{ page.props.auth.user.name }}
                        </span>
                    </div>
                </div>
            </header>

            <div
                v-if="mobileMenuOpen"
                id="mobile-nav-drawer"
                class="flex flex-col gap-3 border-b border-slate-200 bg-white px-3.5 py-3 shadow-xs min-[901px]:hidden"
            >
                <div class="flex items-center justify-between gap-2 border-b border-slate-100 pb-2">
                    <div class="flex items-center gap-2.5">
                        <BrandEmblem />
                        <div class="min-w-0">
                            <div class="text-xs font-bold text-slate-900">SIM MADRASAH</div>
                            <div class="truncate text-[11px] text-slate-500">
                                {{ page.props.school.name }}
                            </div>
                        </div>
                    </div>
                    <AppBadge tone="slate">{{ roleLabel }}</AppBadge>
                </div>

                <nav class="flex flex-col gap-3" aria-label="Menu Navigasi Mobile">
                    <div v-for="group in resolvedNavGroups" :key="`mob-${group.group}`">
                        <div
                            class="px-2 pb-1 text-[10.5px] font-bold tracking-[0.05em] text-slate-400 uppercase"
                        >
                            {{ group.group }}
                        </div>
                        <div class="flex flex-col gap-1">
                            <template v-for="item in group.items" :key="`mob-${item.id}`">
                                <Link
                                    v-if="item.href"
                                    :href="item.href"
                                    :class="[
                                        isActive(item)
                                            ? 'bg-emerald-50 font-bold text-emerald-700'
                                            : 'font-medium text-slate-700 hover:bg-slate-100',
                                        'flex w-full items-center gap-2 rounded-lg px-2.5 py-2 text-[13px]',
                                    ]"
                                    @click="mobileMenuOpen = false"
                                >
                                    <component
                                        :is="resolveNavIcon(item.icon)"
                                        class="h-4 w-4 shrink-0"
                                        aria-hidden="true"
                                    />
                                    <span class="truncate">{{ item.label }}</span>
                                </Link>

                                <span
                                    v-else
                                    aria-disabled="true"
                                    class="flex w-full cursor-not-allowed items-center justify-between gap-2 rounded-lg px-2.5 py-2 text-[13px] font-medium text-slate-400"
                                >
                                    <span class="flex min-w-0 items-center gap-2">
                                        <component
                                            :is="resolveNavIcon(item.icon)"
                                            class="h-4 w-4 shrink-0"
                                            aria-hidden="true"
                                        />
                                        <span class="truncate">{{ item.label }}</span>
                                    </span>
                                    <span
                                        v-if="item.badge"
                                        class="shrink-0 rounded-full border border-slate-200 bg-slate-50 px-1.5 py-0.5 text-[10px] font-semibold text-slate-400"
                                    >
                                        {{ item.badge }}
                                    </span>
                                </span>
                            </template>
                        </div>
                    </div>
                </nav>

                <form class="border-t border-slate-200 pt-2.5" @submit.prevent="handleLogout">
                    <AppButton
                        type="submit"
                        variant="outline"
                        size="sm"
                        block
                        :loading="logoutForm.processing"
                    >
                        <LogOut class="h-3.5 w-3.5" aria-hidden="true" />
                        <span>Keluar (Logout)</span>
                    </AppButton>
                </form>
            </div>

            <main
                class="mx-auto flex w-full max-w-[1320px] flex-1 flex-col gap-[18px] px-6 pt-[22px] pb-9 max-[900px]:gap-3.5 max-[900px]:p-3.5 max-[900px]:pb-7"
            >
                <slot />
            </main>
        </div>

        <AppToast />
    </div>
</template>
