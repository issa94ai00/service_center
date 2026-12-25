<template>
    <div class="space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-bold text-slate-900">فواتير البيع</h1>
                <p class="text-sm text-slate-500">مبيعات الخدمات والمواد للعملاء، وفواتير تسوية الصيانة</p>
            </div>
            <RouterLink v-if="can('sales.create')" :to="{ name: 'sales.create' }"
                class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700">
                + فاتورة بيع جديدة
            </RouterLink>
        </div>

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex flex-wrap items-center gap-3 border-b border-slate-200 p-4">
                <div class="flex rounded-lg border border-slate-300 p-0.5 text-sm">
                    <button v-for="option in SOURCES" :key="option.value" type="button"
                        class="rounded-md px-3 py-1.5 font-medium transition"
                        :class="sourceFilter === option.value ? 'bg-slate-900 text-white' : 'text-slate-500 hover:text-slate-800'"
                        @click="sourceFilter = option.value">{{ option.label }}</button>
                </div>
                <input v-model.trim="search" type="search" placeholder="بحث برقم الفاتورة..."
                    class="w-full max-w-xs rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100" />
                <select v-model="statusFilter"
                    class="rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none">
                    <option value="">كل الحالات</option>
                    <option value="DRAFT">مسودة</option>
                    <option value="POSTED">معتمدة</option>
                    <option value="CANCELLED">ملغاة</option>
                </select>
                <input v-model="from" type="date"
                    class="rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none" title="من تاريخ" />
                <input v-model="to" type="date"
                    class="rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none" title="إلى تاريخ" />
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-right text-sm">
                    <thead class="bg-slate-50 text-xs font-semibold uppercase text-slate-500">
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
                    <tbody class="divide-y divide-slate-100">
                        <tr v-if="loading && !items.length" class="text-slate-400"><td colspan="7" class="px-4 py-8 text-center">جارٍ التحميل...</td></tr>
                        <tr v-else-if="!items.length" class="text-slate-400"><td colspan="7" class="px-4 py-8 text-center">لا توجد نتائج</td></tr>
                        <tr v-for="row in items" :key="row.id" class="hover:bg-slate-50">
                            <td class="px-4 py-3">
                                <span class="font-semibold text-slate-900" dir="ltr">{{ row.invoice_no || `مسودة#${row.id}` }}</span>
                                <span v-if="row.is_repair"
                                    class="ms-2 rounded bg-violet-100 px-1.5 py-0.5 text-[11px] font-semibold text-violet-700">صيانة</span>
                            </td>
                            <td class="px-4 py-3 text-slate-600">
                                {{ row.customer?.name || '—' }}
                                <span v-if="row.repair" class="block text-xs text-slate-400">
                                    {{ row.repair.receipt_no }}<template v-if="row.repair.device"> · {{ row.repair.device }}</template>
                                </span>
                            </td>
                            <td class="px-4 py-3 text-slate-600" dir="ltr">{{ row.invoice_date }}</td>
                            <td class="px-4 py-3 text-left font-semibold">{{ formatMoney(row.total) }}</td>
                            <td class="px-4 py-3 text-left">{{ formatMoney(row.remaining) }}</td>
                            <td class="px-4 py-3"><StatusBadge :status="row.status" /></td>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-2 whitespace-nowrap">
                                    <button class="text-slate-600 hover:text-slate-900" @click="openDetail(row)">عرض</button>
                                    <PrintButton kind="invoice" title="طباعة الفاتورة" :load="(paper) => documentsApi.salesInvoice(row.id, paper)" />
                                    <RouterLink v-if="row.repair" :to="{ name: 'repairs', query: { search: row.repair.receipt_no } }"
                                        class="text-violet-600 hover:text-violet-800">البلاغ</RouterLink>
                                    
                                    <!-- تعديل المسودة -->
                                    <RouterLink v-if="row.status === 'DRAFT'" :to="{ name: 'sales.edit', params: { id: row.id } }"
                                        class="text-blue-600 hover:text-blue-800">تعديل</RouterLink>
                                    
                                    <!-- تعديل الفاتورة المعتمدة (عبر الإلغاء الآمن وإعادة الإصدار) -->
                                    <button v-if="row.status === 'POSTED' && can('sales.cancel') && can('sales.create') && !row.is_repair"
                                        class="text-blue-600 hover:text-blue-800 font-medium"
                                        title="تعديل محاسبي آمن للفاتورة المعتمدة"
                                        @click="openAmend(row)">تعديل</button>

                                    <!-- ترحيل المسودة -->
                                    <button v-if="row.status === 'DRAFT' && can('sales.post')"
                                        class="text-emerald-600 hover:text-emerald-800" @click="openPost(row)">ترحيل</button>
                                    
                                    <!-- إلغاء الفاتورة المعتمدة -->
                                    <button v-if="row.status === 'POSTED' && can('sales.cancel')"
                                        class="text-orange-600 hover:text-orange-800" @click="openCancel(row)">إلغاء</button>
                                    
                                    <!-- حذف المسودة -->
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

        <!-- نافذة عرض تفاصيل الفاتورة وسجل التدقيق -->
        <BaseModal :open="detail?.id" :title="`${detail?.is_repair ? 'فاتورة الصيانة' : 'فاتورة البيع'} ${detail?.invoice_no || ''}`" max-width="max-w-2xl" @close="detail = null">
            <div v-if="detail" class="space-y-4">
                <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4">
                    <dl class="grid grid-cols-2 gap-3 text-sm sm:grid-cols-4">
                        <div><dt class="text-xs text-slate-500">العميل</dt><dd class="font-bold text-slate-800">{{ detail.customer?.name || '—' }}</dd></div>
                        <div><dt class="text-xs text-slate-500">التاريخ</dt><dd dir="ltr" class="font-medium">{{ detail.invoice_date }}</dd></div>
                        <div><dt class="text-xs text-slate-500">الحالة</dt><dd class="mt-0.5"><StatusBadge :status="detail.status" /></dd></div>
                        <div><dt class="text-xs text-slate-500">المتبقي</dt><dd class="font-bold text-slate-900">{{ formatMoney(detail.remaining) }}</dd></div>
                    </dl>
                    <div class="mt-3 grid grid-cols-3 gap-3 border-t border-slate-200/80 pt-3 text-sm">
                        <div><dt class="text-xs text-slate-500">المجموع الفرعي</dt><dd class="font-medium">{{ formatMoney(detail.subtotal) }}</dd></div>
                        <div><dt class="text-xs text-slate-500">الخصم</dt><dd class="font-medium text-slate-600">{{ formatMoney(detail.discount_amount) }}</dd></div>
                        <div><dt class="text-xs text-slate-500">الإجمالي النهائي</dt><dd class="text-base font-bold text-blue-600">{{ formatMoney(detail.total) }}</dd></div>
                    </div>
                    <div v-if="detail.repair" class="mt-3 flex items-center gap-2 border-t border-slate-200/80 pt-2 text-xs text-violet-700">
                        <span>إيصال الصيانة: <strong dir="ltr">{{ detail.repair.receipt_no }}</strong></span>
                        <span v-if="detail.repair?.device">· {{ detail.repair.device }}</span>
                    </div>
                </div>

                <div v-if="detail.notes" class="rounded-lg bg-amber-50/60 p-3 text-xs text-amber-900">
                    <span class="font-semibold">ملاحظات:</span> {{ detail.notes }}
                </div>

                <!-- بطاقة سجل التدقيق (Audit Trail) -->
                <div class="rounded-xl border border-slate-200 bg-white p-3.5 shadow-sm">
                    <h3 class="mb-2.5 flex items-center gap-1.5 text-xs font-bold text-slate-800">
                        <span>🛡️</span>
                        <span>سجل التدقيق والعمليات</span>
                    </h3>
                    <div class="space-y-2 text-xs">
                        <div class="flex items-center justify-between rounded-lg bg-slate-50 px-3 py-2">
                            <span class="text-slate-600">إنشاء المسودة:</span>
                            <span class="font-medium text-slate-800">
                                {{ detail.creator?.name || 'مستخدم #' + detail.created_by }}
                                <span v-if="detail.created_at" class="text-slate-400 ms-1" dir="ltr">({{ formatDateTime(detail.created_at) }})</span>
                            </span>
                        </div>
                        <div v-if="detail.posted_at || detail.poster" class="flex items-center justify-between rounded-lg bg-emerald-50 px-3 py-2 text-emerald-900">
                            <span class="font-medium">الاعتماد والترحيل:</span>
                            <span>
                                {{ detail.poster?.name || 'مستخدم #' + detail.posted_by }}
                                <span v-if="detail.posted_at" class="text-emerald-700 ms-1" dir="ltr">({{ formatDateTime(detail.posted_at) }})</span>
                            </span>
                        </div>
                        <div v-if="detail.status === 'CANCELLED'" class="rounded-lg border border-red-200 bg-red-50 p-2.5 text-red-900">
                            <div class="flex items-center justify-between">
                                <span class="font-bold">إلغاء الفاتورة:</span>
                                <span>
                                    {{ detail.canceller?.name || 'مستخدم #' + detail.cancelled_by }}
                                    <span v-if="detail.cancelled_at" class="text-red-700 ms-1" dir="ltr">({{ formatDateTime(detail.cancelled_at) }})</span>
                                </span>
                            </div>
                            <p v-if="detail.cancellation_reason" class="mt-1.5 text-[11px] text-red-800">
                                <strong>سبب الإلغاء:</strong> {{ detail.cancellation_reason }}
                            </p>
                        </div>
                    </div>
                </div>

                <!-- جدول بنود الفاتورة -->
                <div class="overflow-hidden rounded-xl border border-slate-200">
                    <div class="border-b border-slate-200 bg-slate-50 px-3 py-2 text-xs font-semibold text-slate-700">
                        بنود الفاتورة ({{ detail.items?.length || 0 }})
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[480px] text-right text-xs">
                            <thead class="bg-slate-100 text-slate-500">
                                <tr>
                                    <th class="px-3 py-2">النوع</th>
                                    <th class="px-3 py-2">العنصر</th>
                                    <th class="px-3 py-2">الكمية</th>
                                    <th class="px-3 py-2">السعر</th>
                                    <th class="px-3 py-2 text-left">الإجمالي</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <tr v-for="l in (detail.items || [])" :key="l.id">
                                    <td class="px-3 py-2">
                                        <span class="rounded px-1.5 py-0.5 text-[10px] font-semibold"
                                            :class="l.line_type === 'SERVICE' ? 'bg-sky-100 text-sky-700' : 'bg-amber-100 text-amber-700'">
                                            {{ l.line_type === 'SERVICE' ? 'خدمة' : 'مادة' }}
                                        </span>
                                    </td>
                                    <td class="px-3 py-2 font-medium">{{ l.service?.name || l.material?.name || `#${l.service_id ?? l.material_id}` }}</td>
                                    <td class="px-3 py-2" dir="ltr">{{ l.quantity }}</td>
                                    <td class="px-3 py-2">{{ formatMoney(l.unit_price) }}</td>
                                    <td class="px-3 py-2 text-left font-semibold">{{ formatMoney(l.line_total) }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- أزرار الإجراءات في أسفل نافذة العرض -->
                <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-slate-100">
                    <div class="flex items-center gap-2">
                        <PrintButton kind="invoice" title="طباعة الفاتورة" :load="(paper) => documentsApi.salesInvoice(detail.id, paper)" />
                        <button v-if="detail.status === 'POSTED' && can('sales.cancel') && can('sales.create') && !detail.is_repair"
                            type="button" class="rounded-lg bg-blue-50 px-3 py-1.5 text-xs font-semibold text-blue-700 hover:bg-blue-100"
                            @click="triggerAmendFromDetail">تعديل الفاتورة</button>
                        <button v-if="detail.status === 'POSTED' && can('sales.cancel')"
                            type="button" class="rounded-lg bg-orange-50 px-3 py-1.5 text-xs font-semibold text-orange-700 hover:bg-orange-100"
                            @click="triggerCancelFromDetail">إلغاء الفاتورة</button>
                        <button v-if="detail.status === 'DRAFT' && can('sales.post')"
                            type="button" class="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-emerald-700"
                            @click="triggerPostFromDetail">ترحيل الآن</button>
                    </div>
                    <button type="button" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50"
                        @click="detail = null">إغلاق</button>
                </div>
            </div>
        </BaseModal>

        <!-- نافذة إلغاء الفاتورة المعتمدة الاحترافية -->
        <BaseModal :open="Boolean(cancellingInvoice)" :title="`إلغاء فاتورة البيع ${cancellingInvoice?.invoice_no || ''}`" max-width="max-w-lg" @close="cancellingInvoice = null">
            <div v-if="cancellingInvoice" class="space-y-4">
                <!-- تنبيه في حال وجود سداد يمنع الإلغاء -->
                <div v-if="Number(cancellingInvoice.paid_amount) > 0" class="rounded-xl border border-red-200 bg-red-50 p-4 text-xs text-red-800">
                    <p class="font-bold text-sm text-red-900 mb-1">تعذّر إلغاء الفاتورة لوجود دفعات مسجلة</p>
                    <p>الفاتورة مسدد منها مبلغ <strong>{{ formatMoney(cancellingInvoice.paid_amount) }}</strong>. لا يمكن إلغاء فاتورة مقبوضة محاسبياً.</p>
                    <p class="mt-2 text-slate-600">لتصحيح ذلك: يرجى الانتقال إلى <strong>شاشة السندات</strong> وفك تخصيص أو إلغاء سند القبض أولاً، ثم العودة لإلغاء الفاتورة.</p>
                    <div class="mt-3 flex justify-end">
                        <button type="button" class="rounded-lg bg-slate-800 px-3 py-1.5 font-medium text-white hover:bg-slate-900"
                            @click="cancellingInvoice = null">حسناً، فهمت</button>
                    </div>
                </div>

                <!-- نموذج الإلغاء -->
                <form v-else class="space-y-4" @submit.prevent="executeCancel">
                    <div class="rounded-xl border border-amber-200 bg-amber-50/70 p-3.5 text-xs text-amber-900 space-y-1">
                        <p class="font-semibold text-amber-950">تأثير إلغاء الفاتورة المحاسبي:</p>
                        <ul class="list-disc list-inside space-y-0.5 text-amber-900">
                            <li>إرجاع كافة كميات المواد إلى المستودع تلقائياً.</li>
                            <li>عكس القيد المالي وإلغاء الذمة المالية عن العميل بالكامل.</li>
                            <li>توثيق اسمك وتاريخ الإلغاء وسببه في سجل التدقيق.</li>
                        </ul>
                    </div>

                    <div class="space-y-1.5">
                        <label class="block text-xs font-semibold text-slate-700">أسباب شائعة (انقر للاختيار السريع):</label>
                        <div class="flex flex-wrap gap-1.5">
                            <button v-for="quick in QUICK_CANCEL_REASONS" :key="quick" type="button"
                                class="rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1 text-xs text-slate-700 hover:bg-slate-100 hover:border-slate-300 transition"
                                @click="cancelReason = quick">
                                {{ quick }}
                            </button>
                        </div>
                    </div>

                    <div class="space-y-1">
                        <label class="block text-xs font-bold text-slate-800">سبب الإلغاء (إلزامي) <span class="text-red-500">*</span></label>
                        <textarea v-model.trim="cancelReason" rows="3" required placeholder="اكتب سبب الإلغاء بوضوح..."
                            class="w-full rounded-lg border border-slate-300 p-2.5 text-xs focus:border-red-500 focus:outline-none focus:ring-2 focus:ring-red-100"></textarea>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                        <button type="button" class="rounded-lg border border-slate-300 px-4 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50"
                            :disabled="actionBusy" @click="cancellingInvoice = null">تراجع</button>
                        <button type="submit" class="rounded-lg bg-red-600 px-4 py-2 text-xs font-bold text-white hover:bg-red-700 disabled:opacity-50"
                            :disabled="actionBusy || cancelReason.length < 3">
                            {{ actionBusy ? 'جارٍ الإلغاء...' : 'تأكيد إلغاء الفاتورة' }}
                        </button>
                    </div>
                </form>
            </div>
        </BaseModal>

        <!-- نافذة تعديل الفاتورة المعتمدة (Amend Modal) -->
        <BaseModal :open="Boolean(amendingInvoice)" :title="`تعديل الفاتورة المعتمدة ${amendingInvoice?.invoice_no || ''}`" max-width="max-w-lg" @close="amendingInvoice = null">
            <div v-if="amendingInvoice" class="space-y-4">
                <!-- تنبيه في حال وجود سداد يمنع التعديل -->
                <div v-if="Number(amendingInvoice.paid_amount) > 0" class="rounded-xl border border-red-200 bg-red-50 p-4 text-xs text-red-800">
                    <p class="font-bold text-sm text-red-900 mb-1">تعذّر تعديل الفاتورة لوجود دفعات مسجلة</p>
                    <p>الفاتورة مسدد منها مبلغ <strong>{{ formatMoney(amendingInvoice.paid_amount) }}</strong>. التعديل يتطلب أولاً فك ربط السندات.</p>
                    <p class="mt-2 text-slate-600">لتعديل هذه الفاتورة: يرجى إلغاء سند القبض المرتبط بها من شاشة السندات أولاً، ثم العودة لتعديل الفاتورة.</p>
                    <div class="mt-3 flex justify-end">
                        <button type="button" class="rounded-lg bg-slate-800 px-3 py-1.5 font-medium text-white hover:bg-slate-900"
                            @click="amendingInvoice = null">حسناً، فهمت</button>
                    </div>
                </div>

                <!-- نموذج التعديل الآمن -->
                <form v-else class="space-y-4" @submit.prevent="executeAmend">
                    <div class="rounded-xl border border-blue-200 bg-blue-50/80 p-3.5 text-xs text-blue-900 space-y-1.5">
                        <p class="font-bold text-blue-950 flex items-center gap-1.5">
                            <span>ℹ️</span>
                            <span>آلية التعديل المحاسبي الآمن:</span>
                        </p>
                        <p class="text-blue-900 leading-relaxed">
                            وفقاً للمعايير المحاسبية، سيقوم النظام تلقائياً بـ:
                        </p>
                        <ol class="list-decimal list-inside space-y-0.5 text-blue-800 ps-1">
                            <li><strong>إلغاء</strong> الفاتورة الحالية <span dir="ltr" class="font-semibold">({{ amendingInvoice.invoice_no }})</span> وعكس حركات مستودعها وقيدها المالي.</li>
                            <li><strong>إنشاء مسودة جديدة</strong> متطابقة بالكامل مع كافة البنود والأسعار.</li>
                            <li>فتح شاشة التعديل مباشرة لإجراء التعديلات المطلوبة وترحيل الفاتورة المصححة.</li>
                        </ol>
                    </div>

                    <div class="space-y-1.5">
                        <label class="block text-xs font-semibold text-slate-700">سبب التعديل (خيارات سريعة):</label>
                        <div class="flex flex-wrap gap-1.5">
                            <button v-for="quick in QUICK_AMEND_REASONS" :key="quick" type="button"
                                class="rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1 text-xs text-slate-700 hover:bg-slate-100 hover:border-slate-300 transition"
                                @click="amendReason = quick">
                                {{ quick }}
                            </button>
                        </div>
                    </div>

                    <div class="space-y-1">
                        <label class="block text-xs font-bold text-slate-800">سبب التعديل (إلزامي لتدوين الأثر) <span class="text-red-500">*</span></label>
                        <textarea v-model.trim="amendReason" rows="3" required placeholder="مثال: تصحيح الكمية أو تعديل الصنف أو نسبة الخصم..."
                            class="w-full rounded-lg border border-slate-300 p-2.5 text-xs focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100"></textarea>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                        <button type="button" class="rounded-lg border border-slate-300 px-4 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50"
                            :disabled="actionBusy" @click="amendingInvoice = null">تراجع</button>
                        <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-xs font-bold text-white hover:bg-blue-700 disabled:opacity-50"
                            :disabled="actionBusy || amendReason.length < 3">
                            {{ actionBusy ? 'جارٍ الإلغاء والتحضير للتعديل...' : 'متابعة إلى شاشة التعديل ←' }}
                        </button>
                    </div>
                </form>
            </div>
        </BaseModal>

        <!-- نافذة ترحيل الفاتورة المعتمدة الغنية -->
        <SalePostModal
            :open="Boolean(postingInvoice)"
            :invoice="postingInvoice"
            @close="postingInvoice = null"
            @posted="onInvoicePosted"
            @stale="postingInvoice = null; fetchData({ keep: true })"
        />
    </div>
</template>

<script setup>
import { onMounted, ref, watch } from 'vue';
import { RouterLink, useRouter } from 'vue-router';
import { documentsApi, salesApi } from '../../services/api';
import { useAuthStore } from '../../stores/auth';
import { usePermissions } from '../../composables/usePermissions';
import BaseModal from '../../components/ui/BaseModal.vue';
import StatusBadge from '../../components/ui/StatusBadge.vue';
import PrintButton from '../../components/ui/PrintButton.vue';
import SalePostModal from '../../components/sales/SalePostModal.vue';
import { useInfiniteList } from '../../composables/useInfiniteList';
import InfiniteScrollFooter from '../../components/ui/InfiniteScrollFooter.vue';
import { BASE_SYMBOL } from '../../constants/currency';
import { apiMessage, formatDateTime } from '../../utils/format';
import { useToast } from '../../composables/useToast';
import { confirm } from '../../composables/useConfirm';

const router = useRouter();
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
const postingInvoice = ref(null);
const cancellingInvoice = ref(null);
const cancelReason = ref('');
const amendingInvoice = ref(null);
const amendReason = ref('');
const actionBusy = ref(false);

let t = null;

const SOURCES = [
    { value: '', label: 'الكل' },
    { value: 'SALES', label: 'مبيعات' },
    { value: 'REPAIR', label: 'صيانة' },
];

const QUICK_CANCEL_REASONS = [
    'خطأ في الأصناف أو الأسعار',
    'طلب العميل إلغاء الفاتورة',
    'إرجاع كامل البضاعة',
    'فاتورة مكررة',
];

const QUICK_AMEND_REASONS = [
    'تعديل الكميات أو الأسعار',
    'إضافة أو حذف مواد',
    'تعديل نسبة الخصم',
    'تصحيح بيانات العميل أو البنود',
];

watch([search, statusFilter, sourceFilter, from, to], () => {
    clearTimeout(t);
    t = setTimeout(() => fetchData(), 350);
});

async function openDetail(row) {
    try {
        const d = await salesApi.show(row.id);
        detail.value = d.data;
    } catch (e) {
        toast.error(apiMessage(e, 'تعذّر تحميل تفاصيل الفاتورة'));
    }
}

function openPost(row) {
    postingInvoice.value = row;
}

function triggerPostFromDetail() {
    const row = detail.value;
    detail.value = null;
    openPost(row);
}

function onInvoicePosted(invoice) {
    postingInvoice.value = null;
    const no = invoice?.invoice_no ? ` ${invoice.invoice_no}` : '';
    toast.success(`تم ترحيل الفاتورة${no} بنجاح`);
    fetchData({ keep: true });
}

function openCancel(row) {
    cancellingInvoice.value = row;
    cancelReason.value = '';
}

function triggerCancelFromDetail() {
    const row = detail.value;
    detail.value = null;
    openCancel(row);
}

async function executeCancel() {
    if (!cancellingInvoice.value) return;
    if (!cancelReason.value || cancelReason.value.trim().length < 3) {
        toast.error('يرجى كتابة سبب الإلغاء بوضوح (3 أحرف على الأقل).');
        return;
    }

    actionBusy.value = true;
    try {
        await salesApi.cancel(cancellingInvoice.value.id, { reason: cancelReason.value.trim() });
        toast.success(`تم إلغاء الفاتورة ${cancellingInvoice.value.invoice_no || ''} بنجاح وعكس قيودها`);
        cancellingInvoice.value = null;
        fetchData({ keep: true });
    } catch (e) {
        toast.error(apiMessage(e, 'تعذّر إلغاء الفاتورة'));
    } finally {
        actionBusy.value = false;
    }
}

function openAmend(row) {
    amendingInvoice.value = row;
    amendReason.value = '';
}

function triggerAmendFromDetail() {
    const row = detail.value;
    detail.value = null;
    openAmend(row);
}

async function executeAmend() {
    if (!amendingInvoice.value) return;
    if (!amendReason.value || amendReason.value.trim().length < 3) {
        toast.error('يرجى كتابة سبب التعديل (3 أحرف على الأقل).');
        return;
    }

    actionBusy.value = true;
    try {
        const res = await salesApi.amend(amendingInvoice.value.id, { reason: amendReason.value.trim() });
        const newDraft = res.data;
        toast.success('تم إلغاء الفاتورة الأصلية وتجهيز مسودة جديدة متطابقة للتعديل');
        amendingInvoice.value = null;

        if (newDraft?.id) {
            router.push({ name: 'sales.edit', params: { id: newDraft.id } });
        } else {
            fetchData({ keep: true });
        }
    } catch (e) {
        toast.error(apiMessage(e, 'تعذّر تعديل الفاتورة'));
    } finally {
        actionBusy.value = false;
    }
}

async function remove(row) {
    const ok = await confirm({
        title: 'حذف مسودة الفاتورة',
        message: `هل أنت متأكد من حذف مسودة الفاتورة #${row.id} نهائياً؟`,
        detail: 'سيتم حذف المسودة وبنودها بالكامل، ولن تتمكن من استرجاعها.',
        confirmLabel: 'حذف نهائي',
        cancelLabel: 'إلغاء',
        tone: 'danger',
    });
    if (!ok) return;

    try {
        await salesApi.destroy(row.id);
        toast.success('تم حذف المسودة بنجاح');
        fetchData({ keep: true });
    } catch (e) {
        toast.error(apiMessage(e, 'تعذّر حذف المسودة'));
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
