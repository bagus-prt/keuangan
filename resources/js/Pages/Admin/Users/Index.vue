<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import {
    Plus, Search, SlidersHorizontal, Pencil,
    UserRoundX, UserRoundCheck, Trash2, X,
    ChevronLeft, ChevronRight, UsersRound,
    AlertTriangle, CheckCircle2, Eye, EyeOff,
} from 'lucide-vue-next';
import AppLayout from '../../../Layouts/AppLayout.vue';

const props = defineProps({
    users: { type: Object, required: true },
    roles: { type: Array, required: true },
    filters: { type: Object, default: () => ({}) },
});

const page = usePage();
const currentUserId = computed(() => page.props.auth?.user?.id);

const search = ref(props.filters.search ?? '');
const roleFilter = ref(String(props.filters.role_id ?? ''));
const statusFilter = ref(props.filters.status ?? '');
const perPage = ref(Number(props.filters.per_page ?? 10));

const showFilters = ref(false);
const showForm = ref(false);
const showPassword = ref(false);
const editingUser = ref(null);
const confirmation = ref(null);
const busy = ref(false);
const notice = ref('');
const errorMessage = ref('');

const form = useForm({
    name: '',
    email: '',
    role_id: '',
    password: '',
    password_confirmation: '',
});

const isEditing = computed(() => editingUser.value !== null);
const firstItem = computed(() => props.users.from ?? 0);
const lastItem = computed(() => props.users.to ?? 0);
const totalItems = computed(() => props.users.total ?? 0);

let searchTimer = null;
let noticeTimer = null;

function queryParams() {
    const params = { per_page: perPage.value };

    if (search.value.trim()) params.search = search.value.trim();
    if (roleFilter.value) params.role_id = roleFilter.value;
    if (statusFilter.value) params.status = statusFilter.value;

    return params;
}

function applyFilters() {
    router.get('/admin/users', queryParams(), {
        preserveState: true,
        preserveScroll: true,
        replace: true,
        only: ['users', 'filters'],
    });
}

watch(search, () => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(applyFilters, 400);
});

watch([roleFilter, statusFilter, perPage], () => {
    clearTimeout(searchTimer);
    applyFilters();
});

function clearFilters() {
    search.value = '';
    roleFilter.value = '';
    statusFilter.value = '';
    perPage.value = 10;
    clearTimeout(searchTimer);
    applyFilters();
}

function openCreate() {
    editingUser.value = null;
    form.reset();
    form.clearErrors();
    showPassword.value = false;
    showForm.value = true;
}

function openEdit(user) {
    editingUser.value = user;
    form.clearErrors();
    form.name = user.name;
    form.email = user.email;
    form.role_id = String(user.role_id);
    form.password = '';
    form.password_confirmation = '';
    showPassword.value = false;
    showForm.value = true;
}

function closeForm() {
    if (form.processing) return;
    showForm.value = false;
    editingUser.value = null;
    form.reset();
    form.clearErrors();
}

function submitForm() {
    const options = {
        preserveScroll: true,
        onSuccess: () => {
            closeForm();
            showNotice(isEditing.value
                ? 'Perubahan pengguna berhasil disimpan.'
                : 'Pengguna berhasil ditambahkan.');
        },
    };

    if (isEditing.value) {
        form.put(`/admin/users/${editingUser.value.id}`, options);
    } else {
        form.post('/admin/users', options);
    }
}

function askStatus(user) {
    errorMessage.value = '';
    confirmation.value = {
        type: 'status',
        user,
        title: user.is_active
            ? 'Nonaktifkan pengguna?'
            : 'Aktifkan pengguna?',
        description: user.is_active
            ? `Akun ${user.name} tidak akan dapat digunakan untuk login baru.`
            : `Akun ${user.name} akan diaktifkan kembali.`,
        action: user.is_active ? 'Nonaktifkan' : 'Aktifkan',
    };
}

function askDelete(user) {
    errorMessage.value = '';
    confirmation.value = {
        type: 'delete',
        user,
        title: 'Hapus pengguna?',
        description: `Akun ${user.name} akan dihapus permanen jika tidak memiliki data terkait. Tindakan ini tidak dapat dibatalkan.`,
        action: 'Hapus Pengguna',
    };
}

