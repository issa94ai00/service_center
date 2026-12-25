<template>
    <div class="space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-bold text-slate-900 dark:text-white">المواد</h1>
                <p class="text-sm text-slate-500 dark:text-slate-400">مواد العمل والمخزون</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <DisplayModeToggle />
                <button
                    v-if="can('materials.create')"
                    type="button"
                    class="inline-flex items-center gap-1.5 rounded-xl bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700 active:scale-[0.98]"
                    @click="openCreate"
                >
                    <span class="text-base leading-none">＋</span>
                    <span>مادة جديدة</span>
                </button>
            </div>
        </div>

        <div class="overflow-hidden rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-sm">
            <div class="flex flex-wrap items-center gap-3 border-b border-slate-200 dark:border-slate-800 p-4">
                <ArchiveTabs v-model="view" :archived-count="archivedCount" />
                <input v-model.trim="search" type="search" placeholder="بحث بالاسم أو SKU..."
                    class="w-full max-w-sm rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 text-sm text-slate-900 dark:text-white placeholder-slate-400 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100 dark:focus:ring-blue-900/40" />
                <select v-model="categoryFilter"
                    class="rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 text-sm text-slate-900 dark:text-white focus:border-blue-500 focus:outline-none">
                    <option value="">كل الأصناف</option>
                    <option v-for="c in categories" :key="c.id" :value="c.id">{{ c.name }}</option>
                </select>
                <label v-if="!archivedView" class="flex items-center gap-2 text-sm text-slate-700 dark:text-slate-300">
                    <input v-model="lowOnly" type="checkbox" class="h-4 w-4 accent-red-600 rounded" />
                    تحت الحد الأدنى فقط
                </label>
            </div>
            <p v-if="archivedView" class="border-b border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-800/50 px-4 py-2.5 text-xs text-slate-500 dark:text-slate-400">
                المواد المؤرشفة لا تظهر في الفواتير الجديدة ولا عند مسح الباركود، وتبقى في الفواتير السابقة والتقارير.
                الحذف النهائي متاح فقط لما لم يُستخدم قط.
            </p>

            <!-- Simple Mode: Modern Material Cards -->
            <div v-if="isSimple" class="p-4">
                <div v-if="loading && !items.length" class="py-12 text-center text-xs font-semibold text-slate-400">
                    جارٍ التحميل...
                </div>
                <div v-else-if="!items.length" class="py-12 text-center text-xs font-semibold text-slate-400">
                    <template v-if="archivedView && !search && !categoryFilter">
                        <p class="text-2xl" aria-hidden="true">🗄️</p>
                        <p class="mt-1 font-medium text-slate-600 dark:text-slate-300">الأرشيف فارغ</p>
                        <p class="mt-0.5 text-xs">المواد التي تؤرشفها تظهر هنا، ويمكن استعادتها في أي وقت.</p>
                    </template>
                    <template v-else>لا توجد نتائج</template>
                </div>
                <div v-else class="grid gap-3.5 sm:grid-cols-2 lg:grid-cols-3">
                    <div
                        v-for="row in items"
                        :key="row.id"
                        class="group relative flex flex-col justify-between rounded-xl border border-slate-200/80 dark:border-slate-800 bg-slate-50/40 dark:bg-slate-800/40 p-4 transition hover:border-blue-400 dark:hover:border-blue-600 hover:bg-white dark:hover:bg-slate-850 hover:shadow-xs"
                    >
                        <div>
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-mono text-xs font-bold text-slate-500 dark:text-slate-400" dir="ltr">
                                    {{ row.sku || '—' }}
                                </span>
                                <span
                                    v-if="row.is_low && !archivedView"
                                    class="rounded-md bg-amber-50 dark:bg-amber-950/80 px-2 py-0.5 text-[11px] font-bold text-amber-800 dark:text-amber-300"
                                >
                                    منخفض
                                </span>
                                <span
                                    v-else-if="archivedView"
                                    class="rounded-md bg-slate-200 dark:bg-slate-800 px-2 py-0.5 text-[11px] font-bold text-slate-600 dark:text-slate-400"
                                >
                                    مؤرشف
                                </span>
                                <span
                                    v-else
                                    class="rounded-md bg-emerald-50 dark:bg-emerald-950/80 px-2 py-0.5 text-[11px] font-bold text-emerald-700 dark:text-emerald-300"
                                >
                                    متوفر
                                </span>
                            </div>

                            <div class="mt-2.5">
                                <p class="text-sm font-bold text-slate-900 dark:text-white">{{ row.name }}</p>
                                <p v-if="row.category?.name" class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">{{ row.category.name }}</p>
                            </div>

                            <div class="mt-3 grid grid-cols-2 gap-2 rounded-lg bg-white/70 dark:bg-slate-900/60 p-2.5 text-xs border border-slate-100 dark:border-slate-800">
                                <div>
                                    <span class="text-[11px] text-slate-500 dark:text-slate-400">سعر البيع:</span>
                                    <p class="font-bold text-slate-900 dark:text-white tabular-nums">{{ formatMoney(row.sale_price) }}</p>
                                </div>
                                <div>
                                    <span class="text-[11px] text-slate-500 dark:text-slate-400">التكلفة:</span>
                                    <p class="font-medium text-slate-600 dark:text-slate-300 tabular-nums">{{ formatMoney(row.cost_price) }}</p>
                                </div>
                            </div>

                            <div class="mt-2.5 flex items-baseline justify-between pt-1">
                                <span class="text-xs text-slate-500 dark:text-slate-400">الرصيد:</span>
                                <span
                                    class="text-sm font-black tabular-nums"
                                    :class="row.is_low && !archivedView ? 'text-rose-600 dark:text-rose-400' : 'text-slate-900 dark:text-white'"
                                >
                                    {{ formatQty(row.stock_quantity) }} {{ row.unit?.name_ar || '' }}
                                </span>
                            </div>
                        </div>

                        <div class="mt-4 flex items-center justify-between gap-2 border-t border-slate-100 dark:border-slate-800/80 pt-2.5 text-xs font-semibold">
                            <span v-if="archivedView" class="text-[11px] text-slate-400" dir="ltr">
                                {{ formatDate(row.archived_at) }}
                            </span>
                            <span v-else></span>

                            <div v-if="!archivedView" class="flex items-center gap-3">
                                <button
                                    v-if="can('materials.edit')"
                                    type="button"
                                    class="text-blue-600 dark:text-blue-400 hover:underline"
                                    @click="openEdit(row)"
                                >
                                    تعديل
                                </button>
                                <button
                                    v-if="can('materials.delete')"
                                    type="button"
                                    class="text-slate-500 hover:text-amber-700 dark:text-slate-400 dark:hover:text-amber-400 disabled:opacity-40"
                                    :disabled="busyId === row.id"
                                    @click="archiveRow(row)"
                                >
                                    {{ busyId === row.id ? '...' : 'أرشفة' }}
                                </button>
                            </div>
                            <div v-else-if="can('materials.delete')" class="flex items-center gap-3">
                                <button
                                    type="button"
                                    class="font-medium text-blue-600 hover:text-blue-800 dark:text-blue-400 disabled:opacity-40"
                                    :disabled="busyId === row.id"
                                    @click="restore(row)"
                                >
                                    {{ busyId === row.id ? '...' : '↩ استعادة' }}
                                </button>
                                <button
                                    v-if="!row.is_referenced"
                                    type="button"
                                    class="text-rose-600 hover:text-rose-800 dark:text-rose-400 disabled:opacity-40"
                                    :disabled="busyId === row.id"
                                    @click="forceDelete(row)"
                                >
                                    حذف نهائي
                                </button>
                                <span v-else class="text-[11px] text-slate-400" title="لها فواتير أو حركات مخزنية">🔒 لها سجلّ</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Detailed Mode: Full Table -->
            <div v-else class="overflow-x-auto">
                <table class="w-full text-right text-sm">
                    <thead class="bg-slate-50 dark:bg-slate-800 text-xs font-semibold uppercase text-slate-500 dark:text-slate-400">
                        <tr>
                            <th class="px-4 py-3">الاسم</th>
                            <th class="px-4 py-3">SKU</th>
                            <th class="px-4 py-3">الصنف</th>
                            <th class="px-4 py-3">الوحدة</th>
                            <th class="px-4 py-3 text-left">التكلفة</th>
                            <th class="px-4 py-3 text-left">البيع</th>
                            <th class="px-4 py-3 text-left">الرصيد</th>
                            <th v-if="archivedView" class="px-4 py-3">أُرشفت</th>
                            <th class="px-4 py-3">إجراءات</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        <tr v-if="loading && !items.length" class="text-slate-400"><td :colspan="columns" class="px-4 py-8 text-center">جارٍ التحميل...</td></tr>
                        <tr v-else-if="!items.length" class="text-slate-400">
                            <td :colspan="columns" class="px-4 py-10 text-center">
                                <template v-if="archivedView && !search && !categoryFilter">
                                    <p class="text-2xl" aria-hidden="true">🗄️</p>
                                    <p class="mt-1 font-medium text-slate-600 dark:text-slate-300">الأرشيف فارغ</p>
                                    <p class="mt-0.5 text-xs">المواد التي تؤرشفها تظهر هنا، ويمكن استعادتها في أي وقت.</p>
                                </template>
                                <template v-else>لا توجد نتائج</template>
                            </td>
                        </tr>
                        <tr v-for="row in items" :key="row.id" :class="archivedView ? 'bg-slate-50/40 dark:bg-slate-800/40 text-slate-500' : 'hover:bg-slate-50 dark:hover:bg-slate-800/50'">
                            <td class="px-4 py-3 font-medium" :class="archivedView ? 'text-slate-600 dark:text-slate-300' : 'text-slate-900 dark:text-white'">
                                {{ row.name }}
                                <span v-if="row.is_low && !archivedView"
                                    class="ms-1 rounded-full bg-red-100 dark:bg-red-950/80 px-2 py-0.5 text-[10px] font-semibold text-red-700 dark:text-red-300">منخفض</span>
                            </td>
                            <td class="px-4 py-3 text-slate-600 dark:text-slate-400" dir="ltr">{{ row.sku }}</td>
                            <td class="px-4 py-3 text-slate-600 dark:text-slate-400">{{ row.category?.name || '—' }}</td>
                            <td class="px-4 py-3 text-slate-600 dark:text-slate-400">{{ row.unit?.name_ar || '—' }}</td>
                            <td class="px-4 py-3 text-left font-mono">{{ formatMoney(row.cost_price) }}</td>
                            <td class="px-4 py-3 text-left font-mono">{{ formatMoney(row.sale_price) }}</td>
                            <td class="px-4 py-3 text-left font-semibold" :class="{ 'text-red-600 dark:text-red-400': row.is_low && !archivedView }">
                                {{ formatQty(row.stock_quantity) }}
                            </td>
                            <td v-if="archivedView" class="whitespace-nowrap px-4 py-3 text-xs" dir="ltr">{{ formatDate(row.archived_at) }}</td>
                            <td class="px-4 py-3">
                                <div v-if="!archivedView" class="flex items-center gap-2">
                                    <button v-if="can('materials.edit')" class="text-blue-600 hover:text-blue-800 dark:text-blue-400" @click="openEdit(row)">تعديل</button>
                                    <button v-if="can('materials.delete')"
                                        class="text-slate-500 hover:text-amber-700 dark:text-slate-400 disabled:opacity-40"
                                        :disabled="busyId === row.id"
                                        title="إخفاء من القوائم والفواتير الجديدة — يمكن استعادتها"
                                        @click="archiveRow(row)">
                                        {{ busyId === row.id ? '...' : 'أرشفة' }}</button>
                                </div>
                                <div v-else-if="can('materials.delete')" class="flex items-center gap-3">
                                    <button class="font-medium text-blue-600 hover:text-blue-800 dark:text-blue-400 disabled:opacity-40"
                                        :disabled="busyId === row.id" @click="restore(row)">
                                        {{ busyId === row.id ? '...' : '↩ استعادة' }}</button>
                                    <button v-if="!row.is_referenced"
                                        class="text-red-500 hover:text-red-700 dark:text-red-400 disabled:opacity-40"
                                        :disabled="busyId === row.id" @click="forceDelete(row)">حذف نهائي</button>
                                    <span v-else class="cursor-help text-xs text-slate-400"
                                        title="لها فواتير أو حركات مخزنية، فتبقى في الأرشيف ليظل سجلها مقروءًا">🔒 لها سجلّ</span>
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
                unit="مادة"
                @more="loadMore"
            />
        </div>

        <BaseModal :open="modalOpen" :title="editing ? 'تعديل مادة' : 'مادة جديدة'" @close="modalOpen = false">
            <MaterialForm :material="editing" @close="modalOpen = false" @saved="onSaved" />
        </BaseModal>
    </div>
