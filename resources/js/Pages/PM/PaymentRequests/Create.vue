<script setup>
import { computed, ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import {
    ArrowLeft,
    Save,
    Send,
    FileText,
    Wallet,
    Building2,
    UserRound,
    AlertCircle,
    UploadCloud,
    Paperclip,
    X,
} from 'lucide-vue-next';
import AppLayout from '../../../Layouts/AppLayout.vue';
import AppModal from '../../../Components/AppModal.vue';

const props = defineProps({
    regions: {
        type: Array,
        default: () => [],
    },
    projects: {
        type: Array,
        default: () => [],
    },
    requestTypes: {
        type: Array,
        default: () => [],
    },
});

const form = useForm({
    region_id: '',
    project_id: '',
    request_type_id: '',
    amount: '',
    recipient_name: '',
    bank_name: '',
    account_number: '',
    activity_description: '',
    attachments: [],
    action: 'draft',
});


const fileInput = ref(null);
const attachmentError = ref('');
const submitConfirmationOpen = ref(false);

const MAX_FILES = 5;
const MAX_FILE_SIZE = 5 * 1024 * 1024;

const ALLOWED_TYPES = [
    'application/pdf',
    'image/jpeg',
    'image/png',
];

function formatFileSize(bytes) {
    if (bytes < 1024 * 1024) {
        return `${(bytes / 1024).toFixed(1)} KB`;
    }

    return `${(bytes / (1024 * 1024)).toFixed(2)} MB`;
}

function openFilePicker() {
    fileInput.value?.click();
}

function handleFiles(event) {
    attachmentError.value = '';

    const selectedFiles = Array.from(
        event.target.files ?? []
    );

    const existingFiles = [...form.attachments];

    if (existingFiles.length + selectedFiles.length > MAX_FILES) {
        attachmentError.value =
            `Maksimal ${MAX_FILES} dokumen per pengajuan.`;

        event.target.value = '';
        return;
    }

    for (const file of selectedFiles) {
        if (!ALLOWED_TYPES.includes(file.type)) {
            attachmentError.value =
                `Format file "${file.name}" tidak didukung.`;
            event.target.value = '';
            return;
        }

        if (file.size > MAX_FILE_SIZE) {
            attachmentError.value =
                `Ukuran file "${file.name}" melebihi 5 MB.`;
            event.target.value = '';
            return;
        }

        const duplicate = existingFiles.some(
            (existing) =>
                existing.name === file.name &&
                existing.size === file.size &&
                existing.lastModified === file.lastModified
        );

        if (duplicate) {
            attachmentError.value =
                `File "${file.name}" sudah dipilih.`;
            event.target.value = '';
            return;
        }

        existingFiles.push(file);
    }

    form.attachments = existingFiles;

    // Mengizinkan file yang sama dipilih kembali
    // setelah dihapus dari daftar.
    event.target.value = '';
}

function removeFile(index) {
    form.attachments = form.attachments.filter(
        (_, fileIndex) => fileIndex !== index
    );

    attachmentError.value = '';
}


const submitAction = ref(null);

const isSubmitting = computed(() => form.processing);

const currencyPreview = computed(() => {
    const value = Number(form.amount);

    if (!Number.isFinite(value) || value <= 0) {
        return 'Rp0';
    }

    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(value);
});


function submit(action) {
    if (form.processing) return;

    attachmentError.value = '';

    if (form.attachments.length > MAX_FILES) {
        attachmentError.value =
            `Maksimal ${MAX_FILES} dokumen per pengajuan.`;
        return;
    }

    submitAction.value = action;
    form.action = action;
    form.clearErrors();

    form.post('/pm/payment-requests', {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            if (action === 'submit') {
                submitConfirmationOpen.value = false;
            }
        },
        onFinish: () => {
            submitAction.value = null;
        },
    });
}

function openSubmitConfirmation() {
    if (!form.processing) {
        submitConfirmationOpen.value = true;
    }
}

function updateSubmitConfirmation(isOpen) {
    if (!isOpen && form.processing) return;

    submitConfirmationOpen.value = isOpen;
}

function errorFor(field) {
    return form.errors[field] ?? null;
}

const inputClass =
    'mt-1.5 h-11 w-full rounded-lg border border-[#DDE3E8] bg-white px-3 text-[13px] text-[#111A2B] outline-none transition focus:border-[#12853F] focus:ring-2 focus:ring-[#12853F]/10';

