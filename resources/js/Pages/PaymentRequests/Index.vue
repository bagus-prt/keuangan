<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import {
    Search,
    Eye,
    FileText,
    Clock3,
    ChevronLeft,
    ChevronRight,
    RotateCcw,
} from 'lucide-vue-next';

import AppLayout from '../../Layouts/AppLayout.vue';

const props = defineProps({
    requests: {
        type: Object,
        required: true,
    },
    filters: {
        type: Object,
        default: () => ({}),
    },
    currentRole: {
        type: String,
        required: true,
    },
    baseUrl: {
        type: String,
        default: '/payment-requests',
    },
});

const search = ref(props.filters.search ?? '');
const status = ref(props.filters.status ?? '');
const perPage = ref(Number(props.filters.per_page ?? props.requests.per_page ?? 10));

const statusOptions = [
    { value: '', label: 'Semua Status' },
    { value: 'draft', label: 'Draft' },
    { value: 'submitted', label: 'Diajukan' },
    { value: 'returned', label: 'Dikembalikan' },
    { value: 'rejected', label: 'Ditolak' },
    { value: 'approved', label: 'Disetujui' },
    { value: 'completed', label: 'Selesai' },
];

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
    submitted: 'bg-[#FFF3D3] text-[#A15C07]',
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

const roleDescriptions = {
    'Administrator Sistem':
        'Pantau seluruh pengajuan pembayaran tanpa mengubah keputusan.',
    'PM':
        'Lihat pengajuan yang telah Anda buat.',
    'Admin Finance':
        'Pantau pengajuan pembayaran dan proses verifikasi.',
    'PM Office':
        'Pantau pengajuan pembayaran dan proses persetujuan.',
    'Head Admin Finance':
        'Pantau pengajuan, persetujuan keuangan, dan pencairan.',
    'Owner':
        'Pantau pengajuan pembayaran dan persetujuan akhir.',
};

const rows = computed(() => props.requests.data ?? []);

const totalRequests = computed(
    () => props.requests.total ?? rows.value.length
);

const showingFrom = computed(
    () => props.requests.from ?? 0
);

