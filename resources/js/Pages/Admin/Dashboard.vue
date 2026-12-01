<script setup>
import AppLayout from '../../Layouts/AppLayout.vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { ChevronDown, Eye, LogOut, Search } from 'lucide-vue-next';
import DashboardStatCard from '../../Components/Dashboard/DashboardStatCard.vue';
import DashboardBarChart from '../../Components/Dashboard/DashboardBarChart.vue';
import DashboardLineChart from '../../Components/Dashboard/DashboardLineChart.vue';
import DashboardDonutChart from '../../Components/Dashboard/DashboardDonutChart.vue';

const props = defineProps({
    role: String,
    period: String,
    title: String,
    subtitle: String,
    stats: { type: Array, default: () => [] },
    chart: { type: Object, default: () => ({ labels: [], series: [] }) },
    disbursementChart: Object,
    distribution: { type: Array, default: () => [] },
    activities: { type: Array, default: () => [] },
    tableTitle: String,
    tableRows: { type: Array, default: () => [] },
    workflow: { type: Array, default: () => [] },
    quickActions: { type: Array, default: () => [] },
    returnedRequest: Object,
    infoBoard: { type: Array, default: () => [] },
});

const periods = [
    { value: 'month', label: 'Bulan ini' },
    { value: '3months', label: '3 bulan terakhir' },
    { value: '6months', label: '6 bulan terakhir' },
    { value: 'year', label: 'Tahun ini' },
];

const page = usePage();
const user = computed(() => page.props.auth?.user);
const initials = computed(() => (user.value?.name || 'U').trim().split(/\s+/).slice(0, 2).map((part) => part.charAt(0)).join('').toUpperCase());
const requestList = computed(() => props.role === 'PM' ? '/pm/payment-requests' : '/payment-requests');
const search = ref('');
const hasPm = computed(() => props.tableRows.some((row) => row.pm));
const hasProject = computed(() => props.tableRows.some((row) => row.project));
const visibleRows = computed(() => {
    const query = search.value.trim().toLowerCase();
    return props.tableRows.filter((row) =>
        [row.request_number, row.pm, row.project].some((value) => value?.toLowerCase().includes(query))
    );
});

const chartTitle = computed(() => {
    if (props.role === 'Owner') return 'Tren Keuangan';
    if (props.role === 'Head Admin Finance') return 'Tren Pencairan Dana';
    if (props.role === 'PM') return 'Tren Pengajuan Saya';
    if (props.role?.includes('Finance') || props.role === 'PM Office') return 'Tren Pemeriksaan';
    return 'Tren Pengajuan';
});

const highlights = {
    'Administrator Sistem': ['Total Pengajuan', 'Seluruh pengajuan yang sudah dikirim'],
    PM: ['Total Pengajuan Saya', 'Semua pengajuan Anda, termasuk draft'],
    'Admin Finance': ['Menunggu ACC Saya', 'Antrean pemeriksaan Admin Finance saat ini'],
    'PM Office': ['Menunggu ACC Saya', 'Antrean pemeriksaan PM Office saat ini'],
    'Head Admin Finance': ['Total Dana Dicairkan', 'Akumulasi dana yang sudah ditransfer'],
    Owner: ['Menunggu Persetujuan Akhir', 'Pengajuan yang siap untuk keputusan Anda'],
};

const highlight = computed(() => props.stats.find((item) => item.label === highlights[props.role]?.[0]));
const otherStats = computed(() => props.stats.filter((item) => item !== highlight.value));
const chartIsCurrency = computed(() => ['Head Admin Finance', 'Owner'].includes(props.role));
const chartMetric = computed(() => {
    if (props.role === 'Head Admin Finance') return 'Total Pencairan';
    if (props.role === 'Admin Finance' || props.role === 'PM Office') return 'Total Keputusan';
    return 'Total Pengajuan';
});

function rupiah(value) {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(Number(value || 0));
}

function dateLabel(value) {
    if (!value) return '-';
    return new Intl.DateTimeFormat('id-ID', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
    }).format(new Date(value));
}

