<template>
    <div class="space-y-5">
        <!-- Header -->
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-bold text-slate-900 dark:text-white">فواتير البيع</h1>
                <p class="text-sm text-slate-500 dark:text-slate-400">مبيعات الخدمات والمواد للعملاء، وفواتير تسوية الصيانة</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <DisplayModeToggle />
                <RouterLink
                    v-if="can('sales.create')"
                    :to="{ name: 'sales.create' }"
                    class="inline-flex items-center gap-1.5 rounded-xl bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700 active:scale-[0.98]"
                >
                    <span class="text-base leading-none">＋</span>
                    <span>فاتورة بيع جديدة</span>
                </RouterLink>
            </div>
        </div>

        <!-- Quick Summary Cards (Simple Mode) -->
        <div v-if="isSimple && items.length" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <div class="rounded-2xl border border-blue-100 dark:border-blue-900/30 bg-white dark:bg-slate-900 p-4 shadow-2xs">
                <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">إجمالي المبيعات بالقائمة</span>
                <p class="mt-1 text-2xl font-black tabular-nums text-slate-900 dark:text-white">{{ formatMoney(totalSalesAmount) }}</p>
                <span class="text-[11px] text-blue-600 dark:text-blue-400">{{ items.length }} فاتورة معروضة</span>
            </div>
            <div class="rounded-2xl border border-emerald-100 dark:border-emerald-900/30 bg-white dark:bg-slate-900 p-4 shadow-2xs">
                <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">المعتمدة والمرحّلة</span>
                <p class="mt-1 text-2xl font-black tabular-nums text-emerald-600 dark:text-emerald-400">{{ postedCount }}</p>
                <span class="text-[11px] text-slate-500 dark:text-slate-400">فواتير نهائية في الدفاتر</span>
            </div>
            <div class="rounded-2xl border border-amber-100 dark:border-amber-900/30 bg-white dark:bg-slate-900 p-4 shadow-2xs">
                <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">المتبقي ذمم غير مسددة</span>
                <p class="mt-1 text-2xl font-black tabular-nums text-amber-600 dark:text-amber-400">{{ formatMoney(totalRemainingAmount) }}</p>
                <span class="text-[11px] text-amber-700 dark:text-amber-300">مستحقات بانتظار التحصيل</span>
            </div>
            <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-4 shadow-2xs">
                <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">المسودات المعلقة</span>
                <p class="mt-1 text-2xl font-black tabular-nums text-slate-700 dark:text-slate-300">{{ draftCount }}</p>
                <span class="text-[11px] text-slate-500 dark:text-slate-400">فواتير تحتاج ترحيل</span>
            </div>
        </div>

        <div class="overflow-hidden rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-sm">
            <!-- Filter Bar -->
            <div class="flex flex-wrap items-center gap-3 border-b border-slate-200 dark:border-slate-800 p-4">
                <div class="flex rounded-xl bg-slate-100 dark:bg-slate-800 p-0.5 text-xs font-semibold">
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
                    placeholder="بحث برقم الفاتورة أو اسم العميل..."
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
                    لا توجد فواتير مطابقة
                </div>
                <div v-else class="grid gap-3.5 sm:grid-cols-2 lg:grid-cols-3">
                    <div
                        v-for="row in items"
                        :key="row.id"
                        class="group relative flex flex-col justify-between rounded-xl border border-slate-200/80 dark:border-slate-800 bg-slate-50/40 dark:bg-slate-800/40 p-4 transition hover:border-blue-400 dark:hover:border-blue-600 hover:bg-white dark:hover:bg-slate-850 hover:shadow-xs"
                    >
                        <div>
                            <!-- Card Header -->
                            <div class="flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2">
                                    <span class="font-mono text-xs font-bold text-slate-900 dark:text-white" dir="ltr">
                                        {{ row.invoice_no || `مسودة#${row.id}` }}
                                    </span>
                                    <span
                                        v-if="row.is_repair"
                                        class="rounded-md bg-violet-100 dark:bg-violet-950/80 px-1.5 py-0.5 text-[10px] font-bold text-violet-700 dark:text-violet-300"
                                    >
                                        صيانة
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

                            <!-- Customer info & date -->
                            <div class="mt-3 flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <p class="truncate text-xs font-bold text-slate-800 dark:text-slate-200">
                                        {{ row.customer?.name || 'عميل نقدي عام' }}
                                    </p>
                                    <p v-if="row.repair" class="mt-0.5 truncate text-[11px] text-slate-500 dark:text-slate-400">
                                        {{ row.repair.receipt_no }}<template v-if="row.repair.device"> · {{ row.repair.device }}</template>
                                    </p>
                                </div>
                                <span class="shrink-0 font-mono text-[11px] text-slate-400 dark:text-slate-500" dir="ltr">
                                    {{ row.invoice_date }}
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
                                    :load="(paper) => documentsApi.salesInvoice(row.id, paper)"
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
                                    :to="{ name: 'sales.edit', params: { id: row.id } }"
                                    class="text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white"
                                >
                                    تعديل
                                </RouterLink>
                                <button
                                    v-if="row.status === 'DRAFT' && can('sales.post')"
                                    type="button"
                                    class="rounded-md bg-emerald-600 px-2 py-0.5 text-[11px] text-white hover:bg-emerald-700"
                                    @click="post(row)"
                                >
                                    ترحيل
                                </button>
                                <button
                                    v-if="row.status === 'POSTED' && can('sales.return') && !row.is_repair"
                                    type="button"
                                    class="text-orange-600 dark:text-orange-400 hover:underline"
                                    @click="returnFor = row"
                                >
                                    إرجاع
                                </button>
                                <button
                                    v-if="row.status === 'POSTED' && can('sales.cancel')"
                                    type="button"
                                    class="text-red-500 hover:underline"
                                    @click="cancel(row)"
                                >
                                    إلغاء
                                </button>
                                <button
                                    v-if="row.status === 'DRAFT' && can('sales.delete')"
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
                            <th class="px-4 py-3">العميل</th>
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
                        <tr v-for="row in items" :key="row.id" class="hover:bg-slate-50 dark:hover:bg-slate-800/40">
                            <td class="px-4 py-3">
                                <span class="font-semibold text-slate-900 dark:text-white" dir="ltr">{{ row.invoice_no || `مسودة#${row.id}` }}</span>
                                <span v-if="row.is_repair"
                                    class="ms-2 rounded bg-violet-100 dark:bg-violet-950/80 px-1.5 py-0.5 text-[11px] font-semibold text-violet-700 dark:text-violet-300">صيانة</span>
                                <span v-if="row.active_returns_count" class="ms-2 rounded bg-orange-100 dark:bg-orange-950/80 px-1.5 py-0.5 text-[11px] font-semibold text-orange-700 dark:text-orange-300" :title="`عليها ${row.active_returns_count} مرتجع`">مرتجع</span>
                            </td>
                            <td class="px-4 py-3 text-slate-600 dark:text-slate-300">
                                {{ row.customer?.name || '—' }}
                                <span v-if="row.repair" class="block text-xs text-slate-400">
                                    {{ row.repair.receipt_no }}<template v-if="row.repair.device"> · {{ row.repair.device }}</template>
                                </span>
                            </td>
                            <td class="px-4 py-3 text-slate-600 dark:text-slate-300" dir="ltr">{{ row.invoice_date }}</td>
                            <td class="px-4 py-3 text-left font-semibold text-slate-900 dark:text-white">
                                {{ formatMoney(row.total) }}
                                <InvoiceCurrencyTotal :invoice="row" />
                            </td>
                            <td class="px-4 py-3 text-left text-slate-700 dark:text-slate-300">{{ formatMoney(row.remaining) }}</td>
                            <td class="px-4 py-3"><StatusBadge :status="row.status" /></td>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-2 whitespace-nowrap">
                                    <button class="text-slate-500 hover:text-slate-900 dark:hover:text-white" @click="openDetail(row)">عرض</button>
                                    <PrintButton kind="invoice" title="طباعة الفاتورة" :load="(paper) => documentsApi.salesInvoice(row.id, paper)" />
                                    <RouterLink v-if="row.repair" :to="{ name: 'repairs', query: { search: row.repair.receipt_no } }"
                                        class="text-violet-600 dark:text-violet-400 hover:underline">البلاغ</RouterLink>
                                    <RouterLink v-if="row.status === 'DRAFT'" :to="{ name: 'sales.edit', params: { id: row.id } }"
                                        class="text-slate-500 hover:text-slate-900 dark:hover:text-white">تعديل</RouterLink>
                                    <button v-if="row.status === 'DRAFT' && can('sales.post')"
                                        class="text-emerald-600 hover:text-emerald-800" @click="post(row)">ترحيل</button>
                                    <button v-if="row.status === 'POSTED' && can('sales.return') && !row.is_repair"
                                        class="text-sky-600 hover:text-sky-800" title="تسجيل مرتجع من هذه الفاتورة" @click="returnFor = row">إرجاع</button>
                                    <button v-if="row.status === 'POSTED' && can('sales.cancel')"
                                        class="text-orange-600 hover:text-orange-800" @click="cancel(row)">إلغاء</button>
                                    <button v-if="row.status === 'DRAFT' && can('sales.delete')"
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

        <BaseModal :open="detail?.id" :title="`${detail?.is_repair ? 'فاتورة الصيانة' : 'فاتورة البيع'} ${detail?.invoice_no || ''}`" @close="detail = null">
            <div v-if="detail">
                <dl class="grid grid-cols-2 gap-3 text-sm">
                    <div><dt class="text-slate-500">العميل</dt><dd class="font-medium">{{ detail.customer?.name }}</dd></div>
                    <div><dt class="text-slate-500">التاريخ</dt><dd dir="ltr">{{ detail.invoice_date }}</dd></div>
                    <div v-if="detail.repair"><dt class="text-slate-500">إيصال الاستلام</dt><dd class="font-medium" dir="ltr">{{ detail.repair.receipt_no }}</dd></div>
                    <div v-if="detail.repair?.device"><dt class="text-slate-500">الجهاز</dt><dd>{{ detail.repair.device }}</dd></div>
                    <div><dt class="text-slate-500">المجموع الفرعي</dt><dd>{{ formatMoney(detail.subtotal) }}</dd></div>
                    <div><dt class="text-slate-500">الخصم</dt><dd>{{ formatMoney(detail.discount_amount) }}</dd></div>
                    <div><dt class="text-slate-500">الإجمالي</dt><dd class="font-bold">{{ formatMoney(detail.total) }}<InvoiceCurrencyTotal :invoice="detail" /></dd></div>
                    <div><dt class="text-slate-500">المتبقي</dt><dd>{{ formatMoney(detail.remaining) }}</dd></div>
                </dl>
                <!-- المرتجعات على الفاتورة: الإجمالي لا يتغيّر بها، فمن دون هذا يبدو
                     المتبقّي أقلّ من «الإجمالي − المدفوع» بلا تفسير. -->
                <div v-if="detail.returns?.length || (detail.status === 'POSTED' && can('sales.return') && !detail.is_repair)"
                    class="mt-4 rounded-xl border border-slate-200">
                    <div class="flex items-center justify-between gap-2 border-b border-slate-200 bg-slate-50 px-3 py-2">
                        <p class="text-xs font-semibold text-slate-600">
                            المرتجعات
                            <span v-if="activeReturnsTotal > 0" class="ms-1 text-orange-600">· {{ formatMoney(activeReturnsTotal) }}</span>
                        </p>
                        <button v-if="detail.status === 'POSTED' && can('sales.return') && !detail.is_repair" type="button"
                            class="rounded-md bg-orange-600 px-2.5 py-1 text-xs font-semibold text-white transition hover:bg-orange-700"
                            @click="returnFor = detail">+ تسجيل مرتجع</button>
                    </div>
                    <p v-if="!detail.returns?.length" class="px-3 py-3 text-xs text-slate-400">لا مرتجعات على هذه الفاتورة.</p>
                    <ul v-else class="divide-y divide-slate-100">
                        <li v-for="r in detail.returns" :key="r.id" class="flex items-center justify-between gap-3 px-3 py-2 text-xs">
                            <RouterLink :to="{ name: 'sales-returns', query: { search: r.return_no } }" class="flex min-w-0 items-center gap-2 hover:underline">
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
                <table class="w-full min-w-[480px] text-right text-sm">
                    <thead class="bg-slate-50 text-xs font-semibold text-slate-500">
                        <tr><th class="px-3 py-2">النوع</th><th class="px-3 py-2">العنصر</th><th class="px-3 py-2">الكمية</th><th class="px-3 py-2">السعر</th><th class="px-3 py-2 text-left">الإجمالي</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="l in (detail.items || [])" :key="l.id">
                            <td class="px-3 py-2">
                                <span class="rounded px-1.5 py-0.5 text-[11px] font-semibold"
                                    :class="l.line_type === 'SERVICE' ? 'bg-sky-100 text-sky-700' : 'bg-amber-100 text-amber-700'">
                                    {{ l.line_type === 'SERVICE' ? 'خدمة' : 'مادة' }}
                                </span>
                            </td>
                            <td class="px-3 py-2">{{ l.service?.name || l.material?.name || `#${l.service_id ?? l.material_id}` }}</td>
                            <td class="px-3 py-2">{{ l.quantity }}</td>
                            <td class="px-3 py-2">{{ formatMoney(l.unit_price) }}</td>
                            <td class="px-3 py-2 text-left font-medium">{{ formatMoney(l.line_total) }}</td>
                        </tr>
                    </tbody>
                </table>
                </div>
            </div>
        </BaseModal>

        <ReturnModal :open="Boolean(returnFor)" kind="sales" :invoice="returnFor"
            @close="returnFor = null" @saved="onReturnSaved" />
    </div>
