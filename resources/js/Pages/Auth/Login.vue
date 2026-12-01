
<script setup>
import { computed, ref } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import { Eye, EyeOff } from 'lucide-vue-next';
import logo from './images/maraga-logo.png';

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

    <main class="login-scene relative isolate grid min-h-dvh grid-rows-[1fr_auto_1fr] overflow-hidden px-4 text-white sm:px-8 lg:px-12">
        <header class="flex items-start pt-6 pb-5 sm:pt-8">
            <div class="login-logo relative w-40 sm:w-48">
                <img :src="logo" width="2160" height="720" alt="Bintang Maraga Lintas Media" class="block h-auto w-full" />
            </div>
        </header>

        <div class="login-card mx-auto w-full max-w-[390px] rounded-2xl border border-white/20 px-6 py-9 shadow-2xl backdrop-blur-md sm:px-8 sm:py-11">
            <header class="mb-7 text-center">
                <h1 class="font-serif text-[clamp(1.2rem,6vw,1.8rem)] leading-tight font-semibold whitespace-nowrap">
                    MARAGA FINANCE
                </h1>
                <p class="mt-2 text-xs text-white/80">Selamat datang. Silakan masuk ke sistem.</p>
            </header>

            <p v-if="serverError" role="alert" class="mb-4 rounded-md border border-red-300/35 bg-red-950/50 p-3 text-sm text-red-100">
                {{ serverError }}
            </p>

            <form novalidate @submit.prevent="submit">
                <div class="grid gap-4">
                    <div>
                        <label for="email" class="mb-1.5 block text-sm font-medium">Alamat Email</label>
                        <input
                            id="email"
                            v-model="form.email"
                            class="login-input"
                            type="email"
                            autocomplete="username"
                            placeholder="nama@perusahaan.com"
                            :aria-invalid="!!emailError"
                            :aria-describedby="emailError ? 'email-error' : undefined"
                            @input="clearLoginErrors"
                            @blur="touched.email = true"
                        />
                        <p v-if="emailError" id="email-error" role="alert" class="mt-1.5 text-xs text-red-200">
                            {{ emailError }}
                        </p>
                    </div>

                    <div>
                        <label for="password" class="mb-1.5 block text-sm font-medium">Password</label>
                        <div class="relative">
                            <input
                                id="password"
                                v-model="form.password"
                                class="login-input pr-12"
                                :type="showPassword ? 'text' : 'password'"
                                autocomplete="current-password"
                                placeholder="Masukkan password"
                                :aria-invalid="!!passwordError"
                                :aria-describedby="passwordError ? 'password-error' : undefined"
                                @input="clearLoginErrors"
                                @blur="touched.password = true"
                            />
                            <button
                                type="button"
                                class="absolute inset-y-0 right-0 grid w-11 cursor-pointer place-items-center rounded-r-md text-white/65 hover:text-white focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-emerald-200"
                                :aria-label="showPassword ? 'Sembunyikan password' : 'Tampilkan password'"
                                aria-controls="password"
                                @click="showPassword = !showPassword"
                            >
                                <EyeOff v-if="showPassword" :size="18" aria-hidden="true" />
                                <Eye v-else :size="18" aria-hidden="true" />
                            </button>
                        </div>
                        <p v-if="passwordError" id="password-error" role="alert" class="mt-1.5 text-xs text-red-200">
                            {{ passwordError }}
                        </p>
                    </div>
                </div>

                <label class="mt-3 flex w-fit cursor-pointer items-center gap-2 text-sm">
                    <input v-model="form.remember" type="checkbox" class="size-4 accent-[#2e7957] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-200" />
                    Ingat saya
                </label>

                <button
                    type="submit"
                    :disabled="form.processing"
                    class="mt-6 min-h-10 w-full cursor-pointer rounded-md border border-[#65947a]/50 bg-[#24543f] px-4 py-2 text-sm font-semibold transition-colors hover:bg-[#2e6a4e] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-200 disabled:cursor-not-allowed disabled:opacity-60"
                >
                    {{ form.processing ? 'Memverifikasi akun...' : 'Masuk' }}
                </button>
            </form>

            <p class="mt-6 border-t border-white/15 pt-5 text-center text-xs text-white/75">
                Akses hanya untuk pengguna terdaftar
            </p>
        </div>

        <footer class="self-end pt-5 pb-5 text-center text-xs text-white/75 sm:pb-6">
            &copy; {{ new Date().getFullYear() }} PT Maraga Lintas Media
        </footer>
    </main>
</template>

<style scoped>
.login-scene {
    background: linear-gradient(160deg, #929e9f 0%, #58666a 52%, #141c1d 100%);
}

.login-scene::before,
.login-scene::after {
    position: absolute;
    z-index: -1;
    inset: 0;
    content: '';
    pointer-events: none;
}

.login-scene::before {
    background: url('./images/building.png') center 64% / cover no-repeat;
    filter: saturate(0.48);
}

.login-scene::after {
    background: linear-gradient(180deg, rgb(11 20 24 / 20%), rgb(7 13 12 / 22%) 40%, rgb(5 9 7 / 80%));
}

.login-logo {
    filter: drop-shadow(0 1px 2px rgb(0 0 0 / 26%));
}

.login-logo::after {
    position: absolute;
    inset: 0;
    background: white;
    clip-path: inset(0 0 0 33%);
    mask: url('./images/maraga-logo.png') center / 100% 100% no-repeat;
    content: '';
    pointer-events: none;
}

.login-card {
    background: linear-gradient(160deg, rgb(22 30 30 / 68%), rgb(8 13 11 / 88%));
    color-scheme: dark;
}

.login-input {
    width: 100%;
    min-height: 2.625rem;
    padding-block: 0.5rem;
    padding-inline-start: 0.75rem;
    border: 1px solid rgb(255 255 255 / 18%);
    border-radius: 0.375rem;
    background: rgb(6 10 8 / 87%);
    color: white;
    font-size: 0.875rem;
}

.login-input::placeholder {
    color: rgb(255 255 255 / 64%);
}

.login-input[aria-invalid='true'] {
    border-color: #fca5a5;
}

.login-input:focus-visible {
    outline: 2px solid #a7f3d0;
    outline-offset: 1px;
}

@media (max-width: 639px) {
    .login-scene::before {
        background-position: center 73%;
    }
}
</style>
