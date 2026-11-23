<script setup>
import { ref } from 'vue';
import { Eye, EyeOff } from 'lucide-vue-next';

const props = defineProps({
    signatureUrl: {
        type: String,
        required: true,
    },
    approverName: {
        type: String,
        default: '',
    },
    stage: {
        type: String,
        default: '',
    },
});

const isVisible = ref(false);
</script>

<template>
    <div class="mt-3">
        <button
            type="button"
            :aria-expanded="isVisible"
            class="inline-flex h-9 items-center gap-2 rounded-lg border border-[#D5DBE0] bg-white px-3 text-xs font-semibold text-[#12853F] transition hover:bg-[#EFFAF3] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#12853F]/25"
            @click="isVisible = !isVisible"
        >
            <Eye v-if="!isVisible" :size="15" />
            <EyeOff v-else :size="15" />
            {{ isVisible ? 'Tutup TTD' : 'Lihat TTD' }}
        </button>

        <img
            v-if="isVisible"
            :src="props.signatureUrl"
            :alt="`Tanda tangan ${props.approverName || props.stage || 'approver'}`"
            class="mt-3 h-20 w-full max-w-[280px] rounded-lg border border-[#E6EAED] bg-white object-contain p-2"
        />
    </div>
</template>
