<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import {
    Plus, Search, ListFilter, RotateCcw, Pencil,
    Ban, Check, Trash2, X, ChevronLeft,
    ChevronRight, FolderKanban,
} from 'lucide-vue-next';
import AppLayout from '../../../Layouts/AppLayout.vue';

const props = defineProps({
    projects: { type: Object, required: true },
    filters: { type: Object, default: () => ({}) },
});

const search = ref(props.filters.search ?? '');
const status = ref(props.filters.status ?? '');
const perPage = ref(Number(props.filters.per_page ?? 10));
const filterOpen = ref(false);
const modalOpen = ref(false);
const confirmOpen = ref(false);
const editingId = ref(null);
const selectedProject = ref(null);
const confirmType = ref('');
const actionError = ref('');
const actionProcessing = ref(false);
const notification = ref('');

const form = useForm({
    name: '',
    description: '',
});

const rows = computed(() => props.projects.data ?? []);
const isEditing = computed(() => editingId.value !== null);

let searchTimer = null;
let notificationTimer = null;

function notify(message) {
    notification.value = message;
    clearTimeout(notificationTimer);
    notificationTimer = setTimeout(() => {
        notification.value = '';
    }, 4000);
}

function loadProjects() {
    router.get('/master-data/projects', {
        search: search.value,
        status: status.value,
        per_page: perPage.value,
    }, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
        only: ['projects', 'filters'],
    });
}

watch(search, () => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(loadProjects, 400);
});

watch([status, perPage], () => {
    clearTimeout(searchTimer);
    loadProjects();
});

function resetFilters() {
    clearTimeout(searchTimer);
    search.value = '';
    status.value = '';
    perPage.value = 10;
    filterOpen.value = false;
    loadProjects();
}

function openCreate() {
    editingId.value = null;
    form.reset();
    form.clearErrors();
    modalOpen.value = true;
}

function openEdit(project) {
    editingId.value = project.id;
    form.reset();
    form.clearErrors();
    form.name = project.name;
    form.description = project.description ?? '';
    modalOpen.value = true;
}

function closeModal() {
    if (form.processing) return;
    modalOpen.value = false;
    editingId.value = null;
    form.reset();
    form.clearErrors();
}

function submitForm() {
    if (form.processing) return;

    const editing = isEditing.value;
    const url = editing
        ? `/master-data/projects/${editingId.value}`
        : '/master-data/projects';

    const options = {
        preserveScroll: true,
        onSuccess: () => {
            closeModal();
            notify(editing
                ? 'Proyek berhasil diperbarui.'
                : 'Proyek berhasil ditambahkan.');
        },
    };

    if (editing) form.put(url, options);
    else form.post(url, options);
}

function askAction(project, type) {
    selectedProject.value = project;
    confirmType.value = type;
    actionError.value = '';
    confirmOpen.value = true;
}

function closeConfirm() {
    if (actionProcessing.value) return;
    confirmOpen.value = false;
    selectedProject.value = null;
    confirmType.value = '';
    actionError.value = '';
}

const confirmTitle = computed(() => {
    if (confirmType.value === 'delete') return 'Hapus Proyek';
    return selectedProject.value?.is_active
        ? 'Nonaktifkan Proyek'
        : 'Aktifkan Proyek';
});

const confirmMessage = computed(() => {
    const name = selectedProject.value?.name ?? '';
    if (confirmType.value === 'delete') {
        return `Yakin ingin menghapus proyek "${name}"? Tindakan ini tidak dapat dibatalkan.`;
    }
    return selectedProject.value?.is_active
        ? `Proyek "${name}" akan dinonaktifkan.`
        : `Proyek "${name}" akan diaktifkan kembali.`;
});

function submitAction() {
    if (!selectedProject.value || actionProcessing.value) return;

    const project = selectedProject.value;
    const deleting = confirmType.value === 'delete';
    const url = deleting
        ? `/master-data/projects/${project.id}`
        : `/master-data/projects/${project.id}/status`;

    actionProcessing.value = true;
    actionError.value = '';

    const options = {
        preserveScroll: true,
        onSuccess: () => {
            closeConfirm();
            notify(deleting
                ? 'Proyek berhasil dihapus.'
                : project.is_active
                    ? 'Proyek berhasil dinonaktifkan.'
                    : 'Proyek berhasil diaktifkan.');
        },
        onError: (errors) => {
            actionError.value = errors.delete
                || errors.message
                || Object.values(errors)[0]
                || 'Tindakan gagal dilakukan.';
        },
        onFinish: () => {
            actionProcessing.value = false;
        },
    };

    if (deleting) router.delete(url, options);
    else router.patch(url, {}, options);
}

