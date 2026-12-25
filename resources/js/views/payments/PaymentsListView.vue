<template>
    <div class="space-y-5">
        <!-- Header -->
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-bold text-slate-900 dark:text-white">{{ isIncoming ? 'المقبوضات' : 'المدفوعات' }}</h1>
                <p class="text-sm text-slate-500 dark:text-slate-400">{{ isIncoming ? 'تحصيلات من العملاء — مقابل فواتير البيع وعلى بلاغات الصيانة' : 'مدفوعات للموردين مقابل فواتير الشراء' }}</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <DisplayModeToggle />
                <RouterLink
                    v-if="can('payments.create')"
                    :to="{ name: 'payments.create', query: { type: paymentType } }"
                    class="inline-flex items-center gap-1.5 rounded-xl bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700 active:scale-[0.98]"
                >
                    <span class="text-base leading-none">＋</span>
                    <span>{{ isIncoming ? 'سند قبض جديد' : 'سند دفع جديد' }}</span>
                </RouterLink>
            </div>
        </div>

        <!-- Quick Summary Cards (Simple Mode) -->
        <div v-if="isSimple && items.length" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
            <div
                class="rounded-2xl border p-4 shadow-2xs"
                :class="isIncoming ? 'border-emerald-100 dark:border-emerald-900/30 bg-white dark:bg-slate-900' : 'border-amber-100 dark:border-amber-900/30 bg-white dark:bg-slate-900'"
            >
                <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">إجمالي المبالغ المعروضة</span>
                <p
                    class="mt-1 text-2xl font-black tabular-nums"
                    :class="isIncoming ? 'text-emerald-600 dark:text-emerald-400' : 'text-amber-600 dark:text-amber-400'"
                >
                    {{ formatMoney(totalPaymentsAmount) }}
                </p>
                <span class="text-[11px] text-slate-500 dark:text-slate-400">{{ items.length }} سند {{ isIncoming ? 'قبض' : 'دفع' }}</span>
            </div>
            <div class="rounded-2xl border border-blue-100 dark:border-blue-900/30 bg-white dark:bg-slate-900 p-4 shadow-2xs">
                <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">سندات معتمدة ومقيدة</span>
                <p class="mt-1 text-2xl font-black tabular-nums text-blue-600 dark:text-blue-400">{{ postedCount }}</p>
                <span class="text-[11px] text-slate-500 dark:text-slate-400">حركات مالية نافذة بالصندوق</span>
            </div>
            <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-4 shadow-2xs">
                <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">المسودات بانتظار الاعتماد</span>
                <p class="mt-1 text-2xl font-black tabular-nums text-slate-700 dark:text-slate-300">{{ draftCount }}</p>
                <span class="text-[11px] text-slate-500 dark:text-slate-400">سندات بحاجة للتأكيد</span>
            </div>
        </div>

        <div class="overflow-hidden rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-sm">
            <!-- Filters -->
            <div class="flex flex-wrap items-center gap-3 border-b border-slate-200 dark:border-slate-800 p-4">
                <div class="flex rounded-xl bg-slate-100 dark:bg-slate-800 p-0.5 text-xs font-semibold">
                    <RouterLink :to="{ name: 'payments', query: { type: 'CUSTOMER' } }" :class="segCls(isIncoming)">قبض</RouterLink>
                    <RouterLink :to="{ name: 'payments', query: { type: 'SUPPLIER' } }" :class="segCls(!isIncoming)">دفع</RouterLink>
                </div>
                <div v-if="isIncoming" class="flex rounded-xl bg-slate-100 dark:bg-slate-800 p-0.5 text-xs font-semibold">
                    <button
                        v-for="option in SOURCES"
                        :key="option.value"
                        type="button"
                        class="rounded-lg px-3 py-1.5 transition"
                        :class="sourceFilter === option.value ? 'bg-white dark:bg-slate-900 text-slate-900 dark:text-white shadow-xs font-bold' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white'"
                        @click="sourceFilter = option.value"
                    >
                        {{ option.label }}
                    </button>
                </div>
                <input
                    v-model.trim="search"
                    type="search"
                    placeholder="بحث برقم المرجع أو الاسم..."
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

            <!-- Simple Mode: Modern Cards View -->
            <div v-if="isSimple" class="p-4">
                <div v-if="loading && !items.length" class="py-12 text-center text-xs font-semibold text-slate-400">
                    جارٍ التحميل...
                </div>
                <div v-else-if="!items.length" class="py-12 text-center text-xs font-semibold text-slate-400">
                    لا توجد سندات مطابقة
                </div>
                <div v-else class="grid gap-3.5 sm:grid-cols-2 lg:grid-cols-3">
                    <div
                        v-for="row in items"
                        :key="row.id"
                        class="group relative flex flex-col justify-between rounded-xl border border-slate-200/80 dark:border-slate-800 bg-slate-50/40 dark:bg-slate-800/40 p-4 transition hover:border-blue-400 dark:hover:border-blue-600 hover:bg-white dark:hover:bg-slate-850 hover:shadow-xs"
                    >
                        <div>
                            <!-- Header -->
                            <div class="flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2">
                                    <span class="font-mono text-xs font-bold text-slate-900 dark:text-white" dir="ltr">
                                        {{ row.reference_no || `مسودة#${row.id}` }}
                                    </span>
                                    <span
                                        v-if="row.is_repair"
                                        class="rounded-md bg-violet-100 dark:bg-violet-950/80 px-1.5 py-0.5 text-[10px] font-bold text-violet-700 dark:text-violet-300"
                                    >
                                        صيانة
                                    </span>
                                </div>
                                <StatusBadge :status="row.status" />
                            </div>

                            <!-- Party and method -->
                            <div class="mt-3 flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <p class="truncate text-xs font-bold text-slate-800 dark:text-slate-200">
                                        {{ partyName(row) || 'طرف نقدي عام' }}
                                    </p>
                                    <p v-if="row.repair" class="mt-0.5 truncate text-[11px] text-slate-500 dark:text-slate-400">
                                        {{ row.repair.receipt_no }}<template v-if="row.repair.device"> · {{ row.repair.device }}</template>
                                    </p>
                                </div>
                                <span class="rounded-lg bg-slate-100 dark:bg-slate-800 px-2 py-0.5 text-[11px] font-semibold text-slate-600 dark:text-slate-400">
                                    {{ methodLabel(row.payment_method) }}
                                </span>
                            </div>

                            <!-- Amount -->
                            <div class="mt-3.5 flex items-baseline justify-between border-t border-slate-100 dark:border-slate-800/80 pt-3">
                                <span class="font-mono text-[11px] text-slate-400 dark:text-slate-500" dir="ltr">
                                    {{ row.payment_date }}
                                </span>
                                <div class="text-left">
                                    <span
                                        class="text-base font-black tabular-nums"
                                        :class="isIncoming ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-900 dark:text-white'"
                                    >
                                        {{ isIncoming ? '+' : '−' }}{{ formatMoney(row.amount) }}
                                    </span>
                                    <ForeignAmount :row="row" class="block text-[11px] text-slate-500" />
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
                                    kind="payment"
                                    title="طباعة السند"
                                    :load="(paper) => documentsApi.paymentReceipt(row.id, paper)"
                                />
                                <RouterLink
                                    v-if="row.repair"
                                    :to="{ name: 'repairs', query: { search: row.repair.receipt_no } }"
                                    class="text-violet-600 dark:text-violet-400 hover:underline"
                                >
                                    البلاغ
                                </RouterLink>
                            </div>

                            <div class="flex items-center gap-2">
                                <RouterLink
                                    v-if="row.status === 'DRAFT'"
                                    :to="{ name: 'payments.edit', params: { id: row.id } }"
                                    class="text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white"
                                >
                                    تعديل
                                </RouterLink>
                                <button
                                    v-if="row.status === 'DRAFT' && can('payments.confirm')"
                                    type="button"
                                    class="rounded-md bg-emerald-600 px-2 py-0.5 text-[11px] text-white hover:bg-emerald-700"
                                    @click="post(row)"
                                >
                                    اعتماد
                                </button>
                                <button
                                    v-if="row.status === 'POSTED' && can('payments.cancel')"
                                    type="button"
                                    class="text-orange-600 hover:underline"
                                    @click="cancel(row)"
                                >
                                    إلغاء
                                </button>
                                <button
                                    v-if="row.status === 'DRAFT' && can('payments.create')"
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
                            <th class="px-4 py-3">رقم الدفعة</th>
                            <th class="px-4 py-3">{{ isIncoming ? 'العميل' : 'المورد' }}</th>
                            <th class="px-4 py-3">الطريقة</th>
                            <th class="px-4 py-3">التاريخ</th>
                            <th class="px-3 py-3 text-left">المبلغ</th>
                            <th class="px-4 py-3">الحالة</th>
                            <th class="px-4 py-3">إجراءات</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        <tr v-if="loading && !items.length" class="text-slate-400"><td colspan="7" class="px-4 py-8 text-center">جارٍ التحميل...</td></tr>
                        <tr v-else-if="!items.length" class="text-slate-400"><td colspan="7" class="px-4 py-8 text-center">لا توجد نتائج</td></tr>
                        <tr v-for="row in items" :key="row.id" class="transition hover:bg-slate-50 dark:hover:bg-slate-800/40"
                            :class="posting?.id === row.id ? 'bg-emerald-50/70 dark:bg-emerald-950/40' : ''">
                            <td class="px-4 py-3">
                                <span class="font-semibold text-slate-900 dark:text-white" dir="ltr">{{ row.reference_no || `مسودة#${row.id}` }}</span>
                                <span v-if="row.is_repair"
                                    class="ms-2 rounded bg-violet-100 dark:bg-violet-950/80 px-1.5 py-0.5 text-[11px] font-semibold text-violet-700 dark:text-violet-300">صيانة</span>
                            </td>
                            <td class="px-4 py-3 text-slate-600 dark:text-slate-300">
                                {{ partyName(row) }}
                                <span v-if="row.repair" class="block text-xs text-slate-400">
                                    {{ row.repair.receipt_no }}<template v-if="row.repair.device"> · {{ row.repair.device }}</template>
                                </span>
                            </td>
                            <td class="px-4 py-3 text-slate-600 dark:text-slate-300">{{ methodLabel(row.payment_method) }}</td>
                            <td class="px-4 py-3 text-slate-600 dark:text-slate-300" dir="ltr">{{ row.payment_date }}</td>
                            <td class="px-3 py-3 text-left font-semibold text-slate-900 dark:text-white">{{ formatMoney(row.amount) }}<ForeignAmount :row="row" /></td>
                            <td class="px-4 py-3"><StatusBadge :status="row.status" /></td>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-2 whitespace-nowrap">
                                    <button class="text-slate-500 hover:text-slate-900 dark:hover:text-white" @click="openDetail(row)">عرض</button>
                                    <PrintButton kind="payment" title="طباعة السند" :load="(paper) => documentsApi.paymentReceipt(row.id, paper)" />
                                    <RouterLink v-if="row.repair" :to="{ name: 'repairs', query: { search: row.repair.receipt_no } }"
                                        class="text-violet-600 dark:text-violet-400 hover:underline">البلاغ</RouterLink>
                                    <RouterLink v-if="row.status === 'DRAFT'" :to="{ name: 'payments.edit', params: { id: row.id } }"
                                        class="text-slate-500 hover:text-slate-900 dark:hover:text-white">تعديل</RouterLink>
                                    <button v-if="row.status === 'DRAFT' && can('payments.confirm')"
                                        class="rounded-md bg-emerald-50 dark:bg-emerald-950/60 px-2 py-1 font-medium text-emerald-700 dark:text-emerald-300 transition hover:bg-emerald-100"
                                        @click="post(row)">اعتماد</button>
                                    <button v-if="row.status === 'POSTED' && can('payments.cancel')"
                                        class="text-orange-600 hover:underline" @click="cancel(row)">إلغاء</button>
                                    <button v-if="row.status === 'DRAFT' && can('payments.create')"
                                        class="text-red-500 hover:underline" @click="remove(row)">حذف</button>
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
                unit="سند"
                @more="loadMore"
            />
        </div>

        <BaseModal :open="detail?.id" :title="`الدفعة ${detail?.reference_no || ''}`" @close="detail = null">
            <div v-if="detail">
                <dl class="grid grid-cols-2 gap-3 text-sm">
                    <div><dt class="text-slate-500">{{ isIncoming ? 'العميل' : 'المورد' }}</dt><dd class="font-medium">{{ partyName(detail) }}</dd></div>
                    <div><dt class="text-slate-500">التاريخ</dt><dd dir="ltr">{{ detail.payment_date }}</dd></div>
                    <div><dt class="text-slate-500">الطريقة</dt><dd>{{ methodLabel(detail.payment_method) }}</dd></div>
                    <div><dt class="text-slate-500">المبلغ</dt><dd class="font-bold">{{ formatMoney(detail.amount) }} {{ CURRENCY }}<ForeignAmount :row="detail" /></dd></div>
                    <div v-if="detail.repair"><dt class="text-slate-500">بلاغ الصيانة</dt><dd class="font-medium" dir="ltr">{{ detail.repair.receipt_no }}</dd></div>
                    <div v-if="detail.repair?.device"><dt class="text-slate-500">الجهاز</dt><dd>{{ detail.repair.device }}</dd></div>
                </dl>
                <div v-if="detail.cancellation_reason" class="mt-3 rounded bg-orange-50 px-3 py-2 text-sm text-orange-700">
                    سبب الإلغاء: {{ detail.cancellation_reason }}
                </div>
                <div v-if="detail.notes" class="mt-3 text-sm text-slate-600">ملاحظات: {{ detail.notes }}</div>
                <h3 class="mt-4 mb-2 text-sm font-bold text-slate-900">التخصيص على الفواتير</h3>
                <div class="overflow-x-auto">
                <table class="w-full min-w-[420px] text-right text-sm">
                    <thead class="bg-slate-50 text-xs font-semibold text-slate-500">
                        <tr><th class="px-3 py-2">الفاتورة</th><th class="px-3 py-2">التاريخ</th><th class="px-3 py-2 text-left">المبلغ المخصص</th><th class="px-3 py-2 text-left">المتبقي</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="a in (detail.allocations || [])" :key="a.id">
                            <td class="px-3 py-2 font-medium" dir="ltr">{{ a.invoice_no }}</td>
                            <td class="px-3 py-2" dir="ltr">{{ a.invoice_date }}</td>
                            <td class="px-3 py-2 text-left font-semibold">{{ formatMoney(a.amount) }}</td>
                            <td class="px-3 py-2 text-left">{{ formatMoney(a.remaining) }}</td>
                        </tr>
                    </tbody>
                </table>
                </div>
            </div>
        </BaseModal>

        <PaymentPostModal
            :open="Boolean(posting)"
            :payment="posting"
            @close="posting = null"
            @posted="onPosted"
            @stale="posting = null; fetchData({ keep: true })"
        />
    </div>
