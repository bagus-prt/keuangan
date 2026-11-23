<script setup>
import { ref, onMounted } from 'vue';
import { Menu } from 'lucide-vue-next';
import Sidebar from '../Components/Sidebar.vue';

const collapsed = ref(false);
const mobileOpen = ref(false);

onMounted(() => {
    collapsed.value =
        localStorage.getItem('maraga-sidebar-collapsed') === 'true';
});

function toggleCollapse() {
    collapsed.value = !collapsed.value;

    localStorage.setItem(
        'maraga-sidebar-collapsed',
        String(collapsed.value)
    );
}

function closeMobile() {
    mobileOpen.value = false;
}
</script>

<template>
    <div class="min-h-screen bg-[#F6F8F9]">
        <!-- Sidebar desktop -->
        <div
            class="fixed inset-y-0 left-0 z-40 hidden lg:block"
        >
            <Sidebar
                :collapsed="collapsed"
                @toggle-collapse="toggleCollapse"
            />
        </div>

        <!-- Sidebar mobile -->
        <div
            v-if="mobileOpen"
            class="fixed inset-0 z-50 lg:hidden"
        >
            <div
                class="absolute inset-0 bg-black/40"
                @click="closeMobile"
            ></div>

            <div class="absolute inset-y-0 left-0">
                <Sidebar
                    :collapsed="false"
                    :mobile-open="mobileOpen"
                    @close-mobile="closeMobile"
                />
            </div>
        </div>

        <!-- Konten utama -->
        <div
            class="min-h-screen transition-[padding] duration-200"
            :class="collapsed ? 'lg:pl-[72px]' : 'lg:pl-[240px]'"
        >
            <!-- Header mobile -->
            <header
                class="flex h-14 items-center gap-3 border-b border-[#E6EAED] bg-white px-4 lg:hidden"
            >
                <button
                    type="button"
                    class="rounded-lg p-2 text-[#111A2B] hover:bg-[#EFFAF3]"
                    aria-label="Buka menu"
                    @click="mobileOpen = true"
                >
                    <Menu :size="22" />
                </button>

                <span class="text-sm font-bold text-[#111A2B]">
                    Maraga Finance
                </span>
            </header>

            <main class="min-w-0">
                <slot />
            </main>
        </div>
    </div>
</template>