function statusLabel(status) {
    return {
        draft: 'Draft',
        submitted: 'Menunggu giliran',
        returned: 'Dikembalikan',
        rejected: 'Ditolak',
        approved: 'Disetujui',
        completed: 'Selesai dicairkan',
    }[status] || status;
}

function statusClass(status) {
    return {
        draft: 'bg-slate-100 text-slate-600',
        submitted: 'bg-amber-50 text-amber-700',
        returned: 'bg-orange-50 text-orange-700',
        rejected: 'bg-red-50 text-red-700',
        approved: 'bg-green-50 text-green-700',
        completed: 'bg-[#065F46] text-white',
    }[status] || 'bg-slate-100 text-slate-600';
}

function actionLabel(action) {
    return { approved: 'Disetujui', returned: 'Dikembalikan', rejected: 'Ditolak' }[action] || action;
}

function actionClass(action) {
    return {
        approved: 'bg-green-50 text-green-700',
        returned: 'bg-orange-50 text-orange-700',
        rejected: 'bg-red-50 text-red-700',
    }[action] || 'bg-slate-100 text-slate-600';
}
</script>

<template>
    <AppLayout>
        <div class="dashboard-view min-h-screen bg-[#f3f5f4] px-4 py-5 sm:px-6">
            <header class="mb-5 flex flex-wrap items-center justify-between gap-3 rounded-3xl bg-white px-5 py-4 sm:px-6">
                <div class="min-w-0 flex-1">
                    <h1 class="text-xl font-bold leading-tight tracking-tight text-slate-900 sm:text-2xl">{{ title }}</h1>
                    <p class="mt-1 text-xs text-slate-600">{{ subtitle }}</p>
                </div>
                <label class="relative order-3 w-full md:order-2 md:w-56 xl:w-64">
                    <Search :size="16" class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-slate-500" aria-hidden="true" />
                    <span class="sr-only">Cari di tabel pengajuan dashboard</span>
                    <input v-model="search" type="search" placeholder="Cari di tabel pengajuan…" class="w-full rounded-lg border border-slate-200 bg-slate-50 py-2.5 pl-9 pr-3 text-xs text-slate-900 focus:border-emerald-600 focus:outline-none" />
                </label>
                <details class="relative order-2 shrink-0 md:order-3">
                    <summary class="flex cursor-pointer list-none items-center gap-2 rounded-lg p-1 hover:bg-slate-50 [&::-webkit-details-marker]:hidden" aria-label="Menu akun">
                        <span class="flex size-9 items-center justify-center rounded-full bg-emerald-50 text-xs font-semibold text-emerald-800">{{ initials }}</span>
                        <span class="hidden text-left sm:block">
                            <span class="block text-xs font-semibold text-slate-900">{{ user?.name }}</span>
                            <span class="block text-[11px] text-slate-600">{{ role }}</span>
                        </span>
                        <ChevronDown :size="14" class="text-slate-500" aria-hidden="true" />
                    </summary>
                    <button type="button" class="absolute right-0 z-10 mt-2 flex w-32 items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-700 shadow-sm hover:bg-red-50 hover:text-red-700" @click="router.post('/logout')">
                        <LogOut :size="15" aria-hidden="true" /> Keluar
                    </button>
                </details>
            </header>
            <div v-if="quickActions.length" class="mb-4 flex flex-wrap justify-end gap-2">
                <Link
                    v-for="action in quickActions"
                    :key="action.label"
                    :href="action.href"
                    class="rounded-[8px] px-4 py-2.5 text-center text-[12px] font-semibold shadow-sm"
                    :class="action.tone === 'primary' ? 'bg-[#07865A] text-white hover:bg-[#066B49]' : 'border border-[#E5E7EB] bg-white text-[#111827] hover:bg-[#F8FAFC]'"
                >
                    {{ action.label }}
                </Link>
            </div>
            <section
                aria-label="Ringkasan dashboard"
                class="grid gap-4 md:grid-cols-[minmax(0,1fr)_minmax(0,2fr)]"
                :class="disbursementChart
                    ? 'xl:grid-cols-[minmax(0,1fr)_repeat(2,minmax(0,1.65fr))]'
                    : '2xl:grid-cols-[minmax(0,1fr)_minmax(0,2fr)_minmax(0,1fr)]'"
            >
                <div class="grid min-w-0 content-start gap-3">
                    <DashboardStatCard v-if="highlight" :item="highlight" featured :detail="highlights[role][1]" />
                    <div class="grid gap-2 min-[390px]:grid-cols-2 md:grid-cols-1">
                        <DashboardStatCard
                            v-for="(item, index) in otherStats"
                            :key="item.label"
                            :item="item"
                            :index="index"
                        />
                    </div>
                </div>
                <article class="flex min-w-0 flex-col rounded-3xl bg-white p-4 sm:p-5">
                    <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
                        <h2 class="text-[15px] font-semibold text-[#111827]">{{ chartTitle }}</h2>
                        <select :value="period" aria-label="Periode grafik" class="rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-xs font-medium text-slate-700" @change="router.get('/dashboard', { period: $event.target.value }, { preserveScroll: true })">
                            <option v-for="option in periods" :key="option.value" :value="option.value">{{ option.label }}</option>
                        </select>
                    </div>
                    <div v-if="chart.labels?.length && chart.series?.length" class="flex flex-1 flex-col">
                        <DashboardBarChart :key="period" :chart="chart" :currency="chartIsCurrency" :metric="chartMetric" />
                        <div v-if="chart.series.length > 1" class="mt-2 flex justify-center gap-5 text-[11px] text-[#64748B]">
                            <span v-for="(series, index) in chart.series" :key="series.name" class="flex items-center gap-2">
                                <span class="h-2 w-2 rounded-full" :class="index === 0 ? 'bg-[#07865A]' : 'bg-[#3B82F6]'"></span>
                                {{ series.name }}
                            </span>
                        </div>
                    </div>
                    <div v-else class="flex min-h-64 flex-1 items-center justify-center rounded-lg border border-dashed border-[#E5E7EB] text-sm text-[#64748B]">
                        Belum ada data pada periode ini.
                    </div>
                </article>
                <article v-if="disbursementChart" class="flex min-w-0 flex-col rounded-3xl bg-white p-4 sm:p-5 md:col-span-2 xl:col-span-1">
                    <h2 class="text-[15px] font-semibold text-[#111827]">Total Pencairan per Bulan</h2>
                    <p class="mt-1 mb-3 text-xs text-slate-600">{{ periods.find((option) => option.value === period)?.label }} · Berdasarkan tanggal transfer</p>
                    <DashboardLineChart
                        v-if="disbursementChart.labels.length && disbursementChart.series.length"
                        :key="period"
                        :chart="disbursementChart"
                        currency
                    />
                    <div v-else class="flex min-h-64 flex-1 items-center justify-center rounded-lg border border-dashed border-[#E5E7EB] px-3 text-center text-sm text-[#64748B]">
                        Belum ada pencairan pada periode ini.
                    </div>
                </article>
                <article v-else class="min-w-0 rounded-3xl bg-white p-5 sm:p-6 md:col-span-2 2xl:col-span-1">
                    <h2 class="mb-5 text-[15px] font-semibold text-[#111827]">
                        {{ role === 'Head Admin Finance' ? 'Status Persetujuan dan Pencairan' : 'Distribusi Status / Keputusan' }}
                    </h2>
                    <DashboardDonutChart :items="distribution" />
                </article>
            </section>
            <div class="dashboard-details mt-4 grid items-start gap-4 xl:grid-cols-[minmax(0,3fr)_minmax(220px,1fr)]">
                <article class="min-w-0 overflow-hidden rounded-3xl bg-white">
                    <div class="flex items-center justify-between border-b border-[#EEF2F4] px-5 py-4">
                        <h2 class="text-[15px] font-semibold text-[#111827]">{{ tableTitle }}</h2>
                        <Link :href="requestList" class="text-[12px] font-semibold text-[#07865A] hover:text-[#066B49]">
                            Lihat semua
                        </Link>
                    </div>
                    <div v-if="visibleRows.length" class="overflow-x-auto">
                        <table class="w-full min-w-[460px] text-left">
                            <thead>
                                <tr class="border-b border-[#EEF2F4] bg-slate-50/70 text-[11px] font-semibold text-slate-600">
                                    <th v-if="hasPm" class="px-3 py-3">PM</th>
                                    <th v-if="hasProject" class="px-3 py-3">Proyek</th>
                                    <th class="px-3 py-3">Nominal</th>
                                    <th class="px-3 py-3">Tahap / Status</th>
                                    <th class="px-3 py-3">Tanggal</th>
                                    <th class="px-5 py-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="row in visibleRows" :key="row.id" class="border-b border-[#F1F3F5] text-[12px] text-[#334155] last:border-0 hover:bg-[#F8FAFC]">
                                    <td v-if="hasPm" class="px-3 py-3">{{ row.pm || '-' }}</td>
                                    <td v-if="hasProject" class="px-3 py-3">{{ row.project || '-' }}</td>
                                    <td class="px-3 py-3 font-semibold">{{ rupiah(row.amount) }}</td>
                                    <td class="px-3 py-3">
                                        <span v-if="row.stage" class="mr-1 text-[#64748B]">{{ row.stage }}</span>
                                        <span v-if="row.status" class="inline-flex rounded-full px-2 py-1 text-[10px] font-semibold" :class="statusClass(row.status)">
                                            {{ statusLabel(row.status) }}
                                        </span>
                                    </td>
                                    <td class="px-3 py-3 text-[#64748B]">{{ dateLabel(row.date) }}</td>
                                    <td class="px-5 py-3 text-right">
                                        <Link
                                            :href="role === 'Head Admin Finance' && row.status === 'approved' ? '/disbursements' : `${requestList}/${row.id}`"
                                            class="inline-flex items-center gap-1 font-semibold text-[#07865A] hover:text-[#066B49]"
                                        >
                                            <Eye :size="14" aria-hidden="true" />
                                            {{ role === 'Head Admin Finance' && row.status === 'approved' ? 'Proses Pencairan' : 'Lihat' }}
                                        </Link>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div v-else class="flex min-h-[220px] items-center justify-center px-5 text-sm text-[#64748B]">
                        {{ search.trim() ? 'Tidak ada pengajuan yang cocok dengan pencarian.' : 'Tidak ada pengajuan yang perlu ditampilkan.' }}
                    </div>
                    <p v-if="tableRows.length" aria-live="polite" class="border-t border-slate-100 px-5 py-3 text-xs text-slate-600">
                        Menampilkan {{ visibleRows.length }} dari {{ tableRows.length }} pengajuan di dashboard
                    </p>
                </article>
                <aside aria-label="Aktivitas dan tindak lanjut" class="grid min-w-0 items-start gap-3 md:grid-cols-2 xl:grid-cols-1">
                    <article class="rounded-3xl bg-white p-5">
                        <h2 class="mb-4 text-[15px] font-semibold text-[#111827]">
                            {{ role === 'Owner' ? 'Aktivitas Keuangan Terbaru' : 'Aktivitas Terbaru' }}
                        </h2>
                        <div v-if="activities.length" class="space-y-2">
                            <Link
                                v-for="activity in activities"
                                :key="activity.id"
                                :href="`/payment-requests/${activity.payment_request_id}`"
                                class="block border-b border-[#F1F3F5] pb-3 last:border-0 last:pb-0"
                            >
                                <div class="flex items-center justify-between gap-2">
                                    <span class="truncate text-[12px] font-semibold text-[#07865A]">{{ activity.request_number || '-' }}</span>
                                    <span class="shrink-0 rounded-full px-2 py-1 text-[9px] font-semibold" :class="actionClass(activity.action)">
                                        {{ actionLabel(activity.action) }}
                                    </span>
                                </div>
                                <p v-if="activity.approver" class="mt-1 truncate text-[10px] text-[#64748B]">{{ activity.approver }} · {{ activity.role }}</p>
                                <p class="mt-1 text-[10px] text-[#94A3B8]">{{ dateLabel(activity.acted_at) }}</p>
                            </Link>
                        </div>
                        <div v-else class="flex min-h-[150px] items-center justify-center rounded-lg border border-dashed border-[#E5E7EB] text-center text-[11px] leading-relaxed text-[#64748B]">
                            Belum ada aktivitas terbaru.
                        </div>
                    </article>
                    <article class="rounded-3xl bg-white p-5">
                        <template v-if="returnedRequest">
                            <h2 class="text-[15px] font-semibold text-[#111827]">Perlu Perbaikan</h2>
                            <div class="mt-4 rounded-lg border border-orange-100 bg-orange-50 p-4">
                                <p class="text-[12px] font-bold text-[#111827]">{{ returnedRequest.request_number }}</p>
                                <p class="mt-2 text-[12px] leading-relaxed text-[#64748B]">
                                    {{ returnedRequest.notes || 'Pengajuan dikembalikan dan memerlukan perubahan.' }}
                                </p>
                                <Link
                                    :href="`/pm/payment-requests/${returnedRequest.payment_request_id}/edit`"
                                    class="mt-4 inline-flex rounded-lg bg-[#07865A] px-3 py-2 text-[12px] font-semibold text-white hover:bg-[#066B49]"
                                >
                                    Perbaiki Pengajuan
                                </Link>
                            </div>
                        </template>
                        <template v-else-if="role === 'Administrator Sistem' && workflow.length">
                            <h2 class="mb-3 text-[15px] font-semibold text-slate-900">Alur Persetujuan</h2>
                            <ol>
                                <li v-for="item in workflow" :key="item.label" class="relative flex justify-between gap-2 border-l border-emerald-100 py-2 pl-4 text-xs last:border-transparent">
                                    <span class="absolute -left-[5px] top-3 size-2 rounded-full ring-2 ring-white" :class="item.count ? 'bg-[#07865A]' : 'bg-slate-300'" aria-hidden="true"></span>
                                    <span class="font-medium text-slate-700">{{ item.label }}</span>
                                    <span class="font-semibold tabular-nums text-slate-900">{{ item.count }}</span>
                                </li>
                            </ol>
                        </template>
                        <template v-else-if="workflow.length">
                            <h2 class="mb-4 text-[15px] font-semibold text-[#111827]">Menunggu ACC Saya</h2>
                            <div class="space-y-2">
                                <Link
                                    v-for="item in workflow"
                                    :key="item.id"
                                    :href="`/payment-requests/${item.id}`"
                                    class="flex items-center justify-between rounded-lg border border-[#EEF2F4] px-3 py-3 text-[12px] hover:bg-[#F8FAFC]"
                                >
                                    <span class="font-semibold text-[#111827]">{{ item.request_number }}</span>
                                    <span class="text-[#07865A]">Lihat</span>
                                </Link>
                            </div>
                        </template>
                        <template v-else>
                            <h2 class="mb-4 text-[15px] font-semibold text-[#111827]">Papan Informasi</h2>
                            <div class="flex min-h-[150px] items-center justify-center rounded-lg border border-dashed border-[#E5E7EB] text-center text-[12px] leading-relaxed text-[#64748B]">
                                Belum ada pengumuman resmi yang tersedia.
                            </div>
                        </template>
                    </article>
                    <article v-if="disbursementChart" class="min-w-0 rounded-3xl bg-white p-5 md:col-span-2 xl:col-span-1">
                        <h2 class="mb-4 text-[15px] font-semibold text-[#111827]">Pengajuan per Regional</h2>
                        <DashboardDonutChart :items="distribution" />
                    </article>
                </aside>
            </div>
        </div>
    </AppLayout>
</template>

<style scoped>
@media (prefers-reduced-motion: no-preference) {
    .dashboard-view > header,
    .dashboard-view > section > article,
    .dashboard-details > article,
    .dashboard-details aside > article {
        animation: dashboard-panel-enter 420ms cubic-bezier(0.22, 1, 0.36, 1) backwards;
    }

    .dashboard-view > section > article {
        animation-delay: 80ms;
    }

    .dashboard-details > article,
    .dashboard-details aside > article {
        animation-delay: 150ms;
    }

    .dashboard-details aside > article + article {
        animation-delay: 195ms;
    }
}

@keyframes dashboard-panel-enter {
    from {
        opacity: 0;
        transform: translateY(-10px);
    }

    to {
        opacity: 1;
        transform: translateY(0);
    }
}
</style>