</template>

<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import { RouterLink, useRoute } from 'vue-router';
import { documentsApi, paymentsApi } from '../../services/api';
import { usePermissions } from '../../composables/usePermissions';
import { useToast } from '../../composables/useToast';
import { confirm } from '../../composables/useConfirm';
import { apiMessage, formatMoney } from '../../utils/format';
import { paymentMethodLabel } from '../../constants/paymentMethods';
import BaseModal from '../../components/ui/BaseModal.vue';
import PaymentPostModal from '../../components/payments/PaymentPostModal.vue';
import StatusBadge from '../../components/ui/StatusBadge.vue';
import ForeignAmount from '../../components/ui/ForeignAmount.vue';
import { BASE_SYMBOL } from '../../constants/currency';
import PrintButton from '../../components/ui/PrintButton.vue';
import DisplayModeToggle from '../../components/ui/DisplayModeToggle.vue';
import { useInfiniteList } from '../../composables/useInfiniteList';
import { useDisplayMode } from '../../composables/useDisplayMode';
import InfiniteScrollFooter from '../../components/ui/InfiniteScrollFooter.vue';
import { onOfflineSynced } from '../../composables/useOffline';

const { isSimple, isDetailed } = useDisplayMode();
const { can } = usePermissions();
const toast = useToast();
const route = useRoute();
const CURRENCY = BASE_SYMBOL;
const { items, meta, loading, loadingMore, moreError, hasMore, reload: fetchData, loadMore } = useInfiniteList({
    fetch: (page, perPage) => paymentsApi.index({
        payment_type: paymentType.value,
        search: search.value || undefined,
        status: statusFilter.value || undefined,
        source: isIncoming.value ? (sourceFilter.value || undefined) : undefined,
        from: from.value || undefined,
        to: to.value || undefined,
        page,
        per_page: perPage,
    }),
    onError: (e) => toast.error(apiMessage(e, 'تعذّر تحميل القائمة')),
});
const search = ref('');
const statusFilter = ref('');
const sourceFilter = ref('');
const from = ref('');
const to = ref('');
const detail = ref(null);
const posting = ref(null);
let t = null;

