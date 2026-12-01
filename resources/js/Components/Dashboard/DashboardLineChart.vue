<script setup>
import { computed, ref, useId } from 'vue';
import DashboardChartFrame from './DashboardChartFrame.vue';

const props = defineProps({
    chart: { type: Object, required: true },
    currency: Boolean,
});

const size = ref({ width: 320, height: 256 });
const width = computed(() => size.value.width);
const height = computed(() => size.value.height);
const padding = { left: 55, right: 8, top: 14, bottom: 40 };
const colors = ['#07865A', '#3B82F6', '#F59E0B'];
const fillId = useId();
const baseline = computed(() => height.value - padding.bottom);
const slotWidth = computed(() => (width.value - padding.left - padding.right) / props.chart.labels.length);

function center(index) {
    return padding.left + (index + 0.5) * slotWidth.value;
}

const prepared = computed(() => {
    const labels = props.chart.labels || [];
    const series = props.chart.series || [];
    const values = series.flatMap((item) => item.values || []);
    const maxValue = Math.max(...values, 1);
    const plotHeight = baseline.value - padding.top;

    const lines = series.map((item, seriesIndex) => {
        const points = (item.values || []).map((value, index) => {
            const x = center(index);
            const y = padding.top + plotHeight - ((Number(value) / maxValue) * plotHeight);
            return { x, y, value };
        });

        const path = points.map((point, index) => `${index === 0 ? 'M' : 'L'} ${point.x} ${point.y}`).join(' ');
        const area = points.length > 1 ? `${path} L ${points.at(-1).x} ${baseline.value} H ${points[0].x} Z` : '';

        return {
            name: item.name,
            color: colors[seriesIndex] || colors[0],
            points,
            path,
            area,
        };
    });

    return { labels, lines, maxValue, plotHeight };
});

const compactFormat = new Intl.NumberFormat('id-ID', { notation: 'compact', maximumFractionDigits: 1 });
const currencyFormat = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR' });

const description = computed(() => prepared.value.labels.map((label, index) => {
    const values = prepared.value.lines.map((line) => formatValue(line.points[index].value));
    return `${label}: ${values.join(', ')}`;
}).join('. '));

function formatValue(value) {
    return props.currency ? currencyFormat.format(value) : compactFormat.format(value);
}
</script>

<template>
    <DashboardChartFrame :chart="chart" :currency="currency" :left="padding.left" :right="padding.right" @resize="size = $event">
        <svg :viewBox="`0 0 ${width} ${height}`" class="block size-full" role="img" aria-label="Grafik tren bulanan">
            <desc>{{ description }}</desc>
            <defs>
                <linearGradient :id="fillId" x2="0" y2="100%">
                    <stop offset="0%" stop-color="#07865A" stop-opacity=".16" />
                    <stop offset="100%" stop-color="#07865A" stop-opacity="0" />
                </linearGradient>
            </defs>
            <g>
                <line
                    v-for="tick in 5"
                    :key="tick"
                    :x1="padding.left"
                    :x2="width - padding.right"
                    :y1="padding.top + ((tick - 1) * (height - padding.top - padding.bottom)) / 4"
                    :y2="padding.top + ((tick - 1) * (height - padding.top - padding.bottom)) / 4"
                    stroke="#EEF2F4"
                    stroke-dasharray="3 3"
                />
                <text
                    v-for="tick in 5"
                    :key="`label-${tick}`"
                    :x="padding.left - 8"
                    :y="padding.top + ((tick - 1) * (height - padding.top - padding.bottom)) / 4 + 4"
                    text-anchor="end"
                    font-size="10"
                    fill="#94A3B8"
                >
                    {{ currency ? 'Rp ' : '' }}{{ compactFormat.format(prepared.maxValue * (1 - ((tick - 1) / 4))) }}
                </text>
            </g>

            <path v-if="prepared.lines[0]?.area" :d="prepared.lines[0].area" :fill="`url(#${fillId})`" class="chart-area" />
            <g v-for="(line, lineIndex) in prepared.lines" :key="lineIndex">
                <path
                    :d="line.path"
                    fill="none"
                    :stroke="line.color"
                    stroke-width="2.5"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    pathLength="1"
                    class="chart-line"
                />
                <circle
                    v-for="(point, pointIndex) in line.points"
                    :key="pointIndex"
                    :cx="point.x"
                    :cy="point.y"
                    r="3"
                    :fill="line.color"
                    class="chart-point"
                    :style="{ animationDelay: `${pointIndex * 55 + 220}ms` }"
                />
            </g>

            <text
                v-for="(label, index) in prepared.labels"
                :key="`x-${label}`"
                :x="center(index)"
                :y="baseline + 17"
                text-anchor="middle"
                font-size="10"
                fill="#64748B"
            >
                {{ label }}
            </text>
        </svg>
    </DashboardChartFrame>
</template>

<style scoped>
@media (prefers-reduced-motion: no-preference) {
    .chart-line {
        stroke-dasharray: 1;
        animation: line-draw 760ms ease-out backwards;
    }

    .chart-area {
        animation: chart-fade 540ms ease-out 160ms backwards;
    }

    .chart-point {
        animation: chart-fade 200ms ease-out backwards;
    }
}

@keyframes line-draw {
    from { stroke-dashoffset: 1; }
    to { stroke-dashoffset: 0; }
}

@keyframes chart-fade {
    from { opacity: 0; }
    to { opacity: 1; }
}
</style>
