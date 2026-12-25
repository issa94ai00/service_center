<template>
    <div class="space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-bold text-slate-900 dark:text-white">خبراء الصيانة</h1>
                <p class="text-sm text-slate-500 dark:text-slate-400">نسب العمولة ومستحقات كل خبير</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <DisplayModeToggle />
                <RouterLink
                    v-if="can('reports.view') && can('reports.technicians')"
                    :to="{ name: 'reports', query: { tab: 'technicians' } }"
                    class="rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3.5 py-2 text-sm font-semibold text-slate-700 dark:text-slate-200 transition hover:bg-slate-50 dark:hover:bg-slate-750"
                >
                    التقرير المحاسبي
                </RouterLink>
                <button
                    v-if="can('technicians.create')"
                    type="button"
                    class="inline-flex items-center gap-1.5 rounded-xl bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700 active:scale-[0.98]"
                    @click="openCreate"
                >
                    <span class="text-base leading-none">＋</span>
                    <span>خبير جديد</span>
                </button>
            </div>
        </div>

        <div class="overflow-hidden rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-sm">
            <div class="flex flex-wrap items-center gap-3 border-b border-slate-200 dark:border-slate-800 p-4">
                <input
                    v-model.trim="search"
                    type="search"
                    placeholder="بحث بالاسم أو التخصّص أو الهاتف..."
                    class="w-full max-w-sm rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 text-sm text-slate-900 dark:text-white placeholder-slate-400 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100 dark:focus:ring-blue-900/40"
                />
                <select
                    v-model="activeFilter"
                    class="rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 text-sm text-slate-900 dark:text-white focus:border-blue-500 focus:outline-none"
                >
                    <option value="">كل الحالات</option>
                    <option value="1">نشط</option>
                    <option value="0">موقوف</option>
                </select>
            </div>

            <TableSkeleton v-if="loading && !rows.length" :columns="6" />

            <EmptyState
                v-else-if="!rows.length"
                icon="🧰"
                title="لا يوجد خبراء صيانة"
                :hint="search ? 'جرّب بحثاً آخر' : 'أضف خبيراً ليمكن إسناد البلاغات إليه'"
            />

            <!-- Simple Mode: Modern Cards -->
            <div v-else-if="isSimple" class="p-4" :class="loading ? 'opacity-50' : ''" :aria-busy="loading">
                <div class="grid gap-3.5 sm:grid-cols-2 lg:grid-cols-3">
                    <div
                        v-for="row in rows"
                        :key="row.id"
                        class="group relative flex flex-col justify-between rounded-xl border border-slate-200/80 dark:border-slate-800 bg-slate-50/40 dark:bg-slate-800/40 p-4 transition hover:border-blue-400 dark:hover:border-blue-600 hover:bg-white dark:hover:bg-slate-850 hover:shadow-xs"
                    >
                        <div>
                            <div class="flex items-start justify-between gap-3">
                                <div class="flex items-center gap-3">
                                    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-blue-500/10 text-blue-600 dark:text-blue-400 font-bold text-sm">
                                        {{ (row.name || 'خ').slice(0, 2) }}
                                    </div>
                                    <div>
                                        <h3 class="text-sm font-bold text-slate-900 dark:text-white">{{ row.name }}</h3>
                                        <p class="text-xs text-slate-500 dark:text-slate-400">{{ row.specialty || 'فني صيانة عام' }}</p>
                                    </div>
                                </div>
                                <span
                                    class="rounded-md px-2 py-0.5 text-[11px] font-bold"
                                    :class="row.is_active ? 'bg-emerald-50 dark:bg-emerald-950/80 text-emerald-700 dark:text-emerald-300' : 'bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400'"
                                >
                                    {{ row.is_active ? 'نشط' : 'موقوف' }}
                                </span>
                            </div>

                            <div class="mt-3.5 grid grid-cols-2 gap-2 rounded-lg bg-white/70 dark:bg-slate-900/60 p-2.5 text-xs border border-slate-100 dark:border-slate-800">
                                <div>
                                    <span class="text-[11px] text-slate-500 dark:text-slate-400">نسبة العمولة</span>
                                    <p class="mt-0.5 font-bold text-slate-800 dark:text-slate-200 tabular-nums">
                                        {{ formatPercent(row.commission_rate / 100) }}
                                    </p>
                                </div>
                                <div>
                                    <span class="text-[11px] text-slate-500 dark:text-slate-400">الرصيد المستحق</span>
                                    <p
                                        class="mt-0.5 font-bold tabular-nums"
                                        :class="Number(row.balance) > 0 ? 'text-amber-600 dark:text-amber-400' : 'text-slate-600 dark:text-slate-300'"
                                    >
                                        {{ formatMoney(row.balance) }}
                                    </p>
                                </div>
                            </div>

                            <div v-if="row.phone || row.mobile" class="mt-2.5 flex items-center gap-1.5 text-xs text-slate-500 dark:text-slate-400">
                                <span class="text-slate-400">📞</span>
                                <a :href="'tel:' + (row.phone || row.mobile)" class="font-mono hover:text-blue-600 dark:hover:text-blue-400" dir="ltr">
                                    {{ row.phone || row.mobile }}
                                </a>
                            </div>
                        </div>

                        <div class="mt-4 flex items-center justify-between gap-2 border-t border-slate-100 dark:border-slate-800/80 pt-2.5 text-xs font-semibold">
                            <div class="flex items-center gap-2">
                                <RouterLink
                                    v-if="can('statements.view')"
                                    class="text-blue-600 dark:text-blue-400 hover:underline"
                                    :to="{ name: 'technicians.statement', params: { id: row.id } }"
                                >
                                    كشف حساب
                                </RouterLink>
                                <button
                                    v-if="can('payments.create') && Number(row.balance) > 0"
                                    type="button"
                                    class="text-emerald-600 dark:text-emerald-400 hover:underline"
                                    @click="payout(row)"
                                >
                                    صرف
                                </button>
                            </div>
                            <div class="flex items-center gap-2.5">
                                <button
                                    v-if="can('technicians.edit')"
                                    type="button"
                                    class="text-slate-600 dark:text-slate-300 hover:underline"
                                    @click="openEdit(row)"
                                >
                                    تعديل
                                </button>
                                <button
                                    v-if="can('technicians.delete')"
                                    type="button"
                                    class="text-rose-600 dark:text-rose-400 hover:underline"
                                    @click="remove(row)"
                                >
                                    حذف
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Detailed Mode: Full Table -->
            <div v-else class="overflow-x-auto" :class="loading ? 'opacity-50' : ''" :aria-busy="loading">
                <table class="w-full text-right text-sm">
                    <thead class="bg-slate-50 dark:bg-slate-800 text-xs font-semibold text-slate-500 dark:text-slate-400">
                        <tr>
                            <th class="px-4 py-3">الاسم</th>
                            <th class="px-4 py-3">التخصّص</th>
                            <th class="px-4 py-3">الهاتف</th>
                            <th class="px-4 py-3 text-left">النسبة</th>
                            <th class="px-4 py-3 text-left">الرصيد المستحق له</th>
                            <th class="px-4 py-3">الحالة</th>
                            <th class="px-4 py-3">إجراءات</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        <tr v-for="row in rows" :key="row.id" class="hover:bg-slate-50 dark:hover:bg-slate-800/50">
                            <td class="px-4 py-3 font-medium text-slate-900 dark:text-white">{{ row.name }}</td>
                            <td class="px-4 py-3 text-slate-600 dark:text-slate-400">{{ row.specialty || '—' }}</td>
                            <td class="px-4 py-3 text-slate-600 dark:text-slate-400" dir="ltr">{{ row.phone || row.mobile || '—' }}</td>
                            <td class="px-4 py-3 text-left tabular-nums text-slate-700 dark:text-slate-300">{{ formatPercent(row.commission_rate / 100) }}</td>
                            <td
                                class="px-4 py-3 text-left font-semibold tabular-nums"
                                :class="Number(row.balance) > 0 ? 'text-amber-700 dark:text-amber-400' : 'text-slate-500 dark:text-slate-400'"
                            >
                                {{ formatMoney(row.balance) }}
                            </td>
                            <td class="px-4 py-3">
                                <span
                                    class="rounded-full px-2 py-0.5 text-xs font-medium"
                                    :class="row.is_active ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/80 dark:text-emerald-300' : 'bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400'"
                                >
                                    {{ row.is_active ? 'نشط' : 'موقوف' }}
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex flex-wrap gap-3">
                                    <button
                                        v-if="can('technicians.edit')"
                                        type="button"
                                        class="text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white transition"
                                        @click="openEdit(row)"
                                    >
                                        تعديل
                                    </button>
                                    <RouterLink
                                        v-if="can('statements.view')"
                                        class="text-blue-600 hover:text-blue-800 dark:text-blue-400 transition"
                                        :to="{ name: 'technicians.statement', params: { id: row.id } }"
                                    >
                                        كشف حساب
                                    </RouterLink>
                                    <button
                                        v-if="can('payments.create')"
                                        type="button"
                                        class="text-emerald-600 hover:text-emerald-800 dark:text-emerald-400 transition"
                                        @click="payout(row)"
                                    >
                                        صرف مستحقات
                                    </button>
                                    <button
                                        v-if="can('technicians.delete')"
                                        type="button"
                                        class="text-red-500 hover:text-red-700 dark:text-red-400 transition"
                                        @click="remove(row)"
                                    >
                                        حذف
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <InfiniteScrollFooter
                :shown="rows.length"
                :total="meta?.total ?? 0"
                :has-more="hasMore"
                :loading-more="loadingMore"
                :busy="loading"
                :error="moreError"
                unit="خبير"
                @more="loadMore"
            />
        </div>

        <BaseModal
            :open="modalOpen"
            :title="editing ? 'تعديل خبير صيانة' : 'خبير صيانة جديد'"
            @close="modalOpen = false"
        >
            <TechnicianForm :technician="editing" @close="modalOpen = false" @saved="onSaved" />
        </BaseModal>
    </div>
