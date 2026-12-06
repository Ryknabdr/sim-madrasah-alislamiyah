<script lang="ts">
let activeMenuCloser: ((restoreFocus?: boolean) => void) | null = null;
</script>

<script setup lang="ts">
import {
    Ban,
    CheckCircle2,
    CreditCard,
    Download,
    Eye,
    History,
    KeyRound,
    MoreVertical,
    Pencil,
    Printer,
    QrCode,
    RefreshCw,
    Trash2,
} from 'lucide-vue-next';
import { computed, nextTick, onBeforeUnmount, ref, type Component } from 'vue';
import type { ActionMenuItem } from '@/types';

const props = withDefaults(
    defineProps<{
        items: ActionMenuItem[];
        label?: string;
    }>(),
    {
        label: 'Menu Aksi',
    },
);

const ICON_COMPONENTS: Record<string, Component> = {
    eye: Eye,
    detail: Eye,
    edit: Pencil,
    pencil: Pencil,
    trash: Trash2,
    delete: Trash2,
    key: KeyRound,
    password: KeyRound,
    check: CheckCircle2,
    activate: CheckCircle2,
    ban: Ban,
    deactivate: Ban,
    printer: Printer,
    print: Printer,
    history: History,
    'credit-card': CreditCard,
    payment: CreditCard,
    refresh: RefreshCw,
    download: Download,
    qr: QrCode,
};

const isOpen = ref(false);
const triggerRef = ref<HTMLButtonElement | null>(null);
const menuRef = ref<HTMLDivElement | null>(null);
const itemRefs = ref<HTMLButtonElement[]>([]);
const position = ref<{ top: number; left: number }>({ top: 0, left: 0 });
const listenersBound = ref(false);

const visibleItems = computed(() => props.items.filter((item) => item.visible !== false));

function resolveIconComponent(icon?: string): Component | null {
    if (!icon) {
        return null;
    }

    return ICON_COMPONENTS[icon.trim().toLowerCase()] ?? null;
}

function itemToneClasses(tone?: ActionMenuItem['tone']): string {
    if (tone === 'danger') {
        return 'text-rose-600 hover:bg-rose-50 hover:text-rose-700';
    }

    if (tone === 'primary') {
        return 'font-semibold text-emerald-700 hover:bg-emerald-50 hover:text-emerald-800';
    }

    return 'text-slate-700 hover:bg-slate-100 hover:text-slate-900';
}

function handleDocumentPointerDown(event: PointerEvent): void {
    const target = event.target as Node | null;

    if (!target) {
        return;
    }

    if (triggerRef.value?.contains(target) || menuRef.value?.contains(target)) {
        return;
    }

    closeMenu(false);
}

function handleDocumentKeydown(event: KeyboardEvent): void {
    if (!isOpen.value) {
        return;
    }

    if (event.key === 'Escape') {
        event.preventDefault();
        closeMenu(true);

        return;
    }

    if (event.key === 'Tab') {
        closeMenu(false);
    }
}

function handleViewportChange(): void {
    if (isOpen.value) {
        closeMenu(false);
    }
}

function bindGlobalListeners(): void {
    if (listenersBound.value || typeof document === 'undefined') {
        return;
    }

    listenersBound.value = true;
    document.addEventListener('pointerdown', handleDocumentPointerDown, true);
    document.addEventListener('keydown', handleDocumentKeydown);
    window.addEventListener('resize', handleViewportChange);
    window.addEventListener('scroll', handleViewportChange, true);
}

function unbindGlobalListeners(): void {
    if (!listenersBound.value || typeof document === 'undefined') {
        return;
    }

    listenersBound.value = false;
    document.removeEventListener('pointerdown', handleDocumentPointerDown, true);
    document.removeEventListener('keydown', handleDocumentKeydown);
    window.removeEventListener('resize', handleViewportChange);
    window.removeEventListener('scroll', handleViewportChange, true);
}

function closeMenu(restoreFocus = false): void {
    if (!isOpen.value) {
        return;
    }

    isOpen.value = false;
    unbindGlobalListeners();

    if (activeMenuCloser === closeMenu) {
        activeMenuCloser = null;
    }

    if (restoreFocus) {
        nextTick(() => {
            triggerRef.value?.focus();
        });
    }
}

