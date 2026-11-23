<script setup>
import { computed, ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import {
    ArrowLeft,
    FileText,
    Paperclip,
    Save,
    Trash2,
    UploadCloud,
    X,
} from 'lucide-vue-next';
import AppLayout from '../../../Layouts/AppLayout.vue';
import AppModal from '../../../Components/AppModal.vue';

const props = defineProps({
    paymentRequest: {
        type: Object,
        required: true,
    },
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
    region_id: props.paymentRequest.region_id,
    project_id: props.paymentRequest.project_id,
    request_type_id: props.paymentRequest.request_type_id,
    amount: props.paymentRequest.amount,
    recipient_name: props.paymentRequest.recipient_name ?? '',
    bank_name: props.paymentRequest.bank_name ?? '',
    account_number: props.paymentRequest.account_number ?? '',
    activity_description: props.paymentRequest.activity_description ?? '',
    attachments: [],
    remove_attachments: [],
});

const fileInput = ref(null);
const attachmentError = ref('');
const removeModalOpen = ref(false);
const pendingRemoval = ref(null);

const MAX_FILES = 5;
const MAX_FILE_SIZE = 5 * 1024 * 1024;
const ALLOWED_TYPES = [
    'application/pdf',
    'image/jpeg',
    'image/png',
];

const isEditable = computed(() =>
    ['draft', 'returned'].includes(props.paymentRequest.status)
);

const attachmentErrors = computed(() =>
    Object.entries(form.errors)
        .filter(([field]) =>
            field === 'attachments'
            || field.startsWith('attachments.')
            || field === 'remove_attachments'
            || field.startsWith('remove_attachments.')
        )
        .map(([, message]) => message)
);

const remainingExistingFiles = computed(() =>
    (props.paymentRequest.attachments ?? []).filter(
        (file) => !form.remove_attachments.includes(file.id)
    )
);

const totalFileCount = computed(
    () => remainingExistingFiles.value.length + form.attachments.length
);

function submitForm() {
    if (!isEditable.value || form.processing) return;
    if (attachmentError.value) return;

    form
        .transform((data) => ({
            ...data,
            _method: 'put',
        }))
        .post(`/pm/payment-requests/${props.paymentRequest.id}`, {
            forceFormData: true,
            preserveScroll: true,
        });
}

function formatFileSize(bytes) {
    if (!bytes) return '-';
    return `${(bytes / 1024 / 1024).toFixed(2)} MB`;
}

function openFilePicker() {
    fileInput.value?.click();
}

function clearAttachmentErrors() {
    attachmentError.value = '';

    for (const field of Object.keys(form.errors)) {
        if (
            field === 'attachments'
            || field.startsWith('attachments.')
            || field === 'remove_attachments'
            || field.startsWith('remove_attachments.')
        ) {
            form.clearErrors(field);
        }
    }
}

function handleFiles(event) {
    clearAttachmentErrors();

    const selectedFiles = Array.from(event.target.files ?? []);
    const existingFiles = [...form.attachments];

    if (totalFileCount.value + selectedFiles.length > MAX_FILES) {
        attachmentError.value =
            `Maksimal ${MAX_FILES} dokumen pendukung untuk satu pengajuan.`;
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

        const duplicate = [
            ...remainingExistingFiles.value,
            ...existingFiles,
        ].some(
            (existing) =>
                existing.name === file.name
                && existing.size === file.size
                && existing.lastModified === file.lastModified
        );

        if (duplicate) {
            attachmentError.value =
                `File "${file.name}" sudah ditambahkan.`;
            event.target.value = '';
            return;
        }

        existingFiles.push(file);
    }

    form.attachments = existingFiles;
    event.target.value = '';
}

function removeNewFile(index) {
    form.attachments = form.attachments.filter(
        (_, fileIndex) => fileIndex !== index
    );
    clearAttachmentErrors();
}

function askRemoveAttachment(file) {
    pendingRemoval.value = file;
    removeModalOpen.value = true;
}

function confirmRemoveAttachment() {
    if (!pendingRemoval.value) return;

    form.remove_attachments = [
        ...form.remove_attachments,
        pendingRemoval.value.id,
    ];
    pendingRemoval.value = null;
    removeModalOpen.value = false;
    clearAttachmentErrors();
}

function restoreAttachment(attachmentId) {
    form.remove_attachments = form.remove_attachments.filter(
        (id) => id !== attachmentId
    );
    clearAttachmentErrors();
}

function updateRemoveModal(isOpen) {
    removeModalOpen.value = isOpen;

    if (!isOpen) {
        pendingRemoval.value = null;
    }
}
</script>

<template>
    <Head title="Edit Pengajuan" />

    <AppLayout>
        <div class="mx-auto max-w-[1000px] px-4 py-6 sm:px-6 lg:px-8">
            <Link
                href="/pm/payment-requests"
                class="mb-4 inline-flex items-center gap-2 text-sm font-medium text-[#687585] hover:text-[#12853F]"
            >
                <ArrowLeft :size="17" />
                Kembali ke Pengajuan Saya
            </Link>

            <div class="mb-6">
                <h1 class="text-[24px] font-bold text-[#111A2B]">
                    Edit Pengajuan
                </h1>
                <p class="mt-1 text-sm text-[#687585]">
                    {{ paymentRequest.request_number }}
                </p>
            </div>

            <form
                class="space-y-5"
                @submit.prevent="submitForm"
            >
                <section class="rounded-xl border border-[#E6EAED] bg-white p-5 sm:p-6">
                    <h2 class="mb-5 text-base font-bold text-[#111A2B]">
                        Informasi Pengajuan
                    </h2>

                    <div class="grid gap-5 sm:grid-cols-2">
                        <div>
                            <label class="mb-2 block text-sm font-medium">
                                Regional
                            </label>
                            <select
                                v-model="form.region_id"
                                class="w-full rounded-lg border border-[#DDE3E8] px-3 py-2.5 text-sm"
                            >
                                <option value="">Pilih Regional</option>
                                <option
                                    v-for="region in regions"
                                    :key="region.id"
                                    :value="region.id"
                                    :disabled="!region.is_active"
                                >
                                    {{ region.name }}
                                </option>
                            </select>
                            <p v-if="form.errors.region_id" class="mt-1 text-xs text-red-600">
                                {{ form.errors.region_id }}
                            </p>
                        </div>

                        <div>
                            <label class="mb-2 block text-sm font-medium">
                                Proyek
                            </label>
                            <select
                                v-model="form.project_id"
                                class="w-full rounded-lg border border-[#DDE3E8] px-3 py-2.5 text-sm"
                            >
                                <option value="">Pilih Proyek</option>
                                <option
                                    v-for="project in projects"
                                    :key="project.id"
                                    :value="project.id"
                                    :disabled="!project.is_active"
                                >
                                    {{ project.name }}
                                </option>
                            </select>
                            <p v-if="form.errors.project_id" class="mt-1 text-xs text-red-600">
                                {{ form.errors.project_id }}
                            </p>
                        </div>

                        <div>
                            <label class="mb-2 block text-sm font-medium">
                                Jenis Pengajuan
                            </label>
                            <select
                                v-model="form.request_type_id"
                                class="w-full rounded-lg border border-[#DDE3E8] px-3 py-2.5 text-sm"
                            >
                                <option value="">Pilih Jenis Pengajuan</option>
                                <option
                                    v-for="type in requestTypes"
                                    :key="type.id"
                                    :value="type.id"
                                    :disabled="!type.is_active"
                                >
                                    {{ type.name }}
                                </option>
                            </select>
                            <p v-if="form.errors.request_type_id" class="mt-1 text-xs text-red-600">
                                {{ form.errors.request_type_id }}
                            </p>
                        </div>

                        <div>
                            <label class="mb-2 block text-sm font-medium">
                                Nominal (Rp)
                            </label>
                            <input
                                v-model="form.amount"
                                type="number"
                                min="1"
                                step="0.01"
                                class="w-full rounded-lg border border-[#DDE3E8] px-3 py-2.5 text-sm"
                            />
                            <p v-if="form.errors.amount" class="mt-1 text-xs text-red-600">
                                {{ form.errors.amount }}
                            </p>
                        </div>

                        <div>
                            <label class="mb-2 block text-sm font-medium">
                                Nama Penerima
                            </label>
                            <input
                                v-model="form.recipient_name"
                                type="text"
                                class="w-full rounded-lg border border-[#DDE3E8] px-3 py-2.5 text-sm"
                            />
                            <p v-if="form.errors.recipient_name" class="mt-1 text-xs text-red-600">
                                {{ form.errors.recipient_name }}
                            </p>
                        </div>

                        <div>
                            <label class="mb-2 block text-sm font-medium">
                                Nama Bank
                            </label>
                            <input
                                v-model="form.bank_name"
                                type="text"
                                class="w-full rounded-lg border border-[#DDE3E8] px-3 py-2.5 text-sm"
                            />
                            <p v-if="form.errors.bank_name" class="mt-1 text-xs text-red-600">
                                {{ form.errors.bank_name }}
                            </p>
                        </div>

                        <div class="sm:col-span-2">
                            <label class="mb-2 block text-sm font-medium">
                                Nomor Rekening
                            </label>
                            <input
                                v-model="form.account_number"
                                type="text"
                                class="w-full rounded-lg border border-[#DDE3E8] px-3 py-2.5 text-sm"
                            />
                            <p v-if="form.errors.account_number" class="mt-1 text-xs text-red-600">
                                {{ form.errors.account_number }}
                            </p>
                        </div>

                        <div class="sm:col-span-2">
                            <label class="mb-2 block text-sm font-medium">
                                Deskripsi Kegiatan
                            </label>
                            <textarea
                                v-model="form.activity_description"
                                rows="5"
                                class="w-full rounded-lg border border-[#DDE3E8] px-3 py-2.5 text-sm"
                            ></textarea>
                            <p v-if="form.errors.activity_description" class="mt-1 text-xs text-red-600">
                                {{ form.errors.activity_description }}
                            </p>
                        </div>
                    </div>
                </section>

                <section class="rounded-xl border border-[#E6EAED] bg-white p-5 sm:p-6">
                    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                        <div class="flex items-center gap-2">
                            <Paperclip :size="19" class="text-[#12853F]" />
                            <h2 class="text-base font-bold text-[#111A2B]">
                                Dokumen Pendukung
                            </h2>
                        </div>

                        <span class="text-xs font-medium text-[#687585]">
                            {{ totalFileCount }}/{{ MAX_FILES }} dokumen
                        </span>
                    </div>

                    <div v-if="paymentRequest.attachments?.length" class="space-y-2">
                        <div
                            v-for="file in paymentRequest.attachments"
                            :key="file.id"
                            class="flex flex-wrap items-center gap-3 rounded-lg border p-3"
                            :class="form.remove_attachments.includes(file.id)
                                ? 'border-[#F2C5C5] bg-[#FDE8E8]/40'
                                : 'border-[#E6EAED] bg-white'"
                        >
                            <FileText :size="19" class="text-[#12853F]" />
                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-medium text-[#111A2B]">
                                    {{ file.original_name }}
                                </p>
                                <p class="text-xs text-[#687585]">
                                    {{ formatFileSize(file.file_size) }}
                                </p>
                                <p
                                    v-if="form.remove_attachments.includes(file.id)"
                                    class="mt-1 text-xs font-medium text-[#C62828]"
                                >
                                    Akan dihapus setelah perubahan disimpan.
                                </p>
                            </div>
                            <a
                                :href="`/pm/payment-requests/${paymentRequest.id}/attachments/${file.id}/preview`"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="shrink-0 rounded-lg border border-[#DDE3E8] px-3 py-2 text-xs font-semibold text-[#12853F] hover:bg-[#EFFAF3]"
                            >
                                Lihat File
                            </a>
                            <button
                                v-if="!form.remove_attachments.includes(file.id)"
                                type="button"
                                :disabled="form.processing"
                                class="inline-flex h-9 shrink-0 items-center gap-1.5 rounded-lg border border-[#F2C5C5] px-3 text-xs font-semibold text-[#C62828] transition hover:bg-[#FDE8E8] disabled:cursor-not-allowed disabled:opacity-50"
                                @click="askRemoveAttachment(file)"
                            >
                                <Trash2 :size="14" />
                                Hapus
                            </button>
                            <button
                                v-else
                                type="button"
                                :disabled="form.processing"
                                class="inline-flex h-9 shrink-0 items-center gap-1.5 rounded-lg border border-[#D5DBE0] bg-white px-3 text-xs font-semibold text-[#4B5667] transition hover:bg-[#F9FBFA] disabled:cursor-not-allowed disabled:opacity-50"
                                @click="restoreAttachment(file.id)"
                            >
                                <X :size="14" />
                                Batalkan
                            </button>
                        </div>
                    </div>

                    <div v-if="form.attachments.length" class="mt-3 space-y-2">
                        <p class="text-xs font-semibold text-[#465365]">
                            Dokumen baru
                        </p>
                        <div
                            v-for="(file, index) in form.attachments"
                            :key="`${file.name}-${file.lastModified}`"
                            class="flex items-center gap-3 rounded-lg border border-[#E6EAED] bg-[#F9FBFA] p-3"
                        >
                            <FileText :size="19" class="shrink-0 text-[#12853F]" />
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-medium text-[#111A2B]">
                                    {{ file.name }}
                                </p>
                                <p class="text-xs text-[#687585]">
                                    {{ formatFileSize(file.size) }}
                                </p>
                            </div>
                            <button
                                type="button"
                                :disabled="form.processing"
                                class="inline-flex h-9 shrink-0 items-center gap-1.5 rounded-lg border border-[#D5DBE0] bg-white px-3 text-xs font-semibold text-[#4B5667] transition hover:bg-[#F1F3F5] disabled:cursor-not-allowed disabled:opacity-50"
                                :aria-label="`Batalkan penambahan ${file.name}`"
                                @click="removeNewFile(index)"
                            >
                                <X :size="14" />
                                Batalkan
                            </button>
                        </div>
                    </div>

                    <p
                        v-if="!paymentRequest.attachments?.length && !form.attachments.length"
                        class="text-sm text-[#8995A3]"
                    >
                        Belum ada dokumen pendukung.
                    </p>

                    <input
                        ref="fileInput"
                        type="file"
                        accept=".pdf,.jpg,.jpeg,.png"
                        multiple
                        class="hidden"
                        @change="handleFiles"
                    />

                    <div class="mt-4 flex flex-wrap items-center gap-3">
                        <button
                            type="button"
                            :disabled="form.processing || totalFileCount >= MAX_FILES"
                            class="inline-flex h-10 items-center gap-2 rounded-lg border border-[#D5DBE0] bg-white px-4 text-sm font-semibold text-[#12853F] transition hover:bg-[#EFFAF3] disabled:cursor-not-allowed disabled:opacity-50"
                            @click="openFilePicker"
                        >
                            <UploadCloud :size="17" />
                            Tambah Dokumen
                        </button>
                        <p class="text-xs text-[#687585]">
                            PDF, JPG, JPEG, atau PNG; maksimal 5 MB per file.
                        </p>
                    </div>

                    <div
                        v-if="attachmentError || attachmentErrors.length"
                        class="mt-3 rounded-lg border border-[#F2C5C5] bg-[#FDE8E8] px-3 py-2.5 text-xs leading-5 text-[#C62828]"
                        role="alert"
                    >
                        <p v-if="attachmentError">{{ attachmentError }}</p>
                        <p
                            v-for="(error, index) in attachmentErrors"
                            :key="`${index}-${error}`"
                        >
                            {{ error }}
                        </p>
                    </div>

                    <div v-if="form.progress" class="mt-3">
                        <div class="mb-1 flex justify-between text-xs text-[#687585]">
                            <span>Mengunggah dokumen...</span>
                            <span>{{ form.progress.percentage }}%</span>
                        </div>
                        <div class="h-2 overflow-hidden rounded-full bg-[#E6EAED]">
                            <div
                                class="h-full rounded-full bg-[#12853F] transition-all"
                                :style="{ width: `${form.progress.percentage}%` }"
                            ></div>
                        </div>
                    </div>

                    <p class="mt-3 text-xs text-[#687585]">
                        Perubahan lampiran diterapkan setelah Anda memilih Simpan Perubahan.
                    </p>
                </section>

                <div class="flex flex-wrap justify-end gap-3">
                    <Link
                        href="/pm/payment-requests"
                        class="rounded-lg border border-[#DDE3E8] bg-white px-5 py-2.5 text-sm font-semibold text-[#687585] hover:bg-[#F6F8F9]"
                    >
                        Batal
                    </Link>

                    <button
                        type="submit"
                        :disabled="form.processing || !isEditable"
                        class="inline-flex items-center gap-2 rounded-lg bg-[#12853F] px-5 py-2.5 text-sm font-semibold text-white hover:bg-[#0E6E34] disabled:opacity-50"
                    >
                        <Save :size="17" />
                        {{ form.processing ? 'Menyimpan...' : 'Simpan Perubahan' }}
                    </button>
                </div>
            </form>
        </div>

        <AppModal
            :open="removeModalOpen"
            title="Hapus Dokumen Pendukung"
            size="sm"
            @update:open="updateRemoveModal"
        >
            <div class="space-y-3 px-6 py-5">
                <p class="text-sm leading-6 text-[#4B5667]">
                    Dokumen
                    <strong class="text-[#111A2B]">
                        {{ pendingRemoval?.original_name }}
                    </strong>
                    akan dihapus dari pengajuan setelah Anda menyimpan perubahan.
                </p>
                <p class="text-xs leading-5 text-[#687585]">
                    Anda masih dapat membatalkan penghapusan sebelum menyimpan.
                </p>
            </div>

            <footer class="flex flex-col-reverse gap-3 border-t border-[#E6EAED] bg-[#F9FBFA] px-6 py-4 sm:flex-row sm:justify-end">
                <button
                    type="button"
                    class="inline-flex h-10 items-center justify-center rounded-lg border border-[#D5DBE0] bg-white px-4 text-sm font-semibold text-[#111A2B] transition hover:bg-[#F9FBFA]"
                    @click="updateRemoveModal(false)"
                >
                    Batal
                </button>
                <button
                    type="button"
                    class="inline-flex h-10 items-center justify-center gap-2 rounded-lg bg-[#C62828] px-4 text-sm font-semibold text-white transition hover:bg-[#B42318]"
                    @click="confirmRemoveAttachment"
                >
                    <Trash2 :size="16" />
                    Hapus Lampiran
                </button>
            </footer>
        </AppModal>
    </AppLayout>
</template>