function changePage(url) {
    if (!url) return;
    router.get(url, {}, {
        preserveState: true,
        preserveScroll: true,
        only: ['projects', 'filters'],
    });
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
    clearTimeout(searchTimer);
    clearTimeout(notificationTimer);
});
</script>

<template>
    <Head title="Proyek - Maraga Finance" />

    <AppLayout>
        <div class="mx-auto max-w-7xl space-y-5 px-4 py-6 sm:px-6 lg:px-8">

            <!-- Header -->
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="space-y-1">
                    <h1 class="text-xl font-bold text-[#111A2B]">Proyek</h1>
                    <p class="text-[13px] text-[#6B7686]">
                        Kelola daftar proyek operasional perusahaan.
                    </p>
                </div>

                <button
                    type="button"
                    @click="openCreate"
                    class="inline-flex h-10 items-center justify-center gap-2 rounded-lg bg-[#12853F] px-4 text-sm font-semibold text-white transition hover:bg-[#0E6F34]"
                >
                    <Plus :size="18" />
                    Tambah Proyek
                </button>
            </div>

            <!-- Notifikasi -->
            <div
                v-if="notification"
                role="status"
                class="flex items-center gap-2 rounded-lg border border-[#B4E4C8] bg-[#EFFAF3] px-5 py-3 text-sm text-[#0E6F34]"
            >
                <Check :size="18" />
                {{ notification }}
            </div>

            <!-- Kartu tabel -->
            <section class="overflow-hidden rounded-xl border border-[#E6EAED] bg-white shadow-sm">

                <!-- Toolbar -->
                <div class="space-y-5 border-b border-[#E6EAED] px-5 py-5 sm:px-6">
                    <div class="flex items-center gap-3">
                        <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-[#EFFAF3] text-[#12853F]">
                            <FolderKanban :size="20" />
                        </div>
                        <div>
                            <h2 class="text-[15px] font-semibold text-[#111A2B]">
                                Daftar Proyek
                            </h2>
                            <p class="text-xs text-[#6B7686]">
                                Data proyek yang terdaftar dalam sistem.
                            </p>
                        </div>
                    </div>

                    <div class="flex items-center gap-2">
                        <!-- Pencarian -->
                        <div class="relative min-w-0 flex-1">
                            <Search
                                :size="18"
                                class="absolute left-3 top-1/2 -translate-y-1/2 text-[#8793A2]"
                            />
                            <input
                                v-model="search"
                                type="search"
                                placeholder="Cari nama atau deskripsi proyek..."
                                aria-label="Cari proyek"
                                class="h-10 w-full rounded-lg border border-[#D5DBE0] bg-white pl-10 pr-3 text-[13px] text-[#111A2B] outline-none focus:border-[#12853F]"
                            />
                        </div>

                        <!-- Filter -->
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
                                    Status Proyek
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

                        <!-- Reset -->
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

                <!-- Tabel -->
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[800px] table-fixed text-left">
                        <thead class="bg-[#F6F8F9]">
                            <tr class="border-b border-[#E6EAED] text-xs font-semibold text-[#6B7686]">
                                <th class="w-[26%] px-6 py-4">Nama Proyek</th>
                                <th class="w-[30%] px-6 py-4">Deskripsi</th>
                                <th class="w-[13%] px-6 py-4">Status</th>
                                <th class="w-[16%] px-6 py-4">Tanggal Dibuat</th>
                                <th class="w-[15%] px-6 py-4 text-right">Aksi</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-[#E6EAED]">
                            <tr
                                v-for="project in rows"
                                :key="project.id"
                                class="h-16 transition hover:bg-[#FAFBFC]"
                            >
                                <td class="px-6 py-4">
                                    <div
                                        class="truncate text-[13px] font-semibold text-[#111A2B]"
                                        :title="project.name"
                                    >
                                        {{ project.name }}
                                    </div>
                                </td>

                                <td class="px-6 py-4">
                                    <div
                                        class="truncate text-[13px] text-[#6B7686]"
                                        :title="project.description || ''"
                                    >
                                        {{ project.description || '—' }}
                                    </div>
                                </td>

                                <td class="px-6 py-4">
                                    <span
                                        class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold"
                                        :class="project.is_active
                                            ? 'bg-[#EFFAF3] text-[#0E6F34]'
                                            : 'bg-[#F1F3F5] text-[#586575]'"
                                    >
                                        <span
                                            class="h-1.5 w-1.5 rounded-full"
                                            :class="project.is_active ? 'bg-[#12853F]' : 'bg-[#8793A2]'"
                                        />
                                        {{ project.is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>

                                <td class="px-6 py-4 text-[13px] text-[#6B7686]">
                                    {{ formatDate(project.created_at) }}
                                </td>

                                <td class="px-6 py-4">
                                    <div class="flex justify-end gap-2">
                                        <button
                                            type="button"
                                            :title="`Edit ${project.name}`"
                                            :aria-label="`Edit ${project.name}`"
                                            @click="openEdit(project)"
                                            class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#12853F] text-white hover:bg-[#0E6F34]"
                                        >
                                            <Pencil :size="16" />
                                        </button>

                                        <button
                                            type="button"
                                            :title="project.is_active ? 'Nonaktifkan proyek' : 'Aktifkan proyek'"
                                            :aria-label="`${project.is_active ? 'Nonaktifkan' : 'Aktifkan'} ${project.name}`"
                                            @click="askAction(project, 'status')"
                                            class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-white"
                                            :class="project.is_active
                                                ? 'bg-[#D97706] hover:bg-[#B45309]'
                                                : 'bg-[#12853F] hover:bg-[#0E6F34]'"
                                        >
                                            <Ban v-if="project.is_active" :size="16" />
                                            <Check v-else :size="16" />
                                        </button>

                                        <button
                                            type="button"
                                            :title="`Hapus ${project.name}`"
                                            :aria-label="`Hapus ${project.name}`"
                                            @click="askAction(project, 'delete')"
                                            class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#C62828] text-white hover:bg-[#A61D1D]"
                                        >
                                            <Trash2 :size="16" />
                                        </button>
                                    </div>
                                </td>
                            </tr>

                            <tr v-if="rows.length === 0">
                                <td colspan="5" class="px-6 py-14 text-center">
                                    <FolderKanban
                                        :size="32"
                                        class="mx-auto mb-3 text-[#8793A2]"
                                    />
                                    <p class="text-sm font-semibold text-[#111A2B]">
                                        Tidak ada proyek ditemukan
                                    </p>
                                    <p class="mt-1 text-[13px] text-[#6B7686]">
                                        Coba ubah pencarian atau tambahkan proyek baru.
                                    </p>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Footer: jumlah data dan pagination -->
                <div class="flex flex-col gap-4 border-t border-[#E6EAED] px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                    <div class="flex items-center gap-2">
                        <span class="text-xs text-[#6B7686]">Tampilkan</span>

                        <select
                            v-model.number="perPage"
                            aria-label="Jumlah proyek per halaman"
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
                            {{ projects.from ?? 0 }}–{{ projects.to ?? 0 }}
                            dari {{ projects.total ?? 0 }}
                        </span>

                        <div class="flex items-center gap-2">
                            <button
                                type="button"
                                aria-label="Halaman sebelumnya"
                                :disabled="!projects.prev_page_url"
                                @click="changePage(projects.prev_page_url)"
                                class="flex h-9 w-9 items-center justify-center rounded-lg border border-[#D5DBE0] text-[#4B5667] hover:bg-[#F6F8F9] disabled:cursor-not-allowed disabled:opacity-40"
                            >
                                <ChevronLeft :size="18" />
                            </button>

                            <span class="min-w-14 text-center text-xs font-medium text-[#111A2B]">
                                {{ projects.current_page }} / {{ projects.last_page }}
                            </span>

                            <button
                                type="button"
                                aria-label="Halaman berikutnya"
                                :disabled="!projects.next_page_url"
                                @click="changePage(projects.next_page_url)"
                                class="flex h-9 w-9 items-center justify-center rounded-lg border border-[#D5DBE0] text-[#4B5667] hover:bg-[#F6F8F9] disabled:cursor-not-allowed disabled:opacity-40"
                            >
                                <ChevronRight :size="18" />
                            </button>
                        </div>
                    </div>
                </div>
            </section>
        </div>

        <!-- Modal tambah/edit -->
        <div
            v-if="modalOpen"
            class="fixed inset-0 z-50 flex items-center justify-center bg-[#111A2B]/45 p-4"
            @click.self="closeModal"
        >
            <div
                role="dialog"
                aria-modal="true"
                aria-labelledby="project-modal-title"
                class="w-full max-w-lg overflow-hidden rounded-2xl bg-white shadow-xl"
            >
                <div class="flex items-start justify-between border-b border-[#E6EAED] px-6 py-5">
                    <div>
                        <h2 id="project-modal-title" class="text-lg font-bold text-[#111A2B]">
                            {{ isEditing ? 'Edit Proyek' : 'Tambah Proyek' }}
                        </h2>
                        <p class="mt-1 text-[13px] text-[#6B7686]">
                            Lengkapi informasi proyek di bawah ini.
                        </p>
                    </div>

                    <button
                        type="button"
                        aria-label="Tutup"
                        :disabled="form.processing"
                        @click="closeModal"
                        class="rounded-lg p-2 text-[#6B7686] hover:bg-[#F6F8F9]"
                    >
                        <X :size="20" />
                    </button>
                </div>

                <form @submit.prevent="submitForm">
                    <div class="space-y-5 px-6 py-6">
                        <div>
                            <label for="project-name" class="mb-2 block text-[13px] font-semibold text-[#111A2B]">
                                Nama Proyek <span class="text-red-600">*</span>
                            </label>

                            <input
                                id="project-name"
                                v-model="form.name"
                                type="text"
                                required
                                maxlength="150"
                                placeholder="Contoh: ZTE MYREPH"
                                class="h-11 w-full rounded-lg border px-3 text-sm outline-none focus:border-[#12853F]"
                                :class="form.errors.name ? 'border-red-500' : 'border-[#D5DBE0]'"
                            />

                            <p v-if="form.errors.name" class="mt-2 text-xs text-red-600">
                                {{ form.errors.name }}
                            </p>
                        </div>

                        <div>
                            <label for="project-description" class="mb-2 block text-[13px] font-semibold text-[#111A2B]">
                                Deskripsi
                                <span class="font-normal text-[#8793A2]">(Opsional)</span>
                            </label>

                            <textarea
                                id="project-description"
                                v-model="form.description"
                                rows="4"
                                maxlength="1000"
                                placeholder="Tuliskan deskripsi singkat proyek..."
                                class="w-full resize-y rounded-lg border px-3 py-3 text-sm outline-none focus:border-[#12853F]"
                                :class="form.errors.description ? 'border-red-500' : 'border-[#D5DBE0]'"
                            />

                            <p v-if="form.errors.description" class="mt-2 text-xs text-red-600">
                                {{ form.errors.description }}
                            </p>
                        </div>
                    </div>

                    <div class="flex justify-end gap-3 border-t border-[#E6EAED] px-6 py-4">
                        <button
                            type="button"
                            :disabled="form.processing"
                            @click="closeModal"
                            class="h-10 rounded-lg border border-[#D5DBE0] px-4 text-sm font-semibold text-[#4B5667] hover:bg-[#F6F8F9]"
                        >
                            Batal
                        </button>

                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="h-10 rounded-lg bg-[#12853F] px-5 text-sm font-semibold text-white hover:bg-[#0E6F34] disabled:opacity-60"
                        >
                            {{ form.processing ? 'Menyimpan...' : isEditing ? 'Simpan Perubahan' : 'Tambah Proyek' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal konfirmasi -->
        <div
            v-if="confirmOpen"
            class="fixed inset-0 z-50 flex items-center justify-center bg-[#111A2B]/45 p-4"
            @click.self="closeConfirm"
        >
            <div
                role="dialog"
                aria-modal="true"
                aria-labelledby="project-confirm-title"
                class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl"
            >
                <h2 id="project-confirm-title" class="text-lg font-bold text-[#111A2B]">
                    {{ confirmTitle }}
                </h2>

                <p class="mt-3 text-sm leading-6 text-[#6B7686]">
                    {{ confirmMessage }}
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
                        :disabled="actionProcessing"
                        @click="closeConfirm"
                        class="h-10 rounded-lg border border-[#D5DBE0] px-4 text-sm font-semibold text-[#4B5667] hover:bg-[#F6F8F9]"
                    >
                        Batal
                    </button>

                    <button
                        type="button"
                        :disabled="actionProcessing"
                        @click="submitAction"
                        class="h-10 rounded-lg px-5 text-sm font-semibold text-white disabled:opacity-60"
                        :class="confirmType === 'delete'
                            ? 'bg-[#C62828] hover:bg-[#A61D1D]'
                            : selectedProject?.is_active
                                ? 'bg-[#D97706] hover:bg-[#B45309]'
                                : 'bg-[#12853F] hover:bg-[#0E6F34]'"
                    >
                        {{ actionProcessing
                            ? 'Memproses...'
                            : confirmType === 'delete'
                                ? 'Ya, Hapus'
                                : selectedProject?.is_active
                                    ? 'Ya, Nonaktifkan'
                                    : 'Ya, Aktifkan'
                        }}
                    </button>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
