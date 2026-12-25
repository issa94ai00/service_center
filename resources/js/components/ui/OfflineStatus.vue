<template>
    <AppDropdown v-if="visible" panel-class="w-[min(22rem,calc(100vw-2rem))]">
        <template #trigger="{ open, toggle }">
            <button
                type="button"
                data-dropdown-trigger
                class="relative flex h-10 shrink-0 items-center gap-2 rounded-xl border px-3 text-xs font-bold shadow-2xs transition focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500/40"
                :class="triggerTone"
                :aria-expanded="open"
                :title="title"
                @click="toggle"
            >
                <AppIcon
                    :name="offline.online.value ? 'refresh' : 'cloud-off'"
                    class="text-base"
                    :class="offline.syncing.value ? 'animate-spin' : ''"
                />
                <span class="hidden sm:inline">{{ shortLabel }}</span>
                <span
                    v-if="count"
                    class="grid h-5 min-w-5 place-items-center rounded-full px-1 text-[11px] tabular-nums"
                    :class="failedCount ? 'bg-red-600 text-white' : 'bg-amber-500 text-white'"
                >
                    {{ count }}
                </span>
            </button>
        </template>

        <div class="overflow-hidden rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-xl">
            <div class="border-b border-slate-100 dark:border-slate-800 p-4">
                <p class="flex items-center gap-2 text-sm font-bold text-slate-900 dark:text-white">
                    <AppIcon :name="offline.online.value ? 'cloud' : 'cloud-off'" class="text-base" />
                    {{ offline.online.value ? 'متصل بالخادم' : 'لا يوجد اتصال' }}
                </p>
                <p class="mt-1 text-xs leading-relaxed text-slate-500 dark:text-slate-400">
                    <template v-if="!offline.online.value">
                        تعرض الشاشات آخر بيانات حُمّلت على هذا الجهاز. يمكنك استلام الأجهزة وتسجيل المصاريف وسندات القبض، وتُرسل تلقائياً عند عودة الاتصال. المبيعات والمشتريات تحتاج اتصالاً.
                    </template>
                    <template v-else-if="offline.needsSignIn.value">
                        انتهت الجلسة. سجّل الدخول مجدداً لإرسال السجلات المحفوظة.
                    </template>
                    <template v-else-if="pendingCount">
                        تُرسل السجلات المحفوظة الآن…
                    </template>
                    <template v-else>
                        كل السجلات المحفوظة أُرسلت.
                    </template>
                </p>
            </div>

            <ul v-if="entries.length" class="max-h-72 divide-y divide-slate-100 dark:divide-slate-800 overflow-y-auto">
                <li v-for="entry in entries" :key="entry.id" class="p-3">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="truncate text-[13px] font-semibold text-slate-800 dark:text-slate-100">{{ entry.label }}</p>
                            <p class="mt-0.5 text-[11px] tabular-nums text-slate-500 dark:text-slate-400">
                                حُفظ {{ formatTime(entry.createdAt) }}
                            </p>
                        </div>
                        <span
                            class="shrink-0 rounded-full px-2 py-0.5 text-[11px] font-bold"
                            :class="entry.status === 'failed'
                                ? 'bg-red-50 dark:bg-red-950/60 text-red-700 dark:text-red-400'
                                : 'bg-amber-50 dark:bg-amber-950/60 text-amber-700 dark:text-amber-400'"
                        >
                            {{ entry.status === 'failed' ? 'لم يُقبل' : 'بانتظار الإرسال' }}
                        </span>
                    </div>
                    <template v-if="entry.status === 'failed'">
                        <p class="mt-2 rounded-lg bg-red-50 dark:bg-red-950/40 p-2 text-xs text-red-700 dark:text-red-400">{{ entry.error }}</p>
                        <div class="mt-2 flex gap-2">
                            <button
                                type="button"
                                class="rounded-lg bg-blue-600 px-3 py-1 text-xs font-bold text-white transition hover:bg-blue-700 disabled:opacity-40"
                                :disabled="!offline.online.value || offline.syncing.value"
                                @click="offline.retry(entry.id)"
                            >
                                إعادة المحاولة
                            </button>
                            <button
                                type="button"
                                class="rounded-lg px-3 py-1 text-xs font-semibold text-slate-500 dark:text-slate-400 transition hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-red-600"
                                @click="discardEntry(entry)"
                            >
                                حذف من الجهاز
                            </button>
                        </div>
                    </template>
                </li>
            </ul>

            <div v-if="pendingCount && offline.online.value && !offline.needsSignIn.value" class="border-t border-slate-100 dark:border-slate-800 p-3">
                <button
                    type="button"
                    class="w-full rounded-xl bg-slate-900 dark:bg-white py-2 text-xs font-bold text-white dark:text-slate-900 transition hover:bg-slate-800 disabled:opacity-40"
                    :disabled="offline.syncing.value"
                    @click="offline.syncNow"
                >
                    {{ offline.syncing.value ? 'جارٍ الإرسال…' : 'أرسل الآن' }}
                </button>
            </div>
        </div>
    </AppDropdown>
</template>

<script setup>
import { computed } from 'vue';
import AppDropdown from './AppDropdown.vue';
import AppIcon from './AppIcon.vue';
import { useConfirm } from '../../composables/useConfirm';
import { useOffline } from '../../composables/useOffline';

/**
 * The header's connection chip: absent while online with nothing queued,
 * amber while offline or sending, red when the server turned an entry down.
 */
const offline = useOffline();
const { confirm } = useConfirm();

const pendingCount = computed(() => offline.pending.value.length);
const failedCount = computed(() => offline.failed.value.length);
const count = computed(() => pendingCount.value + failedCount.value);
const entries = computed(() => [...offline.failed.value, ...offline.pending.value]);

const visible = computed(() => !offline.online.value || count.value > 0);

const shortLabel = computed(() => {
    if (!offline.online.value) return 'غير متصل';
    if (failedCount.value) return 'تحتاج مراجعة';
    return offline.syncing.value ? 'جارٍ الإرسال' : 'بانتظار الإرسال';
});

const title = computed(() =>
    count.value
        ? `${count.value} سجل محفوظ على هذا الجهاز`
        : 'لا يوجد اتصال — تُعرض آخر بيانات محفوظة'
);

const triggerTone = computed(() =>
    failedCount.value
        ? 'border-red-200 dark:border-red-900/60 bg-red-50 dark:bg-red-950/40 text-red-700 dark:text-red-400'
        : 'border-amber-200 dark:border-amber-900/60 bg-amber-50 dark:bg-amber-950/40 text-amber-800 dark:text-amber-300'
);

const timeFormat = new Intl.DateTimeFormat('ar-SY-u-nu-latn', { dateStyle: 'short', timeStyle: 'short' });

function formatTime(ms) {
    return timeFormat.format(new Date(ms));
}

async function discardEntry(entry) {
    const ok = await confirm({
        title: 'حذف السجل من الجهاز',
        message: `«${entry.label}» لن يُرسل إلى النظام. أدخله يدوياً إن كان لا يزال مطلوباً.`,
        confirmLabel: 'حذف',
        tone: 'danger',
    });
    if (ok) offline.discard(entry.id);
}
</script>