</template>

<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import { materialsApi, materialCategoriesApi } from '../../services/api';
import { useAuthStore } from '../../stores/auth';
import { usePermissions } from '../../composables/usePermissions';
import { formatDate } from '../../utils/format';
import { useCatalogArchive } from '../../composables/useCatalogArchive';
import ArchiveTabs from '../../components/ui/ArchiveTabs.vue';
import BaseModal from '../../components/ui/BaseModal.vue';
import MaterialForm from '../../components/forms/MaterialForm.vue';
import DisplayModeToggle from '../../components/ui/DisplayModeToggle.vue';
import { useInfiniteList } from '../../composables/useInfiniteList';
import InfiniteScrollFooter from '../../components/ui/InfiniteScrollFooter.vue';
import { apiMessage } from '../../utils/format';
import { useToast } from '../../composables/useToast';
import { useDisplayMode } from '../../composables/useDisplayMode';

const { isSimple, isDetailed } = useDisplayMode();
const { can } = usePermissions();
const toast = useToast();
const auth = useAuthStore();
const { items, meta, response, loading, loadingMore, moreError, hasMore, reload: fetchData, loadMore } = useInfiniteList({
    fetch: (page, perPage) => materialsApi.index({
        search: search.value || undefined,
        category_id: categoryFilter.value || undefined,
        low_stock: lowOnly.value && !archivedView.value ? 1 : undefined,
        status: archivedView.value ? 'archived' : undefined,
        page,
        per_page: perPage,
    }),
    onError: (e) => toast.error(apiMessage(e, 'تعذّر تحميل القائمة')),
});
const categories = ref([]);
const search = ref('');
const categoryFilter = ref('');
const lowOnly = ref(false);
const modalOpen = ref(false);
const editing = ref(null);
const view = ref('active');
const archivedCount = ref(0);
const archivedView = computed(() => view.value === 'archived');
const columns = computed(() => (archivedView.value ? 9 : 8));
let t = null;