function updatePosition(): void {
    const triggerEl = triggerRef.value;
    const menuEl = menuRef.value;

    if (!triggerEl || !menuEl || typeof window === 'undefined') {
        return;
    }

    const triggerRect = triggerEl.getBoundingClientRect();
    const menuWidth = menuEl.offsetWidth || 215;
    const menuHeight = menuEl.offsetHeight || Math.max(48, visibleItems.value.length * 36 + 12);
    const vw = window.innerWidth;
    const vh = window.innerHeight;
    const padding = 8;

    let left = triggerRect.right - menuWidth;

    if (left + menuWidth > vw - padding) {
        left = vw - menuWidth - padding;
    }

    if (left < padding) {
        left = padding;
    }

    let top = triggerRect.bottom + 6;

    if (top + menuHeight > vh - padding) {
        const flippedTop = triggerRect.top - menuHeight - 6;

        if (flippedTop >= padding) {
            top = flippedTop;
        } else {
            top = Math.max(padding, vh - menuHeight - padding);
        }
    }

    position.value = { top, left };
}

async function openMenu(): Promise<void> {
    if (visibleItems.value.length === 0) {
        return;
    }

    if (activeMenuCloser && activeMenuCloser !== closeMenu) {
        activeMenuCloser(false);
    }

    isOpen.value = true;
    activeMenuCloser = closeMenu;
    bindGlobalListeners();

    await nextTick();
    updatePosition();
}

function toggleMenu(): void {
    if (isOpen.value) {
        closeMenu(false);

        return;
    }

    void openMenu();
}

function handleTriggerKeydown(event: KeyboardEvent): void {
    if (event.key === 'ArrowDown' || event.key === 'Enter' || event.key === ' ') {
        if (!isOpen.value) {
            event.preventDefault();
            void openMenu().then(() => {
                itemRefs.value[0]?.focus();
            });
        }
    }
}

function handleMenuKeydown(event: KeyboardEvent, index: number): void {
    const total = itemRefs.value.length;

    if (total === 0) {
        return;
    }

    if (event.key === 'ArrowDown') {
        event.preventDefault();
        itemRefs.value[(index + 1) % total]?.focus();
    } else if (event.key === 'ArrowUp') {
        event.preventDefault();
        itemRefs.value[(index - 1 + total) % total]?.focus();
    } else if (event.key === 'Home') {
        event.preventDefault();
        itemRefs.value[0]?.focus();
    } else if (event.key === 'End') {
        event.preventDefault();
        itemRefs.value[total - 1]?.focus();
    }
}

function triggerItem(item: ActionMenuItem): void {
    closeMenu(false);
    item.onClick();
}

onBeforeUnmount(() => {
    closeMenu(false);
});
</script>

<template>
    <div class="inline-flex items-center justify-center">
        <button
            ref="triggerRef"
            type="button"
            :disabled="visibleItems.length === 0"
            :aria-label="label"
            :title="label"
            aria-haspopup="menu"
            :aria-expanded="isOpen"
            :class="[
                isOpen
                    ? 'border-slate-300 bg-slate-100 text-slate-900'
                    : 'border-slate-200 bg-white text-slate-600 hover:border-slate-300 hover:bg-slate-100 hover:text-slate-900',
                'inline-flex h-8 w-8 items-center justify-center rounded-lg border transition focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:outline-none disabled:cursor-not-allowed disabled:opacity-40',
            ]"
            @click.stop="toggleMenu"
            @keydown="handleTriggerKeydown"
        >
            <MoreVertical class="h-4 w-4" aria-hidden="true" />
        </button>

        <Teleport to="body">
            <div
                v-if="isOpen && visibleItems.length > 0"
                ref="menuRef"
                role="menu"
                :aria-label="label"
                :style="{ top: `${position.top}px`, left: `${position.left}px` }"
                class="fixed z-[55] flex min-w-[210px] max-w-[260px] flex-col gap-0.5 rounded-[10px] border border-slate-200 bg-white p-[5px] shadow-xl"
                @click.stop
            >
                <template v-for="(item, index) in visibleItems" :key="`${item.label}-${index}`">
                    <div v-if="item.divider && index > 0" class="mx-1.5 my-1 h-px bg-slate-200" />
                    <button
                        ref="itemRefs"
                        type="button"
                        role="menuitem"
                        :class="[
                            itemToneClasses(item.tone),
                            'flex w-full items-center gap-[9px] rounded-[7px] px-2.5 py-2 text-left text-[13px] font-medium transition focus-visible:bg-slate-100 focus-visible:outline-none',
                        ]"
                        @click="triggerItem(item)"
                        @keydown="handleMenuKeydown($event, index)"
                    >
                        <component
                            :is="resolveIconComponent(item.icon)"
                            v-if="resolveIconComponent(item.icon)"
                            class="h-4 w-4 shrink-0"
                            aria-hidden="true"
                        />
                        <span
                            v-else-if="item.icon"
                            class="w-[18px] shrink-0 text-center text-[13px] leading-none"
                            aria-hidden="true"
                        >
                            {{ item.icon }}
                        </span>
                        <span class="truncate">{{ item.label }}</span>
                    </button>
                </template>
            </div>
        </Teleport>
    </div>
</template>
