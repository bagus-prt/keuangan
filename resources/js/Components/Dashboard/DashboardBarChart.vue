<script setup>
import { computed, ref, useId } from 'vue';
import DashboardChartFrame from './DashboardChartFrame.vue';

const props = defineProps({
    chart: { type: Object, required: true },
    currency: Boolean,
    metric: String,
});

const greenGradient = useId();
const blueGradient = useId();
const size = ref({ width: 320, height: 256 });
const width = computed(() => size.value.width);
const height = computed(() => size.value.height);
const plot = computed(() => ({ left: props.currency ? 55 : 33, top: 14, bottom: height.value - 40, right: 8 }));
const slotWidth = computed(() => (width.value - plot.value.left - plot.value.right) / props.chart.labels.length);
const barWidth = computed(() => Math.min(60, (slotWidth.value - 12) / props.chart.series.length - 4));
const axisStep = computed(() => {
    const largest = Math.max(1, ...props.chart.series.flatMap((series) => series.values.map(Number)));
    const target = Math.max(1, largest / 4);
    const magnitude = 10 ** Math.floor(Math.log10(target));

    return [1, 2, 5, 10].find((step) => step * magnitude >= target) * magnitude;
});
const ticks = computed(() => Array.from({ length: 5 }, (_, index) => index * axisStep.value));
const numberFormat = new Intl.NumberFormat('id-ID');
const compactFormat = new Intl.NumberFormat('id-ID', { notation: 'compact', maximumFractionDigits: 1 });
const currencyFormat = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 });

function y(value) {
    return plot.value.bottom - (Number(value) / (axisStep.value * 4)) * (plot.value.bottom - plot.value.top);
}

function center(index) {
    return plot.value.left + (index + 0.5) * slotWidth.value;
}

function barX(monthIndex, seriesIndex) {
    const offset = (seriesIndex - (props.chart.series.length - 1) / 2) * (barWidth.value + 4);

    return center(monthIndex) + offset - barWidth.value / 2;
}

const chartDescription = computed(() => props.chart.labels.map((label, monthIndex) => {
    const values = props.chart.series.map((series) => {
        const value = series.values[monthIndex];
        return `${series.name} ${(props.currency ? currencyFormat : numberFormat).format(value)}`;
    });

    return `${label}: ${values.join(', ')}`;
}).join('. '));
</script>

<template>
    <DashboardChartFrame :chart="chart" :currency="currency" :metric="metric" :left="plot.left" :right="plot.right" @resize="size = $event">
        <svg
            :viewBox="`0 0 ${width} ${height}`"
            class="block size-full"
            role="img"
            aria-label="Grafik batang bulanan"
        >
            <desc>{{ chartDescription }}</desc>
            <defs>
                <linearGradient :id="greenGradient" x2="0%" y2="100%">
                    <stop offset="0%" stop-color="#15966c" />
                    <stop offset="100%" stop-color="#075641" />
                </linearGradient>
                <linearGradient :id="blueGradient" x2="0%" y2="100%">
                    <stop offset="0%" stop-color="#60a5fa" />
                    <stop offset="100%" stop-color="#2563eb" />
                </linearGradient>
            </defs>
            <g v-for="tick in ticks" :key="tick">
                <line :x1="plot.left" :x2="width - plot.right" :y1="y(tick)" :y2="y(tick)" stroke="#e2e8e6" stroke-dasharray="4 4" />
                <text :x="plot.left - 9" :y="y(tick) + 4" text-anchor="end" font-size="10" fill="#475569">
                    {{ currency ? 'Rp ' : '' }}{{ compactFormat.format(tick) }}
                </text>
            </g>
            <g v-for="(label, monthIndex) in chart.labels" :key="label">
                <rect
                    v-for="(series, seriesIndex) in chart.series"
                    :key="series.name"
                    :x="barX(monthIndex, seriesIndex)"
                    :y="y(series.values[monthIndex])"
                    :width="barWidth"
                    :height="plot.bottom - y(series.values[monthIndex])"
                    :rx="barWidth / 2"
                    :fill="`url(#${seriesIndex === 0 ? greenGradient : blueGradient})`"
                    class="chart-bar"
                    :style="{ animationDelay: `${monthIndex * 38 + seriesIndex * 45}ms` }"
                />
                <text :x="center(monthIndex)" :y="plot.bottom + 17" text-anchor="middle" font-size="10" fill="#475569">
                    {{ label }}
                </text>
            </g>
        </svg>
    </DashboardChartFrame>
</template>

<style scoped>
@media (prefers-reduced-motion: no-preference) {
    .chart-bar {
        transform-box: fill-box;
        transform-origin: center bottom;
        animation: bar-rise 640ms cubic-bezier(0.22, 1, 0.36, 1) backwards;
    }
}

@keyframes bar-rise {
    from { transform: scaleY(0); }
    to { transform: scaleY(1); }
}
</style>
