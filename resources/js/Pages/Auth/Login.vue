
<script setup>
import { computed, ref } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import {
    ArrowRight,
    Eye,
    EyeOff,
    LockKeyhole,
    Mail,
    ShieldCheck,
    AlertCircle,
    CheckCircle2,
    Workflow,
} from 'lucide-vue-next';

const showPassword = ref(false);
const attempted = ref(false);
const serverError = ref('');

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

const touched = ref({
    email: false,
    password: false,
});

const emailPattern = /^[^\s@]+@[^\s@]+$/;

const emailError = computed(() => {
    if (form.errors.email) return form.errors.email;
    if (!attempted.value && !touched.value.email) return '';

    if (!form.email.trim()) {
        return 'Alamat email wajib diisi.';
    }

    if (!emailPattern.test(form.email.trim())) {
        return 'Format email tidak valid. Contoh: nama@perusahaan.';
    }

    return '';
});

const passwordError = computed(() => {
    if (form.errors.password) return form.errors.password;
    if (!attempted.value && !touched.value.password) return '';

    if (!form.password) {
        return 'Password wajib diisi.';
    }

    return '';
});

const isValid = computed(() => {
    return (
        form.email.trim() !== '' &&
        emailPattern.test(form.email.trim()) &&
        form.password !== ''
    );
});

const clearLoginErrors = () => {
    form.clearErrors('email');
    form.clearErrors('password');
    serverError.value = '';
};

const submit = () => {
    attempted.value = true;
    serverError.value = '';

    if (!isValid.value || form.processing) return;

    form.email = form.email.trim();

    form.post('/login', {
        preserveScroll: true,

        onError: () => {
            form.password = '';
        },

        onFinish: () => {
            form.reset('password');
        },

        onSuccess: () => {
            // Navigasi ke dashboard ditentukan oleh Laravel.
        },

        onCancel: () => {
            serverError.value = 'Permintaan login dibatalkan.';
        },
    });
};
</script>

