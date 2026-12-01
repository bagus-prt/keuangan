<script setup>
import { onMounted, ref, watch } from 'vue';
import { X } from 'lucide-vue-next';

const props = defineProps({
    open: {
        type: Boolean,
        default: false,
    },
    title: {
        type: String,
        required: true,
    },
    size: {
        type: String,
        default: 'sm',
        validator: (value) => ['sm', 'lg', 'wide'].includes(value),
    },
});

const emit = defineEmits(['update:open']);

const dialog = ref(null);

const sizeClasses = {
    sm: 'max-w-[480px]',
    lg: 'max-w-[640px]',
    wide: 'app-modal-wide max-w-6xl',
};

function close() {
    emit('update:open', false);
}

function syncDialog(isOpen) {
    if (!dialog.value) return;

    if (isOpen && !dialog.value.open) {
        dialog.value.showModal();
    } else if (!isOpen && dialog.value.open) {
        dialog.value.close();
    }
}

function closeOnBackdrop(event) {
    if (event.target === dialog.value) {
        close();
    }
}

watch(
    () => props.open,
    syncDialog,
    { flush: 'post' }
);

onMounted(() => syncDialog(props.open));
</script>

<template>
    <Teleport to="body">
        <dialog
            ref="dialog"
            class="m-auto max-h-[90vh] w-[calc(100%-2rem)] overflow-y-auto rounded-2xl border border-[#E6EAED] bg-white p-0 text-left text-[#111A2B] shadow-[0_20px_40px_rgba(17,26,43,0.16)]"
            :class="sizeClasses[size]"
            aria-labelledby="app-modal-title"
            @click="closeOnBackdrop"
            @cancel.prevent="close"
            @close="close"
        >
            <header class="flex items-start justify-between gap-4 border-b border-[#E6EAED] px-6 py-5">
                <h2
                    id="app-modal-title"
                    class="text-lg font-bold leading-7 text-[#111A2B]"
                >
                    {{ title }}
                </h2>

                <button
                    type="button"
                    class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-[#6B7686] transition hover:bg-[#F9FBFA] hover:text-[#111A2B] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#12853F]/25"
                    aria-label="Tutup dialog"
                    @click="close"
                >
                    <X :size="18" />
                </button>
            </header>

            <slot />
        </dialog>
    </Teleport>
</template>

<style scoped>
dialog::backdrop {
    background: rgba(17, 26, 43, 0.45);
}

@media (prefers-reduced-motion: no-preference) {
    .app-modal-wide[open] {
        animation: app-modal-in 160ms ease-out;
    }
}

@keyframes app-modal-in {
    from { opacity: 0; transform: scale(0.985); }
    to { opacity: 1; transform: scale(1); }
}
</style>
