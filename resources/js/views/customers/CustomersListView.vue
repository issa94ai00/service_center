<template>
    <div class="space-y-5">
        <!-- Header -->
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-bold text-slate-900 dark:text-white">العملاء</h1>
                <p class="text-sm text-slate-500 dark:text-slate-400">إدارة حسابات العملاء وأرصدتهم</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <DisplayModeToggle />
                <button
                    v-if="can('customers.create')"
                    type="button"
                    class="inline-flex items-center gap-1.5 rounded-xl bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700 active:scale-[0.98]"
                    @click="openCreate"
                >
                    <span class="text-base leading-none">＋</span>
                    <span>عميل جديد</span>
                </button>
            </div>
        </div>

        <div class="overflow-hidden rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-sm">
            <!-- Filter Bar -->
            <div class="flex flex-wrap items-center gap-3 border-b border-slate-200 dark:border-slate-800 p-4">
                <input
                    v-model.trim="search"
                    type="search"
                    placeholder="بحث بالاسم أو الشركة أو الهاتف..."
                    class="w-full max-w-sm rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-1.5 text-xs text-slate-900 dark:text-white placeholder-slate-400 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20"
                />
                <select
                    v-model="activeFilter"
                    class="rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-1.5 text-xs text-slate-900 dark:text-white focus:border-blue-500 focus:outline-none"
                >
                    <option value="">كل الحالات</option>
                    <option value="1">نشط</option>
                    <option value="0">موقوف</option>
                </select>
            </div>

            <!-- Simple Mode: Modern Card Grid -->
            <div v-if="isSimple" class="p-4">
                <div v-if="loading && !items.length" class="py-12 text-center text-xs font-semibold text-slate-400">
                    جارٍ التحميل...
                </div>
                <div v-else-if="!items.length" class="py-12 text-center text-xs font-semibold text-slate-400">
                    لا يوجد عملاء مطابقين للبحث
                </div>
                <div v-else class="grid gap-3.5 sm:grid-cols-2 lg:grid-cols-3">
                    <div
                        v-for="row in items"
                        :key="row.id"
                        class="group relative flex flex-col justify-between rounded-xl border border-slate-200/80 dark:border-slate-800 bg-slate-50/40 dark:bg-slate-800/40 p-4 transition hover:border-blue-400 dark:hover:border-blue-600 hover:bg-white dark:hover:bg-slate-850 hover:shadow-xs"
                    >
                        <div>
                            <div class="flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2.5">
                                    <div class="grid h-9 w-9 place-items-center rounded-xl bg-blue-100 dark:bg-blue-950/80 text-sm font-bold text-blue-700 dark:text-blue-300">
                                        {{ row.name.charAt(0) }}
                                    </div>
                                    <div class="min-w-0">
                                        <p class="truncate text-xs font-bold text-slate-900 dark:text-white">{{ row.name }}</p>
                                        <p v-if="row.company" class="truncate text-[11px] text-slate-500 dark:text-slate-400">{{ row.company }}</p>
                                    </div>
                                </div>
                                <span
                                    class="rounded-full px-2 py-0.5 text-[10px] font-bold"
                                    :class="row.is_active ? 'bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-400' : 'bg-slate-100 dark:bg-slate-800 text-slate-500'"
                                >
                                    {{ row.is_active ? 'نشط' : 'موقوف' }}
                                </span>
                            </div>

                            <div class="mt-3 flex items-center justify-between gap-2 text-xs text-slate-600 dark:text-slate-400">
                                <a
                                    v-if="row.phone"
                                    :href="`tel:${row.phone}`"
                                    class="font-mono text-[11px] hover:text-blue-600 dark:hover:text-blue-400 hover:underline"
                                    dir="ltr"
                                >
                                    📞 {{ row.phone }}
                                </a>
                                <span v-else class="text-[11px] text-slate-400">بلا هاتف</span>
                                <span v-if="row.city" class="text-[11px] text-slate-500">{{ row.city }}</span>
                            </div>

                            <div class="mt-3.5 flex items-baseline justify-between border-t border-slate-100 dark:border-slate-800/80 pt-2.5">
                                <span class="text-[11px] text-slate-500 dark:text-slate-400">رصيد العميل:</span>
                                <span
                                    class="text-sm font-black tabular-nums"
                                    :class="Number(row.balance) > 0 ? 'text-rose-600 dark:text-rose-400' : Number(row.balance) < 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-700 dark:text-slate-300'"
                                >
                                    {{ formatMoney(row.balance) }}
                                    <CurrencyEquivalents :amount="row.balance" />
                                </span>
                            </div>
                        </div>

                        <div class="mt-4 flex items-center justify-between gap-2 border-t border-slate-100 dark:border-slate-800/80 pt-2.5 text-xs font-semibold">
                            <RouterLink
                                v-if="can('statements.view')"
                                :to="{ name: 'customers.statement', params: { id: row.id } }"
                                class="text-blue-600 dark:text-blue-400 hover:underline"
                            >
                                كشف حساب
                            </RouterLink>
                            <div class="flex items-center gap-2">
                                <button
                                    v-if="can('customers.edit')"
                                    type="button"
                                    class="text-slate-600 dark:text-slate-300 hover:underline"
                                    @click="openEdit(row)"
                                >
                                    تعديل
                                </button>
                                <button
                                    v-if="can('customers.delete')"
                                    type="button"
                                    class="text-red-500 hover:underline disabled:opacity-40"
                                    :disabled="deletingId === row.id"
                                    @click="remove(row)"
                                >
                                    {{ deletingId === row.id ? '...' : 'حذف' }}
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Detailed Mode: Full Table -->
            <div v-else class="overflow-x-auto">
                <table class="w-full text-right text-sm">
                    <thead class="bg-slate-50 dark:bg-slate-800/60 text-xs font-semibold uppercase text-slate-500 dark:text-slate-400">
                        <tr>
                            <th class="px-4 py-3">الاسم</th>
                            <th class="px-4 py-3">الشركة</th>
                            <th class="px-4 py-3">الهاتف</th>
                            <th class="px-4 py-3">المدينة</th>
                            <th class="px-4 py-3 text-left">الرصيد</th>
                            <th class="px-4 py-3">الحالة</th>
                            <th class="px-4 py-3">إجراءات</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        <tr v-if="loading" class="text-slate-400">
                            <td colspan="7" class="px-4 py-8 text-center">جارٍ التحميل...</td>
                        </tr>
                        <tr v-else-if="!items.length" class="text-slate-400">
                            <td colspan="7" class="px-4 py-8 text-center">لا توجد نتائج</td>
                        </tr>
                        <tr v-for="row in items" :key="row.id" class="hover:bg-slate-50 dark:hover:bg-slate-800/40">
                            <td class="px-4 py-3 font-medium text-slate-900 dark:text-white">{{ row.name }}</td>
                            <td class="px-4 py-3 text-slate-600 dark:text-slate-300">{{ row.company || '—' }}</td>
                            <td class="px-4 py-3 text-slate-600 dark:text-slate-300" dir="ltr">{{ row.phone || '—' }}</td>
                            <td class="px-4 py-3 text-slate-600 dark:text-slate-300">{{ row.city || '—' }}</td>
                            <td class="px-4 py-3 text-left font-semibold text-slate-900 dark:text-white">
                                {{ formatMoney(row.balance) }}
                                <CurrencyEquivalents :amount="row.balance" />
                            </td>
                            <td class="px-4 py-3">
                                <span
                                    class="rounded-full px-2 py-0.5 text-xs"
                                    :class="row.is_active ? 'bg-emerald-100 dark:bg-emerald-950/80 text-emerald-700 dark:text-emerald-300' : 'bg-slate-100 dark:bg-slate-800 text-slate-500'"
                                >
                                    {{ row.is_active ? 'نشط' : 'موقوف' }}
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex gap-2 whitespace-nowrap">
                                    <button
                                        v-if="can('customers.edit')"
                                        class="text-slate-500 hover:text-slate-900 dark:hover:text-white"
                                        title="تعديل"
                                        @click="openEdit(row)"
                                    >
                                        تعديل
                                    </button>
                                    <RouterLink
                                        v-if="can('statements.view')"
                                        class="text-slate-500 hover:text-slate-900 dark:hover:text-white"
                                        title="كشف حساب"
                                        :to="{ name: 'customers.statement', params: { id: row.id } }"
                                    >
                                        كشف حساب
                                    </RouterLink>
                                    <button
                                        v-if="can('customers.delete')"
                                        class="text-red-500 hover:text-red-700 disabled:opacity-40"
                                        title="حذف"
                                        :disabled="deletingId === row.id"
                                        @click="remove(row)"
                                    >
                                        {{ deletingId === row.id ? '...' : 'حذف' }}
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <InfiniteScrollFooter
                :shown="items.length"
                :total="meta?.total ?? 0"
                :has-more="hasMore"
                :loading-more="loadingMore"
                :busy="loading"
                :error="moreError"
                unit="عميل"
                @more="loadMore"
            />
        </div>

        <BaseModal
            :open="modalOpen"
            :title="editing ? 'تعديل عميل' : 'عميل جديد'"
            @close="modalOpen = false"
        >
            <CustomerForm :customer="editing" @close="modalOpen = false" @saved="onSaved" />
        </BaseModal>
    </div>
