<script setup>
import { computed, ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import {
    ArrowLeft,
    FileText,
    Paperclip,
    Clock3,
    CheckCircle2,
    XCircle,
    RotateCcw,
    ShieldCheck,
    Wallet,
} from 'lucide-vue-next';

import AppLayout from '../../Layouts/AppLayout.vue';
import ApprovalSignature from '../../Components/ApprovalSignature.vue';
import PaymentRequestActionModal from '../../Components/PaymentRequestActionModal.vue';

const props = defineProps({
    paymentRequest: {
        type: Object,
        required: true,
    },
    currentRole: {
        type: String,
        required: true,
    },
    currentUserName: {
        type: String,
        required: true,
    },
    currentStageLabel: {
        type: String,
        default: null,
    },
    canDecide: {
        type: Boolean,
        default: false,
    },
    canDisburse: {
        type: Boolean,
        default: false,
    },
});

const item = computed(() => props.paymentRequest);
const actionModalOpen = ref(false);
const activeAction = ref('approved');

const statusLabels = {
    draft: 'Draft',
    submitted: 'Diajukan',
    returned: 'Dikembalikan',
    rejected: 'Ditolak',
    approved: 'Disetujui',
    completed: 'Selesai',
};

const statusStyles = {
    draft: 'bg-[#F1F3F5] text-[#4B5667]',
    submitted: 'bg-[#E3F6EA] text-[#12853F]',
    returned: 'bg-[#FFF3D3] text-[#A15C07]',
    rejected: 'bg-[#FDE8E8] text-[#C62828]',
    approved: 'bg-[#E6F0FF] text-[#1D5FD1]',
    completed: 'bg-[#D3F0DE] text-[#0B5A2A]',
};

const actionLabels = {
    approved: 'Disetujui',
    rejected: 'Ditolak',
    returned: 'Dikembalikan',
};

const stageLabels = {
    admin_finance: 'Admin Finance',
    pm_office: 'PM Office',
    head_admin_finance: 'Head Admin Finance',
    owner: 'Owner',
};

function openAction(action) {
    activeAction.value = action;
    actionModalOpen.value = true;
}

function formatCurrency(value) {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(Number(value ?? 0));
}

function formatDate(value) {
    if (!value) return '-';

    const date = new Date(value);

    if (Number.isNaN(date.getTime())) return '-';

    return new Intl.DateTimeFormat('id-ID', {
        dateStyle: 'medium',
        timeStyle: 'short',
    }).format(date);
}

function formatFileSize(bytes) {
    if (!bytes) return '-';

    return `${(Number(bytes) / 1024 / 1024).toFixed(2)} MB`;
}

const detailRows = computed(() => [
    ['Nomor Pengajuan', item.value.request_number],
    ['Nama Pengaju (PM)', item.value.user?.name ?? '-'],
    ['Regional', item.value.region?.name ?? '-'],
    ['Proyek', item.value.project?.name ?? '-'],
    ['Jenis Pengajuan', item.value.request_type?.name ?? '-'],
    ['Nama Penerima', item.value.recipient_name],
    ['Nama Bank', item.value.bank_name],
    ['Nomor Rekening', item.value.account_number],
    ['Nominal', formatCurrency(item.value.amount)],
    ['Tanggal Dibuat', formatDate(item.value.created_at)],
    ['Tanggal Diajukan', formatDate(item.value.submitted_at)],
]);

const histories = computed(() =>
    [...(item.value.approval_histories ?? [])].sort(
        (a, b) => new Date(a.acted_at) - new Date(b.acted_at)
    )
);

const disbursements = computed(() =>
    [...(item.value.disbursements ?? [])].sort(
        (a, b) => new Date(a.transferred_at) - new Date(b.transferred_at)
    )
);

const actionGuidance = computed(() => {
    if (props.canDecide) {
        return `Giliran persetujuan Anda sebagai ${props.currentRole}. Gunakan tombol pada bagian Tindakan Pengajuan.`;
    }

    if (props.canDisburse) {
        return 'Owner telah menyetujui pengajuan ini. Head Admin Finance dapat mencatat pencairan melalui bagian Tindakan Pengajuan.';
    }

    if (item.value.status === 'submitted' && props.currentStageLabel) {
        return `Pengajuan sedang menunggu ${props.currentStageLabel}. Anda masuk sebagai ${props.currentRole}, sehingga tindakan belum tersedia.`;
    }

    if (item.value.status === 'submitted') {
        return 'Tahap persetujuan pengajuan ini belum dapat ditentukan. Hubungi Administrator Sistem untuk pemeriksaan.';
    }

    if (item.value.status === 'approved') {
        return 'Persetujuan Owner selesai. Pengajuan menunggu pencairan oleh Head Admin Finance.';
    }

    if (item.value.status === 'returned') {
        return 'Pengajuan dikembalikan kepada PM untuk diperbaiki dan dikirim ulang.';
    }

    if (item.value.status === 'rejected') {
        return 'Pengajuan ditolak dan proses approval telah berakhir.';
    }

    return `Anda masuk sebagai ${props.currentRole}. Pengajuan ini tidak sedang menunggu keputusan approval.`;
});
</script>

<template>
    <Head :title="`Detail ${item.request_number}`" />

    <AppLayout>
        <div class="mx-auto max-w-[1100px] px-4 py-6 sm:px-6 lg:px-8">

            <!-- Header -->
            <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
                <div>
                    <Link
                        href="/payment-requests"
                        class="mb-3 inline-flex items-center gap-2 text-sm font-medium text-[#687585] hover:text-[#12853F]"
                    >
                        <ArrowLeft :size="17" />
                        Kembali ke Daftar Pengajuan
                    </Link>

                    <h1 class="text-[22px] font-bold text-[#111A2B]">
                        Detail Pengajuan
                    </h1>

                    <p class="mt-1 text-sm text-[#687585]">
                        {{ item.request_number }}
                    </p>
                </div>

                <span
                    class="rounded-full px-3 py-1.5 text-xs font-semibold"
                    :class="statusStyles[item.status] ?? 'bg-slate-100 text-slate-600'"
                >
                    {{ statusLabels[item.status] ?? item.status }}
                </span>
            </div>

            <div class="grid gap-5 lg:grid-cols-3">

                <!-- Konten utama -->
                <div class="space-y-5 lg:col-span-2">

                    <!-- Informasi pengajuan -->
                    <section class="rounded-xl border border-[#E6EAED] bg-white p-5 sm:p-6">
                        <h2 class="mb-5 text-[15px] font-bold text-[#111A2B]">
                            Informasi Pengajuan
                        </h2>

                        <dl class="grid gap-x-6 gap-y-5 sm:grid-cols-2">
                            <div
                                v-for="[label, value] in detailRows"
                                :key="label"
                            >
                                <dt class="text-xs text-[#687585]">
                                    {{ label }}
                                </dt>

                                <dd class="mt-1 break-words text-[13px] font-semibold text-[#111A2B]">
                                    {{ value ?? '-' }}
                                </dd>
                            </div>
                        </dl>
                    </section>

                    <!-- Deskripsi -->
                    <section class="rounded-xl border border-[#E6EAED] bg-white p-5 sm:p-6">
                        <h2 class="mb-3 text-[15px] font-bold text-[#111A2B]">
                            Deskripsi Kegiatan
                        </h2>

                        <p class="whitespace-pre-line text-[13px] leading-6 text-[#465365]">
                            {{ item.activity_description || '-' }}
                        </p>
                    </section>

                    <!-- Lampiran -->
                    <section class="rounded-xl border border-[#E6EAED] bg-white p-5 sm:p-6">
                        <div class="mb-4 flex items-center gap-2">
                            <Paperclip :size="19" class="text-[#12853F]" />

                            <h2 class="text-[15px] font-bold text-[#111A2B]">
                                Dokumen Pendukung
                            </h2>
                        </div>

                        <div
                            v-if="item.attachments?.length"
                            class="space-y-2"
                        >
                            <div
                                v-for="file in item.attachments"
                                :key="file.id"
                                class="flex items-center gap-3 rounded-lg border border-[#E6EAED] px-3 py-3"
                            >
                                <FileText
                                    :size="20"
                                    class="shrink-0 text-[#12853F]"
                                />

                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-[13px] font-semibold text-[#111A2B]">
                                        {{ file.original_name }}
                                    </p>

                                    <p class="mt-1 text-xs text-[#8995A3]">
                                        {{ formatFileSize(file.file_size) }}
                                    </p>
                                </div>

                                <a
                                    :href="`/payment-requests/${item.id}/attachments/${file.id}/preview`"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="shrink-0 rounded-lg border border-[#DDE3E8] px-3 py-2 text-xs font-semibold text-[#12853F] hover:bg-[#EFFAF3]"
                                >
                                    Lihat File
                                </a>
                            </div>
                        </div>

                        <p v-else class="text-sm text-[#8995A3]">
                            Belum ada dokumen pendukung.
                        </p>
                    </section>
                </div>

                <!-- Kolom kanan -->
                <div class="space-y-5">
                    <section
                        v-if="canDecide || canDisburse"
                        class="rounded-xl border border-[#E6EAED] bg-white p-5"
                    >
                        <h2 class="mb-2 text-[15px] font-semibold leading-[22px] text-[#111A2B]">
                            Tindakan Pengajuan
                        </h2>
                        <p class="mb-4 text-[13px] leading-5 text-[#4B5667]">
                            <template v-if="canDecide">
                                Giliran persetujuan: <strong>{{ currentStageLabel }}</strong>
                            </template>
                            <template v-else>
                                Pengajuan telah disetujui Owner dan siap dicairkan.
                            </template>
                        </p>

                        <div v-if="canDecide" class="grid gap-2">
                            <button
                                type="button"
                                class="inline-flex h-10 items-center justify-center rounded-lg border border-[#D5DBE0] bg-white px-4 text-sm font-semibold text-[#4B5667] transition hover:bg-[#F9FBFA] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#12853F]/25"
                                @click="openAction('returned')"
                            >
                                Kembalikan
                            </button>
                            <div class="grid grid-cols-2 gap-2">
                                <button
                                    type="button"
                                    class="inline-flex h-10 items-center justify-center rounded-lg border border-[#D5DBE0] bg-white px-3 text-sm font-semibold text-[#C62828] transition hover:bg-[#FDE8E8] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#12853F]/25"
                                    @click="openAction('rejected')"
                                >
                                    Tolak
                                </button>
                                <button
                                    type="button"
                                    class="inline-flex h-10 items-center justify-center rounded-lg bg-[#12853F] px-3 text-sm font-semibold text-white transition hover:bg-[#0E6F34] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#12853F]/25"
                                    @click="openAction('approved')"
                                >
                                    Setujui
                                </button>
                            </div>
                        </div>

                        <button
                            v-else
                            type="button"
                            class="inline-flex h-10 w-full items-center justify-center gap-2 rounded-lg bg-[#12853F] px-4 text-sm font-semibold text-white transition hover:bg-[#0E6F34] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#12853F]/25"
                            @click="openAction('disbursement')"
                        >
                            <Wallet :size="17" />
                            Catat Pencairan
                        </button>
                    </section>

                    <!-- Status -->
                    <section class="rounded-xl border border-[#E6EAED] bg-white p-5">
                        <h2 class="mb-4 text-[15px] font-bold text-[#111A2B]">
                            Status Pengajuan
                        </h2>

                        <div class="space-y-4">
                            <div class="flex gap-3">
                                <Clock3
                                    :size="18"
                                    class="mt-0.5 shrink-0 text-[#12853F]"
                                />

                                <div>
                                    <p class="text-[13px] font-semibold text-[#111A2B]">
                                        Dibuat oleh {{ item.user?.name ?? 'PM' }}
                                    </p>

                                    <p class="mt-1 text-xs text-[#687585]">
                                        {{ formatDate(item.created_at) }}
                                    </p>
                                </div>
                            </div>

                            <div v-if="item.submitted_at" class="flex gap-3">
                                <CheckCircle2
                                    :size="18"
                                    class="mt-0.5 shrink-0 text-[#12853F]"
                                />

                                <div>
                                    <p class="text-[13px] font-semibold text-[#111A2B]">
                                        Pengajuan dikirim
                                    </p>

                                    <p class="mt-1 text-xs text-[#687585]">
                                        {{ formatDate(item.submitted_at) }}
                                    </p>
                                </div>
                            </div>

                            <div v-if="currentStageLabel" class="flex gap-3">
                                <Clock3
                                    :size="18"
                                    class="mt-0.5 shrink-0 text-[#A15C07]"
                                />
                                <div>
                                    <p class="text-[13px] font-semibold text-[#111A2B]">
                                        Menunggu {{ currentStageLabel }}
                                    </p>
                                    <p class="mt-1 text-xs text-[#6B7686]">
                                        Siklus pengajuan {{ item.submission_cycle }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    </section>

                    <!-- Riwayat persetujuan -->
                    <section class="rounded-xl border border-[#E6EAED] bg-white p-5">
                        <h2 class="mb-4 text-[15px] font-bold text-[#111A2B]">
                            Riwayat Persetujuan
                        </h2>

                        <div v-if="histories.length" class="space-y-4">
                            <div
                                v-for="history in histories"
                                :key="history.id"
                                class="border-l-2 border-[#DCEBE1] pl-3"
                            >
                                <div class="flex items-center gap-2">
                                    <XCircle
                                        v-if="history.action === 'rejected'"
                                        :size="16"
                                        class="text-red-600"
                                    />

                                    <RotateCcw
                                        v-else-if="history.action === 'returned'"
                                        :size="16"
                                        class="text-amber-600"
                                    />

                                    <CheckCircle2
                                        v-else
                                        :size="16"
                                        class="text-[#12853F]"
                                    />

                                    <span class="text-[13px] font-semibold text-[#111A2B]">
                                        {{ actionLabels[history.action] ?? history.action }}
                                    </span>
                                </div>

                                <p class="mt-1 text-xs text-[#687585]">
                                    {{ stageLabels[history.stage] ?? history.stage }}
                                    · Siklus {{ history.cycle_number }}
                                </p>

                                <p class="mt-1 text-xs text-[#687585]">
                                    Oleh: {{ history.approver?.name ?? '-' }}
                                </p>

                                <p class="mt-1 text-xs text-[#687585]">
                                    {{ formatDate(history.acted_at) }}
                                </p>

                                <p
                                    v-if="history.notes"
                                    class="mt-2 whitespace-pre-line text-xs text-[#465365]"
                                >
                                    {{ history.notes }}
                                </p>

                                <ApprovalSignature
                                    v-if="history.signature_url"
                                    :signature-url="history.signature_url"
                                    :approver-name="history.approver?.name ?? ''"
                                    :stage="stageLabels[history.stage] ?? history.stage"
                                />
                            </div>
                        </div>

                        <p v-else class="text-sm text-[#8995A3]">
                            Belum ada riwayat persetujuan.
                        </p>
                    </section>

                    <section class="rounded-xl border border-[#E6EAED] bg-white p-5">
                        <div class="mb-4 flex items-center gap-2">
                            <Wallet :size="18" class="text-[#12853F]" />
                            <h2 class="text-[15px] font-semibold leading-[22px] text-[#111A2B]">
                                Riwayat Pencairan
                            </h2>
                        </div>

                        <div v-if="disbursements.length" class="space-y-4">
                            <div
                                v-for="disbursement in disbursements"
                                :key="disbursement.id"
                                class="border-l-2 border-[#DCEBE1] pl-3"
                            >
                                <p class="text-[13px] font-semibold text-[#111A2B]">
                                    Dicairkan oleh {{ disbursement.recorder?.name ?? '-' }}
                                </p>
                                <p class="mt-1 text-xs text-[#6B7686]">
                                    {{ formatCurrency(disbursement.transferred_amount) }}
                                    · {{ formatDate(disbursement.transferred_at) }}
                                </p>
                                <p v-if="disbursement.notes" class="mt-2 whitespace-pre-line text-xs text-[#4B5667]">
                                    {{ disbursement.notes }}
                                </p>
                                <a
                                    :href="disbursement.proof_url"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="mt-3 inline-flex items-center gap-1.5 rounded-lg border border-[#D5DBE0] px-3 py-2 text-xs font-semibold text-[#12853F] transition hover:bg-[#EFFAF3]"
                                >
                                    <FileText :size="14" />
                                    Lihat Bukti Transfer
                                </a>
                            </div>
                        </div>

                        <p v-else class="text-sm text-[#6B7686]">
                            Belum ada pencairan.
                        </p>
                    </section>

                    <!-- Hak akses -->
                    <section class="rounded-xl border border-[#E6EAED] bg-white p-5">
                        <div class="mb-3 flex items-center gap-2">
                            <ShieldCheck
                                :size="18"
                                class="text-[#12853F]"
                            />

                            <h2 class="text-[15px] font-bold text-[#111A2B]">
                                Akses Pengajuan
                            </h2>
                        </div>

                        <p class="text-[13px] leading-6 text-[#687585]">
                            {{ actionGuidance }}
                        </p>
                    </section>
                </div>
            </div>
        </div>

        <PaymentRequestActionModal
            v-model:open="actionModalOpen"
            :action="activeAction"
            :payment-request="item"
            :current-role="currentRole"
            :current-user-name="currentUserName"
        />
    </AppLayout>
</template>
