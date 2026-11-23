<script setup>
import { computed, ref, watch, onBeforeUnmount } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import {
    Plus,
    Search,
    Pencil,
    Ban,
    Check,
    Trash2,
    X,
    ChevronLeft,
    ChevronRight,
    MapPin,
    ListFilter,
    RotateCcw,
} from 'lucide-vue-next';

import AppLayout from '../../../Layouts/AppLayout.vue';

const props = defineProps({
    regions: {
        type: Object,
        required: true,
    },
    filters: {
        type: Object,
        default: () => ({}),
    },
});

const search = ref(props.filters.search ?? '');
const status = ref(props.filters.status ?? '');
const perPage = ref(Number(props.filters.per_page ?? 10));
const filterOpen = ref(false);

const showFormModal = ref(false);
const showConfirmModal = ref(false);
const editingId = ref(null);
const selectedRegion = ref(null);
const confirmAction = ref('');
const actionError = ref('');
const notification = ref('');

const form = useForm({
    name: '',
});

const isEditing = computed(() => editingId.value !== null);

const rows = computed(() => props.regions.data ?? []);

let searchTimer = null;
let notificationTimer = null;

function showNotification(message) {
    notification.value = message;

    if (notificationTimer) {
        clearTimeout(notificationTimer);
    }

    notificationTimer = setTimeout(() => {
        notification.value = '';
    }, 4000);
}

function applyFilters() {
    router.get(
        '/master-data/regions',
        {
            search: search.value,
            status: status.value,
            per_page: perPage.value,
        },
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
            only: ['regions', 'filters'],
        }
    );
}

watch(search, () => {
    if (searchTimer) clearTimeout(searchTimer);

    searchTimer = setTimeout(() => {
        applyFilters();
    }, 400);
});

watch([status, perPage], () => {
    if (searchTimer) clearTimeout(searchTimer);
    applyFilters();
});

function resetFilters() {
    search.value = '';
    status.value = '';
    perPage.value = 10;
}

function openCreate() {
    editingId.value = null;
    form.reset();
    form.clearErrors();
    showFormModal.value = true;
}

function openEdit(region) {
    editingId.value = region.id;
    form.reset();
    form.clearErrors();
    form.name = region.name;
    showFormModal.value = true;
}

function closeForm() {
    if (form.processing) return;

    showFormModal.value = false;
    editingId.value = null;
    form.reset();
    form.clearErrors();
}

function submitForm() {
    if (form.processing) return;

    const editing = isEditing.value;
    const url = editing
        ? `/master-data/regions/${editingId.value}`
        : '/master-data/regions';

    const options = {
        preserveScroll: true,
        onSuccess: () => {
            showFormModal.value = false;
            editingId.value = null;
            form.reset();
            form.clearErrors();

            showNotification(
                editing
                    ? 'Regional berhasil diperbarui.'
                    : 'Regional berhasil ditambahkan.'
            );
        },
    };

    if (editing) {
        form.put(url, options);
    } else {
        form.post(url, options);
    }
}

function askStatus(region) {
    selectedRegion.value = region;
    confirmAction.value = 'status';
    actionError.value = '';
    showConfirmModal.value = true;
}

function askDelete(region) {
    selectedRegion.value = region;
    confirmAction.value = 'delete';
    actionError.value = '';
    showConfirmModal.value = true;
}

function closeConfirm() {
    if (actionProcessing.value) return;

    showConfirmModal.value = false;
    selectedRegion.value = null;
    confirmAction.value = '';
    actionError.value = '';
}

const actionProcessing = ref(false);

const confirmTitle = computed(() => {
    if (confirmAction.value === 'delete') {
        return 'Hapus Regional';
    }

    return selectedRegion.value?.is_active
        ? 'Nonaktifkan Regional'
        : 'Aktifkan Regional';
});

const confirmDescription = computed(() => {
    const name = selectedRegion.value?.name ?? '';

    if (confirmAction.value === 'delete') {
        return `Apakah Anda yakin ingin menghapus regional "${name}"? Tindakan ini tidak dapat dibatalkan.`;
    }

    return selectedRegion.value?.is_active
        ? `Regional "${name}" akan dinonaktifkan dan tidak boleh dipilih untuk pengajuan baru.`
        : `Regional "${name}" akan diaktifkan kembali.`;
});

