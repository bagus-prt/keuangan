<script setup>
import { computed, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { FileCheck2, LoaderCircle, ShieldCheck } from 'lucide-vue-next';
import AppModal from './AppModal.vue';
import SignatureCanvas from './SignatureCanvas.vue';

const props = defineProps({
    open: {
        type: Boolean,
        default: false,
    },
    action: {
        type: String,
        default: 'approved',
    },
    paymentRequest: {
        type: Object,
        required: true,
    },
    currentRole: {
        type: String,
        required: true,
    },
    currentUserName: {
        type: String,
        required: true,
    },
});

const emit = defineEmits(['update:open']);

const form = useForm({
    action: 'approved',
    notes: '',
    signature: '',
    proof_file: null,
    transferred_at: new Date().toISOString().slice(0, 10),
    transferred_amount: '',
});

const isDisbursement = computed(() => props.action === 'disbursement');
const isApproval = computed(() => props.action === 'approved');
const requiresNotes = computed(() => ['returned', 'rejected'].includes(props.action));

const modalTitle = computed(() => {
    const titles = {
        approved: 'Persetujuan dan Tanda Tangan',
        returned: 'Kembalikan Pengajuan',
        rejected: 'Tolak Pengajuan',
        disbursement: 'Catat Pencairan',
    };

    return titles[props.action] ?? 'Konfirmasi Tindakan';
});

const actionLabels = {
    approved: 'Konfirmasi Persetujuan',
    returned: 'Konfirmasi Pengembalian',
    rejected: 'Konfirmasi Penolakan',
    disbursement: 'Konfirmasi Pencairan',
};

const actionButtonClasses = computed(() => {
    if (props.action === 'rejected') {
        return 'bg-[#D92D20] text-white hover:bg-[#B42318]';
    }

    if (props.action === 'returned') {
        return 'border border-[#D5DBE0] bg-white text-[#4B5667] hover:bg-[#F9FBFA]';
    }

    return 'bg-[#12853F] text-white hover:bg-[#0E6F34]';
});

const formattedAmount = computed(() =>
    new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(Number(props.paymentRequest.amount ?? 0))
);

watch(
    () => [props.open, props.action],
    ([isOpen, action]) => {
        if (!isOpen) return;

        form.reset();
        form.clearErrors();
        form.action = action;
        form.proof_file = null;

        if (action === 'disbursement') {
            form.transferred_at = new Date().toISOString().slice(0, 10);
            form.transferred_amount = String(props.paymentRequest.amount ?? '');
        }
    },
    { immediate: true }
);

function close() {
    if (form.processing) return;

    emit('update:open', false);
}

function updateOpen(isOpen) {
    if (!isOpen && form.processing) return;

    emit('update:open', isOpen);
}

function chooseProof(event) {
    form.proof_file = event.target.files?.[0] ?? null;
    form.clearErrors('proof_file');
}

function submit() {
    if (form.processing) return;

    form.clearErrors();

    if (requiresNotes.value && !form.notes.trim()) {
        form.setError('notes', 'Catatan wajib diisi untuk tindakan ini.');
        return;
    }

    if (isApproval.value && !form.signature) {
        form.setError('signature', 'Gambar tanda tangan sebelum melanjutkan.');
        return;
    }

    if (isDisbursement.value && !form.proof_file) {
        form.setError('proof_file', 'Bukti transfer wajib diunggah.');
        return;
    }

    if (isDisbursement.value && !form.transferred_at) {
        form.setError('transferred_at', 'Tanggal transfer wajib diisi.');
        return;
    }

    if (
        isDisbursement.value
        && Number(form.transferred_amount) !== Number(props.paymentRequest.amount)
    ) {
        form.setError(
            'transferred_amount',
            'Nominal pencairan harus sama dengan nominal pengajuan.'
        );
        return;
    }

    const url = isDisbursement.value
        ? `/payment-requests/${props.paymentRequest.id}/disbursements`
        : `/payment-requests/${props.paymentRequest.id}/decisions`;

    form.post(url, {
        preserveScroll: true,
        onSuccess: () => emit('update:open', false),
    });
}
</script>

<template>
    <AppModal
        :open="open"
        :title="modalTitle"
        size="lg"
        @update:open="updateOpen"
    >
        <form @submit.prevent="submit">
            <div class="space-y-5 px-6 py-5">
                <div class="rounded-xl border border-[#E6EAED] bg-[#F9FBFA] p-4">
                    <div class="flex items-start gap-3">
                        <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#EFFAF3] text-[#12853F]">
                            <FileCheck2 :size="18" />
                        </div>

                        <div class="min-w-0 flex-1">
                            <p class="text-[13px] font-semibold leading-5 text-[#111A2B]">
                                {{ paymentRequest.request_number }}
                            </p>
                            <p class="mt-1 text-xs leading-4 text-[#6B7686]">
                                {{ paymentRequest.request_type?.name ?? 'Pengajuan pembayaran' }}
                                · {{ paymentRequest.project?.name ?? '-' }}
                            </p>
                            <p class="mt-2 text-sm font-semibold tabular-nums text-[#111A2B]">
                                {{ formattedAmount }}
                            </p>
                        </div>
                    </div>
                </div>

                <div class="flex items-start gap-3 rounded-lg bg-[#EFFAF3] p-3">
                    <ShieldCheck :size="18" class="mt-0.5 shrink-0 text-[#12853F]" />
                    <div>
                        <p class="text-[13px] font-semibold leading-5 text-[#111A2B]">
                            {{ currentUserName }}
                        </p>
                        <p class="text-xs leading-4 text-[#6B7686]">
                            {{ currentRole }}
                        </p>
                    </div>
                </div>

                <template v-if="isDisbursement">
                    <div>
                        <p class="mb-1 text-[13px] font-medium leading-5 text-[#111A2B]">
                            Nominal pencairan
                        </p>
                        <input
                            v-model="form.transferred_amount"
                            type="number"
                            readonly
                            :value="paymentRequest.amount"
                            class="w-full rounded-lg border border-[#D5DBE0] bg-[#F9FBFA] px-3 py-2.5 text-sm font-semibold tabular-nums text-[#111A2B]"
                        />
                        <p class="mt-1 text-xs leading-4 text-[#6B7686]">
                            Pencairan dicatat sebesar nominal pengajuan yang telah disetujui.
                        </p>
                        <p v-if="form.errors.transferred_amount" class="mt-1 text-xs leading-4 text-[#C62828]" role="alert">
                            {{ form.errors.transferred_amount }}
                        </p>
                    </div>

                    <div>
                        <label for="transferred-at" class="mb-1.5 block text-[13px] font-medium leading-5 text-[#111A2B]">
                            Tanggal transfer <span class="text-[#D92D20]">*</span>
                        </label>
                        <input
                            id="transferred-at"
                            v-model="form.transferred_at"
                            type="date"
                            class="block w-full rounded-lg border border-[#D5DBE0] bg-white px-3 py-2.5 text-sm text-[#111A2B] outline-none focus:border-[#12853F] focus-visible:ring-2 focus-visible:ring-[#12853F]/25"
                        />
                        <p v-if="form.errors.transferred_at" class="mt-1 text-xs leading-4 text-[#C62828]" role="alert">
                            {{ form.errors.transferred_at }}
                        </p>
                    </div>

                    <div>
                        <label for="disbursement-proof" class="mb-1.5 block text-[13px] font-medium leading-5 text-[#111A2B]">
                            Bukti transfer <span class="text-[#D92D20]">*</span>
                        </label>
                        <input
                            id="disbursement-proof"
                            type="file"
                            accept=".pdf,.jpg,.jpeg,.png"
                            class="block w-full rounded-lg border border-[#D5DBE0] bg-white text-sm text-[#4B5667] file:mr-3 file:border-0 file:bg-[#F9FBFA] file:px-3 file:py-2.5 file:text-xs file:font-semibold file:text-[#4B5667] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#12853F]/25"
                            @change="chooseProof"
                        />
                        <p class="mt-1 text-xs leading-4 text-[#6B7686]">
                            PDF, JPG, JPEG, atau PNG; maksimal 5 MB.
                        </p>
                        <p v-if="form.errors.proof_file" class="mt-1 text-xs leading-4 text-[#C62828]" role="alert">
                            {{ form.errors.proof_file }}
                        </p>
                    </div>
                </template>

                <SignatureCanvas
                    v-if="open && isApproval"
                    v-model="form.signature"
                    :error="form.errors.signature"
                />

                <div>
                    <label for="action-notes" class="mb-1.5 block text-[13px] font-medium leading-5 text-[#111A2B]">
                        Catatan
                        <span v-if="requiresNotes" class="text-[#D92D20]">*</span>
                        <span v-else class="font-normal text-[#6B7686]">(opsional)</span>
                    </label>
                    <textarea
                        id="action-notes"
                        v-model="form.notes"
                        rows="3"
                        maxlength="3000"
                        class="w-full resize-y rounded-lg border border-[#D5DBE0] bg-white px-3 py-2.5 text-sm leading-5 text-[#111A2B] outline-none transition placeholder:text-[#94A0AE] focus:border-[#12853F] focus-visible:ring-2 focus-visible:ring-[#12853F]/25"
                        :class="form.errors.notes ? 'border-[#D92D20]' : ''"
                        :placeholder="requiresNotes ? 'Tuliskan alasan tindakan ini...' : 'Tambahkan catatan persetujuan (opsional)...'"
                        aria-describedby="action-notes-error"
                    ></textarea>
                    <p
                        v-if="form.errors.notes"
                        id="action-notes-error"
                        class="mt-1 text-xs leading-4 text-[#C62828]"
                        role="alert"
                    >
                        {{ form.errors.notes }}
                    </p>
                </div>

                <p v-if="form.errors.disbursement" class="text-xs leading-4 text-[#C62828]" role="alert">
                    {{ form.errors.disbursement }}
                </p>
            </div>

            <footer class="flex flex-col-reverse gap-3 border-t border-[#E6EAED] bg-[#F9FBFA] px-6 py-4 sm:flex-row sm:justify-end">
                <button
                    type="button"
                    :disabled="form.processing"
                    class="inline-flex h-10 items-center justify-center rounded-lg border border-[#D5DBE0] bg-white px-4 text-sm font-semibold leading-5 text-[#111A2B] transition hover:bg-[#F9FBFA] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#12853F]/25 disabled:cursor-not-allowed disabled:opacity-50"
                    @click="close"
                >
                    Batal
                </button>

                <button
                    type="submit"
                    :disabled="form.processing || (isApproval && !form.signature)"
                    class="inline-flex h-10 items-center justify-center gap-2 rounded-lg px-4 text-sm font-semibold leading-5 transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#12853F]/25 disabled:cursor-not-allowed disabled:opacity-50"
                    :class="actionButtonClasses"
                >
                    <LoaderCircle v-if="form.processing" :size="16" class="animate-spin" />
                    {{ form.processing ? 'Memproses...' : actionLabels[action] }}
                </button>
            </footer>
        </form>
    </AppModal>
</template>
