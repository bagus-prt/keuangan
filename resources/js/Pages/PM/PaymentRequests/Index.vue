<script setup>
import { computed, ref, watch } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import {
    Search,
    Filter,
    RotateCcw,
    Plus,
    Eye,
    Pencil,
    Send,
    Trash2,
    ChevronLeft,
    ChevronRight,
    FileText,
} from 'lucide-vue-next';
import AppLayout from '../../../Layouts/AppLayout.vue';
import AppModal from '../../../Components/AppModal.vue';

const props = defineProps({
    requests: {
        type: Object,
        required: true,
    },
    filters: {
        type: Object,
        default: () => ({}),
    },
});

const search = ref(props.filters.search ?? '');
const status = ref(props.filters.status ?? '');
const perPage = ref(Number(props.filters.per_page ?? 10));
const actionModalOpen = ref(false);
const actionType = ref('submit');
const actionRequest = ref(null);
const actionForm = useForm({});

const rows = computed(() => props.requests?.data ?? []);
const links = computed(() => props.requests?.links ?? []);

const statusOptions = [
    { value: '', label: 'Semua Status' },
    { value: 'draft', label: 'Draft' },
    { value: 'submitted', label: 'Diajukan' },
    { value: 'returned', label: 'Dikembalikan' },
    { value: 'rejected', label: 'Ditolak' },
    { value: 'approved', label: 'Disetujui' },
    { value: 'completed', label: 'Selesai' },
];

const statusStyles = {
    draft: 'bg-[#F1F3F5] text-[#4B5667]',
    submitted: 'bg-[#FFF3D3] text-[#A15C07]',
    returned: 'bg-[#FFF3D3] text-[#A15C07]',
    rejected: 'bg-[#FDE8E8] text-[#C62828]',
    approved: 'bg-[#E6F0FF] text-[#1D5FD1]',
    completed: 'bg-[#D3F0DE] text-[#0B5A2A]',
};

const statusLabels = Object.fromEntries(
    statusOptions.map((option) => [
        option.value,
        option.label,
    ])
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
        day: '2-digit',
        month: 'short',
        year: 'numeric',
    }).format(date);
}

function applyFilters() {
    router.get(
        '/pm/payment-requests',
        {
            search: search.value || undefined,
            status: status.value || undefined,
            per_page: perPage.value,
        },
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        }
    );
}

function resetFilters() {
    search.value = '';
    status.value = '';
    perPage.value = 10;
    applyFilters();
}

function goToPage(url) {
    if (!url) return;

    router.visit(url, {
        preserveState: true,
        preserveScroll: true,
    });
}

function canEdit(item) {
    return ['draft', 'returned'].includes(item.status);
}

function canDelete(item) {
    return item.status === 'draft';
}

const actionModalTitle = computed(() =>
    actionType.value === 'delete'
        ? 'Hapus Draft Pengajuan'
        : 'Konfirmasi Pengiriman'
);

const actionModalDescription = computed(() => {
    if (!actionRequest.value) return '';

    return actionType.value === 'delete'
        ? `Draft ${actionRequest.value.request_number} akan dihapus permanen. Tindakan ini tidak dapat dibatalkan.`
        : `Pengajuan ${actionRequest.value.request_number} akan dikirim ke Admin Finance untuk memulai proses approval.`;
});

function openAction(action, item) {
    actionType.value = action;
    actionRequest.value = item;
    actionForm.clearErrors();
    actionForm.reset();
    actionModalOpen.value = true;
}

function closeActionModal() {
    if (actionForm.processing) return;

    actionModalOpen.value = false;
    actionRequest.value = null;
    actionForm.clearErrors();
}

function confirmAction() {
    const item = actionRequest.value;

    if (!item || actionForm.processing) return;

    const options = { preserveScroll: true };

    if (actionType.value === 'delete') {
        actionForm.delete(`/pm/payment-requests/${item.id}`, {
            ...options,
            onSuccess: finishAction,
        });
        return;
    }

    actionForm.patch(
        `/pm/payment-requests/${item.id}/submit`,
        {
            ...options,
            onSuccess: finishAction,
        }
    );
}