function submitConfirmation() {
    if (!selectedRegion.value || actionProcessing.value) return;

    actionProcessing.value = true;
    actionError.value = '';

    const region = selectedRegion.value;
    const deleting = confirmAction.value === 'delete';

    const url = deleting
        ? `/master-data/regions/${region.id}`
        : `/master-data/regions/${region.id}/status`;

    const options = {
        preserveScroll: true,

        onSuccess: () => {
            showConfirmModal.value = false;
            selectedRegion.value = null;
            confirmAction.value = '';

            showNotification(
                deleting
                    ? 'Regional berhasil dihapus.'
                    : region.is_active
                        ? 'Regional berhasil dinonaktifkan.'
                        : 'Regional berhasil diaktifkan.'
            );
        },

        onError: (errors) => {
            actionError.value =
                errors.delete ||
                errors.message ||
                Object.values(errors)[0] ||
                'Tindakan gagal dilakukan.';
        },

        onFinish: () => {
            actionProcessing.value = false;
        },
    };

    if (deleting) {
        router.delete(url, options);
    } else {
        router.patch(url, {}, options);
    }
}

function goToPage(url) {
    if (!url) return;

    router.get(
        url,
        {},
        {
            preserveState: true,
            preserveScroll: true,
            only: ['regions', 'filters'],
        }
    );
}

function formatDate(value) {
    if (!value) return '-';

    const date = new Date(value);

    if (Number.isNaN(date.getTime())) return '-';

    return new Intl.DateTimeFormat('id-ID', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
    }).format(date);
}

onBeforeUnmount(() => {
    if (searchTimer) clearTimeout(searchTimer);
    if (notificationTimer) clearTimeout(notificationTimer);
});
</script>

