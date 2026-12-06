<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { X } from 'lucide-vue-next';
import { nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { store as submitResetRequest } from '@/actions/App/Core/AuthRbac/Http/Controllers/PasswordResetRequestController';
import AuthButton from '@/components/auth/AuthButton.vue';
import type { PasswordResetRequestFormData } from '@/types';

const props = defineProps<{
    open: boolean;
    initialIdentifier?: string;
}>();

const emit = defineEmits<{
    (e: 'close'): void;
}>();

const identifierInput = ref<HTMLInputElement | null>(null);

const form = useForm<PasswordResetRequestFormData>({
    identifier: props.initialIdentifier ?? '',
    note: '',
});

watch(
    () => props.open,
    async (isOpen) => {
        if (isOpen) {
            form.clearErrors();
            form.identifier = props.initialIdentifier ?? '';
            form.note = '';
            await nextTick();
            identifierInput.value?.focus();
        }
    },
);

function handleKeydown(event: KeyboardEvent): void {
    if (event.key === 'Escape' && props.open && !form.processing) {
        emit('close');
    }
}

onMounted(() => {
    window.addEventListener('keydown', handleKeydown);
});

onBeforeUnmount(() => {
    window.removeEventListener('keydown', handleKeydown);
});

function closeModal(): void {
    if (!form.processing) {
        emit('close');
    }
}

function submit(): void {
    form.submit(submitResetRequest(), {
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
            emit('close');
        },
    });
}
</script>

<template>
    <Teleport to="body">
        <div
            v-if="open"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-[1px]"
            role="dialog"
            aria-modal="true"
            aria-labelledby="reset-password-modal-title"
            @click.self="closeModal"
        >
            <div class="w-full max-w-md rounded-2xl border border-slate-200 bg-white shadow-xl">
                <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
                    <h2 id="reset-password-modal-title" class="text-base font-bold text-slate-900">
                        Bantuan Lupa Kata Sandi
                    </h2>
                    <button
                        type="button"
                        class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-600 focus:outline-none"
                        aria-label="Tutup modal"
                        @click="closeModal"
                    >
                        <X class="h-5 w-5" />
                    </button>
                </div>

                <form class="space-y-4 px-5 py-4" @submit.prevent="submit">
                    <div
                        class="rounded-xl border border-blue-200 bg-blue-50 px-3.5 py-3 text-xs leading-relaxed text-blue-800"
                    >
                        Reset kata sandi dilakukan melalui verifikasi
                        <strong>Admin / Tata Usaha</strong> (tanpa email otomatis). Kirimkan
                        pengenal akun Anda agar petugas dapat menyiapkan kata sandi sementara.
                    </div>

                    <div>
                        <label
                            for="reset-identifier"
                            class="mb-1.5 block text-sm font-medium text-slate-700"
                        >
                            Email / Username / NIP / NISN
                        </label>
                        <input
                            id="reset-identifier"
                            ref="identifierInput"
                            v-model="form.identifier"
                            type="text"
                            placeholder="Contoh: 0081245901 atau nama@maalislamiyah.sch.id"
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
                            for="reset-note"
                            class="mb-1.5 block text-sm font-medium text-slate-700"
                        >
                            Catatan Tambahan <span class="text-slate-400">(Opsional)</span>
                        </label>
                        <textarea
                            id="reset-note"
                            v-model="form.note"
                            rows="3"
                            placeholder="Contoh: Siswa kelas X-A, lupa kata sandi setelah ganti HP"
                            :class="[
                                form.errors.note
                                    ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-200'
                                    : 'border-slate-300 focus:border-emerald-600 focus:ring-emerald-100',
                                'block w-full rounded-lg border bg-white px-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:ring-3 focus:outline-none',
                            ]"
                        />
                        <p v-if="form.errors.note" class="mt-1.5 text-xs text-rose-600">
                            {{ form.errors.note }}
                        </p>
                    </div>

                    <div
                        class="flex flex-col-reverse gap-2 border-t border-slate-200 pt-4 sm:flex-row sm:justify-end"
                    >
                        <AuthButton
                            variant="outline"
                            :disabled="form.processing"
                            @click="closeModal"
                        >
                            Batal
                        </AuthButton>
                        <AuthButton type="submit" :loading="form.processing">
                            Kirim Permintaan
                        </AuthButton>
                    </div>
                </form>
            </div>
        </div>
    </Teleport>
</template>
