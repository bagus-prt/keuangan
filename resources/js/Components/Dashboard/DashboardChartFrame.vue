<script setup>
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';

const props = defineProps({
    chart: { type: Object, required: true },
    currency: Boolean,
    left: { type: Number, required: true },
    right: { type: Number, required: true },
    metric: String,
});
const emit = defineEmits(['resize']);

const frame = ref(null);
const availableWidth = ref(320);
const height = ref(256);
const width = computed(() => Math.max(availableWidth.value, props.left + props.right + props.chart.labels.length * 44));
watch([width, height], ([width, height]) => emit('resize', { width, height }), { immediate: true });
const hovered = ref(null);
const focused = ref(null);
const active = computed(() => hovered.value ?? focused.value);
const number = new Intl.NumberFormat('id-ID');
const rupiah = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0, maximumFractionDigits: 2 });
let observer;

onMounted(() => {
    observer = new ResizeObserver(([entry]) => {
        availableWidth.value = Math.floor(entry.contentRect.width);
        height.value = Math.floor(entry.contentRect.height);
    });
    observer.observe(frame.value);
});

onUnmounted(() => observer?.disconnect());

function valuesAt(index) {
    return props.chart.series.map((series) => ({
        name: props.metric && props.chart.series.length === 1 ? props.metric : series.name,
        value: (props.currency ? rupiah : number).format(series.values[index]),
    }));
}

function monthLabel(label, index) {
    return [label, ...valuesAt(index).map(({ name, value }) => `${name}: ${value}`)].join('. ');
}
</script>

<template>
    <div ref="frame" class="relative min-h-64 w-full flex-1">
        <div class="absolute inset-0 overflow-x-auto overflow-y-hidden">
            <div class="relative" :style="{ width: `${width}px`, height: `${height}px` }">
                <slot />
                <div class="absolute inset-y-0 flex" :style="{ left: `${left}px`, right: `${right}px` }">
                    <button
                        v-for="(label, index) in chart.labels"
                        :key="label"
                        type="button"
                        class="min-w-0 flex-1 rounded-md focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-emerald-700"
                        :class="{ 'bg-emerald-900/5': active === index }"
                        :aria-label="monthLabel(label, index)"
                        @pointerenter="hovered = index"
                        @pointerleave="hovered = null"
                        @focus="focused = index"
                        @blur="focused = null"
                        @click="focused = index"
                        @keydown.esc="hovered = null; focused = null"
                    />
                </div>
            </div>
        </div>
        <div
            v-if="active !== null"
            aria-hidden="true"
            class="pointer-events-none absolute top-2 z-10 max-w-[90%] rounded-xl border border-emerald-100 bg-white px-3 py-2 text-xs text-slate-700 shadow-lg"
            :class="active < chart.labels.length / 2 ? 'right-2' : 'left-2'"
        >
            <p class="mb-1 font-semibold text-slate-900">{{ chart.labels[active] }}</p>
            <p v-for="item in valuesAt(active)" :key="item.name" class="flex flex-wrap justify-between gap-x-3">
                <span>{{ item.name }}</span>
                <strong class="tabular-nums text-emerald-800">{{ item.value }}</strong>
            </p>
        </div>
    </div>
</template>
