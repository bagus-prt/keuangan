<script setup>
import { nextTick, onMounted, ref, watch } from 'vue';

const props = defineProps({ reports: Object, type: String, busy: Boolean });
defineEmits(['select']);

const strip = ref(null);
const indicator = ref({ width: '0px', transform: 'translateX(0px)' });

async function positionIndicator() {
    await nextTick();
    const active = strip.value?.querySelector('[aria-current="page"]');
    if (!active) return;

    indicator.value = { width: `${active.offsetWidth}px`, transform: `translateX(${active.offsetLeft}px)` };
    active.scrollIntoView({ block: 'nearest', inline: 'nearest' });
}

onMounted(positionIndicator);
watch(() => props.type, positionIndicator);
</script>

<template>
    <nav aria-label="Jenis laporan" class="overflow-x-auto border-b border-[#e5e7eb] px-4 sm:px-6">
        <div ref="strip" class="relative flex w-max">
        <button
            v-for="([label], key) in reports"
            :key="key"
            type="button"
            class="shrink-0 px-3 py-3.5 text-sm font-medium whitespace-nowrap transition-colors hover:text-[#07865a] focus-visible:outline-[#07865a] sm:px-4"
            :class="type === key ? 'text-[#066b49]' : 'text-slate-600'"
            :aria-current="type === key ? 'page' : undefined"
            :disabled="busy"
            @click="$emit('select', key)"
        >
            {{ label }}
        </button>
            <span aria-hidden="true" class="pointer-events-none absolute bottom-0 left-0 h-0.5 rounded-full bg-[#07865a] motion-safe:transition-[width,transform] motion-safe:duration-200" :style="indicator"></span>
        </div>
    </nav>
</template>
