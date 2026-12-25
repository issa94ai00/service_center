<template>
    <div class="space-y-5">
        <!-- Header -->
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-bold text-slate-900 dark:text-white">فواتير الشراء</h1>
                <p class="text-sm text-slate-500 dark:text-slate-400">مشتريات المواد والقطع من الموردين</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <DisplayModeToggle />
                <RouterLink
                    v-if="can('purchases.create')"
                    :to="{ name: 'purchases.create' }"
                    class="inline-flex items-center gap-1.5 rounded-xl bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700 active:scale-[0.98]"
                >
                    <span class="text-base leading-none">＋</span>
                    <span>فاتورة شراء جديدة</span>
                </RouterLink>
            </div>
        </div>

        <!-- Quick Summary Cards (Simple Mode) -->
        <div v-if="isSimple && items.length" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <div class="rounded-2xl border border-blue-100 dark:border-blue-900/30 bg-white dark:bg-slate-900 p-4 shadow-2xs">
                <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">إجمالي المشتريات المعروضة</span>
                <p class="mt-1 text-2xl font-black tabular-nums text-slate-900 dark:text-white">{{ formatMoney(totalPurchasesAmount) }}</p>
                <span class="text-[11px] text-blue-600 dark:text-blue-400">{{ items.length }} فاتورة شراء</span>
            </div>
            <div class="rounded-2xl border border-emerald-100 dark:border-emerald-900/30 bg-white dark:bg-slate-900 p-4 shadow-2xs">
                <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">فواتير معتمدة ومرحّلة</span>
                <p class="mt-1 text-2xl font-black tabular-nums text-emerald-600 dark:text-emerald-400">{{ postedCount }}</p>
                <span class="text-[11px] text-slate-500 dark:text-slate-400">بضاعة مدخلة للمستودع</span>
            </div>
            <div class="rounded-2xl border border-amber-100 dark:border-amber-900/30 bg-white dark:bg-slate-900 p-4 shadow-2xs">
                <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">المتبقي ذمم للموردين</span>
                <p class="mt-1 text-2xl font-black tabular-nums text-amber-600 dark:text-amber-400">{{ formatMoney(totalRemainingAmount) }}</p>
                <span class="text-[11px] text-amber-700 dark:text-amber-300">مستحق السداد</span>
            </div>
            <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-4 shadow-2xs">
                <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">المسودات غير المعتمدة</span>
                <p class="mt-1 text-2xl font-black tabular-nums text-slate-700 dark:text-slate-300">{{ draftCount }}</p>
                <span class="text-[11px] text-slate-500 dark:text-slate-400">بانتظار الترحيل</span>
            </div>
        </div>

        <div class="overflow-hidden rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-sm">
            <!-- Filter Bar -->
            <div class="flex flex-wrap items-center gap-3 border-b border-slate-200 dark:border-slate-800 p-4">
                <input
                    v-model.trim="search"
                    type="search"
                    placeholder="بحث برقم الفاتورة أو اسم المورد..."
                    class="w-full max-w-xs rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-1.5 text-xs text-slate-900 dark:text-white placeholder-slate-400 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20"
                />
                <select
                    v-model="statusFilter"
                    class="rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-1.5 text-xs text-slate-900 dark:text-white focus:border-blue-500 focus:outline-none"
                >
                    <option value="">كل الحالات</option>
                    <option value="DRAFT">مسودة</option>
                    <option value="POSTED">معتمدة</option>
                    <option value="CANCELLED">ملغاة</option>
                </select>
                <input
                    v-model="from"
                    type="date"
                    class="rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 px-2 py-1.5 text-xs text-slate-900 dark:text-white focus:border-blue-500 focus:outline-none"
                    title="من تاريخ"
                />
                <input
                    v-model="to"
                    type="date"
                    class="rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 px-2 py-1.5 text-xs text-slate-900 dark:text-white focus:border-blue-500 focus:outline-none"
                    title="إلى تاريخ"
                />
            </div>

            <!-- Simple Mode: Modern Responsive Cards View -->
            <div v-if="isSimple" class="p-4">
                <div v-if="loading && !items.length" class="py-12 text-center text-xs font-semibold text-slate-400">
                    جارٍ التحميل...
                </div>
                <div v-else-if="!items.length" class="py-12 text-center text-xs font-semibold text-slate-400">
                    لا توجد فواتير شراء مطابقة
                </div>
                <div v-else class="grid gap-3.5 sm:grid-cols-2 lg:grid-cols-3">
                    <div
                        v-for="row in items"
                        :key="row.id"
                        class="group relative flex flex-col justify-between rounded-xl border border-slate-200/80 dark:border-slate-800 bg-slate-50/40 dark:bg-slate-800/40 p-4 transition hover:border-blue-400 dark:hover:border-blue-600 hover:bg-white dark:hover:bg-slate-850 hover:shadow-xs"
                        :class="posting?.id === row.id ? 'ring-2 ring-emerald-500' : ''"
                    >
                        <div>
                            <!-- Card Header -->
                            <div class="flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2">
                                    <span class="font-mono text-xs font-bold text-slate-900 dark:text-white" dir="ltr">
                                        {{ row.invoice_no || `مسودة#${row.id}` }}
                                    </span>
                                    <span
                                        v-if="row.active_returns_count"
                                        class="rounded-md bg-orange-100 dark:bg-orange-950/80 px-1.5 py-0.5 text-[10px] font-bold text-orange-700 dark:text-orange-300"
                                        :title="`عليها ${row.active_returns_count} مرتجع`"
                                    >
                                        مرتجع
                                    </span>
                                </div>
                                <StatusBadge :status="row.status" />
                            </div>

                            <!-- Supplier info & date -->
                            <div class="mt-3 flex items-start justify-between gap-2">
                                <p class="truncate text-xs font-bold text-slate-800 dark:text-slate-200">
                                    {{ row.supplier?.name || 'مورد عام' }}
                                </p>
                                <span class="shrink-0 font-mono text-[11px] text-slate-400 dark:text-slate-500" dir="ltr">
                                    {{ row.purchase_date }}
                                </span>
                            </div>

                            <!-- Amounts -->
                            <div class="mt-3.5 flex items-baseline justify-between border-t border-slate-100 dark:border-slate-800/80 pt-3">
                                <div>
                                    <span class="text-[11px] text-slate-500 dark:text-slate-400">الإجمالي:</span>
                                    <span class="ms-1.5 text-base font-black tabular-nums text-slate-900 dark:text-white">
                                        {{ formatMoney(row.total) }}
                                        <InvoiceCurrencyTotal :invoice="row" />
                                    </span>
                                </div>
                                <div>
                                    <span
                                        v-if="Number(row.remaining) > 0"
                                        class="rounded-full bg-amber-50 dark:bg-amber-950/60 px-2 py-0.5 text-[11px] font-bold text-amber-700 dark:text-amber-300"
                                    >
                                        متبقي {{ formatMoney(row.remaining) }}
                                    </span>
                                    <span
                                        v-else-if="row.status === 'POSTED'"
                                        class="rounded-full bg-emerald-50 dark:bg-emerald-950/60 px-2 py-0.5 text-[11px] font-bold text-emerald-700 dark:text-emerald-300"
                                    >
                                        مسددة بالكامل
                                    </span>
                                </div>
                            </div>
                        </div>

                        <!-- Card Actions Footer -->
                        <div class="mt-4 flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 dark:border-slate-800/80 pt-2.5 text-xs font-semibold">
                            <div class="flex items-center gap-2">
                                <button
                                    type="button"
                                    class="text-blue-600 dark:text-blue-400 hover:underline"
                                    @click="openDetail(row)"
                                >
                                    تفاصيل
                                </button>
                                <PrintButton
                                    kind="invoice"
                                    title="طباعة الفاتورة"
                                    :load="(paper) => documentsApi.purchaseInvoice(row.id, paper)"
                                />
                            </div>

                            <div class="flex items-center gap-2">
                                <RouterLink
                                    v-if="row.status === 'DRAFT'"
                                    :to="{ name: 'purchases.edit', params: { id: row.id } }"
                                    class="text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white"
                                >
                                    تعديل
                                </RouterLink>
                                <button
                                    v-if="row.status === 'DRAFT' && can('purchases.post')"
                                    type="button"
                                    class="rounded-md bg-emerald-600 px-2 py-0.5 text-[11px] text-white hover:bg-emerald-700"
                                    @click="post(row)"
                                >
                                    ترحيل
                                </button>
                                <button
                                    v-if="row.status === 'POSTED' && can('purchases.return')"
                                    type="button"
                                    class="text-orange-600 dark:text-orange-400 hover:underline"
                                    @click="returnFor = row"
                                >
                                    إرجاع
                                </button>
                                <button
                                    v-if="row.status === 'POSTED' && can('purchases.cancel')"
                                    type="button"
                                    class="text-red-500 hover:underline"
                                    @click="cancel(row)"
                                >
                                    إلغاء
                                </button>
                                <button
                                    v-if="row.status === 'DRAFT' && can('purchases.delete')"
                                    type="button"
                                    class="text-red-500 hover:underline"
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
            <div v-else class="overflow-x-auto">
                <table class="w-full text-right text-sm">
                    <thead class="bg-slate-50 dark:bg-slate-800/60 text-xs font-semibold uppercase text-slate-500 dark:text-slate-400">
                        <tr>
                            <th class="px-4 py-3">رقم الفاتورة</th>
                            <th class="px-4 py-3">المورد</th>
                            <th class="px-4 py-3">التاريخ</th>
                            <th class="px-4 py-3 text-left">الإجمالي</th>
                            <th class="px-4 py-3 text-left">المتبقي</th>
                            <th class="px-4 py-3">الحالة</th>
                            <th class="px-4 py-3">إجراءات</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        <tr v-if="loading && !items.length" class="text-slate-400"><td colspan="7" class="px-4 py-8 text-center">جارٍ التحميل...</td></tr>
                        <tr v-else-if="!items.length" class="text-slate-400"><td colspan="7" class="px-4 py-8 text-center">لا توجد نتائج</td></tr>
                        <tr v-for="row in items" :key="row.id"
                            class="hover:bg-slate-50 dark:hover:bg-slate-800/40"
                            :class="posting?.id === row.id ? 'bg-emerald-50/70 dark:bg-emerald-950/40' : ''">
                            <td class="px-4 py-3">
                                <span class="font-semibold text-slate-900 dark:text-white" dir="ltr">{{ row.invoice_no || `مسودة#${row.id}` }}</span>
                                <span v-if="row.active_returns_count" class="ms-2 rounded bg-orange-100 dark:bg-orange-950/80 px-1.5 py-0.5 text-[11px] font-semibold text-orange-700 dark:text-orange-300" :title="`عليها ${row.active_returns_count} مرتجع`">مرتجع</span>
                            </td>
                            <td class="px-4 py-3 text-slate-600 dark:text-slate-300">{{ row.supplier?.name || '—' }}</td>
                            <td class="px-4 py-3 text-slate-600 dark:text-slate-300" dir="ltr">{{ row.purchase_date }}</td>
                            <td class="px-4 py-3 text-left font-semibold text-slate-900 dark:text-white">
                                {{ formatMoney(row.total) }}
                                <InvoiceCurrencyTotal :invoice="row" />
                            </td>
                            <td class="px-4 py-3 text-left text-slate-700 dark:text-slate-300">{{ formatMoney(row.remaining) }}</td>
                            <td class="px-4 py-3"><StatusBadge :status="row.status" /></td>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-2 whitespace-nowrap">
                                    <button class="text-slate-500 hover:text-slate-900 dark:hover:text-white" @click="openDetail(row)">عرض</button>
                                    <PrintButton kind="invoice" title="طباعة الفاتورة" :load="(paper) => documentsApi.purchaseInvoice(row.id, paper)" />
                                    <RouterLink v-if="row.status === 'DRAFT'" :to="{ name: 'purchases.edit', params: { id: row.id } }"
                                        class="text-slate-500 hover:text-slate-900 dark:hover:text-white">تعديل</RouterLink>
                                    <button v-if="row.status === 'DRAFT' && can('purchases.post')"
                                        class="text-emerald-600 hover:text-emerald-800" @click="post(row)">ترحيل</button>
                                    <button v-if="row.status === 'POSTED' && can('purchases.return')"
                                        class="text-sky-600 hover:text-sky-800" title="تسجيل مرتجع من هذه الفاتورة" @click="returnFor = row">إرجاع</button>
                                    <button v-if="row.status === 'POSTED' && can('purchases.cancel')"
                                        class="text-orange-600 hover:text-orange-800" @click="cancel(row)">إلغاء</button>
                                    <button v-if="row.status === 'DRAFT' && can('purchases.delete')"
                                        class="text-red-500 hover:text-red-700" @click="remove(row)">حذف</button>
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
                unit="فاتورة"
                @more="loadMore"
            />
        </div>

        <BaseModal :open="detail?.id" :title="`فاتورة الشراء ${detail?.invoice_no || ''}`" @close="detail = null">
            <div v-if="detail">
                <dl class="grid grid-cols-2 gap-3 text-sm">
                    <div><dt class="text-slate-500">المورد</dt><dd class="font-medium">{{ detail.supplier?.name }}</dd></div>
                    <div><dt class="text-slate-500">التاريخ</dt><dd dir="ltr">{{ detail.purchase_date }}</dd></div>
                    <div><dt class="text-slate-500">المجموع الفرعي</dt><dd>{{ formatMoney(detail.subtotal) }}</dd></div>
                    <div><dt class="text-slate-500">الخصم</dt><dd>{{ formatMoney(detail.discount_amount) }}</dd></div>
                    <div><dt class="text-slate-500">الإجمالي</dt><dd class="font-bold">{{ formatMoney(detail.total) }}<InvoiceCurrencyTotal :invoice="detail" /></dd></div>
                    <div><dt class="text-slate-500">المتبقي</dt><dd>{{ formatMoney(detail.remaining) }}</dd></div>
                </dl>
                <!-- المرتجعات على الفاتورة: الإجمالي لا يتغيّر بها، فمن دون هذا يبدو
                     المتبقّي أقلّ من «الإجمالي − المدفوع» بلا تفسير. -->
                <div v-if="detail.returns?.length || (detail.status === 'POSTED' && can('purchases.return'))"
                    class="mt-4 rounded-xl border border-slate-200">
                    <div class="flex items-center justify-between gap-2 border-b border-slate-200 bg-slate-50 px-3 py-2">
                        <p class="text-xs font-semibold text-slate-600">
                            المرتجعات
                            <span v-if="activeReturnsTotal > 0" class="ms-1 text-orange-600">· {{ formatMoney(activeReturnsTotal) }}</span>
                        </p>
                        <button v-if="detail.status === 'POSTED' && can('purchases.return')" type="button"
                            class="rounded-md bg-orange-600 px-2.5 py-1 text-xs font-semibold text-white transition hover:bg-orange-700"
                            @click="returnFor = detail">+ تسجيل مرتجع</button>
                    </div>
                    <p v-if="!detail.returns?.length" class="px-3 py-3 text-xs text-slate-400">لا مرتجعات على هذه الفاتورة.</p>
                    <ul v-else class="divide-y divide-slate-100">
                        <li v-for="r in detail.returns" :key="r.id" class="flex items-center justify-between gap-3 px-3 py-2 text-xs">
                            <RouterLink :to="{ name: 'purchase-returns', query: { search: r.return_no } }" class="flex min-w-0 items-center gap-2 hover:underline">
                                <span class="font-semibold text-slate-800" dir="ltr">{{ r.return_no }}</span>
                                <span class="text-slate-400" dir="ltr">{{ r.return_date }}</span>
                                <span class="truncate text-slate-500">{{ r.reason }}</span>
                            </RouterLink>
                            <span class="flex shrink-0 items-center gap-2">
                                <span class="font-semibold tabular-nums" :class="r.status === 'CANCELLED' ? 'text-slate-400 line-through' : ''">{{ formatMoney(r.total) }}</span>
                                <StatusBadge :status="r.status" />
                            </span>
                        </li>
                    </ul>
                </div>
                <div v-if="detail.notes" class="mt-3 text-sm text-slate-600">ملاحظات: {{ detail.notes }}</div>
                <div v-if="detail.cancellation_reason" class="mt-3 rounded bg-orange-50 px-3 py-2 text-sm text-orange-700">
                    سبب الإلغاء: {{ detail.cancellation_reason }}
                </div>
                <div class="mt-4 overflow-x-auto">
                <table class="w-full min-w-[420px] text-right text-sm">
                    <thead class="bg-slate-50 text-xs font-semibold text-slate-500">
                        <tr><th class="px-3 py-2">المادة</th><th class="px-3 py-2">الكمية</th><th class="px-3 py-2">السعر</th><th class="px-3 py-2 text-left">الإجمالي</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="l in (detail.items || [])" :key="l.id">
                            <td class="px-3 py-2">{{ l.material?.name || `#${l.material_id}` }}</td>
                            <td class="px-3 py-2">{{ l.quantity }}</td>
                            <td class="px-3 py-2">{{ formatMoney(l.unit_price) }}</td>
                            <td class="px-3 py-2 text-left font-medium">{{ formatMoney(l.line_total) }}</td>
                        </tr>
                    </tbody>
                </table>
                </div>
            </div>
        </BaseModal>

        <PurchasePostModal
            :open="Boolean(posting)"
            :invoice="posting"
            @close="posting = null"
            @posted="onPosted"
            @stale="posting = null; fetchData({ keep: true })"
        />

        <ReturnModal :open="Boolean(returnFor)" kind="purchases" :invoice="returnFor"
            @close="returnFor = null" @saved="onReturnSaved" />
    </div>
