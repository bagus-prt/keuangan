<script setup>
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import { Users, Files, Clock3, CircleCheck, TriangleAlert, CircleX, WalletCards, Banknote } from 'lucide-vue-next';

const props = defineProps({
    item: { type: Object, required: true },
    index: { type: Number, default: 0 },
    featured: Boolean,
    detail: String,
});

const icons = {
    users: Users,
    files: Files,
    clock: Clock3,
    check: CircleCheck,
    alert: TriangleAlert,
    x: CircleX,
    wallet: WalletCards,
    money: Banknote,
};

const numberFormat = new Intl.NumberFormat('id-ID');
const currencyFormat = new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
});
const target = computed(() => Number(props.item.value));
const displayed = ref(target.value);
const format = computed(() => props.item.format === 'currency' ? currencyFormat : numberFormat);
const accessibleValue = computed(() => format.value.format(target.value));
const animatedValue = computed(() => format.value.format(displayed.value));
let frame;

onMounted(() => {
    const motion = window.matchMedia('(prefers-reduced-motion: reduce)');
    let hasAnimated = false;

    function animateValue(value) {
        cancelAnimationFrame(frame);

        if (motion.matches || !Number.isFinite(value)) {
            displayed.value = value;
            return;
        }

        const from = hasAnimated ? displayed.value : 0;
        hasAnimated = true;
        displayed.value = from;
        if (from === value) return;

        const start = performance.now() + (props.featured ? 0 : (props.index + 1) * 55);
        const duration = 720;

        function tick(now) {
            const elapsed = Math.max(0, now - start);
            const progress = Math.min(elapsed / duration, 1);
            const eased = 1 - (1 - progress) ** 3;
            displayed.value = progress === 1 ? value : Math.trunc(from + (value - from) * eased);
            if (progress < 1) frame = requestAnimationFrame(tick);
        }

        frame = requestAnimationFrame(tick);
    }

    function finishOnReducedMotion(event) {
        if (!event.matches) return;
        cancelAnimationFrame(frame);
        displayed.value = target.value;
        hasAnimated = true;
    }

    motion.addEventListener('change', finishOnReducedMotion);
    watch(target, animateValue, { immediate: true });
    removeMotionListener = () => motion.removeEventListener('change', finishOnReducedMotion);
});

let removeMotionListener;
onUnmounted(() => {
    cancelAnimationFrame(frame);
    removeMotionListener?.();
});

const tones = {
    green: 'bg-[#E7F7EF] text-[#07865A]',
    blue: 'bg-blue-50 text-[#3B82F6]',
    amber: 'bg-amber-50 text-[#F59E0B]',
    orange: 'bg-orange-50 text-[#EA580C]',
    red: 'bg-red-50 text-[#EF4444]',
};
</script>

<template>
    <article
        v-if="featured"
        class="dashboard-stat min-w-0 rounded-3xl bg-[radial-gradient(ellipse_at_top_right,#278473_0%,transparent_65%),linear-gradient(140deg,#075e48,#103a34)] p-5 text-white shadow-sm sm:p-6"
    >
        <div class="flex items-center justify-between gap-3">
            <h2 class="text-sm font-semibold">{{ item.label }}</h2>
            <span class="grid size-9 shrink-0 place-items-center rounded-full bg-white/15" aria-hidden="true">
                <component :is="icons[item.icon] || Files" :size="18" :stroke-width="1.8" />
            </span>
        </div>
        <p class="mt-3 text-3xl leading-tight font-bold tracking-tight break-words tabular-nums [overflow-wrap:anywhere]">
            <span aria-hidden="true">{{ animatedValue }}</span>
            <span class="sr-only">{{ accessibleValue }}</span>
        </p>
        <p class="mt-2 text-xs leading-relaxed text-emerald-50/90">{{ detail }}</p>
    </article>
    <article
        v-else
        class="dashboard-stat min-w-0 rounded-2xl border border-[#E5E7EB] bg-white p-3 sm:p-4"
        :style="{ animationDelay: `${(index + 1) * 55}ms` }"
    >
        <div class="flex items-start gap-2 sm:gap-3">
            <div
                class="flex size-8 shrink-0 items-center justify-center rounded-full"
                :class="tones[item.tone] || tones.blue"
                aria-hidden="true"
            >
                <component :is="icons[item.icon] || Files" :size="16" :stroke-width="1.8" />
            </div>
            <div class="min-w-0">
                <p class="text-xs font-medium text-slate-700">{{ item.label }}</p>
                <p class="mt-1.5 text-base font-bold leading-snug tracking-tight break-words tabular-nums text-slate-900 min-[1440px]:text-lg">
                    <span aria-hidden="true">{{ animatedValue }}</span>
                    <span class="sr-only">{{ accessibleValue }}</span>
                </p>
            </div>
        </div>
    </article>
</template>

<style scoped>
.dashboard-stat {
    animation: dashboard-stat-enter 420ms cubic-bezier(0.22, 1, 0.36, 1) backwards;
    transition:
        border-color 180ms ease,
        box-shadow 180ms ease,
        transform 180ms ease;
}

@keyframes dashboard-stat-enter {
    from {
        opacity: 0;
        transform: translateY(-12px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.dashboard-stat:hover {
    border-color: #CFE8DA;
    box-shadow: 0 8px 22px rgba(17, 24, 39, 0.06);
    transform: translateY(-1px);
}

@media (prefers-reduced-motion: reduce) {
    .dashboard-stat {
        animation: none;
        transition: none;
    }

    .dashboard-stat:hover {
        transform: none;
    }
}
</style>