const labelClass =
    'block text-[13px] font-semibold text-[#344054]';
</script>

<template>
    <Head title="Buat Pengajuan Pembayaran" />

    <AppLayout>
        <div class="mx-auto max-w-[1100px] px-4 py-6 sm:px-6 lg:px-8">
            <!-- Header -->
            <div class="mb-6">
                <Link
                    href="/pm/payment-requests"
                    class="mb-4 inline-flex items-center gap-2 text-[13px] font-medium text-[#687585] hover:text-[#12853F]"
                >
                    <ArrowLeft :size="16" />
                    Kembali ke Pengajuan Saya
                </Link>

                <h1 class="text-[20px] font-bold text-[#111A2B] sm:text-[28px]">
                    Buat Pengajuan Pembayaran
                </h1>

                <p class="mt-1 text-sm text-[#687585]">
                    Lengkapi informasi pengajuan pembayaran proyek.
                </p>
            </div>

            <form
                class="space-y-5"
                @submit.prevent="openSubmitConfirmation"
            >
                <!-- Informasi pengajuan -->
                <section
                    class="rounded-xl border border-[#E6EAED] bg-white p-5 sm:p-6"
                >
                    <div class="mb-5 flex items-center gap-3">
                        <div
                            class="flex h-10 w-10 items-center justify-center rounded-lg bg-[#EFFAF3] text-[#12853F]"
                        >
                            <FileText :size="20" />
                        </div>

                        <div>
                            <h2 class="text-[15px] font-bold text-[#111A2B]">
                                Informasi Pengajuan
                            </h2>
                            <p class="text-xs text-[#687585]">
                                Tentukan regional, proyek, dan jenis pengajuan.
                            </p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                        <div>
                            <label for="region" :class="labelClass">
                                Regional <span class="text-red-500">*</span>
                            </label>

                            <select
                                id="region"
                                v-model="form.region_id"
                                :class="inputClass"
                                required
                            >
                                <option value="" disabled>
                                    Pilih regional
                                </option>

                                <option
                                    v-for="region in regions"
                                    :key="region.id"
                                    :value="region.id"
                                >
                                    {{ region.name }}
                                </option>
                            </select>

                            <p
                                v-if="errorFor('region_id')"
                                class="mt-1 text-xs text-red-600"
                            >
                                {{ errorFor('region_id') }}
                            </p>
                        </div>

                        <div>
                            <label for="project" :class="labelClass">
                                Proyek <span class="text-red-500">*</span>
                            </label>

                            <select
                                id="project"
                                v-model="form.project_id"
                                :class="inputClass"
                                required
                            >
                                <option value="" disabled>
                                    Pilih proyek
                                </option>

                                <option
                                    v-for="project in projects"
                                    :key="project.id"
                                    :value="project.id"
                                >
                                    {{ project.name }}
                                </option>
                            </select>

                            <p
                                v-if="errorFor('project_id')"
                                class="mt-1 text-xs text-red-600"
                            >
                                {{ errorFor('project_id') }}
                            </p>
                        </div>

                        <div class="sm:col-span-2">
                            <label for="request_type" :class="labelClass">
                                Jenis Pengajuan
                                <span class="text-red-500">*</span>
                            </label>

                            <select
                                id="request_type"
                                v-model="form.request_type_id"
                                :class="inputClass"
                                required
                            >
                                <option value="" disabled>
                                    Pilih jenis pengajuan
                                </option>

                                <option
                                    v-for="type in requestTypes"
                                    :key="type.id"
                                    :value="type.id"
                                >
                                    {{ type.name }}
                                </option>
                            </select>

                            <p
                                v-if="errorFor('request_type_id')"
                                class="mt-1 text-xs text-red-600"
                            >
                                {{ errorFor('request_type_id') }}
                            </p>
                        </div>
                    </div>
                </section>

                <!-- Informasi pembayaran -->
                <section
                    class="rounded-xl border border-[#E6EAED] bg-white p-5 sm:p-6"
                >
                    <div class="mb-5 flex items-center gap-3">
                        <div
                            class="flex h-10 w-10 items-center justify-center rounded-lg bg-[#EFFAF3] text-[#12853F]"
                        >
                            <Wallet :size="20" />
                        </div>

                        <div>
                            <h2 class="text-[15px] font-bold text-[#111A2B]">
                                Informasi Pembayaran
                            </h2>
                            <p class="text-xs text-[#687585]">
                                Masukkan nominal dan rekening penerima.
                            </p>
                        </div>
                    </div>

                    <div class="space-y-5">
                        <div>
                            <label for="amount" :class="labelClass">
                                Nominal Pengajuan (Rp)
                                <span class="text-red-500">*</span>
                            </label>

                            <input
                                id="amount"
                                v-model="form.amount"
                                type="number"
                                min="0.01"
                                max="9999999999999.99"
                                step="0.01"
                                placeholder="Contoh: 1500000"
                                :class="inputClass"
                                required
                            />

                            <p class="mt-1.5 text-xs text-[#687585]">
                                Nilai pengajuan:
                                <span class="font-semibold text-[#12853F]">
                                    {{ currencyPreview }}
                                </span>
                            </p>

                            <p
                                v-if="errorFor('amount')"
                                class="mt-1 text-xs text-red-600"
                            >
                                {{ errorFor('amount') }}
                            </p>
                        </div>

                        <div>
                            <label for="recipient_name" :class="labelClass">
                                Nama Penerima
                                <span class="text-red-500">*</span>
                            </label>

                            <div class="relative">
                                <UserRound
                                    :size="17"
                                    class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-[#8995A3]"
                                />

                                <input
                                    id="recipient_name"
                                    v-model="form.recipient_name"
                                    type="text"
                                    maxlength="255"
                                    placeholder="Nama lengkap penerima pembayaran"
                                    :class="[inputClass, 'pl-10']"
                                    required
                                />
                            </div>

                            <p
                                v-if="errorFor('recipient_name')"
                                class="mt-1 text-xs text-red-600"
                            >
                                {{ errorFor('recipient_name') }}
                            </p>
                        </div>

                        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                            <div>
                                <label for="bank_name" :class="labelClass">
                                    Nama Bank
                                    <span class="text-red-500">*</span>
                                </label>

                                <div class="relative">
                                    <Building2
                                        :size="17"
                                        class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-[#8995A3]"
                                    />

                                    <input
                                        id="bank_name"
                                        v-model="form.bank_name"
                                        type="text"
                                        maxlength="255"
                                        placeholder="Contoh: BCA"
                                        :class="[inputClass, 'pl-10']"
                                        required
                                    />
                                </div>

                                <p
                                    v-if="errorFor('bank_name')"
                                    class="mt-1 text-xs text-red-600"
                                >
                                    {{ errorFor('bank_name') }}
                                </p>
                            </div>

                            <div>
                                <label for="account_number" :class="labelClass">
                                    Nomor Rekening
                                    <span class="text-red-500">*</span>
                                </label>

                                <input
                                    id="account_number"
                                    v-model="form.account_number"
                                    type="text"
                                    maxlength="255"
                                    inputmode="numeric"
                                    autocomplete="off"
                                    placeholder="Nomor rekening penerima"
                                    :class="inputClass"
                                    required
                                />

                                <p
                                    v-if="errorFor('account_number')"
                                    class="mt-1 text-xs text-red-600"
                                >
                                    {{ errorFor('account_number') }}
                                </p>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- Keterangan -->
                <section
                    class="rounded-xl border border-[#E6EAED] bg-white p-5 sm:p-6"
                >
                    <div class="mb-5 flex items-center gap-3">
                        <div
                            class="flex h-10 w-10 items-center justify-center rounded-lg bg-[#EFFAF3] text-[#12853F]"
                        >
                            <FileText :size="20" />
                        </div>

                        <div>
                            <h2 class="text-[15px] font-bold text-[#111A2B]">
                                Keterangan Kegiatan
                            </h2>
                            <p class="text-xs text-[#687585]">
                                Jelaskan kebutuhan penggunaan dana.
                            </p>
                        </div>
                    </div>

                    <label for="activity_description" :class="labelClass">
                        Deskripsi Kegiatan
                        <span class="text-red-500">*</span>
                    </label>

                    <textarea
                        id="activity_description"
                        v-model="form.activity_description"
                        rows="5"
                        maxlength="5000"
                        placeholder="Jelaskan tujuan, kegiatan, dan kebutuhan pembayaran..."
                        class="mt-1.5 w-full resize-y rounded-lg border border-[#DDE3E8] bg-white px-3 py-3 text-[13px] text-[#111A2B] outline-none transition focus:border-[#12853F] focus:ring-2 focus:ring-[#12853F]/10"
                        required
                    ></textarea>

                    <div class="mt-1 flex justify-between gap-3">
                        <p
                            v-if="errorFor('activity_description')"
                            class="text-xs text-red-600"
                        >
                            {{ errorFor('activity_description') }}
                        </p>

                        <p class="ml-auto text-xs text-[#8995A3]">
                            {{ form.activity_description.length }}/5000
                        </p>
                    </div>
                </section>

                <!-- Dokumen pendukung -->
                <section
                    class="rounded-xl border border-[#E6EAED] bg-white p-5 sm:p-6"
                >
                    <div class="mb-5 flex items-center gap-3">
                        <div
                            class="flex h-10 w-10 items-center justify-center rounded-lg bg-[#EFFAF3] text-[#12853F]"
                        >
                            <Paperclip :size="20" />
                        </div>

                        <div>
                            <h2 class="text-[15px] font-bold text-[#111A2B]">
                                Dokumen Pendukung
                            </h2>

                            <p class="text-xs text-[#687585]">
                                Lampirkan nota, kuitansi, invoice, atau bukti pengeluaran.
                            </p>
                        </div>
                    </div>

                    <input
                        ref="fileInput"
                        type="file"
                        accept=".pdf,.jpg,.jpeg,.png"
                        multiple
                        class="hidden"
                        @change="handleFiles"
                    />

                    <button
                        type="button"
                        :disabled="form.processing || form.attachments.length >= MAX_FILES"
                        class="flex w-full flex-col items-center justify-center rounded-xl border-2 border-dashed border-[#CFE1D5] bg-[#FAFDFB] px-5 py-8 text-center transition hover:border-[#12853F] hover:bg-[#F5FBF7] disabled:cursor-not-allowed disabled:opacity-50"
                        @click="openFilePicker"
                    >
                        <div
                            class="mb-3 flex h-12 w-12 items-center justify-center rounded-xl bg-[#EFFAF3] text-[#12853F]"
                        >
                            <UploadCloud :size="24" />
                        </div>

                        <span class="text-[13px] font-semibold text-[#111A2B]">
                            Klik untuk memilih dokumen
                        </span>

                        <span class="mt-1 text-xs text-[#687585]">
                            PDF, JPG, JPEG, PNG — maksimal 5 MB per file
                        </span>

                        <span class="mt-2 text-xs font-medium text-[#12853F]">
                            {{ form.attachments.length }}/{{ MAX_FILES }} file dipilih
                        </span>
                    </button>

                    <p
                        v-if="attachmentError || form.errors.attachments"
                        class="mt-2 text-xs text-red-600"
                    >
                        {{ attachmentError || form.errors.attachments }}
                    </p>

                    <p
                        v-if="form.errors['attachments.0']"
                        class="mt-2 text-xs text-red-600"
                    >
                        {{ form.errors['attachments.0'] }}
                    </p>

                    <!-- Daftar file -->
                    <div
                        v-if="form.attachments.length > 0"
                        class="mt-4 space-y-2"
                    >
                        <div
                            v-for="(file, index) in form.attachments"
                            :key="`${file.name}-${file.lastModified}-${index}`"
                            class="flex items-center gap-3 rounded-lg border border-[#E6EAED] px-3 py-3"
                        >
                            <div
                                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#F1F5F3] text-[#12853F]"
                            >
                                <Paperclip :size="17" />
                            </div>

                            <div class="min-w-0 flex-1">
                                <p
                                    class="truncate text-[13px] font-semibold text-[#111A2B]"
                                    :title="file.name"
                                >
                                    {{ file.name }}
                                </p>

                                <p class="mt-0.5 text-xs text-[#8995A3]">
                                    {{ formatFileSize(file.size) }}
                                </p>
                            </div>

                            <button
                                type="button"
                                :disabled="form.processing"
                                class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-[#8995A3] hover:bg-red-50 hover:text-red-600 disabled:opacity-50"
                                :aria-label="`Hapus ${file.name}`"
                                @click="removeFile(index)"
                            >
                                <X :size="18" />
                            </button>
                        </div>
                    </div>
                </section>

                                <!-- Informasi -->
                <div
                    class="flex items-start gap-3 rounded-xl border border-[#DCEDE3] bg-[#F5FBF7] p-4"
                >
                    <AlertCircle
                        :size="19"
                        class="mt-0.5 shrink-0 text-[#12853F]"
                    />

                    <p class="text-[13px] leading-6 text-[#476354]">
                        Semua kolom wajib diisi, termasuk ketika menyimpan
                        sebagai draft. Draft hanya terlihat oleh Anda.
                        Setelah dikirim, pengajuan akan masuk ke proses
                        verifikasi Admin Finance.
                    </p>
                </div>

                <!-- Aksi -->
                <div
                    class="flex flex-col-reverse gap-3 rounded-xl border border-[#E6EAED] bg-white p-5 sm:flex-row sm:items-center sm:justify-between sm:p-6"
                >
                    <Link
                        href="/pm/payment-requests"
                        class="inline-flex h-11 items-center justify-center rounded-lg border border-[#DDE3E8] px-5 text-[13px] font-semibold text-[#687585] hover:bg-[#F6F8F9]"
                    >
                        Batal
                    </Link>

                    <div class="flex flex-col gap-3 sm:flex-row">
                        <button
                            type="button"
                            :disabled="isSubmitting"
                            class="inline-flex h-11 items-center justify-center gap-2 rounded-lg border border-[#12853F] px-5 text-[13px] font-semibold text-[#12853F] transition hover:bg-[#EFFAF3] disabled:cursor-not-allowed disabled:opacity-50"
                            @click="submit('draft')"
                        >
                            <Save :size="17" />
                            {{
                                isSubmitting && submitAction === 'draft'
                                    ? 'Menyimpan...'
                                    : 'Simpan Draft'
                            }}
                        </button>

                        <button
                            type="button"
                            :disabled="isSubmitting"
                            class="inline-flex h-11 items-center justify-center gap-2 rounded-lg bg-[#12853F] px-5 text-[13px] font-semibold text-white transition hover:bg-[#0E6E34] disabled:cursor-not-allowed disabled:opacity-50"
                            @click="openSubmitConfirmation"
                        >
                            <Send :size="17" />
                            {{
                                isSubmitting && submitAction === 'submit'
                                    ? 'Mengirim...'
                                    : 'Kirim Pengajuan'
                            }}
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <AppModal
            :open="submitConfirmationOpen"
            title="Konfirmasi Pengajuan"
            size="sm"
            @update:open="updateSubmitConfirmation"
        >
            <div class="space-y-4 px-6 py-5">
                <p class="text-sm leading-6 text-[#4B5667]">
                    Pengajuan sebesar
                    <strong class="tabular-nums text-[#111A2B]">{{ currencyPreview }}</strong>
                    akan dikirim ke Admin Finance dan memulai siklus approval.
                </p>

                <div
                    v-if="attachmentError || Object.keys(form.errors).length"
                    class="rounded-lg border border-[#F2C5C5] bg-[#FDE8E8] px-3 py-2.5 text-xs leading-5 text-[#C62828]"
                    role="alert"
                >
                    <p class="font-semibold">
                        Periksa kembali data sebelum mengirim.
                    </p>
                    <ul class="mt-1 list-inside list-disc">
                        <li v-if="attachmentError">{{ attachmentError }}</li>
                        <li
                            v-for="(error, field) in form.errors"
                            :key="field"
                        >
                            {{ error }}
                        </li>
                    </ul>
                </div>
            </div>

            <footer class="flex flex-col-reverse gap-3 border-t border-[#E6EAED] bg-[#F9FBFA] px-6 py-4 sm:flex-row sm:justify-end">
                <button
                    type="button"
                    :disabled="form.processing"
                    class="inline-flex h-10 items-center justify-center rounded-lg border border-[#D5DBE0] bg-white px-4 text-sm font-semibold text-[#111A2B] transition hover:bg-[#F9FBFA] disabled:cursor-not-allowed disabled:opacity-50"
                    @click="submitConfirmationOpen = false"
                >
                    Batal
                </button>
                <button
                    type="button"
                    :disabled="form.processing"
                    class="inline-flex h-10 items-center justify-center gap-2 rounded-lg bg-[#12853F] px-4 text-sm font-semibold text-white transition hover:bg-[#0E6F34] disabled:cursor-not-allowed disabled:opacity-50"
                    @click="submit('submit')"
                >
                    <Send :size="16" />
                    {{ form.processing ? 'Mengirim...' : 'Kirim Pengajuan' }}
                </button>
            </footer>
        </AppModal>
    </AppLayout>
</template>