</template>

<script setup>
import { BASE_SYMBOL } from '../../constants/currency';
import { computed, onMounted, ref, watch } from 'vue';
import { RouterLink } from 'vue-router';
import { documentsApi, purchasesApi } from '../../services/api';
import { useAuthStore } from '../../stores/auth';
import { usePermissions } from '../../composables/usePermissions';
import { confirm } from '../../composables/useConfirm';
import { useToast } from '../../composables/useToast';
import { apiMessage } from '../../utils/format';
import BaseModal from '../../components/ui/BaseModal.vue';
import InvoiceCurrencyTotal from '../../components/ui/InvoiceCurrencyTotal.vue';
import ReturnModal from '../../components/returns/ReturnModal.vue';
import StatusBadge from '../../components/ui/StatusBadge.vue';
import PrintButton from '../../components/ui/PrintButton.vue';
import DisplayModeToggle from '../../components/ui/DisplayModeToggle.vue';
import PurchasePostModal from '../../components/purchases/PurchasePostModal.vue';
import { useInfiniteList } from '../../composables/useInfiniteList';
import { useDisplayMode } from '../../composables/useDisplayMode';
import InfiniteScrollFooter from '../../components/ui/InfiniteScrollFooter.vue';

const { isSimple, isDetailed } = useDisplayMode();
const { can } = usePermissions();
const auth = useAuthStore();
const { items, meta, loading, loadingMore, moreError, hasMore, reload: fetchData, loadMore } = useInfiniteList({
    fetch: (page, perPage) => purchasesApi.index({
        search: search.value || undefined,
        status: statusFilter.value || undefined,
        from: from.value || undefined,
        to: to.value || undefined,
        page,
        per_page: perPage,
    }),
    onError: (e) => toast.error(apiMessage(e, 'تعذّر تحميل القائمة')),
});
const search = ref('');
const statusFilter = ref('');
const from = ref('');
const to = ref('');
const detail = ref(null);
const posting = ref(null);
const returnFor = ref(null);

