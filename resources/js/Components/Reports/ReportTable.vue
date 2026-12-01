<script setup>
defineProps({ columns: Object, results: Object, totals: Object, busy: Boolean });
defineEmits(['page']);

const numeric = ['count', 'submitted', 'approved', 'transferred'];
const quantity = new Intl.NumberFormat('id-ID');
const rupiah = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0, maximumFractionDigits: 2 });
const badges = {
    'Dalam Proses': 'bg-amber-50 text-amber-800',
    Dikembalikan: 'bg-orange-50 text-orange-800',
    Ditolak: 'bg-red-50 text-red-800',
    Disetujui: 'bg-[#e7f7ef] text-[#066b49]',
    'Selesai Dicairkan': 'bg-[#e7f7ef] text-[#066b49]',
};

function valueFor(key, value) {
    if (key === 'count') return quantity.format(value);
    if (numeric.includes(key)) return rupiah.format(value);
    return value ?? '—';
}
</script>

<template>
    <div :aria-busy="busy">
        <div class="relative min-h-64 overflow-x-auto">
            <table class="w-full min-w-max text-left text-[13px]" :class="{ 'invisible': busy }">
                <thead class="border-y border-slate-200 bg-slate-50 text-xs font-medium text-slate-600">
                    <tr>
                        <th scope="col" class="px-4 py-3 text-center">No.</th>
                        <th v-for="(label, key) in columns" :key="key" scope="col" class="px-3 py-3 font-semibold" :class="{ 'text-right': numeric.includes(key) }">{{ label }}</th>
                    </tr>
                </thead>
                <tbody v-if="results.data.length" class="divide-y divide-slate-100">
                    <tr v-for="(row, index) in results.data" :key="index" class="h-12 transition-colors hover:bg-slate-50">
                        <td class="px-4 py-2 text-center text-slate-500">{{ results.from + index }}</td>
                        <td v-for="(_, key) in columns" :key="key" class="px-3 py-2 text-slate-700" :class="{ 'text-right whitespace-nowrap tabular-nums': numeric.includes(key), 'max-w-[320px] min-w-[180px] wrap-anywhere': key === 'notes' }">
                            <span v-if="badges[row[key]] && ['status', 'decision'].includes(key)" class="inline-flex rounded-full px-2 py-1 text-xs font-medium whitespace-nowrap" :class="badges[row[key]]">{{ row[key] }}</span>
                            <template v-else>{{ valueFor(key, row[key]) }}</template>
                        </td>
                    </tr>
                </tbody>
                <tbody v-else>
                    <tr><td :colspan="Object.keys(columns).length + 1" class="h-44 px-4 text-center text-slate-600">Tidak ada data untuk periode dan filter ini.</td></tr>
                </tbody>
                <tfoot v-if="Object.keys(totals).length" class="border-y border-slate-200 bg-slate-50 text-slate-800">
                    <tr>
                        <td class="px-4 py-3"></td>
                        <td v-for="(_, key, index) in columns" :key="key" class="px-3 py-3 font-semibold" :class="{ 'text-right whitespace-nowrap tabular-nums': numeric.includes(key) }">
                            {{ Object.hasOwn(totals, key) ? valueFor(key, totals[key]) : index === 0 ? 'Total hasil filter' : '' }}
                        </td>
                    </tr>
                </tfoot>
            </table>
            <div v-if="busy" role="status" class="absolute inset-0 min-h-64 bg-white px-5 py-5">
                <span class="sr-only">Memuat laporan</span>
                <div v-for="row in 5" :key="row" class="grid h-10 grid-cols-5 items-center gap-4 border-b border-slate-100">
                    <span v-for="cell in 5" :key="cell" class="h-2 w-2/3 rounded bg-slate-100"></span>
                </div>
            </div>
        </div>
        <nav v-if="results.last_page > 1" aria-label="Halaman hasil laporan" class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 px-4 py-3 text-xs text-slate-600">
            <span>{{ results.from }}–{{ results.to }} dari {{ results.total }} baris</span>
            <div class="flex items-center gap-2">
                <button type="button" class="rounded-lg border border-slate-200 px-3 py-2 hover:bg-slate-50 disabled:opacity-40" :disabled="busy || results.current_page <= 1" @click="$emit('page', results.current_page - 1)">Sebelumnya</button>
                <span>{{ results.current_page }} / {{ results.last_page }}</span>
                <button type="button" class="rounded-lg border border-slate-200 px-3 py-2 hover:bg-slate-50 disabled:opacity-40" :disabled="busy || results.current_page >= results.last_page" @click="$emit('page', results.current_page + 1)">Berikutnya</button>
            </div>
        </nav>
    </div>
</template>