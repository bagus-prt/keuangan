<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import {
    ChevronLeft,
    ChevronRight,
    Eye,
    FileText,
    RotateCcw,
    Search,
    Wallet,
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
    history: {
        type: Boolean,
        default: false,
    },
    currentRole: {
        type: String,
        required: true,
    },
});

const search = ref(props.filters.search ?? '');
const perPage = ref(Number(props.filters.per_page ?? props.requests.per_page ?? 10));
const rows = computed(() => props.requests.data ?? []);
const totalRequests = computed(() => props.requests.total ?? rows.value.length);
const showingFrom = computed(() => props.requests.from ?? 0);
const showingTo = computed(() => props.requests.to ?? 0);
const isReadOnly = computed(() => props.currentRole === 'Administrator Sistem');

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
    }).format(date);
}

function applyFilters() {
    router.get(
        props.history ? '/disbursements/history' : '/disbursements',
        {
            search: search.value,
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

function disbursement(item) {
    return item.disbursements?.[0] ?? null;
}
</script>

<template>
    <Head :title="history ? 'Riwayat Pencairan' : 'Pencairan'" />

    <AppLayout>
        <div class="mx-auto max-w-[1250px] px-4 py-6 sm:px-6 lg:px-8">
            <div class="mb-6">
                <div class="mb-2 flex items-center gap-2">
                    <Wallet :size="22" class="text-[#12853F]" />
                    <h1 class="text-[23px] font-bold text-[#111A2B]">
                        {{ history ? 'Riwayat Pencairan' : 'Pencairan' }}
                    </h1>
                </div>
                <p class="text-sm text-[#687585]">
                    {{
                        history
                            ? 'Daftar pengajuan yang telah selesai dicairkan.'
                            : isReadOnly
                                ? 'Pantau pengajuan yang menunggu pencairan. Data pencairan bersifat baca saja.'
                                : 'Kelola pengajuan berstatus Menunggu Pencairan.'
                    }}
                </p>
            </div>

            <div class="mb-5 rounded-xl border border-[#E6EAED] bg-white p-5">
                <div class="flex items-center gap-3">
                    <div class="rounded-lg bg-[#EFFAF3] p-3">
                        <Wallet :size="22" class="text-[#12853F]" />
                    </div>
                    <div>
                        <p class="text-xs font-medium text-[#687585]">
                            {{ history ? 'Total Sudah Dicairkan' : 'Menunggu Pencairan' }}
                        </p>
                        <p class="mt-1 text-2xl font-bold text-[#111A2B]">
                            {{ totalRequests }}
                        </p>
                    </div>
                </div>
            </div>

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

                    <button
                        type="submit"
                        class="rounded-lg bg-[#12853F] px-5 py-2.5 text-sm font-semibold text-white hover:bg-[#0E6E34]"
                    >
                        Terapkan
                    </button>

                    <button
                        v-if="filters.search"
                        type="button"
                        class="inline-flex items-center justify-center gap-2 rounded-lg border border-[#DDE3E8] px-4 py-2.5 text-sm font-semibold text-[#465365] hover:bg-[#F6F8F9]"
                        @click="resetFilters"
                    >
                        <RotateCcw :size="15" />
                        Reset
                    </button>
                </form>
            </div>

            <div class="overflow-hidden rounded-xl border border-[#E6EAED] bg-white">
                <div class="overflow-x-auto">
                    <table class="min-w-full text-left text-sm">
                        <thead class="bg-[#F8FAF9]">
                            <tr class="border-b border-[#E6EAED] text-xs font-semibold text-[#687585]">
                                <th class="px-5 py-4">Pengajuan</th>
                                <th class="px-5 py-4">PM / Pengaju</th>
                                <th class="px-5 py-4">Proyek</th>
                                <th class="px-5 py-4">Nominal</th>
                                <th class="px-5 py-4">{{ history ? 'Tanggal Transfer' : 'Status' }}</th>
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
                                    {{ formatCurrency(disbursement(item)?.transferred_amount ?? item.amount) }}
                                </td>
                                <td class="px-5 py-4">
                                    <template v-if="history">
                                        <p class="text-xs font-semibold text-[#12853F]">
                                            Selesai
                                        </p>
                                        <p class="mt-1 text-xs text-[#687585]">
                                            {{ formatDate(disbursement(item)?.transferred_at) }}
                                        </p>
                                    </template>
                                    <span
                                        v-else
                                        class="inline-flex rounded-full bg-[#FFF3D3] px-3 py-1 text-xs font-semibold text-[#A15C07]"
                                    >
                                        Menunggu Pencairan
                                    </span>
                                </td>
                                <td class="px-5 py-4 text-right">
                                    <div class="flex justify-end gap-2">
                                        <a
                                            v-if="history && disbursement(item)?.proof_url"
                                            :href="disbursement(item).proof_url"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-[#DDE3E8] px-3 text-xs font-semibold text-[#12853F] hover:bg-[#EFFAF3]"
                                        >
                                            <FileText :size="15" />
                                            Bukti
                                        </a>
                                        <Link
                                            :href="`/payment-requests/${item.id}`"
                                            class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-[#DDE3E8] px-3 text-xs font-semibold text-[#12853F] hover:bg-[#EFFAF3]"
                                        >
                                            <Eye :size="15" />
                                            {{ history ? 'Detail' : 'Lihat & Proses' }}
                                        </Link>
                                    </div>
                                </td>
                            </tr>

                            <tr v-if="rows.length === 0">
                                <td colspan="6" class="px-5 py-14 text-center">
                                    <div class="flex flex-col items-center">
                                        <Wallet :size="28" class="mb-3 text-[#A1ABB5]" />
                                        <p class="font-semibold text-[#465365]">
                                            {{ history ? 'Belum ada riwayat pencairan' : 'Tidak ada pencairan menunggu' }}
                                        </p>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="flex flex-col gap-4 border-t border-[#E6EAED] px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                    <div class="flex items-center gap-2">
                        <span class="text-xs text-[#6B7686]">Tampilkan</span>
                        <select
                            v-model.number="perPage"
                            aria-label="Jumlah pencairan per halaman"
                            class="h-9 rounded-lg border border-[#D5DBE0] bg-white px-3 text-[13px] font-medium text-[#111A2B]"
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
                            {{ showingFrom }}–{{ showingTo }} dari {{ totalRequests }}
                        </span>
                        <div class="flex items-center gap-2">
                            <button
                                type="button"
                                aria-label="Halaman sebelumnya"
                                :disabled="!requests.prev_page_url"
                                class="flex h-9 w-9 items-center justify-center rounded-lg border border-[#D5DBE0] text-[#4B5667] disabled:opacity-40"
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
                                class="flex h-9 w-9 items-center justify-center rounded-lg border border-[#D5DBE0] text-[#4B5667] disabled:opacity-40"
                                @click="goToPage(requests.next_page_url)"
                            >
                                <ChevronRight :size="18" />
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