const totalPurchasesAmount = computed(() =>
    items.value.reduce((sum, row) => sum + (Number(row.total) || 0), 0)
);
const totalRemainingAmount = computed(() =>
    items.value.reduce((sum, row) => sum + (Number(row.remaining) || 0), 0)
);
const postedCount = computed(() =>
    items.value.filter((row) => row.status === 'POSTED').length
);
const draftCount = computed(() =>
    items.value.filter((row) => row.status === 'DRAFT').length
);

/** What the standing returns took back, cancelled ones aside. */
const activeReturnsTotal = computed(() => (detail.value?.returns ?? [])
    .filter((r) => r.status === 'POSTED')
    .reduce((sum, r) => sum + (Number(r.total) || 0), 0));
const toast = useToast();

function onReturnSaved(data) {
    returnFor.value = null;
    toast.success(data?.message || 'تم تسجيل المرتجع.');
    if (detail.value) openDetail(detail.value);
    fetchData({ keep: true });
}
let t = null;

watch([search, statusFilter, from, to], () => {
    clearTimeout(t);
    t = setTimeout(() => fetchData(), 350);
});


async function openDetail(row) {
    try {
        const d = await purchasesApi.show(row.id);
        detail.value = d.data;
    } catch { /* ignore */ }
}

/**
 * الترحيل قرار لا يُتراجع عنه إلا بإلغاء مُعلَّل، فالسؤال يعرض ما سيقع فعلاً:
 * المورد والإجمالي، وكل مادة ورصيدها قبل الترحيل وبعده، والدَّين الذي يُقيَّد.
 * `confirm()` الأصلي لا يسع شيئاً من هذا، ولا يُقرأ في اتجاه اللغة أصلاً.
 */