const { busyId, archive, restore, forceDelete } = useCatalogArchive({
    api: materialsApi,
    noun: 'المادة',
    onChange: () => fetchData({ keep: true }),
});

watch(view, () => fetchData());
watch([search, categoryFilter, lowOnly], () => {
    clearTimeout(t);
    t = setTimeout(() => fetchData(), 350);
});


function openCreate() { editing.value = null; modalOpen.value = true; }
function openEdit(row) { editing.value = row; modalOpen.value = true; }
watch(response, (data) => {
    if (!data) return;
    archivedCount.value = data.counts?.archived ?? 0;
    // The last archived row restored: nothing left to look at here.
    if (archivedView.value && !items.value.length && archivedCount.value === 0) {
        view.value = 'active';
    }
});

function onSaved() { fetchData({ keep: true }); }

function archiveRow(row) {
    archive(row, { detail: `SKU: ${row.sku} · الرصيد: ${formatQty(row.stock_quantity)}` });
}

function formatMoney(value) {
    return new Intl.NumberFormat(auth.locale === 'en' ? 'en' : 'ar-SY', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    }).format(Number(value));
}

function formatQty(value) {
    return new Intl.NumberFormat(auth.locale === 'en' ? 'en' : 'ar-SY').format(Number(value));
}

onMounted(async () => {
    fetchData({ keep: true });
    try {
        categories.value = await materialCategoriesApi.options();
    } catch { /* ignore */ }
});
</script>