function finishAction() {
    actionModalOpen.value = false;
    actionRequest.value = null;
    actionForm.clearErrors();
}

function statusLabel(item) {
    if (item.status === 'submitted' && item.current_stage) {
        const stage = {
            admin_finance: 'Admin Finance',
            pm_office: 'PM Office',
            head_admin_finance: 'Head Admin Finance',
            owner: 'Owner',
        }[item.current_stage];

        return stage ? `Menunggu ${stage}` : 'Diajukan';
    }

    if (item.status === 'approved') {
        return 'Menunggu Pencairan';
    }

    return statusLabels[item.status] ?? item.status;
}

function onActionModalChange(isOpen) {
    if (isOpen) {
        actionModalOpen.value = true;
        return;
    }

    closeActionModal();
}

watch(
    () => props.filters,
    (value) => {
        search.value = value?.search ?? '';
        status.value = value?.status ?? '';
        perPage.value = Number(value?.per_page ?? 10);
    }
);
</script>

<template>
    <Head title="Pengajuan Saya" />

    <AppLayout>
        <div class="mx-auto max-w-[1600px] px-4 py-6 sm:px-6 lg:px-8">
            <!-- Judul halaman -->
            <div
                class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between"
            >
                <div>
                    <h1 class="text-[20px] font-bold text-[#111A2B] sm:text-[28px]">
                        Pengajuan Saya
                    </h1>
                    <p class="mt-1 text-sm text-[#687585]">
                        Kelola dan pantau pengajuan pembayaran proyek Anda.
                    </p>
                </div>

                <Link
                    href="/pm/payment-requests/create"
                    class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#12853F] px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-[#0E6E34]"
                >
                    <Plus :size="18" />
                    Buat Pengajuan
                </Link>
            </div>

            <div class="overflow-hidden rounded-xl border border-[#E6EAED] bg-white">
                <!-- Filter -->
                <div class="border-b border-[#E6EAED] p-4 sm:p-6">
                    <div class="flex flex-col gap-3 lg:flex-row lg:items-center">
                        <div class="relative min-w-0 flex-1">
                            <Search
                                :size="18"
                                class="absolute left-3 top-1/2 -translate-y-1/2 text-[#8995A3]"
                            />

                            <input
                                v-model="search"
                                type="text"
                                placeholder="Cari nomor pengajuan atau penerima..."
                                class="h-10 w-full rounded-lg border border-[#DDE3E8] bg-white pl-10 pr-3 text-[13px] text-[#111A2B] outline-none transition focus:border-[#12853F]"
                                @keyup.enter="applyFilters"
                            />
                        </div>

                        <select
                            v-model="status"
                            class="h-10 rounded-lg border border-[#DDE3E8] bg-white px-3 text-[13px] text-[#111A2B] outline-none focus:border-[#12853F]"
                            @change="applyFilters"
                        >
                            <option
                                v-for="option in statusOptions"
                                :key="option.value"
                                :value="option.value"
                            >
                                {{ option.label }}
                            </option>
                        </select>

                        <div class="flex items-center gap-2">
                            <button
                                type="button"
                                title="Terapkan filter"
                                aria-label="Terapkan filter"
                                class="flex h-10 w-10 items-center justify-center rounded-lg border border-[#DDE3E8] text-[#12853F] transition hover:bg-[#EFFAF3]"
                                @click="applyFilters"
                            >
                                <Filter :size="18" />
                            </button>

                            <button
                                type="button"
                                title="Reset filter"
                                aria-label="Reset filter"
                                class="flex h-10 w-10 items-center justify-center rounded-lg border border-[#DDE3E8] text-[#687585] transition hover:bg-[#F6F8F9]"
                                @click="resetFilters"
                            >
                                <RotateCcw :size="18" />
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Tabel -->
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[1050px] text-left">
                        <thead class="bg-[#F9FAFB]">
                            <tr class="border-b border-[#E6EAED]">
                                <th
                                    class="px-6 py-4 text-xs font-semibold text-[#687585]"
                                >
                                    Nomor Pengajuan
                                </th>
                                <th class="px-6 py-4 text-xs font-semibold text-[#687585]">
                                    Jenis / Proyek
                                </th>
                                <th class="px-6 py-4 text-xs font-semibold text-[#687585]">
                                    Penerima
                                </th>
                                <th class="px-6 py-4 text-xs font-semibold text-[#687585]">
                                    Nominal
                                </th>
                                <th class="px-6 py-4 text-xs font-semibold text-[#687585]">
                                    Tanggal
                                </th>
                                <th class="px-6 py-4 text-xs font-semibold text-[#687585]">
                                    Status
                                </th>
                                <th
                                    class="px-6 py-4 text-right text-xs font-semibold text-[#687585]"
                                >
                                    Aksi
                                </th>
                            </tr>
                        </thead>

                        <tbody>
                            <tr
                                v-for="item in rows"
                                :key="item.id"
                                class="border-b border-[#EEF1F3] last:border-b-0 hover:bg-[#FBFCFC]"
                            >
                                <td class="px-6 py-5">
                                    <div class="text-[13px] font-semibold text-[#111A2B]">
                                        {{ item.request_number }}
                                    </div>
                                    <div class="mt-1 text-xs text-[#8995A3]">
                                        Siklus {{ item.submission_cycle ?? 1 }}
                                    </div>
                                </td>

                                <td class="px-6 py-5">
                                    <div class="text-[13px] font-medium text-[#111A2B]">
                                        {{ item.request_type?.name ?? '-' }}
                                    </div>
                                    <div class="mt-1 text-xs text-[#687585]">
                                        {{ item.project?.name ?? '-' }}
                                    </div>
                                </td>

                                <td class="px-6 py-5 text-[13px] font-medium text-[#111A2B]">
                                    {{ item.recipient_name }}
                                </td>

                                <td class="px-6 py-5 text-[13px] font-semibold text-[#111A2B]">
                                    {{ formatCurrency(item.amount) }}
                                </td>

                                <td class="px-6 py-5 text-[13px] text-[#687585]">
                                    {{ formatDate(item.submitted_at || item.created_at) }}
                                </td>

                                <td class="px-6 py-5">
                                    <span
                                        class="inline-flex rounded-full px-3 py-1 text-xs font-semibold"
                                        :class="statusStyles[item.status] ?? 'bg-slate-100 text-slate-600'"
                                    >
                                        {{ statusLabel(item) }}
                                    </span>
                                </td>

                                <td class="px-6 py-5">
                                    <div class="flex justify-end gap-2">
                                        <Link
                                            :href="`/pm/payment-requests/${item.id}`"
                                            title="Lihat detail"
                                            class="flex h-8 w-8 items-center justify-center rounded-lg border border-[#DDE3E8] text-[#687585] hover:bg-[#F6F8F9]"
                                        >
                                            <Eye :size="16" />
                                        </Link>

                                        <Link
                                            v-if="canEdit(item)"
                                            :href="`/pm/payment-requests/${item.id}/edit`"
                                            title="Edit pengajuan"
                                            class="flex h-8 w-8 items-center justify-center rounded-lg border border-[#DDE3E8] text-[#12853F] hover:bg-[#EFFAF3]"
                                        >
                                            <Pencil :size="16" />
                                        </Link>

                                        <button
                                            v-if="canEdit(item)"
                                            type="button"
                                            title="Kirim pengajuan"
                                            class="flex h-8 w-8 items-center justify-center rounded-lg border border-[#DDE3E8] text-blue-700 hover:bg-blue-50 disabled:opacity-50"
                                            @click="openAction('submit', item)"
                                        >
                                            <Send :size="16" />
                                        </button>

                                        <button
                                            v-if="canDelete(item)"
                                            type="button"
                                            title="Hapus draft"
                                            class="flex h-8 w-8 items-center justify-center rounded-lg border border-[#DDE3E8] text-red-600 hover:bg-red-50 disabled:opacity-50"
                                            @click="openAction('delete', item)"
                                        >
                                            <Trash2 :size="16" />
                                        </button>
                                    </div>
                                </td>
                            </tr>

                            <tr v-if="rows.length === 0">
                                <td colspan="7" class="px-6 py-16 text-center">
                                    <div class="flex flex-col items-center">
                                        <div
                                            class="mb-4 flex h-14 w-14 items-center justify-center rounded-xl bg-[#EFFAF3]"
                                        >
                                            <FileText :size="26" class="text-[#12853F]" />
                                        </div>

                                        <p class="text-sm font-semibold text-[#111A2B]">
                                            Belum ada pengajuan
                                        </p>

                                        <p class="mt-1 text-[13px] text-[#687585]">
                                            Pengajuan yang Anda buat akan muncul di sini.
                                        </p>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <div
                    class="flex flex-col gap-4 border-t border-[#E6EAED] px-6 py-4 sm:flex-row sm:items-center sm:justify-between"
                >
                    <div class="flex items-center gap-3">
                        <span class="text-xs text-[#687585]">
                            Tampilkan
                        </span>

                        <select
                            v-model.number="perPage"
                            class="h-9 rounded-lg border border-[#DDE3E8] bg-white px-2 text-[13px] outline-none focus:border-[#12853F]"
                            @change="applyFilters"
                        >
                            <option :value="10">10</option>
                            <option :value="20">20</option>
                            <option :value="50">50</option>
                        </select>

                        <span class="text-xs text-[#687585]">
                            dari {{ requests.total ?? 0 }} data
                        </span>
                    </div>

                    <div class="flex flex-wrap items-center gap-1">
                        <button
                            v-for="(link, index) in links"
                            :key="index"
                            type="button"
                            :disabled="!link.url || link.active"
                            class="flex h-9 min-w-9 items-center justify-center rounded-lg border px-2 text-xs font-semibold transition disabled:cursor-default"
                            :class="
                                link.active
                                    ? 'border-[#12853F] bg-[#EFFAF3] text-[#12853F]'
                                    : 'border-[#DDE3E8] text-[#687585] hover:bg-[#F6F8F9] disabled:opacity-40'
                            "
                            @click="goToPage(link.url)"
                        >
                            <ChevronLeft v-if="index === 0" :size="16" />
                            <ChevronRight
                                v-else-if="index === links.length - 1"
                                :size="16"
                            />
                            <span v-else v-html="link.label"></span>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <AppModal
            :open="actionModalOpen"
            :title="actionModalTitle"
            size="sm"
            @update:open="onActionModalChange"
        >
            <div class="space-y-4 px-6 py-5">
                <p class="text-sm leading-6 text-[#4B5667]">
                    {{ actionModalDescription }}
                </p>

                <p
                    v-if="actionForm.errors.master_data"
                    class="rounded-lg border border-[#F2C5C5] bg-[#FDE8E8] px-3 py-2 text-xs leading-5 text-[#C62828]"
                    role="alert"
                >
                    {{ actionForm.errors.master_data }}
                </p>
            </div>

            <footer class="flex flex-col-reverse gap-3 border-t border-[#E6EAED] bg-[#F9FBFA] px-6 py-4 sm:flex-row sm:justify-end">
                <button
                    type="button"
                    :disabled="actionForm.processing"
                    class="inline-flex h-10 items-center justify-center rounded-lg border border-[#D5DBE0] bg-white px-4 text-sm font-semibold text-[#111A2B] transition hover:bg-[#F9FBFA] disabled:cursor-not-allowed disabled:opacity-50"
                    @click="closeActionModal"
                >
                    Batal
                </button>
                <button
                    type="button"
                    :disabled="actionForm.processing"
                    class="inline-flex h-10 items-center justify-center rounded-lg px-4 text-sm font-semibold text-white transition disabled:cursor-not-allowed disabled:opacity-50"
                    :class="actionType === 'delete' ? 'bg-[#D92D20] hover:bg-[#B42318]' : 'bg-[#12853F] hover:bg-[#0E6F34]'"
                    @click="confirmAction"
                >
                    {{ actionForm.processing ? 'Memproses...' : actionType === 'delete' ? 'Hapus Draft' : 'Kirim Pengajuan' }}
                </button>
            </footer>
        </AppModal>
    </AppLayout>
</template>