</template>

<script setup>
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { RouterLink } from 'vue-router';
import { customersApi } from '../../services/api';
import { useAuthStore } from '../../stores/auth';
import { usePermissions } from '../../composables/usePermissions';
import { confirm } from '../../composables/useConfirm';
import { useToast } from '../../composables/useToast';
import { apiMessage } from '../../utils/format';
import BaseModal from '../../components/ui/BaseModal.vue';
import CurrencyEquivalents from '../../components/ui/CurrencyEquivalents.vue';
import CustomerForm from '../../components/forms/CustomerForm.vue';
import DisplayModeToggle from '../../components/ui/DisplayModeToggle.vue';
import InfiniteScrollFooter from '../../components/ui/InfiniteScrollFooter.vue';
import { useInfiniteList } from '../../composables/useInfiniteList';
import { useDisplayMode } from '../../composables/useDisplayMode';

const { isSimple, isDetailed } = useDisplayMode();
const { can } = usePermissions();
const auth = useAuthStore();
const toast = useToast();

const search = ref('');
const activeFilter = ref('');
const modalOpen = ref(false);
const editing = ref(null);
const deletingId = ref(null);
let debounceTimer = null;

const { items, meta, loading, loadingMore, moreError, hasMore, reload: fetchData, loadMore } = useInfiniteList({
    fetch: (page, perPage) => customersApi.index({
        search: search.value || undefined,
        is_active: activeFilter.value === '' ? undefined : activeFilter.value,
        page,
        per_page: perPage,
    }),
    onError: (e) => toast.error(apiMessage(e, 'تعذّر تحميل العملاء')),
});

watch([search, activeFilter], () => {
    clearTimeout(debounceTimer);
    debounceTimer = setTimeout(() => {
        fetchData();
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
    fetchData({ keep: true });
}

async function remove(row) {
    const ok = await confirm({
        title: 'حذف العميل؟',
        message: `سيُحذف "${row.name}" نهائيًا ولا يمكن استرجاعه.`,
        detail: `الرصيد الحالي: ${formatMoney(row.balance)}`,
        confirmLabel: 'حذف نهائي',
        tone: 'danger',
    });
    if (!ok) return;

    deletingId.value = row.id;
    try {
        await customersApi.destroy(row.id);
        toast.success('تم حذف العميل');
        fetchData({ keep: true });
    } catch (e) {
        toast.error(
            apiMessage(e, 'تعذّر حذف هذا العميل — العملاء ذوو الحركات المالية لا يمكن حذفهم')
        );
    } finally {
        deletingId.value = null;
    }
}

function formatMoney(value) {
    return new Intl.NumberFormat(auth.locale === 'en' ? 'en' : 'ar-SY', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    }).format(Number(value));
}

onBeforeUnmount(() => {
    clearTimeout(debounceTimer);
});

onMounted(() => fetchData());
</script>