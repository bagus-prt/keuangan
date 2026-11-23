<script setup>
import { computed, ref, watch } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import {
    ChevronDown,
    ChevronRight,
    LogOut,
    PanelLeftClose,
    PanelLeftOpen,
    ShieldCheck,
    X,
} from 'lucide-vue-next';

import { getNavigationByRole } from '../Config/navigation';

const props = defineProps({
    collapsed: {
        type: Boolean,
        default: false,
    },
    mobileOpen: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits([
    'toggle-collapse',
    'close-mobile',
]);

const page = usePage();

const user = computed(() => page.props.auth?.user ?? null);

const roleName = computed(
    () => String(user.value?.role?.name ?? '').trim()
);

const navigation = computed(
    () => getNavigationByRole(roleName.value)
);

const currentPath = computed(
    () => page.url.split('?')[0]
);

const expandedMenus = ref({});

function isActive(item) {
    if (!item.href) return false;

    return currentPath.value === item.href;
}

function hasChildren(item) {
    return Array.isArray(item.children) && item.children.length > 0;
}

function hasActiveChild(item) {
    return hasChildren(item) &&
        item.children.some((child) => isActive(child));
}

function isExpanded(item) {
    return expandedMenus.value[item.label] ?? false;
}

function toggleSubmenu(item) {
    if (props.collapsed) {
        emit('toggle-collapse');
    }

    expandedMenus.value[item.label] = !isExpanded(item);
}

watch(
    currentPath,
    () => {
        navigation.value.forEach((item) => {
            if (hasActiveChild(item)) {
                expandedMenus.value[item.label] = true;
            }
        });
    },
    { immediate: true }
);

function logout() {
    router.post('/logout');
}

function closeMobile() {
    emit('close-mobile');
}

const initials = computed(() => {
    const name = user.value?.name ?? '';

    return name
        .trim()
        .split(/\s+/)
        .slice(0, 2)
        .map((part) => part.charAt(0).toUpperCase())
        .join('');
});
</script>

<template>
    <aside
        class="flex h-full flex-col border-r border-[#E6EAED] bg-white transition-[width] duration-200"
        :class="collapsed ? 'w-[72px]' : 'w-[240px]'"
        aria-label="Navigasi utama"
    >
        <!-- Header -->
        <div
            class="flex h-[72px] shrink-0 items-center border-b border-[#F0F2F3] px-3"
            :class="collapsed ? 'justify-center' : 'justify-between'"
        >
            <Link
                href="/dashboard"
                class="flex min-w-0 items-center gap-2"
                @click="closeMobile"
            >
                <div
                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[#12853F]"
                >
                    <span class="text-xl font-extrabold text-white">M</span>
                </div>

                <div v-if="!collapsed" class="min-w-0">
                    <h1
                        class="truncate text-[14px] font-extrabold tracking-tight text-[#111A2B]"
                    >
                        Maraga Finance
                    </h1>

                    <p
                        class="text-[9px] font-semibold tracking-[0.7px] text-[#7B8492]"
                    >
                        PROJECT OPERATIONS
                    </p>
                </div>
            </Link>

            <button
                v-if="!collapsed"
                type="button"
                class="hidden rounded-lg p-2 text-[#7B8492] hover:bg-[#EFFAF3] hover:text-[#12853F] lg:flex"
                title="Ciutkan sidebar"
                aria-label="Ciutkan sidebar"
                @click="emit('toggle-collapse')"
            >
                <PanelLeftClose :size="19" />
            </button>

            <button
                v-if="!collapsed"
                type="button"
                class="rounded-lg p-2 text-[#7B8492] hover:bg-[#EFFAF3] lg:hidden"
                aria-label="Tutup menu"
                @click="closeMobile"
            >
                <X :size="20" />
            </button>
        </div>

        <!-- Tombol expand saat sidebar diciutkan -->
        <div v-if="collapsed" class="hidden justify-center py-3 lg:flex">
            <button
                type="button"
                class="rounded-lg p-2 text-[#7B8492] hover:bg-[#EFFAF3] hover:text-[#12853F]"
                title="Perluas sidebar"
                aria-label="Perluas sidebar"
                @click="emit('toggle-collapse')"
            >
                <PanelLeftOpen :size="20" />
            </button>
        </div>

        <!-- Menu berdasarkan role -->
        <div class="sidebar-scroll flex-1 overflow-y-auto px-3 py-5">
            <p
                v-if="!collapsed"
                class="mb-3 px-3 text-[10px] font-bold tracking-[1px] text-[#9AA3AF]"
            >
                MENU UTAMA
            </p>

            <nav class="space-y-1">
                <template
                    v-for="item in navigation"
                    :key="item.label"
                >
                    <!-- Menu induk dengan submenu -->
                    <div v-if="hasChildren(item)">
                        <button
                            type="button"
                            class="sidebar-link w-full text-left"
                            :class="[
                                hasActiveChild(item)
                                    ? 'sidebar-parent-active'
                                    : '',
                                collapsed
                                    ? 'justify-center px-0'
                                    : '',
                            ]"
                            :title="collapsed ? item.label : undefined"
                            :aria-expanded="isExpanded(item)"
                            @click="toggleSubmenu(item)"
                        >
                            <component
                                :is="item.icon"
                                :size="20"
                                :stroke-width="1.9"
                                class="shrink-0"
                            />

                            <span
                                v-if="!collapsed"
                                class="min-w-0 flex-1"
                            >
                                {{ item.label }}
                            </span>

                            <ChevronDown
                                v-if="!collapsed && isExpanded(item)"
                                :size="16"
                                class="shrink-0"
                            />

                            <ChevronRight
                                v-else-if="!collapsed"
                                :size="16"
                                class="shrink-0"
                            />
                        </button>

                        <!-- Daftar submenu -->
                        <div
                            v-if="!collapsed && isExpanded(item)"
                            class="mt-1 space-y-1 pl-5"
                        >
                            <template
                                v-for="child in item.children"
                                :key="child.label"
                            >
                                <Link
                                    v-if="child.enabled"
                                    :href="child.href"
                                    class="sidebar-link sidebar-sublink"
                                    :class="
                                        isActive(child)
                                            ? 'sidebar-link-active'
                                            : ''
                                    "
                                    :aria-current="
                                        isActive(child)
                                            ? 'page'
                                            : undefined
                                    "
                                    @click="closeMobile"
                                >
                                    <component
                                        :is="child.icon"
                                        :size="17"
                                        :stroke-width="1.9"
                                        class="shrink-0"
                                    />

                                    <span>
                                        {{ child.label }}
                                    </span>
                                </Link>

                                <div
                                    v-else
                                    class="sidebar-link sidebar-sublink cursor-default opacity-55"
                                    :title="
                                        child.label +
                                        ' (dalam pengembangan)'
                                    "
                                    aria-disabled="true"
                                >
                                    <component
                                        :is="child.icon"
                                        :size="17"
                                        :stroke-width="1.9"
                                        class="shrink-0"
                                    />

                                    <span>
                                        {{ child.label }}
                                    </span>
                                </div>
                            </template>
                        </div>
                    </div>

                    <!-- Menu biasa yang sudah aktif -->
                    <Link
                        v-else-if="item.enabled"
                        :href="item.href"
                        class="sidebar-link"
                        :class="[
                            isActive(item) ? 'sidebar-link-active' : '',
                            collapsed ? 'justify-center px-0' : '',
                        ]"
                        :title="collapsed ? item.label : undefined"
                        :aria-current="isActive(item) ? 'page' : undefined"
                        @click="closeMobile"
                    >
                        <component
                            :is="item.icon"
                            :size="20"
                            :stroke-width="1.9"
                            class="shrink-0"
                        />

                        <span v-if="!collapsed">
                            {{ item.label }}
                        </span>
                    </Link>

                    <!-- Menu biasa dalam pengembangan -->
                    <div
                        v-else
                        class="sidebar-link cursor-default opacity-55"
                        :class="collapsed ? 'justify-center px-0' : ''"
                        :title="item.label + ' (dalam pengembangan)'"
                        aria-disabled="true"
                    >
                        <component
                            :is="item.icon"
                            :size="20"
                            :stroke-width="1.9"
                            class="shrink-0"
                        />

                        <span v-if="!collapsed">
                            {{ item.label }}
                        </span>
                    </div>
                </template>
            </nav>
        </div>

        <!-- Informasi pengguna dan logout -->
        <div class="shrink-0 border-t border-[#E6EAED] p-3">
            <div
                class="flex items-center gap-3 rounded-lg p-2"
                :class="collapsed ? 'justify-center' : ''"
            >
                <div
                    class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-[#E9F7EE] text-xs font-bold text-[#12853F]"
                >
                    {{ initials || 'U' }}
                </div>

                <div v-if="!collapsed" class="min-w-0 flex-1">
                    <p
                        class="truncate text-[12px] font-semibold text-[#111A2B]"
                    >
                        {{ user?.name || 'Pengguna' }}
                    </p>

                    <p class="truncate text-[10px] text-[#7B8492]">
                        {{ roleName }}
                    </p>
                </div>
            </div>

            <button
                type="button"
                class="mt-2 flex h-10 w-full items-center gap-3 rounded-lg px-3 text-[12px] font-medium text-[#4B5667] hover:bg-red-50 hover:text-red-600"
                :class="collapsed ? 'justify-center px-0' : ''"
                :title="collapsed ? 'Keluar' : undefined"
                @click="logout"
            >
                <LogOut :size="19" class="shrink-0" />

                <span v-if="!collapsed">
                    Keluar
                </span>
            </button>

            <div
                v-if="!collapsed"
                class="mt-3 flex items-center gap-2 px-2 text-[10px] text-[#9AA3AF]"
            >
                <ShieldCheck :size="13" class="text-[#12853F]" />
                Sistem Internal
            </div>
        </div>
    </aside>
</template>

<style scoped>
.sidebar-link {
    display: flex;
    height: 44px;
    align-items: center;
    gap: 12px;
    border-radius: 8px;
    padding: 0 12px;
    color: #4b5667;
    font-size: 13px;
    font-weight: 500;
    text-decoration: none;
    transition:
        background-color 180ms ease,
        color 180ms ease;
}

a.sidebar-link:not(.sidebar-link-active):hover,
button.sidebar-link:not(.sidebar-parent-active):hover {
    background-color: #effaf3;
    color: #12853f;
}

.sidebar-link-active {
    background-color: #12853f;
    color: #fff;
    font-weight: 600;
}

.sidebar-link-active:hover {
    background-color: #0e6f34;
}

.sidebar-parent-active {
    background-color: #effaf3;
    color: #12853f;
    font-weight: 600;
}

.sidebar-sublink {
    height: 40px;
    gap: 10px;
    padding-left: 12px;
    font-size: 12px;
}

.sidebar-scroll {
    scrollbar-width: none;
}

.sidebar-scroll::-webkit-scrollbar {
    display: none;
}
</style>