<template>
    <Head title="Masuk - Maraga Finance" />

    <main class="min-h-screen bg-[#F6F8F9] text-[#111A2B]">
        <div class="grid min-h-screen lg:grid-cols-2">

            <!-- PANEL INFORMASI -->
            <section
                class="relative hidden overflow-hidden bg-[#F0F4F1]
                       px-12 py-12 lg:flex lg:flex-col
                       lg:justify-between xl:px-20"
            >
                <div class="flex items-center gap-3">
                    <div
                        class="flex h-11 w-11 items-center justify-center
                               rounded-xl bg-[#12853F] text-white"
                    >
                        <Workflow :size="23" />
                    </div>

                    <div>
                        <p class="text-lg font-bold tracking-tight">
                            Maraga Finance
                        </p>
                        <p class="text-xs text-[#68776D]">
                            PT Maraga Lintas Media
                        </p>
                    </div>
                </div>

                <div class="max-w-lg">
                    <div
                        class="mb-8 inline-flex items-center gap-2
                               rounded-full border border-[#DCE7DF]
                               bg-white px-4 py-2 text-xs
                               font-medium text-[#12853F]"
                    >
                        <ShieldCheck :size="15" />
                        Sistem Internal Perusahaan
                    </div>

                    <h1
                        class="text-4xl font-bold leading-tight
                               tracking-tight xl:text-5xl"
                    >
                        Kelola pembayaran proyek
                        <span class="text-[#12853F]">
                            lebih terstruktur.
                        </span>
                    </h1>

                    <p
                        class="mt-6 max-w-md text-base leading-7
                               text-[#68776D]"
                    >
                        Satu sistem untuk pengajuan, pemeriksaan,
                        persetujuan, dan pencairan pembayaran
                        operasional proyek.
                    </p>

                    <div
                        class="mt-12 rounded-2xl border border-[#DFE9E1]
                               bg-white p-6 shadow-sm"
                    >
                        <div class="mb-6 flex items-center gap-3">
                            <div
                                class="flex h-10 w-10 items-center
                                       justify-center rounded-xl
                                       bg-[#EAF5ED] text-[#12853F]"
                            >
                                <Workflow :size="20" />
                            </div>

                            <div>
                                <p class="text-sm font-semibold">
                                    Alur Pembayaran Proyek
                                </p>
                                <p class="text-xs text-[#7B8492]">
                                    Proses terintegrasi dan terdokumentasi
                                </p>
                            </div>
                        </div>

                        <div class="grid grid-cols-3 gap-3">
                            <div
                                v-for="(item, index) in [
                                    'Pengajuan',
                                    'Persetujuan',
                                    'Pencairan'
                                ]"
                                :key="item"
                                class="rounded-xl border border-[#E6EAED]
                                       bg-[#FAFCFA] px-3 py-4 text-center"
                            >
                                <div
                                    class="mx-auto mb-3 flex h-9 w-9
                                           items-center justify-center
                                           rounded-full bg-[#EAF5ED]
                                           text-sm font-bold text-[#12853F]"
                                >
                                    {{ index + 1 }}
                                </div>
                                <p class="text-xs font-medium">
                                    {{ item }}
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <p class="text-xs text-[#89978D]">
                    © {{ new Date().getFullYear() }}
                    PT Maraga Lintas Media
                </p>
            </section>

            <!-- PANEL LOGIN -->
            <section
                class="flex min-h-screen items-center justify-center
                       bg-white px-5 py-12 sm:px-10"
            >
                <div class="w-full max-w-[420px]">

                    <div class="mb-10 lg:hidden">
                        <div class="flex items-center gap-3">
                            <div
                                class="flex h-11 w-11 items-center
                                       justify-center rounded-xl
                                       bg-[#12853F] text-white"
                            >
                                <Workflow :size="23" />
                            </div>
                            <span class="text-lg font-bold">
                                Maraga Finance
                            </span>
                        </div>
                    </div>

                    <div class="mb-9">
                        <div
                            class="mb-5 flex h-12 w-12 items-center
                                   justify-center rounded-xl
                                   bg-[#EAF5ED] text-[#12853F]"
                        >
                            <LockKeyhole :size="24" />
                        </div>

                        <h2
                            class="text-3xl font-bold tracking-tight
                                   text-[#111A2B]"
                        >
                            Selamat datang kembali
                        </h2>

                        <p class="mt-3 text-sm leading-6 text-[#7B8492]">
                            Masukkan email dan password akun perusahaan
                            untuk melanjutkan.
                        </p>
                    </div>

                    <!-- Kesalahan umum -->
                    <div
                        v-if="serverError"
                        role="alert"
                        class="mb-6 flex gap-3 rounded-xl
                               border border-red-200 bg-red-50
                               p-4 text-sm text-red-700"
                    >
                        <AlertCircle :size="19" class="shrink-0" />
                        <span>{{ serverError }}</span>
                    </div>

                    <form
                        novalidate
                        @submit.prevent="submit"
                        class="space-y-5"
                    >
                        <!-- EMAIL -->
                        <div>
                            <label
                                for="email"
                                class="mb-2 block text-sm
                                       font-semibold text-[#111A2B]"
                            >
                                Alamat Email
                            </label>

                            <div class="relative">
                                <Mail
                                    :size="18"
                                    class="pointer-events-none absolute
                                           left-4 top-1/2
                                           -translate-y-1/2
                                           text-[#9AA3AF]"
                                />

                                <input
                                    id="email"
                                    v-model="form.email"
                                    type="email"
                                    autocomplete="username"
                                    placeholder="nama@perusahaan.com"
                                    :aria-invalid="!!emailError"
                                    aria-describedby="email-error"
                                    @input="clearLoginErrors"
                                    @blur="touched.email = true"
                                    class="h-12 w-full rounded-xl
                                           border bg-white pl-12 pr-4
                                           text-sm text-[#111A2B]
                                           outline-none transition
                                           placeholder:text-[#A0A8B4]
                                           focus:ring-4"
                                    :class="
                                        emailError
                                            ? 'border-red-400 focus:border-red-500 focus:ring-red-100'
                                            : 'border-[#DFE5E8] focus:border-[#12853F] focus:ring-[#12853F]/10'
                                    "
                                />
                            </div>

                            <p
                                v-if="emailError"
                                id="email-error"
                                role="alert"
                                class="mt-2 flex items-start gap-1.5
                                       text-xs text-red-600"
                            >
                                <AlertCircle :size="14" class="shrink-0" />
                                {{ emailError }}
                            </p>
                        </div>

                        <!-- PASSWORD -->
                        <div>
                            <label
                                for="password"
                                class="mb-2 block text-sm
                                       font-semibold text-[#111A2B]"
                            >
                                Password
                            </label>

                            <div class="relative">
                                <LockKeyhole
                                    :size="18"
                                    class="pointer-events-none absolute
                                           left-4 top-1/2
                                           -translate-y-1/2
                                           text-[#9AA3AF]"
                                />

                                <input
                                    id="password"
                                    v-model="form.password"
                                    :type="showPassword ? 'text' : 'password'"
                                    autocomplete="current-password"
                                    placeholder="Masukkan password"
                                    :aria-invalid="!!passwordError"
                                    aria-describedby="password-error"
                                    @input="clearLoginErrors"
                                    @blur="touched.password = true"
                                    class="h-12 w-full rounded-xl
                                           border bg-white pl-12 pr-12
                                           text-sm text-[#111A2B]
                                           outline-none transition
                                           placeholder:text-[#A0A8B4]
                                           focus:ring-4"
                                    :class="
                                        passwordError
                                            ? 'border-red-400 focus:border-red-500 focus:ring-red-100'
                                            : 'border-[#DFE5E8] focus:border-[#12853F] focus:ring-[#12853F]/10'
                                    "
                                />

                                <button
                                    type="button"
                                    @click="showPassword = !showPassword"
                                    :aria-label="
                                        showPassword
                                            ? 'Sembunyikan password'
                                            : 'Tampilkan password'
                                    "
                                    class="absolute right-4 top-1/2
                                           -translate-y-1/2
                                           text-[#9AA3AF]
                                           hover:text-[#12853F]"
                                >
                                    <EyeOff
                                        v-if="showPassword"
                                        :size="19"
                                    />
                                    <Eye v-else :size="19" />
                                </button>
                            </div>

                            <p
                                v-if="passwordError"
                                id="password-error"
                                role="alert"
                                class="mt-2 flex items-start gap-1.5
                                       text-xs text-red-600"
                            >
                                <AlertCircle :size="14" class="shrink-0" />
                                {{ passwordError }}
                            </p>
                        </div>

                        <!-- REMEMBER -->
                        <label
                            class="flex cursor-pointer items-center
                                   gap-3 text-sm text-[#4B5667]"
                        >
                            <input
                                v-model="form.remember"
                                type="checkbox"
                                class="h-4 w-4 accent-[#12853F]"
                            />
                            Ingat saya
                        </label>

                        <!-- SUBMIT -->
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="flex h-12 w-full items-center
                                   justify-center gap-2 rounded-xl
                                   bg-[#12853F] text-sm font-semibold
                                   text-white transition
                                   hover:bg-[#0E6F34]
                                   focus-visible:outline-2
                                   focus-visible:outline-offset-2
                                   focus-visible:outline-[#12853F]
                                   disabled:cursor-not-allowed
                                   disabled:opacity-60"
                        >
                            <span>
                                {{
                                    form.processing
                                        ? 'Memverifikasi akun...'
                                        : 'Masuk ke Sistem'
                                }}
                            </span>

                            <ArrowRight
                                v-if="!form.processing"
                                :size="18"
                            />
                        </button>
                    </form>

                    <div
                        class="mt-9 flex items-center justify-center
                               gap-2 border-t border-[#EEF0F2]
                               pt-7 text-xs text-[#9AA3AF]"
                    >
                        <ShieldCheck :size="16" />
                        Akses hanya untuk pengguna terdaftar
                    </div>
                </div>
            </section>
        </div>
    </main>
</template>
