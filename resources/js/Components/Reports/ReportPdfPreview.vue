<script setup>
import { ref, watch } from 'vue';
import { ArrowDownToLine, Printer } from 'lucide-vue-next';
import AppModal from '../AppModal.vue';

const props = defineProps({ previewUrl: String, downloadUrl: String });
const open = defineModel('open', { type: Boolean, required: true });
const viewer = ref(null);
const ready = ref(false);

watch(open, (visible) => {
    if (visible) ready.value = false;
});

function print() {
    try {
        viewer.value.contentWindow.focus();
        viewer.value.contentWindow.print();
    } catch {
        window.open(props.previewUrl, '_blank', 'noopener');
    }
}
</script>

<template>
    <AppModal v-model:open="open" title="Preview PDF" size="wide">
        <div class="flex flex-wrap items-center gap-2 border-b border-slate-200 px-4 py-2 sm:px-6">
            <a :href="downloadUrl" class="inline-flex h-10 items-center gap-2 rounded-lg bg-[#07865a] px-3 text-sm font-semibold text-white transition-colors hover:bg-[#066b49]">
                <ArrowDownToLine :size="16" aria-hidden="true" /> Unduh PDF
            </a>
            <button type="button" :disabled="!ready" class="inline-flex h-10 items-center gap-2 rounded-lg border border-slate-200 px-3 text-sm font-semibold text-slate-700 transition-colors hover:bg-slate-50 disabled:opacity-50" @click="print">
                <Printer :size="16" aria-hidden="true" /> Cetak
            </button>
            <a :href="previewUrl" target="_blank" rel="noopener" class="ml-auto px-2 text-sm font-medium text-[#066b49] hover:underline">Buka di tab baru</a>
        </div>
        <div class="relative bg-slate-100">
            <p v-if="open && !ready" role="status" class="absolute inset-0 grid place-items-center bg-slate-100 text-sm text-slate-600">Memuat dokumen PDF…</p>
            <iframe v-if="open" ref="viewer" :src="previewUrl" title="Dokumen laporan A4" class="block h-[62dvh] w-full border-0 sm:h-[68dvh]" @load="ready = true" />
        </div>
    </AppModal>
</template>