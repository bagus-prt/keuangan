<script setup>
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import {
    ArrowLeft,
    FileText,
    Paperclip,
    Clock3,
    CheckCircle2,
    XCircle,
    RotateCcw,
    Wallet,
} from 'lucide-vue-next';
import AppLayout from '../../../Layouts/AppLayout.vue';
import ApprovalSignature from '../../../Components/ApprovalSignature.vue';

const props = defineProps({
    paymentRequest: {
        type: Object,
        required: true,
    },
    currentStageLabel: {
        type: String,
        default: null,
    },
});

const item = computed(() => props.paymentRequest);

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

const stageLabels = {
    admin_finance: 'Admin Finance',
    pm_office: 'PM Office',
    head_admin_finance: 'Head Admin Finance',
    owner: 'Owner',
};

const currentStatusLabel = computed(() => {
    if (item.value.status === 'submitted' && props.currentStageLabel) {
        return `Menunggu ${props.currentStageLabel}`;
    }

    return item.value.status === 'approved'
        ? 'Menunggu Pencairan'
        : statusLabels[item.value.status] ?? item.value.status;
});

const canEdit = computed(() =>
    ['draft', 'returned'].includes(item.value.status)
);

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

    return `${(bytes / 1024 / 1024).toFixed(2)} MB`;
}

const detailRows = computed(() => [
    ['Nomor Pengajuan', item.value.request_number],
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

const actionLabels = {
    approved: 'Disetujui',
    rejected: 'Ditolak',
    returned: 'Dikembalikan',
};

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
</script>

<template>
    <Head :title="`Detail ${item.request_number}`" />

    <AppLayout>
        <div class="mx-auto max-w-[1100px] px-4 py-6 sm:px-6 lg:px-8">
            <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
                <div>
                    <Link
                        href="/pm/payment-requests"
                        class="mb-3 inline-flex items-center gap-2 text-sm font-medium text-[#687585] hover:text-[#12853F]"
                    >
                        <ArrowLeft :size="17" />
                        Kembali ke Pengajuan Saya
                    </Link>

                    <h1 class="text-[22px] font-bold text-[#111A2B]">
                        Detail Pengajuan
                    </h1>

                    <p class="mt-1 text-sm text-[#687585]">
                        {{ item.request_number }}
                    </p>
                </div>

                <div class="flex items-center gap-3">
                    <span
                        class="rounded-full px-3 py-1.5 text-xs font-semibold"
                        :class="statusStyles[item.status] ?? statusStyles.draft"
                    >
                        {{ currentStatusLabel }}
                    </span>

                    <Link
                        v-if="canEdit"
                        :href="`/pm/payment-requests/${item.id}/edit`"
                        class="rounded-lg bg-[#12853F] px-4 py-2 text-sm font-semibold text-white hover:bg-[#0E6E34]"
                    >
                        Edit Pengajuan
                    </Link>
                </div>
            </div>

            <div class="grid gap-5 lg:grid-cols-3">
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
                                    {{ value }}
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
                            {{ item.activity_description }}
                        </p>
                    </section>

                    <!-- Dokumen pendukung -->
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
                                <FileText :size="20" class="shrink-0 text-[#12853F]" />

                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-[13px] font-semibold text-[#111A2B]">
                                        {{ file.original_name }}
                                    </p>

                                    <p class="mt-1 text-xs text-[#8995A3]">
                                        {{ formatFileSize(file.file_size) }}
                                    </p>
                                </div>
                                    <a
                                        :href="`/pm/payment-requests/${item.id}/attachments/${file.id}/preview`"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="shrink-0 rounded-lg border border-[#DDE3E8] px-3 py-2 text-xs font-semibold text-[#12853F] transition hover:bg-[#EFFAF3]"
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

                <div class="space-y-5">
                    <!-- Status -->
                    <section class="rounded-xl border border-[#E6EAED] bg-white p-5">
                        <h2 class="mb-4 text-[15px] font-bold text-[#111A2B]">
                            Status Pengajuan
                        </h2>

                        <div class="space-y-4">
                            <div class="flex gap-3">
                                <Clock3 :size="18" class="mt-0.5 shrink-0 text-[#12853F]" />

                                <div>
                                    <p class="text-[13px] font-semibold text-[#111A2B]">
                                        Dibuat oleh PM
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
                                        Dikirim ke Admin Finance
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
                                    · {{ formatDate(history.acted_at) }}
                                </p>

                                <p class="mt-1 text-xs text-[#687585]">
                                    Oleh: {{ history.approver?.name ?? '-' }}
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
                            <h2 class="text-[15px] font-bold text-[#111A2B]">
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
                                <p v-if="disbursement.notes" class="mt-2 whitespace-pre-line text-xs text-[#465365]">
                                    {{ disbursement.notes }}
                                </p>
                                <a
                                    :href="disbursement.proof_url"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="mt-3 inline-flex items-center gap-1.5 rounded-lg border border-[#DDE3E8] px-3 py-2 text-xs font-semibold text-[#12853F] hover:bg-[#EFFAF3]"
                                >
                                    Lihat Bukti Transfer
                                </a>
                            </div>
                        </div>

                        <p v-else class="text-sm text-[#8995A3]">
                            Belum ada pencairan.
                        </p>
                    </section>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