</template>

<script setup>
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { RouterLink, useRouter } from 'vue-router';
import BaseModal from '../../components/ui/BaseModal.vue';
import EmptyState from '../../components/ui/EmptyState.vue';
import TableSkeleton from '../../components/ui/TableSkeleton.vue';
import TechnicianForm from '../../components/forms/TechnicianForm.vue';
import { techniciansApi } from '../../services/api';
import { useConfirm } from '../../composables/useConfirm';
import { usePermissions } from '../../composables/usePermissions';
import { useToast } from '../../composables/useToast';
import { apiMessage, formatMoney, formatPercent } from '../../utils/format';
import InfiniteScrollFooter from '../../components/ui/InfiniteScrollFooter.vue';
import DisplayModeToggle from '../../components/ui/DisplayModeToggle.vue';
import { useInfiniteList } from '../../composables/useInfiniteList';
import { useDisplayMode } from '../../composables/useDisplayMode';

const { isSimple, isDetailed } = useDisplayMode();
const { can } = usePermissions();
const { confirm } = useConfirm();
const toast = useToast();
const router = useRouter();

const search = ref('');
const activeFilter = ref('');
const modalOpen = ref(false);
const editing = ref(null);

const { items: rows, meta, loading, loadingMore, moreError, hasMore, reload: load, loadMore } = useInfiniteList({
    fetch: (page, perPage) => techniciansApi.index({
        search: search.value || undefined,
        is_active: activeFilter.value === '' ? undefined : activeFilter.value,
        page,
        per_page: perPage,
    }),
    onError: (e) => toast.error(apiMessage(e, 'تعذّر تحميل خبراء الصيانة')),
});