function confirmAction() {
    if (!confirmation.value || busy.value) return;

    const { type, user } = confirmation.value;
    busy.value = true;
    errorMessage.value = '';

    const options = {
        preserveScroll: true,
        onSuccess: () => {
            confirmation.value = null;
            showNotice(type === 'delete'
                ? 'Pengguna berhasil dihapus.'
                : 'Status pengguna berhasil diperbarui.');
        },
        onError: (errors) => {
            errorMessage.value =
                errors.account ??
                Object.values(errors)[0] ??
                'Tindakan gagal diproses.';
        },
        onFinish: () => { busy.value = false; },
    };

    if (type === 'delete') {
        router.delete(`/admin/users/${user.id}`, options);
    } else {
        router.patch(`/admin/users/${user.id}/status`, {}, options);
    }
}

function showNotice(message) {
    notice.value = message;
    clearTimeout(noticeTimer);
    noticeTimer = setTimeout(() => { notice.value = ''; }, 4000);
}

function goToPage(url) {
    if (!url) return;

    router.get(url, {}, {
        preserveScroll: true,
        preserveState: true,
        only: ['users', 'filters'],
    });
}

onBeforeUnmount(() => {
    clearTimeout(searchTimer);
    clearTimeout(noticeTimer);
});
</script>

<template>
    <Head title="Manajemen Pengguna" />

    <AppLayout>
        <div class="mx-auto max-w-7xl px-4 py-7 sm:px-6 lg:px-8">
            <!-- Page heading -->
            <div class="mb-7 flex flex-wrap items-start justify-between gap-4">
                <div>
                    <h1 class="text-[23px] font-bold tracking-tight text-[#111A2B]">
                        Manajemen Pengguna
                    </h1>
                    <p class="mt-1 text-sm text-[#6B7686]">
                        Kelola akun dan hak akses pengguna Maraga Finance.
                    </p>
                </div>

                <button
                    type="button"
                    class="inline-flex h-10 items-center gap-2 rounded-lg bg-[#12853F] px-4 text-[13px] font-semibold text-white transition hover:bg-[#0E6F34] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#12853F]"
                    @click="openCreate"
                >
                    <Plus :size="17" />
                    Tambah Pengguna
                </button>
            </div>

            <div
                v-if="notice"
                role="status"
                class="mb-5 flex items-center gap-2 rounded-lg border border-[#B4E4C8] bg-[#EFFAF3] px-4 py-3 text-sm text-[#0B5A2A]"
            >
                <CheckCircle2 :size="18" />
                {{ notice }}
            </div>

            <!-- Table container -->
            <section class="overflow-hidden rounded-xl border border-[#E6EAED] bg-white">
                <div class="border-b border-[#E6EAED] px-5 py-5">
                    <div class="mb-4">
                        <h2 class="text-[15px] font-semibold text-[#111A2B]">
                            Daftar Pengguna
                        </h2>
                        <p class="mt-1 text-xs text-[#6B7686]">
                            {{ totalItems }} pengguna sesuai pencarian dan filter
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <div class="relative min-w-[180px] flex-1">
                            <Search
                                :size="18"
                                class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-[#94A0AE]"
                            />
                            <input
                                v-model="search"
                                type="search"
                                placeholder="Cari nama atau email..."
                                aria-label="Cari pengguna"
                                class="h-10 w-full rounded-lg border border-[#E6EAED] bg-white pl-10 pr-3 text-[13px] text-[#111A2B] outline-none transition placeholder:text-[#94A0AE] focus:border-[#12853F] focus:ring-2 focus:ring-[#12853F]/10"
                            />
                        </div>

                        <button
                            type="button"
                            class="inline-flex h-10 items-center gap-2 rounded-lg border border-[#E6EAED] bg-white px-3.5 text-[13px] font-medium text-[#4B5667] transition hover:bg-[#F6F8F9]"
                            :aria-expanded="showFilters"
                            @click="showFilters = !showFilters"
                        >
                            <SlidersHorizontal :size="17" />
                            Filter
                            <span
                                v-if="roleFilter || statusFilter"
                                class="h-1.5 w-1.5 rounded-full bg-[#12853F]"
                            ></span>
                        </button>
                    </div>

                    <!-- Filter panel -->
                    <div
                        v-if="showFilters"
                        class="mt-4 grid gap-3 rounded-lg border border-[#E6EAED] bg-[#F8FAF9] p-4 sm:grid-cols-[1fr_1fr_auto]"
                    >
                        <div>
                            <label for="role-filter" class="mb-1.5 block text-xs font-medium text-[#4B5667]">
                                Role
                            </label>
                            <select
                                id="role-filter"
                                v-model="roleFilter"
                                class="h-10 w-full rounded-lg border border-[#D5DBE0] bg-white px-3 text-[13px] text-[#111A2B] outline-none focus:border-[#12853F]"
                            >
                                <option value="">Semua role</option>
                                <option v-for="role in roles" :key="role.id" :value="String(role.id)">
                                    {{ role.name }}
                                </option>
                            </select>
                        </div>

                        <div>
                            <label for="status-filter" class="mb-1.5 block text-xs font-medium text-[#4B5667]">
                                Status akun
                            </label>
                            <select
                                id="status-filter"
                                v-model="statusFilter"
                                class="h-10 w-full rounded-lg border border-[#D5DBE0] bg-white px-3 text-[13px] text-[#111A2B] outline-none focus:border-[#12853F]"
                            >
                                <option value="">Semua status</option>
                                <option value="active">Aktif</option>
                                <option value="inactive">Nonaktif</option>
                            </select>
                        </div>

                        <div class="flex items-end">
                            <button
                                type="button"
                                class="h-10 rounded-lg px-3 text-xs font-semibold text-[#4B5667] hover:bg-[#E6EAED]"
                                @click="clearFilters"
                            >
                                Reset Filter
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Data table -->
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[720px] border-collapse text-left">
                        <thead class="bg-[#F8FAF9]">
                            <tr class="text-[11px] font-semibold uppercase tracking-[0.4px] text-[#6B7686]">
                                <th class="px-5 py-3.5">Pengguna</th>
                                <th class="px-5 py-3.5">Role</th>
                                <th class="px-5 py-3.5">Status</th>
                                <th class="px-5 py-3.5">Tanggal Dibuat</th>
                                <th class="px-5 py-3.5 text-right">Aksi</th>
                            </tr>
                        </thead>

                        <tbody>
                            <tr
                                v-for="user in users.data"
                                :key="user.id"
                                class="border-t border-[#EEF1F2] transition hover:bg-[#FAFBFA]"
                            >
                                <td class="px-5 py-4">
                                    <p class="text-[13px] font-semibold text-[#111A2B]">
                                        {{ user.name }}
                                    </p>
                                    <p class="mt-1 text-xs text-[#6B7686]">
                                        {{ user.email }}
                                    </p>
                                </td>

                                <td class="px-5 py-4 text-[13px] text-[#4B5667]">
                                    {{ user.role?.name ?? 'Tidak diketahui' }}
                                </td>

                                <td class="px-5 py-4">
                                    <span
                                        class="inline-flex items-center gap-1.5 rounded-md px-2.5 py-1 text-[11px] font-semibold"
                                        :class="user.is_active
                                            ? 'bg-[#E3F6EA] text-[#0B5A2A]'
                                            : 'bg-[#F1F3F5] text-[#6B7686]'"
                                    >
                                        <span
                                            class="h-1.5 w-1.5 rounded-full"
                                            :class="user.is_active ? 'bg-[#12853F]' : 'bg-[#9AA5B1]'"
                                        ></span>
                                        {{ user.is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>

                                <td class="px-5 py-4 text-xs text-[#6B7686]">
                                    {{ user.created_at
                                        ? new Intl.DateTimeFormat('id-ID', {
                                            day: '2-digit',
                                            month: 'short',
                                            year: 'numeric'
                                          }).format(new Date(user.created_at))
                                        : '-' }}
                                </td>

                                <td class="px-5 py-4">                                    
                                    <div class="flex items-center justify-end gap-2">
                                        <!-- Edit pengguna -->
                                        <button
                                            type="button"
                                            class="flex h-9 w-9 items-center justify-center rounded-lg bg-[#12853F] text-white transition-colors hover:bg-[#0E6F34] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#12853F]"
                                            :aria-label="`Edit ${user.name}`"
                                            :title="`Edit ${user.name}`"
                                            @click="openEdit(user)"
                                        >
                                            <Pencil :size="16" :stroke-width="2" />
                                        </button>

                                        <!-- Aktifkan / Nonaktifkan pengguna -->
                                        <button
                                            type="button"
                                            class="flex h-9 w-9 items-center justify-center rounded-lg text-white transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 disabled:cursor-not-allowed disabled:opacity-40"
                                            :class="user.is_active
                                                ? 'bg-[#D97706] hover:bg-[#B45309]'
                                                : 'bg-[#12853F] hover:bg-[#0E6F34]'"
                                            :disabled="Number(user.id) === Number(currentUserId)"
                                            :aria-label="`${user.is_active ? 'Nonaktifkan' : 'Aktifkan'} ${user.name}`"
                                            :title="Number(user.id) === Number(currentUserId)
                                                ? 'Tidak dapat mengubah status akun sendiri'
                                                : user.is_active ? 'Nonaktifkan pengguna' : 'Aktifkan pengguna'"
                                            @click="askStatus(user)"
                                        >
                                            <UserRoundX
                                                v-if="user.is_active"
                                                :size="17"
                                                :stroke-width="2"
                                            />

                                            <UserRoundCheck
                                                v-else
                                                :size="17"
                                                :stroke-width="2"
                                            />
                                        </button>

                                        <!-- Hapus pengguna -->
                                        <button
                                            type="button"
                                            class="flex h-9 w-9 items-center justify-center rounded-lg bg-[#C62828] text-white transition-colors hover:bg-[#A61D1D] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#C62828] disabled:cursor-not-allowed disabled:opacity-40"
                                            :disabled="Number(user.id) === Number(currentUserId)"
                                            :aria-label="`Hapus ${user.name}`"
                                            :title="Number(user.id) === Number(currentUserId)
                                                ? 'Tidak dapat menghapus akun sendiri'
                                                : 'Hapus pengguna'"
                                            @click="askDelete(user)"
                                        >
                                            <Trash2 :size="16" :stroke-width="2" />
                                        </button>
                                    </div>

                                </td>
                            </tr>

                            <tr v-if="users.data.length === 0">
                                <td colspan="5" class="px-5 py-16 text-center">
                                    <UsersRound :size="32" class="mx-auto mb-3 text-[#94A0AE]" />
                                    <p class="text-sm font-medium text-[#111A2B]">
                                        Tidak ada pengguna ditemukan
                                    </p>
                                    <p class="mt-1 text-xs text-[#6B7686]">
                                        Coba ubah kata kunci atau filter pencarian.
                                    </p>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <div class="flex flex-wrap items-center justify-between gap-4 border-t border-[#E6EAED] px-5 py-4">
                    <div class="flex flex-wrap items-center gap-3">
                        <span class="text-xs text-[#6B7686]">
                            Baris per halaman
                        </span>
                        <select
                            v-model.number="perPage"
                            aria-label="Jumlah baris per halaman"
                            class="h-9 rounded-lg border border-[#E6EAED] bg-white px-2.5 text-xs text-[#111A2B] outline-none focus:border-[#12853F]"
                        >
                            <option :value="10">10</option>
                            <option :value="20">20</option>
                            <option :value="50">50</option>
                        </select>
                        <span class="text-xs text-[#6B7686]">
                            {{ firstItem }}–{{ lastItem }} dari {{ totalItems }}
                        </span>
                    </div>

                    <div class="flex items-center gap-2">
                        <span class="mr-2 text-xs text-[#6B7686]">
                            {{ users.current_page }} / {{ users.last_page }}
                        </span>

                        <button
                            type="button"
                            class="flex h-9 w-9 items-center justify-center rounded-lg border border-[#E6EAED] text-[#4B5667] hover:bg-[#F6F8F9] disabled:cursor-not-allowed disabled:opacity-35"
                            :disabled="!users.prev_page_url"
                            aria-label="Halaman sebelumnya"
                            @click="goToPage(users.prev_page_url)"
                        >
                            <ChevronLeft :size="18" />
                        </button>

                        <button
                            type="button"
                            class="flex h-9 w-9 items-center justify-center rounded-lg border border-[#E6EAED] text-[#4B5667] hover:bg-[#F6F8F9] disabled:cursor-not-allowed disabled:opacity-35"
                            :disabled="!users.next_page_url"
                            aria-label="Halaman berikutnya"
                            @click="goToPage(users.next_page_url)"
                        >
                            <ChevronRight :size="18" />
                        </button>
                    </div>
                </div>
            </section>
        </div>

        <!-- Add / Edit modal -->
        <div
            v-if="showForm"
            class="fixed inset-0 z-[70] flex items-center justify-center bg-[#111A2B]/45 p-4"
            @click.self="closeForm"
        >
            <div
                role="dialog"
                aria-modal="true"
                aria-labelledby="user-form-title"
                class="max-h-[90vh] w-full max-w-lg overflow-y-auto rounded-xl bg-white shadow-xl"
            >
                <div class="flex items-start justify-between border-b border-[#E6EAED] px-6 py-5">
                    <div>
                        <h2 id="user-form-title" class="text-lg font-bold text-[#111A2B]">
                            {{ isEditing ? 'Edit Pengguna' : 'Tambah Pengguna' }}
                        </h2>
                        <p class="mt-1 text-xs text-[#6B7686]">
                            {{ isEditing
                                ? 'Perbarui informasi dan hak akses pengguna.'
                                : 'Buat akun baru untuk pengguna sistem.' }}
                        </p>
                    </div>
                    <button
                        type="button"
                        class="rounded-md p-1.5 text-[#6B7686] hover:bg-[#F1F3F5]"
                        aria-label="Tutup formulir"
                        @click="closeForm"
                    >
                        <X :size="20" />
                    </button>
                </div>

                <form @submit.prevent="submitForm">
                    <div class="space-y-4 px-6 py-5">
                        <div>
                            <label for="user-name" class="mb-1.5 block text-xs font-semibold text-[#4B5667]">
                                Nama lengkap <span class="text-red-600">*</span>
                            </label>
                            <input
                                id="user-name"
                                v-model="form.name"
                                required
                                maxlength="255"
                                type="text"
                                autocomplete="name"
                                class="form-input"
                                placeholder="Masukkan nama lengkap"
                            />
                            <p v-if="form.errors.name" class="mt-1 text-xs text-red-600">
                                {{ form.errors.name }}
                            </p>
                        </div>

                        <div>
                            <label for="user-email" class="mb-1.5 block text-xs font-semibold text-[#4B5667]">
                                Email <span class="text-red-600">*</span>
                            </label>
                            <input
                                id="user-email"
                                v-model="form.email"
                                required
                                type="email"
                                autocomplete="email"
                                class="form-input"
                                placeholder="nama@perusahaan.com"
                            />
                            <p v-if="form.errors.email" class="mt-1 text-xs text-red-600">
                                {{ form.errors.email }}
                            </p>
                        </div>

                        <div>
                            <label for="user-role" class="mb-1.5 block text-xs font-semibold text-[#4B5667]">
                                Role <span class="text-red-600">*</span>
                            </label>
                            <select
                                id="user-role"
                                v-model="form.role_id"
                                required
                                class="form-input"
                            >
                                <option value="" disabled>Pilih role pengguna</option>
                                <option v-for="role in roles" :key="role.id" :value="String(role.id)">
                                    {{ role.name }}
                                </option>
                            </select>
                            <p v-if="form.errors.role_id" class="mt-1 text-xs text-red-600">
                                {{ form.errors.role_id }}
                            </p>
                        </div>

                        <div>
                            <label for="user-password" class="mb-1.5 block text-xs font-semibold text-[#4B5667]">
                                Password
                                <span v-if="!isEditing" class="text-red-600">*</span>
                            </label>

                            <div class="relative">
                                <input
                                    id="user-password"
                                    v-model="form.password"
                                    :required="!isEditing"
                                    minlength="8"
                                    :type="showPassword ? 'text' : 'password'"
                                    :autocomplete="isEditing ? 'new-password' : 'new-password'"
                                    class="form-input pr-11"
                                    :placeholder="isEditing
                                        ? 'Kosongkan jika tidak diubah'
                                        : 'Minimal 8 karakter'"
                                />
                                <button
                                    type="button"
                                    class="absolute right-3 top-1/2 -translate-y-1/2 text-[#6B7686]"
                                    :aria-label="showPassword ? 'Sembunyikan password' : 'Tampilkan password'"
                                    @click="showPassword = !showPassword"
                                >
                                    <EyeOff v-if="showPassword" :size="18" />
                                    <Eye v-else :size="18" />
                                </button>
                            </div>
                            <p v-if="form.errors.password" class="mt-1 text-xs text-red-600">
                                {{ form.errors.password }}
                            </p>
                            <p v-else-if="isEditing" class="mt-1 text-[11px] text-[#6B7686]">
                                Biarkan kosong untuk mempertahankan password lama.
                            </p>
                        </div>

                        <div>
                            <label for="user-confirm-password" class="mb-1.5 block text-xs font-semibold text-[#4B5667]">
                                Konfirmasi password
                            </label>
                            <input
                                id="user-confirm-password"
                                v-model="form.password_confirmation"
                                :required="!isEditing || Boolean(form.password)"
                                :type="showPassword ? 'text' : 'password'"
                                autocomplete="new-password"
                                class="form-input"
                                placeholder="Ulangi password"
                            />
                            <p v-if="form.errors.password_confirmation" class="mt-1 text-xs text-red-600">
                                {{ form.errors.password_confirmation }}
                            </p>
                        </div>

                        <p v-if="form.errors.account" class="text-xs text-red-600">
                            {{ form.errors.account }}
                        </p>
                    </div>

                    <div class="flex justify-end gap-2 border-t border-[#E6EAED] px-6 py-4">
                        <button
                            type="button"
                            class="h-10 rounded-lg border border-[#E6EAED] px-4 text-[13px] font-semibold text-[#4B5667] hover:bg-[#F6F8F9]"
                            @click="closeForm"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="h-10 rounded-lg bg-[#12853F] px-5 text-[13px] font-semibold text-white hover:bg-[#0E6F34] disabled:opacity-60"
                        >
                            {{ form.processing ? 'Menyimpan...' : isEditing ? 'Simpan Perubahan' : 'Tambah Pengguna' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Confirmation modal -->
        <div
            v-if="confirmation"
            class="fixed inset-0 z-[80] flex items-center justify-center bg-[#111A2B]/45 p-4"
        >
            <div
                role="alertdialog"
                aria-modal="true"
                aria-labelledby="confirm-title"
                class="w-full max-w-md rounded-xl bg-white p-6 shadow-xl"
            >
                <div
                    class="mb-4 flex h-11 w-11 items-center justify-center rounded-lg"
                    :class="confirmation.type === 'delete'
                        ? 'bg-[#FDE8E8] text-[#C62828]'
                        : 'bg-[#FFF3D3] text-[#A15C07]'"
                >
                    <AlertTriangle :size="22" />
                </div>

                <h2 id="confirm-title" class="text-lg font-bold text-[#111A2B]">
                    {{ confirmation.title }}
                </h2>
                <p class="mt-2 text-[13px] leading-6 text-[#6B7686]">
                    {{ confirmation.description }}
                </p>

                <p
                    v-if="errorMessage"
                    role="alert"
                    class="mt-4 rounded-lg bg-[#FDE8E8] px-3 py-2 text-xs text-[#C62828]"
                >
                    {{ errorMessage }}
                </p>

                <div class="mt-6 flex justify-end gap-2">
                    <button
                        type="button"
                        :disabled="busy"
                        class="h-10 rounded-lg border border-[#E6EAED] px-4 text-[13px] font-semibold text-[#4B5667]"
                        @click="confirmation = null"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        :disabled="busy"
                        class="h-10 rounded-lg px-4 text-[13px] font-semibold text-white disabled:opacity-60"
                        :class="confirmation.type === 'delete'
                            ? 'bg-[#C62828] hover:bg-[#A61D1D]'
                            : 'bg-[#12853F] hover:bg-[#0E6F34]'"
                        @click="confirmAction"
                    >
                        {{ busy ? 'Memproses...' : confirmation.action }}
                    </button>
                </div>
            </div>
        </div>
    </AppLayout>
</template>

<style scoped>
.form-input {
    display: block;
    width: 100%;
    height: 42px;
    border: 1px solid #d5dbe0;
    border-radius: 8px;
    background: #fff;
    padding: 0 12px;
    font-size: 13px;
    color: #111a2b;
    outline: none;
    transition: border-color 150ms ease, box-shadow 150ms ease;
}

.form-input:focus {
    border-color: #12853f;
    box-shadow: 0 0 0 3px rgba(18, 133, 63, 0.1);
}

.form-input::placeholder {
    color: #94a0ae;
}
</style>