</template>

<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import { RouterLink } from 'vue-router';
import { documentsApi, salesApi } from '../../services/api';
import { useAuthStore } from '../../stores/auth';
import { usePermissions } from '../../composables/usePermissions';
import BaseModal from '../../components/ui/BaseModal.vue';
import InvoiceCurrencyTotal from '../../components/ui/InvoiceCurrencyTotal.vue';
import ReturnModal from '../../components/returns/ReturnModal.vue';
import StatusBadge from '../../components/ui/StatusBadge.vue';
import PrintButton from '../../components/ui/PrintButton.vue';
import DisplayModeToggle from '../../components/ui/DisplayModeToggle.vue';
import { useInfiniteList } from '../../composables/useInfiniteList';
import { useDisplayMode } from '../../composables/useDisplayMode';
import InfiniteScrollFooter from '../../components/ui/InfiniteScrollFooter.vue';
import { BASE_SYMBOL } from '../../constants/currency';
import { apiMessage } from '../../utils/format';
import { useToast } from '../../composables/useToast';

const { isSimple, isDetailed } = useDisplayMode();
const { can } = usePermissions();
const toast = useToast();
const auth = useAuthStore();
const { items, meta, loading, loadingMore, moreError, hasMore, reload: fetchData, loadMore } = useInfiniteList({
    fetch: (page, perPage) => salesApi.index({
        search: search.value || undefined,
        status: statusFilter.value || undefined,
        source: sourceFilter.value || undefined,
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
const returnFor = ref(null);

const totalSalesAmount = computed(() =>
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

function onReturnSaved(data) {
    returnFor.value = null;
    toast.success(data?.message || 'تم تسجيل المرتجع.');
    if (detail.value) openDetail(detail.value);
    fetchData({ keep: true });
}
let t = null;

const SOURCES = [
    { value: '', label: 'الكل' },
    { value: 'SALES', label: 'مبيعات' },
    { value: 'REPAIR', label: 'صيانة' },
];

watch([search, statusFilter, sourceFilter, from, to], () => {
    clearTimeout(t);
    t = setTimeout(() => fetchData(), 350);
});


async function openDetail(row) {
    try {
        const d = await salesApi.show(row.id);
        detail.value = d.data;
    } catch { /* ignore */ }
}

async function post(row) {
    if (!confirm(`تأكيد ترحيل فاتورة البيع؟ سيتم ترقيمها وخصم المخزون وتقييد ذمّة العميل.`)) return;
    try {
        await salesApi.post(row.id);
        fetchData({ keep: true });
    } catch (e) {
        alert(e.response?.data?.message || 'تعذّر الترحيل');
    }
}

async function cancel(row) {
    const reason = prompt('سبب الإلغاء (إلزامي):');
    if (!reason || reason.trim().length < 3) { alert('الإلغاء يتطلب سببًا واضحًا.'); return; }
    try {
        await salesApi.cancel(row.id, { reason: reason.trim() });
        fetchData({ keep: true });
    } catch (e) {
        alert(e.response?.data?.message || 'تعذّر الإلغاء');
    }
}

async function remove(row) {
    if (!confirm('حذف المسودة نهائيًا؟')) return;
    try {
        await salesApi.destroy(row.id);
        fetchData({ keep: true });
    } catch (e) {
        alert(e.response?.data?.message || 'تعذّر الحذف');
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