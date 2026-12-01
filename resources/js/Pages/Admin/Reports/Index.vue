<script setup>
import { computed, ref, watch } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import { ArrowDownToLine, FileText } from 'lucide-vue-next';
import AppLayout from '../../../Layouts/AppLayout.vue';
import ReportTabs from '../../../Components/Reports/ReportTabs.vue';
import ReportFilters from '../../../Components/Reports/ReportFilters.vue';
import ReportTable from '../../../Components/Reports/ReportTable.vue';
import ReportPdfPreview from '../../../Components/Reports/ReportPdfPreview.vue';

const props = defineProps({
    reports: Object, filters: Object, options: Object, results: Object, totals: Object, periodLabel: String,
});

const report = computed(() => props.reports[props.filters.type]);
const defaults = (type) => ({ type, period: 'month', group: 'month' });
const draft = ref({});
const busy = ref(false);
const errors = ref({});
const preview = ref(false);
const count = new Intl.NumberFormat('id-ID');

watch(() => props.filters, (filters) => {
    const empty = Object.fromEntries(props.reports[filters.type][3].map((key) => [key, '']));
    draft.value = { ...empty, ...defaults(filters.type), ...filters };
}, { immediate: true });

function query(filters) {
    const keys = ['type', 'period', ...props.reports[filters.type][3]];
    if (filters.period === 'custom') keys.push('start', 'end');

    return Object.fromEntries(keys.filter((key) => filters[key] !== '' && filters[key] != null).map((key) => [key, filters[key]]));
}

function load(filters, page) {
    if (busy.value) return;
    const data = query(filters);
    if (page > 1) data.page = page;

    router.get('/reports', data, {
        preserveScroll: true,
        preserveState: true,
        onStart: () => { busy.value = true; errors.value = {}; },
        onError: (validationErrors) => { errors.value = validationErrors; },
        onFinish: () => { busy.value = false; },
    });
}

function select(type) {
    if (type === props.filters.type) return;
    const compatible = Object.fromEntries(props.reports[type][3].map((field) => [field, props.filters[field]]));

    load({
        ...compatible,
        type,
        period: props.filters.period,
        start: props.filters.start,
        end: props.filters.end,
        group: props.filters.group,
    });
}

const exportQuery = computed(() => new URLSearchParams(query(props.filters)).toString());
const previewUrl = computed(() => '/reports/preview?' + exportQuery.value);
const downloadUrl = computed(() => '/reports/download?' + exportQuery.value);
const activeFilters = computed(() => report.value[3]
    .filter((key) => props.filters[key])
    .map((key) => props.options?.[key]?.[props.filters[key]])
    .filter(Boolean));
</script>

<template>
    <Head title="Laporan - Maraga Finance" />
    <AppLayout>
        <div class="report-page min-h-screen min-w-0 overflow-hidden bg-[#f8fafc] px-4 py-5 text-[#111827] sm:p-6">
            <header class="mb-5 flex flex-wrap items-start justify-between gap-4">
                <div>
                    <h1 class="text-[25px] leading-tight font-semibold tracking-tight">Laporan</h1>
                    <p class="mt-1 text-sm text-[#64748b]">Kelola dan cetak laporan pembayaran operasional proyek.</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <button type="button" :disabled="busy" class="inline-flex h-10 items-center gap-2 rounded-lg border border-[#e5e7eb] bg-white px-3 text-sm font-semibold text-slate-700 transition-colors hover:bg-slate-50 disabled:opacity-50" @click="preview = true">
                        <FileText :size="16" aria-hidden="true" /> Preview PDF
                    </button>
                    <a :href="busy ? undefined : downloadUrl" :aria-disabled="busy" class="inline-flex h-10 items-center gap-2 rounded-lg bg-[#07865a] px-3 text-sm font-semibold text-white transition-colors hover:bg-[#066b49] aria-disabled:opacity-50">
                        <ArrowDownToLine :size="16" aria-hidden="true" /> Unduh PDF
                    </a>
                </div>
            </header>

            <section aria-labelledby="report-heading" class="min-w-0 overflow-hidden rounded-xl border border-[#e5e7eb] bg-white">
                <ReportTabs :reports="reports" :type="filters.type" :busy="busy" @select="select" />
                <ReportFilters v-model="draft" :fields="report[3]" :options="options" :busy="busy" :errors="errors" @apply="load(draft)" @reset="load(defaults(filters.type))" />

                <div class="flex flex-wrap items-start justify-between gap-2 px-4 py-4 sm:px-6">
                    <div>
                        <h2 id="report-heading" class="text-base font-semibold">{{ report[1] }}</h2>
                        <p class="mt-1 text-xs text-[#64748b]">Periode {{ periodLabel }}</p>
                        <ul v-if="activeFilters.length" aria-label="Filter aktif" class="mt-2 flex flex-wrap gap-1.5">
                            <li v-for="(label, index) in activeFilters" :key="index" class="rounded-full bg-[#e7f7ef] px-2.5 py-1 text-xs font-medium text-[#066b49]">{{ label }}</li>
                        </ul>
                    </div>
                    <p class="text-xs text-[#64748b]">{{ count.format(results.total) }} data ditemukan</p>
                </div>

                <ReportTable :columns="report[2]" :results="results" :totals="totals" :busy="busy" @page="load(filters, $event)" />
            </section>
        </div>
        <ReportPdfPreview v-model:open="preview" :preview-url="previewUrl" :download-url="downloadUrl" />
    </AppLayout>
</template>

<style scoped>
@media (prefers-reduced-motion: no-preference) {
    .report-page { animation: report-page-in 200ms ease-out; }
}

@keyframes report-page-in {
    from { opacity: 0; }
    to { opacity: 1; }
}
</style>
