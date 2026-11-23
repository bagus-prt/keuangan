<script setup>
import { onMounted, ref } from 'vue';
import { RotateCcw } from 'lucide-vue-next';

defineProps({
    modelValue: {
        type: String,
        default: '',
    },
    error: {
        type: String,
        default: '',
    },
});

const emit = defineEmits(['update:modelValue']);
const canvas = ref(null);
let drawing = false;

function context() {
    return canvas.value?.getContext('2d');
}

function pointFromEvent(event) {
    const bounds = canvas.value.getBoundingClientRect();

    return {
        x: ((event.clientX - bounds.left) / bounds.width) * canvas.value.width,
        y: ((event.clientY - bounds.top) / bounds.height) * canvas.value.height,
    };
}

function beginDrawing(event) {
    event.preventDefault();
    canvas.value.setPointerCapture(event.pointerId);
    drawing = true;

    const point = pointFromEvent(event);
    const drawingContext = context();

    drawingContext.beginPath();
    drawingContext.moveTo(point.x, point.y);
    drawingContext.lineTo(point.x + 0.1, point.y + 0.1);
    drawingContext.stroke();
}

function continueDrawing(event) {
    if (!drawing) return;

    event.preventDefault();

    const point = pointFromEvent(event);
    const drawingContext = context();

    drawingContext.lineTo(point.x, point.y);
    drawingContext.stroke();
}

function finishDrawing() {
    if (!drawing) return;

    drawing = false;
    emit('update:modelValue', canvas.value.toDataURL('image/png'));
}

function clearSignature() {
    const drawingContext = context();

    drawingContext.clearRect(0, 0, canvas.value.width, canvas.value.height);
    drawing = false;
    emit('update:modelValue', '');
}

onMounted(() => {
    const drawingContext = context();

    drawingContext.lineWidth = 3;
    drawingContext.lineCap = 'round';
    drawingContext.lineJoin = 'round';
    drawingContext.strokeStyle = '#111A2B';
});
</script>

<template>
    <div class="space-y-2">
        <div class="flex items-center justify-between gap-3">
            <label class="text-[13px] font-medium leading-5 text-[#111A2B]">
                Tanda tangan <span class="text-[#D92D20]">*</span>
            </label>

            <button
                type="button"
                :disabled="!modelValue"
                class="inline-flex items-center gap-1.5 rounded-lg border border-[#D5DBE0] bg-white px-3 py-2 text-xs font-semibold text-[#4B5667] transition hover:bg-[#F9FBFA] disabled:cursor-not-allowed disabled:opacity-50"
                @click="clearSignature"
            >
                <RotateCcw :size="14" />
                Hapus Tanda Tangan
            </button>
        </div>

        <canvas
            ref="canvas"
            width="800"
            height="220"
            class="block h-40 w-full touch-none rounded-lg border bg-white"
            :class="error ? 'border-[#D92D20]' : 'border-[#D5DBE0]'"
            aria-label="Area untuk menggambar tanda tangan"
            @pointerdown="beginDrawing"
            @pointermove="continueDrawing"
            @pointerup="finishDrawing"
            @pointercancel="finishDrawing"
            @lostpointercapture="finishDrawing"
        ></canvas>

        <p class="text-xs leading-4 text-[#6B7686]">
            Gambar tanda tangan pada area di atas menggunakan mouse, touchpad, atau layar sentuh.
        </p>

        <p v-if="error" class="text-xs leading-4 text-[#C62828]" role="alert">
            {{ error }}
        </p>
    </div>
</template>
