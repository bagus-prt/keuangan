<script setup>
import { computed } from 'vue';

const props = defineProps({
    items: { type: Array, default: () => [] },
});

const palette = {
    green: '#079466',
    darkgreen: '#065F46',
    blue: '#3B82F6',
    amber: '#F59E0B',
    orange: '#EA580C',
    red: '#EF4444',
    gray: '#94A3B8',
};

const regionalPalette = ['#087b55', '#30aa82', '#e9ac3a', '#5381c5', '#9b6cab'];
const segments = computed(() => props.items.map((item, index) => ({
    ...item,
    color: palette[item.tone] || regionalPalette[index % regionalPalette.length],
})));
const total = computed(() => props.items.reduce((sum, item) => sum + Number(item.value || 0), 0));

const gradient = computed(() => {
    if (!total.value) return '#E5E7EB 0 100%';

    let position = 0;
    return segments.value
        .filter((item) => Number(item.value) > 0)
        .map((item) => {
            const start = position;
            position += (Number(item.value) / total.value) * 100;
            return `${item.color} ${start}% ${position}%`;
        }).join(', ');
});
</script>

<template>
    <div class="@container">
        <div v-if="total" class="flex flex-col items-center gap-4 @min-[255px]:flex-row">
            <div
                class="chart-ring relative size-28 shrink-0 rounded-full"
                :style="{ background: `conic-gradient(${gradient})` }"
                role="img"
                aria-label="Diagram distribusi"
            >
                <div class="absolute inset-3.5 flex flex-col items-center justify-center rounded-full bg-white">
                    <strong class="text-xl text-[#111827]">{{ total }}</strong>
                    <span class="text-[11px] text-[#64748B]">Total</span>
                </div>
            </div>
            <div class="w-full min-w-0 flex-1 space-y-2">
                <div v-for="item in segments" :key="item.label" class="flex items-center justify-between gap-2 text-[11px]">
                    <div class="flex min-w-0 items-center gap-2 text-[#64748B]">
                        <span
                            class="size-2 shrink-0 rounded-full"
                            :style="{ backgroundColor: item.color }"
                        ></span>
                        <span>{{ item.label }}</span>
                    </div>
                    <strong class="shrink-0 text-[#111827]">
                        {{ item.value }}
                        <span class="font-normal text-slate-500">({{ (Number(item.value) / total).toLocaleString('id-ID', { style: 'percent', maximumFractionDigits: 1 }) }})</span>
                    </strong>
                </div>
            </div>
        </div>
        <div v-else class="flex min-h-[150px] items-center justify-center rounded-lg border border-dashed border-[#E5E7EB] text-sm text-[#64748B]">
            Belum ada data untuk ditampilkan.
        </div>
    </div>
</template>

<style scoped>
@media (prefers-reduced-motion: no-preference) {
    .chart-ring {
        animation: ring-appear 620ms cubic-bezier(0.22, 1, 0.36, 1) backwards;
    }
}

@keyframes ring-appear {
    from {
        opacity: 0;
        transform: scale(0.86) rotate(-12deg);
    }

    to {
        opacity: 1;
        transform: scale(1) rotate(0);
    }
}
</style>
