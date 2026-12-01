<script setup>
import { computed, ref, watch } from 'vue';
import { ChevronDown, SlidersHorizontal } from 'lucide-vue-next';

const props = defineProps({ fields: Array, options: Object, busy: Boolean, errors: Object });
const filters = defineModel({ type: Object, required: true });
defineEmits(['apply', 'reset']);

const labels = {
    region: 'Regional', project: 'Proyek', request_type: 'Jenis Pengajuan', pm: 'Project Manager',
    status: 'Status', stage: 'Tahap Persetujuan', reviewer: 'Pemeriksa', decision: 'Keputusan', group: 'Pengelompokan Waktu',
};
const periods = {
    today: 'Hari ini', month: 'Bulan ini', previous: 'Bulan sebelumnya', '3months': '3 bulan terakhir',
    '6months': '6 bulan terakhir', year: 'Tahun ini', custom: 'Rentang tanggal khusus',
};

const inputClass = 'h-10 w-full min-w-0 rounded-lg border border-[#e5e7eb] bg-white px-2.5 text-sm text-[#111827] focus:border-[#07865a] focus:outline-none focus:ring-1 focus:ring-[#07865a]';
const main = computed(() => props.fields.filter((field) => ['region', 'project', 'group'].includes(field)));
const extra = computed(() => props.fields.filter((field) => !main.value.includes(field)));
const expanded = ref(false);
const mobile = ref(false);
const search = ref({});

watch(() => filters.value.type, () => {
    search.value = {};
    expanded.value = extra.value.some((field) => filters.value[field]);
}, { immediate: true });

function choices(field) {
    const values = Object.entries(props.options[field] ?? {});
    const term = search.value[field]?.trim().toLocaleLowerCase('id') ?? '';

    return values.filter(([key, label]) => key === String(filters.value[field]) || label.toLocaleLowerCase('id').includes(term));
}

function isSearchable(field) {
    return Object.keys(props.options[field] ?? {}).length > 15;
}
</script>

<template>
    <div class="border-b border-[#e5e7eb] px-4 py-3 sm:px-6">
        <button type="button" class="inline-flex h-10 items-center gap-2 rounded-lg border border-slate-200 px-3 text-sm font-medium text-slate-700 sm:hidden" :aria-expanded="mobile" @click="mobile = !mobile">
            <SlidersHorizontal :size="16" aria-hidden="true" /> Filter
        </button>
        <form :class="mobile ? 'mt-3 grid gap-3 sm:mt-0' : 'hidden gap-3 sm:grid'" @submit.prevent="$emit('apply')">
            <fieldset class="grid min-w-0 gap-3" :disabled="busy">
                <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                    <label class="grid min-w-0 gap-1 text-xs font-medium text-slate-700">
                        Periode
                        <select v-model="filters.period" :class="inputClass">
                            <option v-for="(label, value) in periods" :key="value" :value="value">{{ label }}</option>
                        </select>
                    </label>
                    <div v-for="field in main" :key="field" class="grid min-w-0 content-start gap-1 text-xs font-medium text-slate-700">
                        <label :for="'report-' + field">{{ labels[field] }}</label>
                        <input v-if="isSearchable(field)" v-model="search[field]" type="search" :aria-label="'Cari ' + labels[field]" :placeholder="'Cari ' + labels[field]" :class="inputClass" />
                        <select :id="'report-' + field" v-model="filters[field]" :class="inputClass">
                            <option v-if="field !== 'group'" value="">Semua</option>
                            <option v-for="[value, label] in choices(field)" :key="value" :value="value">{{ label }}</option>
                        </select>
                    </div>
                    <template v-if="filters.period === 'custom'">
                        <label class="grid gap-1 text-xs font-medium text-slate-700">
                            Tanggal mulai
                            <input v-model="filters.start" type="date" required :max="filters.end || undefined" :class="inputClass" />
                        </label>
                        <label class="grid gap-1 text-xs font-medium text-slate-700">
                            Tanggal akhir
                            <input v-model="filters.end" type="date" required :min="filters.start || undefined" :class="inputClass" />
                        </label>
                    </template>
                </div>
                <Transition name="report-filter">
                    <div v-if="expanded" class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                        <div v-for="field in extra" :key="field" class="grid min-w-0 content-start gap-1 text-xs font-medium text-slate-700">
                            <label :for="'report-' + field">{{ labels[field] }}</label>
                            <input v-if="isSearchable(field)" v-model="search[field]" type="search" :aria-label="'Cari ' + labels[field]" :placeholder="'Cari ' + labels[field]" :class="inputClass" />
                            <select :id="'report-' + field" v-model="filters[field]" :class="inputClass">
                                <option value="">Semua</option>
                                <option v-for="[value, label] in choices(field)" :key="value" :value="value">{{ label }}</option>
                            </select>
                        </div>
                    </div>
                </Transition>
                <div class="flex flex-wrap items-center gap-2">
                    <button type="submit" class="h-10 rounded-lg bg-[#07865a] px-3 text-sm font-semibold text-white transition-colors hover:bg-[#066b49] disabled:opacity-50">Terapkan Filter</button>
                    <button type="button" class="h-10 rounded-lg px-3 text-sm font-medium text-slate-700 transition-colors hover:bg-slate-100" @click="search = {}; $emit('reset')">Reset Filter</button>
                    <button v-if="extra.length" type="button" class="inline-flex h-10 items-center gap-1 rounded-lg px-2 text-sm font-medium text-[#066b49] transition-colors hover:bg-[#e7f7ef]" :aria-expanded="expanded" @click="expanded = !expanded">
                        Filter tambahan <ChevronDown :size="15" :class="{ 'rotate-180': expanded }" class="motion-safe:transition-transform" aria-hidden="true" />
                    </button>
                </div>
                <ul v-if="Object.keys(errors).length" role="alert" class="text-sm text-red-700">
                    <li v-for="(error, field) in errors" :key="field">{{ error }}</li>
                </ul>
            </fieldset>
        </form>
    </div>
</template>

<style scoped>
@media (prefers-reduced-motion: no-preference) {
    .report-filter-enter-active, .report-filter-leave-active { transition: opacity 160ms, transform 160ms; }
    .report-filter-enter-from, .report-filter-leave-to { opacity: 0; transform: translateY(-4px); }
}
</style>