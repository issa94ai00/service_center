<template>
    <div
        class="inline-flex items-center rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-100/90 dark:bg-slate-800/90 p-0.5 text-xs font-semibold shadow-2xs"
        role="group"
        aria-label="نمط عرض الصفحة"
    >
        <button
            type="button"
            class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1.5 transition-all"
            :class="isSimple
                ? 'bg-white dark:bg-slate-900 text-blue-600 dark:text-blue-400 shadow-xs font-bold'
                : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white'"
            :aria-pressed="isSimple"
            title="الوضع المبسّط: عرض بطاقات مريحة وعمليات سريعة"
            @click="setDisplayMode('simple')"
        >
            <AppIcon name="zap" class="text-sm" />
            <span :class="hideLabelOnMobile ? 'hidden sm:inline' : ''">مبسّط</span>
        </button>
        <button
            type="button"
            class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1.5 transition-all"
            :class="isDetailed
                ? 'bg-white dark:bg-slate-900 text-blue-600 dark:text-blue-400 shadow-xs font-bold'
                : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white'"
            :aria-pressed="isDetailed"
            title="الوضع التفصيلي: عرض الجداول الكاملة والبيانات المحاسبية"
            @click="setDisplayMode('detailed')"
        >
            <AppIcon name="grid" class="text-sm" />
            <span :class="hideLabelOnMobile ? 'hidden sm:inline' : ''">تفصيلي</span>
        </button>
    </div>
</template>

<script setup>
import AppIcon from './AppIcon.vue';
import { useDisplayMode } from '../../composables/useDisplayMode';

defineProps({
    hideLabelOnMobile: {
        type: Boolean,
        default: false,
    },
});

const { isSimple, isDetailed, setDisplayMode } = useDisplayMode();
</script>