const paymentType = computed(() => (route.query.type === 'SUPPLIER' ? 'SUPPLIER' : 'CUSTOMER'));
const isIncoming = computed(() => paymentType.value === 'CUSTOMER');

const totalPaymentsAmount = computed(() =>
    items.value.reduce((sum, row) => sum + (Number(row.amount) || 0), 0)
);
const postedCount = computed(() =>
    items.value.filter((row) => row.status === 'POSTED').length
);
const draftCount = computed(() =>
    items.value.filter((row) => row.status === 'DRAFT').length
);

const SOURCES = [
    { value: '', label: 'الكل' },
    { value: 'DIRECT', label: 'الصندوق' },
    { value: 'REPAIR', label: 'صيانة' },
];

// A supplier has no repairs, so the filter would silently empty the list.
watch(paymentType, () => { sourceFilter.value = ''; });

function segCls(active) {
    return active
        ? 'rounded-md bg-blue-600 px-3 py-1.5 text-sm font-medium text-white'
        : 'rounded-md px-3 py-1.5 text-sm font-medium text-slate-500 hover:text-slate-800';
}

function partyName(row) {
    return isIncoming.value ? row.customer?.name : row.supplier?.name;
}

function methodLabel(m) {
    return paymentMethodLabel(m);
}

watch([paymentType, search, statusFilter, sourceFilter, from, to], () => {
    clearTimeout(t);
    t = setTimeout(() => fetchData(), 350);
});