<template>
    <Head title="Regional - Maraga Finance" />

    <AppLayout>
        <div class="mx-auto max-w-7xl space-y-5 px-4 py-6 sm:px-6 lg:px-8">

            <!-- Judul halaman -->
            <div
                class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between"
            >
                <div>
                    <h1 class="text-xl font-bold text-[#111A2B]">
                        Regional
                    </h1>

                    <p class="text-[13px] text-[#6B7686]">
                        Kelola wilayah operasional proyek perusahaan.
                    </p>
                </div>

                <button
                    type="button"
                    class="inline-flex h-10 items-center justify-center gap-2 rounded-lg bg-[#12853F] px-4 text-sm font-semibold text-white transition hover:bg-[#0E6F34]"
                    @click="openCreate"
                >
                    <Plus :size="18" />
                    Tambah Regional
                </button>
            </div>

            <!-- Notifikasi -->
            <div
                v-if="notification"
                role="status"
                class="flex items-center gap-2 rounded-lg border border-[#BFE5CC] bg-[#EFFAF3] px-5 py-3 text-sm text-[#0E6F34]"
            >
                <Check :size="18" />
                {{ notification }}
            </div>

            <!-- Tabel -->
            <section
                class="overflow-hidden rounded-xl border border-[#E6EAED] bg-white shadow-sm"
            >
                <div
                    class="space-y-5 border-b border-[#E6EAED] px-5 py-5 sm:px-6"
                >
                    <div class="flex items-center gap-3">
                        <div
                            class="flex h-10 w-10 items-center justify-center rounded-lg bg-[#EFFAF3] text-[#12853F]"
                        >
                            <MapPin :size="20" />
                        </div>

                        <div>
                            <h2 class="text-[15px] font-semibold text-[#111A2B]">
                                Daftar Regional
                            </h2>

                            <p class="text-xs text-[#6B7686]">
                                Data regional yang terdaftar dalam sistem.
                            </p>
                        </div>
                    </div>

                    <!-- Filter -->
                    <div class="flex items-center gap-2">
                        <div class="relative min-w-0 flex-1">
                            <Search
                                :size="18"
                                class="absolute left-3 top-1/2 -translate-y-1/2 text-[#8793A2]"
                            />

                            <input
                                v-model="search"
                                type="search"
                                placeholder="Cari nama regional..."
                                aria-label="Cari regional"
                                class="h-10 w-full rounded-lg border border-[#D5DBE0] bg-white pl-10 pr-3 text-[13px] text-[#111A2B] outline-none focus:border-[#12853F]"
                            />
                        </div>

                        <div class="relative">
                            <button
                                type="button"
                                title="Filter status"
                                aria-label="Filter status"
                                :aria-expanded="filterOpen"
                                @click="filterOpen = !filterOpen"
                                class="relative flex h-10 w-10 items-center justify-center rounded-lg border border-[#D5DBE0] transition hover:bg-[#F6F8F9]"
                                :class="status ? 'text-[#12853F]' : 'text-[#4B5667]'"
                            >
                                <ListFilter :size="18" />
                                <span
                                    v-if="status"
                                    class="absolute right-1 top-1 h-1.5 w-1.5 rounded-full bg-[#12853F]"
                                />
                            </button>

                            <div
                                v-if="filterOpen"
                                class="absolute right-0 top-12 z-20 w-48 rounded-lg border border-[#E6EAED] bg-white p-2 shadow-lg"
                            >
                                <p class="px-3 py-2 text-xs font-semibold text-[#6B7686]">
                                    Status Regional
                                </p>

                                <button
                                    v-for="option in [
                                        { value: '', label: 'Semua Status' },
                                        { value: 'active', label: 'Aktif' },
                                        { value: 'inactive', label: 'Nonaktif' },
                                    ]"
                                    :key="option.value"
                                    type="button"
                                    @click="status = option.value; filterOpen = false"
                                    class="flex w-full items-center justify-between rounded-md px-3 py-2 text-left text-[13px] hover:bg-[#F6F8F9]"
                                    :class="status === option.value ? 'font-semibold text-[#12853F]' : 'text-[#4B5667]'"
                                >
                                    {{ option.label }}
                                    <Check v-if="status === option.value" :size="15" />
                                </button>
                            </div>
                        </div>

                        <button
                            type="button"
                            title="Reset pencarian dan filter"
                            aria-label="Reset pencarian dan filter"
                            @click="resetFilters"
                            class="flex h-10 w-10 items-center justify-center rounded-lg border border-[#D5DBE0] text-[#4B5667] transition hover:bg-[#F6F8F9]"
                        >
                            <RotateCcw :size="18" />
                        </button>
                    </div>
                </div>

                <!-- Responsive table -->
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[700px] table-fixed text-left">
                        <thead class="bg-[#F6F8F9]">
                            <tr
                                class="border-b border-[#E6EAED] text-xs font-semibold text-[#6B7686]"
                            >
                                <th class="w-[35%] px-6 py-4">
                                    Nama Regional
                                </th>

                                <th class="w-[18%] px-6 py-4">
                                    Status
                                </th>

                                <th class="w-[25%] px-6 py-4">
                                    Tanggal Dibuat
                                </th>

                                <th class="w-[22%] px-6 py-4 text-right">
                                    Aksi
                                </th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-[#E6EAED]">
                            <tr
                                v-for="region in rows"
                                :key="region.id"
                                class="h-16 transition hover:bg-[#FAFBFC]"
                            >
                                <td class="px-6 py-4">
                                    <span
                                        class="text-[13px] font-semibold text-[#111A2B]"
                                    >
                                        {{ region.name }}
                                    </span>
                                </td>

                                <td class="px-6 py-4">
                                    <span
                                        class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold"
                                        :class="
                                            region.is_active
                                                ? 'bg-[#E9F7EE] text-[#12853F]'
                                                : 'bg-[#F1F3F5] text-[#6B7686]'
                                        "
                                    >
                                        <span
                                            class="h-1.5 w-1.5 rounded-full"
                                            :class="region.is_active ? 'bg-[#12853F]' : 'bg-[#8793A2]'"
                                        />
                                        {{ region.is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>

                                <td class="px-6 py-4 text-[13px] text-[#6B7686]">
                                    {{ formatDate(region.created_at) }}
                                </td>

                                <td class="px-6 py-4">
                                    <div
                                        class="flex items-center justify-end gap-2"
                                    >
                                        <!-- Edit -->
                                        <button
                                            type="button"
                                            class="flex h-9 w-9 items-center justify-center rounded-lg bg-[#12853F] text-white transition hover:bg-[#0E6F34]"
                                            :title="`Edit ${region.name}`"
                                            :aria-label="`Edit ${region.name}`"
                                            @click="openEdit(region)"
                                        >
                                            <Pencil :size="16" />
                                        </button>

                                        <!-- Status -->
                                        <button
                                            type="button"
                                            class="flex h-9 w-9 items-center justify-center rounded-lg text-white transition"
                                            :class="
                                                region.is_active
                                                    ? 'bg-[#D97706] hover:bg-[#B45309]'
                                                    : 'bg-[#12853F] hover:bg-[#0E6F34]'
                                            "
                                            :title="
                                                region.is_active
                                                    ? 'Nonaktifkan regional'
                                                    : 'Aktifkan regional'
                                            "
                                            :aria-label="
                                                `${region.is_active ? 'Nonaktifkan' : 'Aktifkan'} ${region.name}`
                                            "
                                            @click="askStatus(region)"
                                        >
                                            <Ban
                                                v-if="region.is_active"
                                                :size="17"
                                            />
                                            <Check v-else :size="17" />
                                        </button>

                                        <!-- Hapus -->
                                        <button
                                            type="button"
                                            class="flex h-9 w-9 items-center justify-center rounded-lg bg-[#C62828] text-white transition hover:bg-[#A61D1D]"
                                            :title="`Hapus ${region.name}`"
                                            :aria-label="`Hapus ${region.name}`"
                                            @click="askDelete(region)"
                                        >
                                            <Trash2 :size="16" />
                                        </button>
                                    </div>
                                </td>
                            </tr>

                            <tr v-if="rows.length === 0">
                                <td
                                    colspan="4"
                                    class="px-6 py-14 text-center"
                                >
                                    <MapPin
                                        :size="32"
                                        class="mx-auto mb-3 text-[#94A0AE]"
                                    />

                                    <p class="text-sm font-semibold text-[#111A2B]">
                                        Tidak ada regional ditemukan
                                    </p>

                                    <p class="mt-1 text-[13px] text-[#6B7686]">
                                        Periksa filter atau tambahkan regional baru.
                                    </p>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <div
                    class="flex flex-col gap-4 border-t border-[#E6EAED] px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6"
                >
                    <div class="flex items-center gap-2">
                        <span class="text-xs text-[#6B7686]">Tampilkan</span>

                        <select
                            v-model.number="perPage"
                            aria-label="Jumlah regional per halaman"
                            class="h-9 rounded-lg border border-[#D5DBE0] bg-white px-3 text-[13px] font-medium text-[#111A2B] outline-none focus:border-[#12853F]"
                        >
                            <option :value="10">10</option>
                            <option :value="20">20</option>
                            <option :value="50">50</option>
                        </select>

                        <span class="text-xs text-[#6B7686]">data per halaman</span>
                    </div>

                    <div class="flex flex-wrap items-center gap-3">
                        <span class="text-xs text-[#6B7686]">
                            {{ regions.from ?? 0 }}–{{ regions.to ?? 0 }}
                            dari {{ regions.total ?? 0 }}
                        </span>

                        <div class="flex items-center gap-2">
                            <button
                                type="button"
                                aria-label="Halaman sebelumnya"
                                :disabled="!regions.prev_page_url"
                                @click="goToPage(regions.prev_page_url)"
                                class="flex h-9 w-9 items-center justify-center rounded-lg border border-[#D5DBE0] text-[#4B5667] hover:bg-[#F6F8F9] disabled:cursor-not-allowed disabled:opacity-40"
                            >
                                <ChevronLeft :size="18" />
                            </button>

                            <span class="min-w-14 text-center text-xs font-medium text-[#111A2B]">
                                {{ regions.current_page }} / {{ regions.last_page }}
                            </span>

                            <button
                                type="button"
                                aria-label="Halaman berikutnya"
                                :disabled="!regions.next_page_url"
                                @click="goToPage(regions.next_page_url)"
                                class="flex h-9 w-9 items-center justify-center rounded-lg border border-[#D5DBE0] text-[#4B5667] hover:bg-[#F6F8F9] disabled:cursor-not-allowed disabled:opacity-40"
                            >
                                <ChevronRight :size="18" />
                            </button>
                        </div>
                    </div>
                </div>
            </section>
        </div>

        <!-- Modal tambah / edit -->
        <div
            v-if="showFormModal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4"
            @click.self="closeForm"
        >
            <div
                role="dialog"
                aria-modal="true"
                aria-labelledby="region-form-title"
                class="w-full max-w-md rounded-xl bg-white shadow-xl"
            >
                <div
                    class="flex items-center justify-between border-b border-[#E6EAED] px-6 py-5"
                >
                    <div>
                        <h2
                            id="region-form-title"
                            class="text-lg font-bold text-[#111A2B]"
                        >
                            {{ isEditing ? 'Edit Regional' : 'Tambah Regional' }}
                        </h2>

                        <p class="mt-1 text-xs text-[#6B7686]">
                            Isi informasi regional dengan benar.
                        </p>
                    </div>

                    <button
                        type="button"
                        class="rounded-lg p-2 text-[#6B7686] hover:bg-[#F6F8F9]"
                        aria-label="Tutup"
                        :disabled="form.processing"
                        @click="closeForm"
                    >
                        <X :size="20" />
                    </button>
                </div>

                <form @submit.prevent="submitForm">
                    <div class="px-6 py-5">
                        <label
                            for="region-name"
                            class="mb-2 block text-sm font-semibold text-[#111A2B]"
                        >
                            Nama Regional
                            <span class="text-red-600">*</span>
                        </label>

                        <input
                            id="region-name"
                            v-model="form.name"
                            type="text"
                            maxlength="100"
                            required
                            placeholder="Contoh: Banjarmasin"
                            class="h-11 w-full rounded-lg border bg-white px-3 text-sm outline-none focus:border-[#12853F]"
                            :class="
                                form.errors.name
                                    ? 'border-red-500'
                                    : 'border-[#D5DBE0]'
                            "
                        />

                        <p
                            v-if="form.errors.name"
                            class="mt-2 text-xs text-red-600"
                        >
                            {{ form.errors.name }}
                        </p>
                    </div>

                    <div
                        class="flex justify-end gap-3 border-t border-[#E6EAED] px-6 py-4"
                    >
                        <button
                            type="button"
                            class="h-10 rounded-lg border border-[#D5DBE0] px-4 text-sm font-semibold text-[#4B5667] hover:bg-[#F6F8F9]"
                            :disabled="form.processing"
                            @click="closeForm"
                        >
                            Batal
                        </button>

                        <button
                            type="submit"
                            class="h-10 rounded-lg bg-[#12853F] px-5 text-sm font-semibold text-white hover:bg-[#0E6F34] disabled:opacity-60"
                            :disabled="form.processing"
                        >
                            {{
                                form.processing
                                    ? 'Menyimpan...'
                                    : isEditing
                                        ? 'Simpan Perubahan'
                                        : 'Tambah Regional'
                            }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal konfirmasi -->
        <div
            v-if="showConfirmModal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4"
            @click.self="closeConfirm"
        >
            <div
                role="dialog"
                aria-modal="true"
                aria-labelledby="region-confirm-title"
                class="w-full max-w-md rounded-xl bg-white p-6 shadow-xl"
            >
                <h2
                    id="region-confirm-title"
                    class="text-lg font-bold text-[#111A2B]"
                >
                    {{ confirmTitle }}
                </h2>

                <p class="mt-3 text-sm leading-6 text-[#6B7686]">
                    {{ confirmDescription }}
                </p>

                <div
                    v-if="actionError"
                    role="alert"
                    class="mt-4 rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-700"
                >
                    {{ actionError }}
                </div>

                <div class="mt-6 flex justify-end gap-3">
                    <button
                        type="button"
                        class="h-10 rounded-lg border border-[#D5DBE0] px-4 text-sm font-semibold text-[#4B5667] hover:bg-[#F6F8F9]"
                        :disabled="actionProcessing"
                        @click="closeConfirm"
                    >
                        Batal
                    </button>

                    <button
                        type="button"
                        class="h-10 rounded-lg px-5 text-sm font-semibold text-white disabled:opacity-60"
                        :class="
                            confirmAction === 'delete'
                                ? 'bg-[#C62828] hover:bg-[#A61D1D]'
                                : selectedRegion?.is_active
                                    ? 'bg-[#D97706] hover:bg-[#B45309]'
                                    : 'bg-[#12853F] hover:bg-[#0E6F34]'
                        "
                        :disabled="actionProcessing"
                        @click="submitConfirmation"
                    >
                        {{
                            actionProcessing
                                ? 'Memproses...'
                                : confirmAction === 'delete'
                                    ? 'Ya, Hapus'
                                    : selectedRegion?.is_active
                                        ? 'Ya, Nonaktifkan'
                                        : 'Ya, Aktifkan'
                        }}
                    </button>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