const showingTo = computed(
    () => props.requests.to ?? 0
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

function applyFilters() {
    router.get(
        props.baseUrl,
        {
            search: search.value,
            status: status.value,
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
        preserveScroll: true,
        preserveState: true,
    });
}

const hasActiveFilters = computed(
    () => Boolean(search.value || status.value)
);

function statusLabel(item) {
    if (item.status === 'submitted' && item.current_stage) {
        return `Menunggu ${stageLabels[item.current_stage] ?? item.current_stage}`;
    }

    if (item.status === 'approved') {
        return 'Menunggu Pencairan';
    }

    return statusLabels[item.status] ?? item.status;
}
</script>

<template>
    <Head title="Daftar Pengajuan" />

    <AppLayout>
        <div class="mx-auto max-w-[1250px] px-4 py-6 sm:px-6 lg:px-8">
            <!-- Header -->
            <div class="mb-6">
                <div class="mb-2 flex items-center gap-2">
                    <FileText :size="22" class="text-[#12853F]" />

                    <h1 class="text-[23px] font-bold text-[#111A2B]">
                        Daftar Pengajuan
                    </h1>
                </div>

                <p class="text-sm text-[#687585]">
                    {{ roleDescriptions[currentRole] ?? 'Daftar pengajuan pembayaran.' }}
                </p>
            </div>

            <!-- Summary -->
            <div class="mb-5 rounded-xl border border-[#E6EAED] bg-white p-5">
                <div class="flex items-center gap-3">
                    <div class="rounded-lg bg-[#EFFAF3] p-3">
                        <FileText :size="22" class="text-[#12853F]" />
                    </div>

                    <div>
                        <p class="text-xs font-medium text-[#687585]">
                            Total Pengajuan
                        </p>

                        <p class="mt-1 text-2xl font-bold text-[#111A2B]">
                            {{ totalRequests }}
                        </p>
                    </div>
                </div>
            </div>

            <!-- Filters -->
            <div class="mb-5 rounded-xl border border-[#E6EAED] bg-white p-4">
                <form
                    class="flex flex-col gap-3 sm:flex-row sm:items-end"
                    @submit.prevent="applyFilters"
                >
                    <div class="flex-1">
                        <label class="mb-2 block text-xs font-semibold text-[#465365]">
                            Cari Pengajuan
                        </label>

                        <div class="relative">
                            <Search
                                :size="17"
                                class="absolute left-3 top-1/2 -translate-y-1/2 text-[#8995A3]"
                            />

                            <input
                                v-model="search"
                                type="text"
                                placeholder="Nomor pengajuan atau penerima..."
                                class="w-full rounded-lg border border-[#DDE3E8] py-2.5 pl-10 pr-3 text-sm outline-none focus:border-[#12853F]"
                            />
                        </div>
                    </div>

                    <div class="sm:w-52">
                        <label class="mb-2 block text-xs font-semibold text-[#465365]">
                            Status
                        </label>

                        <select
                            v-model="status"
                            class="w-full rounded-lg border border-[#DDE3E8] px-3 py-2.5 text-sm outline-none focus:border-[#12853F]"
                        >
                            <option
                                v-for="option in statusOptions"
                                :key="option.value"
                                :value="option.value"
                            >
                                {{ option.label }}
                            </option>
                        </select>
                    </div>

                    <button
                        type="submit"
                        class="rounded-lg bg-[#12853F] px-5 py-2.5 text-sm font-semibold text-white hover:bg-[#0E6E34]"
                    >
                        Terapkan
                    </button>

                    <button
                        v-if="hasActiveFilters"
                        type="button"
                        class="inline-flex items-center justify-center gap-2 rounded-lg border border-[#DDE3E8] px-4 py-2.5 text-sm font-semibold text-[#465365] hover:bg-[#F6F8F9]"
                        @click="resetFilters"
                    >
                        <RotateCcw :size="15" />
                        Reset
                    </button>
                </form>
            </div>

            <!-- Table -->
            <div class="overflow-hidden rounded-xl border border-[#E6EAED] bg-white">
                <div class="overflow-x-auto">
                    <table class="min-w-full text-left text-sm">
                        <thead class="bg-[#F8FAF9]">
                            <tr class="border-b border-[#E6EAED] text-xs font-semibold text-[#687585]">
                                <th class="px-5 py-4">Pengajuan</th>
                                <th class="px-5 py-4">PM / Pengaju</th>
                                <th class="px-5 py-4">Proyek</th>
                                <th class="px-5 py-4">Nominal</th>
                                <th class="px-5 py-4">Status</th>
                                <th class="px-5 py-4">Tanggal</th>
                                <th class="px-5 py-4 text-right">Aksi</th>
                            </tr>
                        </thead>

                        <tbody>
                            <tr
                                v-for="item in rows"
                                :key="item.id"
                                class="border-b border-[#EEF0F2] last:border-b-0 hover:bg-[#FAFCFB]"
                            >
                                <td class="px-5 py-4">
                                    <p class="font-semibold text-[#111A2B]">
                                        {{ item.request_number }}
                                    </p>

                                    <p class="mt-1 text-xs text-[#8995A3]">
                                        {{ item.request_type?.name ?? '-' }}
                                    </p>
                                </td>

                                <td class="px-5 py-4 text-[#465365]">
                                    {{ item.user?.name ?? '-' }}
                                </td>

                                <td class="px-5 py-4">
                                    <p class="font-medium text-[#111A2B]">
                                        {{ item.project?.name ?? '-' }}
                                    </p>

                                    <p class="mt-1 text-xs text-[#8995A3]">
                                        {{ item.region?.name ?? '-' }}
                                    </p>
                                </td>

                                <td class="whitespace-nowrap px-5 py-4 font-semibold text-[#111A2B]">
                                    {{ formatCurrency(item.amount) }}
                                </td>

                                <td class="px-5 py-4">
                                    <span
                                        class="inline-flex rounded-full px-3 py-1 text-xs font-semibold"
                                        :class="statusStyles[item.status] ?? statusStyles.draft"
                                    >
                                        {{ statusLabel(item) }}
                                    </span>
                                </td>

                                <td class="whitespace-nowrap px-5 py-4 text-xs text-[#687585]">
                                    {{ formatDate(item.submitted_at ?? item.created_at) }}
                                </td>

                                <td class="px-5 py-4 text-right">
                                    <Link
                                        :href="`/payment-requests/${item.id}`"
                                        class="inline-flex items-center gap-1.5 rounded-lg border border-[#DDE3E8] px-3 py-2 text-xs font-semibold text-[#12853F] hover:bg-[#EFFAF3]"
                                    >
                                        <Eye :size="15" />
                                        Lihat Detail
                                    </Link>
                                </td>
                            </tr>

                            <tr v-if="rows.length === 0">
                                <td colspan="7" class="px-5 py-14 text-center">
                                    <div class="flex flex-col items-center">
                                        <Clock3 :size="28" class="mb-3 text-[#A1ABB5]" />

                                        <p class="font-semibold text-[#465365]">
                                            Belum ada pengajuan
                                        </p>

                                        <p class="mt-1 text-xs text-[#8995A3]">
                                            Tidak ditemukan pengajuan untuk filter saat ini.
                                        </p>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <div
                    class="flex flex-col gap-4 border-t border-[#E6EAED] px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6"
                >
                    <div class="flex items-center gap-2">
                        <span class="text-xs text-[#6B7686]">Tampilkan</span>

                        <select
                            v-model.number="perPage"
                            aria-label="Jumlah pengajuan per halaman"
                            class="h-9 rounded-lg border border-[#D5DBE0] bg-white px-3 text-[13px] font-medium text-[#111A2B] outline-none focus:border-[#12853F]"
                            @change="applyFilters"
                        >
                            <option :value="10">10</option>
                            <option :value="20">20</option>
                            <option :value="50">50</option>
                        </select>

                        <span class="text-xs text-[#6B7686]">data per halaman</span>
                    </div>

                    <div class="flex flex-wrap items-center gap-3">
                        <span class="text-xs text-[#6B7686]">
                            {{ showingFrom }}–{{ showingTo }}
                            dari {{ totalRequests }}
                        </span>

                        <div class="flex items-center gap-2">
                            <button
                                type="button"
                                aria-label="Halaman sebelumnya"
                                :disabled="!requests.prev_page_url"
                                class="flex h-9 w-9 items-center justify-center rounded-lg border border-[#D5DBE0] text-[#4B5667] hover:bg-[#F6F8F9] disabled:cursor-not-allowed disabled:opacity-40"
                                @click="goToPage(requests.prev_page_url)"
                            >
                                <ChevronLeft :size="18" />
                            </button>

                            <span class="min-w-14 text-center text-xs font-medium text-[#111A2B]">
                                {{ requests.current_page }} / {{ requests.last_page }}
                            </span>

                            <button
                                type="button"
                                aria-label="Halaman berikutnya"
                                :disabled="!requests.next_page_url"
                                class="flex h-9 w-9 items-center justify-center rounded-lg border border-[#D5DBE0] text-[#4B5667] hover:bg-[#F6F8F9] disabled:cursor-not-allowed disabled:opacity-40"
                                @click="goToPage(requests.next_page_url)"
                            >
                                <ChevronRight :size="18" />
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <p class="mt-4 text-xs text-[#8995A3]">
                Untuk menyetujui, mengembalikan, atau menolak, buka Lihat Detail. Tombol tindakan hanya tersedia saat pengajuan berada pada giliran role Anda.
            </p>
        </div>
    </AppLayout>
</template>