async function openDetail(row) {
    try {
        const d = await paymentsApi.show(row.id);
        detail.value = d.data;
    } catch { /* ignore */ }
}

/**
 * الاعتماد قرار لا يُتراجع عنه إلا بإلغاء مُعلَّل، فالسؤال يعرض ما سيقع فعلاً:
 * المبلغ والطرف، والفواتير التي تتسدّد ومتبقّي كلٍّ منها بعد الاعتماد، وما
 * يبقى رصيداً على الحساب. `confirm()` الأصلي لا يسع شيئاً من هذا.
 */
function post(row) {
    posting.value = row;
}

function onPosted(payment) {
    posting.value = null;
    toast.success(
        payment?.reference_no
            ? `تم اعتماد الدفعة ${payment.reference_no}`
            : 'تم اعتماد الدفعة'
    );
    fetchData({ keep: true });
}

async function cancel(row) {
    const reason = prompt('سبب الإلغاء (إلزامي):');
    if (reason === null) return;
    if (reason.trim().length < 3) { toast.error('الإلغاء يتطلب سببًا واضحًا.'); return; }
    try {
        await paymentsApi.cancel(row.id, { reason: reason.trim() });
        toast.success('تم إلغاء الدفعة');
        fetchData({ keep: true });
    } catch (e) {
        toast.error(apiMessage(e, 'تعذّر الإلغاء'));
    }
}

async function remove(row) {
    const ok = await confirm({
        title: 'حذف مسودة الدفعة؟',
        message: `تُحذف مسودة ${partyName(row) || 'الدفعة'} نهائياً ولا يمكن استرجاعها.`,
        detail: `${formatMoney(row.amount)} ${CURRENCY} · ${methodLabel(row.payment_method)} · ${row.payment_date}`,
        confirmLabel: 'حذف نهائي',
        tone: 'danger',
    });
    if (!ok) return;
    try {
        await paymentsApi.destroy(row.id);
        toast.success('تم حذف المسودة');
        fetchData({ keep: true });
    } catch (e) {
        toast.error(apiMessage(e, 'تعذّر الحذف'));
    }
}

onOfflineSynced(({ kinds }) => {
    if (kinds.includes('payment')) fetchData();
});

onMounted(fetchData);
</script>