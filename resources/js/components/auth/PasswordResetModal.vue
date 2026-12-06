<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { nextTick, ref, watch } from 'vue';
import { store as submitResetRequest } from '@/actions/App/Core/AuthRbac/Http/Controllers/PasswordResetRequestController';
import {
    AppAlert,
    AppButton,
    AppInput,
    AppModal,
    AppTextarea,
    FormField,
} from '@/components/design-system';
import type { PasswordResetRequestFormData } from '@/types';

const props = defineProps<{
    open: boolean;
    initialIdentifier?: string;
}>();

const emit = defineEmits<{
    (e: 'close'): void;
}>();

const identifierInput = ref<{ focus: () => void } | null>(null);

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
    <AppModal
        :open="open"
        title="Bantuan Lupa Kata Sandi"
        :close-on-backdrop="!form.processing"
        @close="closeModal"
    >
        <form
            id="password-reset-request-form"
            class="flex flex-col gap-3.5"
            @submit.prevent="submit"
        >
            <AppAlert tone="info">
                Reset kata sandi dilakukan melalui verifikasi
                <strong>Admin / Tata Usaha</strong> (tanpa email otomatis). Kirimkan pengenal akun
                Anda agar petugas dapat menyiapkan kata sandi sementara.
            </AppAlert>

            <FormField
                label="Email / Username / NIP / NISN"
                for="reset-identifier"
                :error="form.errors.identifier"
                required
            >
                <AppInput
                    id="reset-identifier"
                    ref="identifierInput"
                    v-model="form.identifier"
                    type="text"
                    placeholder="Contoh: 0081245901 atau nama@maalislamiyah.sch.id"
                    :has-error="Boolean(form.errors.identifier)"
                    required
                />
            </FormField>

            <FormField
                label="Catatan Tambahan"
                for="reset-note"
                :error="form.errors.note"
                hint="Opsional — mis. kelas atau alasan permintaan."
            >
                <AppTextarea
                    id="reset-note"
                    v-model="form.note"
                    :rows="3"
                    placeholder="Contoh: Siswa kelas X-A, lupa kata sandi setelah ganti HP"
                    :has-error="Boolean(form.errors.note)"
                />
            </FormField>
        </form>

        <template #footer>
            <AppButton variant="outline" :disabled="form.processing" @click="closeModal">
                Batal
            </AppButton>
            <AppButton
                type="submit"
                form="password-reset-request-form"
                variant="primary"
                :loading="form.processing"
            >
                Kirim Permintaan
            </AppButton>
        </template>
    </AppModal>
</template>