let debounce = null;

watch([search, activeFilter], () => {
    clearTimeout(debounce);
    debounce = setTimeout(() => {
        load();
    }, 350);
});

function openCreate() {
    editing.value = null;
    modalOpen.value = true;
}

function openEdit(row) {
    editing.value = row;
    modalOpen.value = true;
}

function onSaved() {
    toast.success('تم حفظ بيانات الخبير');
    load({ keep: true });
}

/** سند الصرف يُفتح مهيّأً بالخبير، فلا يُعاد اختياره في شاشة الدفعات. */
function payout(row) {
    router.push({ name: 'payments.create', query: { type: 'TECHNICIAN', technician_id: row.id } });
}

async function remove(row) {
    const ok = await confirm({
        title: 'حذف خبير الصيانة',
        message: `سيُحذف "${row.name}" من قوائم الإسناد.`,
        detail: 'لا يمكن حذف خبير له بلاغات أو حركات مالية — عطّله بدل ذلك.',
        confirmLabel: 'حذف',
        tone: 'danger',
    });

    if (!ok) return;

    try {
        await techniciansApi.destroy(row.id);
        toast.success('تم حذف الخبير');
        load({ keep: true });
    } catch (e) {
        toast.error(apiMessage(e, 'تعذّر حذف هذا الخبير'));
    }
}

onBeforeUnmount(() => {
    clearTimeout(debounce);
});

onMounted(() => load());
</script>