function post(row) {
    posting.value = row;
}

function onPosted(invoice) {
    posting.value = null;
    toast.success(
        invoice?.invoice_no
            ? `تم ترحيل الفاتورة ${invoice.invoice_no} ودخلت البضاعة المستودع`
            : 'تم ترحيل الفاتورة'
    );
    fetchData({ keep: true });
}

async function cancel(row) {
    const reason = prompt('سبب الإلغاء (إلزامي):');
    if (reason === null) return;
    if (reason.trim().length < 3) { toast.error('الإلغاء يتطلب سببًا واضحًا.'); return; }
    try {
        await purchasesApi.cancel(row.id, { reason: reason.trim() });
        toast.success('تم إلغاء الفاتورة وعُكست حركاتها');
        fetchData({ keep: true });
    } catch (e) {
        toast.error(apiMessage(e, 'تعذّر الإلغاء'));
    }
}

async function remove(row) {
    const ok = await confirm({
        title: 'حذف مسودة الفاتورة؟',
        message: `تُحذف مسودة ${row.supplier?.name || 'الفاتورة'} نهائياً ولا يمكن استرجاعها.`,
        detail: `${formatMoney(row.total)} · ${row.purchase_date}`,
        confirmLabel: 'حذف نهائي',
        tone: 'danger',
    });
    if (!ok) return;
    try {
        await purchasesApi.destroy(row.id);
        toast.success('تم حذف المسودة');
        fetchData({ keep: true });
    } catch (e) {
        toast.error(apiMessage(e, 'تعذّر الحذف'));
    }
}

function formatMoney(value) {
    return new Intl.NumberFormat(auth.locale === 'en' ? 'en' : 'ar-SY', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    }).format(Number(value) || 0) + ` ${BASE_SYMBOL}`;
}

onMounted(fetchData);
</script>