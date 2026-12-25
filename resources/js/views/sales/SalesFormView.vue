<template>
    <form class="mx-auto max-w-6xl space-y-5 pb-44 sm:pb-32" @submit.prevent="submit">
        <!-- ------------------------------------------------ Top Navigation & Header -->
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <button
                    type="button"
                    class="group flex h-10 w-10 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-600 shadow-xs transition hover:border-slate-300 hover:bg-slate-50 hover:text-slate-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500/40 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-white"
                    title="عودة للخلف (Esc)"
                    aria-label="العودة إلى قائمة فواتير البيع"
                    @click="$router.back()"
                >
                    <svg class="h-5 w-5 transition-transform group-hover:translate-x-0.5" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd" d="M3 10a.75.75 0 0 1 .75-.75h10.638L10.23 5.29a.75.75 0 1 1 1.04-1.08l5.5 5.25a.75.75 0 0 1 0 1.08l-5.5 5.25a.75.75 0 1 1-1.04-1.08l4.158-3.96H3.75A.75.75 0 0 1 3 10Z" clip-rule="evenodd" />
                    </svg>
                </button>
                <div>
                    <div class="flex items-center gap-2">
                        <h1 class="text-xl font-bold tracking-tight text-slate-900 dark:text-slate-100">
                            {{ isEdit ? 'تعديل فاتورة بيع' : (isSimple ? 'نقطة البيع والصندوق (POS)' : 'فاتورة بيع جديدة') }}
                        </h1>
                        <span
                            class="inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-xs font-semibold"
                            :class="isSimple
                                ? 'bg-emerald-50 text-emerald-700 border border-emerald-200 dark:bg-emerald-950/60 dark:text-emerald-300 dark:border-emerald-800'
                                : 'bg-blue-50 text-blue-700 border border-blue-200/60 dark:bg-blue-950/60 dark:text-blue-300 dark:border-blue-800/80'"
                        >
                            <span class="h-1.5 w-1.5 rounded-full" :class="isSimple ? 'bg-emerald-500' : 'bg-blue-500'"></span>
                            {{ isSimple ? 'نقطة بيع' : 'فاتورة تفصيلية' }}
                        </span>
                    </div>
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        {{ isSimple ? 'تسجيل مبيعات سريعة وحساب الباقي للعميل فوراً' : 'نقطة البيع والصندوق — تُرقّم وتُعتمد وتُخصم من المخزون عند الترحيل' }}
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <button
                    type="button"
                    class="inline-flex h-9 items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 text-xs font-medium text-slate-700 shadow-xs transition hover:bg-slate-50 hover:text-slate-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500/40 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-300 dark:hover:bg-slate-800"
                    title="دليل اختصارات لوحة المفاتيح"
                    aria-label="دليل اختصارات لوحة المفاتيح"
                    @click="showShortcutsModal = true"
                >
                    <span class="font-mono text-slate-400" aria-hidden="true">⌨</span>
                    <span class="hidden sm:inline">اختصارات (F1)</span>
                </button>

                <button
                    v-if="form.items.length"
                    type="button"
                    class="inline-flex h-9 items-center gap-1.5 rounded-xl border border-red-200 bg-red-50/60 px-3 text-xs font-medium text-red-700 transition hover:bg-red-100 dark:border-red-900/60 dark:bg-red-950/40 dark:text-red-400 dark:hover:bg-red-950/80"
                    @click="clearAllLines"
                >
                    <svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd" d="M8.75 1A2.75 2.75 0 0 0 6 3.75v.443c-.795.077-1.584.176-2.365.298a.75.75 0 1 0 .23 1.482l.149-.022.841 10.518A2.75 2.75 0 0 0 7.596 19h4.807a2.75 2.75 0 0 0 2.742-2.53l.841-10.52.149.023a.75.75 0 0 0 .23-1.482A41.03 41.03 0 0 0 14 4.193V3.75A2.75 2.75 0 0 0 11.25 1h-2.5ZM10 4c.84 0 1.673.025 2.5.075V3.75c0-.69-.56-1.25-1.25-1.25h-2.5c-.69 0-1.25.56-1.25 1.25v.325C8.327 4.025 9.16 4 10 4ZM8.58 7.72a.75.75 0 0 0-1.5.06l.3 7.5a.75.75 0 1 0 1.5-.06l-.3-7.5Zm4.34.06a.75.75 0 1 0-1.5-.06l-.3 7.5a.75.75 0 1 0 1.5.06l.3-7.5Z" clip-rule="evenodd" />
                    </svg>
                    <span>تفريغ الفاتورة</span>
                </button>
            </div>
        </div>

        <!-- -------------------------------------------- Global Error / Validation Alert
             فوق كل شيء لا في الأسفل: التحقق من الفاتورة يُرجع الصفحة إلى الأعلى،
             ورسالة الخطأ في ذيل الصفحة كانت تبقى خارج الشاشة. -->
        <div
            v-if="error"
            ref="errorBox"
            class="flex items-start gap-3 rounded-2xl border border-red-200 bg-red-50 p-4 text-sm text-red-700 shadow-xs dark:border-red-900/70 dark:bg-red-950/50 dark:text-red-300"
            role="alert"
        >
            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-red-100 text-red-600 dark:bg-red-900/60 dark:text-red-300">
                <AppIcon name="alert" class="h-4 w-4" />
            </span>
            <div class="min-w-0 flex-1">
                <p class="font-bold">تعذّر إتمام العملية</p>
                <p class="mt-0.5 leading-relaxed">{{ error }}</p>
            </div>
            <button
                type="button"
                class="shrink-0 rounded-lg p-1 text-red-400 transition hover:bg-red-100 hover:text-red-700 dark:hover:bg-red-900/60"
                aria-label="إخفاء الرسالة"
                @click="error = ''"
            >
                <AppIcon name="close" class="h-4 w-4" />
            </button>
        </div>

        <!-- --------------------------------------- Unsaved Draft Recovery Notice -->
        <div
            v-if="hasUnsavedDraft && !isEdit"
            class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-amber-200 bg-amber-50/90 p-4 text-sm text-amber-900 shadow-xs dark:border-amber-900/60 dark:bg-amber-950/40 dark:text-amber-300"
        >
            <div class="flex items-center gap-2.5">
                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-amber-200 text-base dark:bg-amber-900">
                    💡
                </span>
                <div>
                    <p class="font-semibold">توجد مسودة غير محفوظة من جلسة سابقة</p>
                    <p class="text-xs text-amber-700 dark:text-amber-400">
                        تحتوي على {{ unsavedDraftCount }} بنداً. هل ترغب باستعادتها لمتابعة العمل؟
                    </p>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <button
                    type="button"
                    class="rounded-lg bg-amber-600 px-3.5 py-1.5 text-xs font-semibold text-white shadow-xs transition hover:bg-amber-700"
                    @click="restoreDraft"
                >
                    استعادة المسودة
                </button>
                <button
                    type="button"
                    class="rounded-lg border border-amber-300 bg-white px-3 py-1.5 text-xs font-medium text-amber-800 transition hover:bg-amber-100 dark:border-amber-800 dark:bg-slate-900 dark:text-amber-300"
                    @click="discardDraft"
                >
                    تجاهل وحذف
                </button>
            </div>
        </div>

        <!-- ----------------------------- Customer Section (Simple vs Detailed) -->
        <!-- نمط مبسّط: شريط عميل فوري مع تعيين نقدي افتراضي بنقرة واحدة -->
        <div v-if="isSimple" class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs dark:border-slate-800 dark:bg-slate-900">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-blue-100 text-sm font-bold text-blue-700 dark:bg-blue-950 dark:text-blue-400">
                        👤
                    </span>
                    <div>
                        <span class="text-xs text-slate-400 dark:text-slate-500">العميل المُسجَّل:</span>
                        <div class="flex items-center gap-2">
                            <h3 class="text-sm font-bold text-slate-900 dark:text-slate-100">
                                {{ loadedCustomer?.name || 'زبون نقدي عام (افتراضي)' }}
                            </h3>
                            <span v-if="loadedCustomer?.phone" class="font-mono text-xs text-slate-400" dir="ltr">
                                ({{ loadedCustomer.phone }})
                            </span>
                        </div>
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    <button
                        v-if="!form.customer_id"
                        type="button"
                        class="inline-flex h-9 items-center gap-1 rounded-xl border border-emerald-300 bg-emerald-50 px-3 text-xs font-bold text-emerald-700 transition hover:bg-emerald-100 dark:border-emerald-800 dark:bg-emerald-950 dark:text-emerald-300"
                        @click="ensureCashCustomer"
                    >
                        <AppIcon name="zap" class="text-sm" />
                        <span>زبون نقدي عام</span>
                    </button>
                    <button
                        type="button"
                        class="inline-flex h-9 items-center gap-1.5 rounded-xl border border-slate-300 bg-white px-3 text-xs font-semibold text-slate-700 shadow-2xs transition hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500/40 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"
                        :aria-expanded="showCustomerPickerInSimple"
                        @click="showCustomerPickerInSimple = !showCustomerPickerInSimple"
                    >
                        <AppIcon name="user" class="text-sm" />
                        <span>{{ showCustomerPickerInSimple ? 'إخفاء البحث' : 'تغيير العميل' }}</span>
                    </button>
                </div>
            </div>

            <!-- صندوق اختيار العميل عند الرغبة بتغييره في الوضع المبسط -->
            <div v-if="showCustomerPickerInSimple || (!form.customer_id && !defaultCashCustomer)" class="mt-3.5 border-t border-slate-100 pt-3 dark:border-slate-800">
                <CustomerSelect
                    ref="customerSelect"
                    v-model="form.customer_id"
                    :fetcher="salesApi.customerOptions"
                    :customer="loadedCustomer"
                    :invalid="Boolean(errors.customer_id)"
                    recent-label="آخر العملاء الذين اشتروا"
                    @change="onCustomerChange"
                />
                <p v-if="errors.customer_id" class="mt-1 text-xs text-red-600">{{ errors.customer_id }}</p>
            </div>
        </div>

        <!-- نمط تفصيلي: الحقول الكاملة مع التواريخ والبيانات المحاسبية -->
        <div v-else class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs dark:border-slate-800 dark:bg-slate-900">
            <div class="mb-3.5 flex items-center justify-between border-b border-slate-100 pb-3 dark:border-slate-800">
                <div class="flex items-center gap-2 text-sm font-semibold text-slate-800 dark:text-slate-200">
                    <span class="flex h-6 w-6 items-center justify-center rounded-lg bg-blue-100 text-xs text-blue-700 dark:bg-blue-950 dark:text-blue-400">
                        👤
                    </span>
                    بيانات العميل والفاتورة
                </div>
                <button
                    v-if="!form.customer_id"
                    type="button"
                    class="text-xs font-medium text-blue-600 hover:text-blue-800 dark:text-blue-400 dark:hover:text-blue-300"
                    @click="ensureCashCustomer"
                >
                    ⚡ اختيار / إنشاء زبون نقدي سريع
                </button>
            </div>

            <div class="grid gap-4 sm:grid-cols-3">
                <Field label="العميل" required>
                    <CustomerSelect
                        ref="customerSelect"
                        v-model="form.customer_id"
                        :fetcher="salesApi.customerOptions"
                        :customer="loadedCustomer"
                        :invalid="Boolean(errors.customer_id)"
                        recent-label="آخر العملاء الذين اشتروا"
                        @change="onCustomerChange"
                    />
                    <p v-if="errors.customer_id" class="mt-1 text-xs text-red-600">{{ errors.customer_id }}</p>
                </Field>

                <Field v-slot="{ id }" label="تاريخ الفاتورة">
                    <input
                        :id="id"
                        v-model="form.invoice_date"
                        type="date"
                        class="w-full rounded-xl border px-3 py-2 text-sm transition focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100 dark:bg-slate-800 dark:text-slate-100"
                        :class="fieldClass('invoice_date')"
                    />
                </Field>

                <Field v-slot="{ id }" label="تاريخ الاستحقاق (اختياري للآجل)">
                    <input
                        :id="id"
                        v-model="form.due_date"
                        type="date"
                        :min="form.invoice_date || undefined"
                        class="w-full rounded-xl border px-3 py-2 text-sm transition focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100 dark:bg-slate-800 dark:text-slate-100"
                        :class="fieldClass('due_date')"
                    />
                </Field>
            </div>
            <DocumentCurrencyPicker
                :doc="doc"
                :rate="form.exchange_rate"
                :code="form.currency_code"
                class="mt-3"
                id="sale-currency"
            />
            <p v-if="errors.exchange_rate || errors.currency_code" class="mt-1 text-xs text-red-600">
                {{ errors.exchange_rate || errors.currency_code }}
            </p>
        </div>

        <!-- -------------------- Quick Items Palette (اللوحة السريعة في الوضع المبسط) -->
        <div v-if="isSimple" class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs dark:border-slate-800 dark:bg-slate-900">
            <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <span class="flex h-6 w-6 items-center justify-center rounded-lg bg-amber-100 text-xs text-amber-700 dark:bg-amber-950 dark:text-amber-400">
                        ⚡
                    </span>
                    <div>
                        <p class="text-xs font-bold text-slate-800 dark:text-slate-200">إضافة سريعة</p>
                        <p class="text-[11px] text-slate-400 dark:text-slate-500">نقرة واحدة تضيف البند إلى السلة</p>
                    </div>
                </div>

                <div class="flex flex-1 flex-wrap items-center justify-end gap-2 sm:flex-none">
                    <!-- التبويبات -->
                    <div
                        class="flex rounded-xl bg-slate-100 p-0.5 text-xs font-semibold dark:bg-slate-800"
                        role="tablist"
                        aria-label="تصفية العناصر السريعة"
                    >
                        <button
                            v-for="tab in quickTabs"
                            :key="tab.value"
                            type="button"
                            role="tab"
                            :aria-selected="quickItemTab === tab.value"
                            class="inline-flex h-8 items-center gap-1 rounded-lg px-2.5 transition focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500/40"
                            :class="quickItemTab === tab.value ? 'bg-white text-slate-900 shadow-2xs font-bold dark:bg-slate-900 dark:text-white' : 'text-slate-500 hover:text-slate-800 dark:text-slate-400 dark:hover:text-slate-200'"
                            @click="quickItemTab = tab.value"
                        >
                            <span aria-hidden="true">{{ tab.icon }}</span>
                            <span>{{ tab.label }}</span>
                        </button>
                    </div>

                    <!-- مربع بحث مصغر للمواد السريعة -->
                    <input
                        v-model.trim="quickItemSearch"
                        type="search"
                        placeholder="تصفية..."
                        aria-label="تصفية العناصر السريعة"
                        class="h-8 w-28 rounded-lg border border-slate-200 bg-white px-2.5 text-xs focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 sm:w-36"
                    />
                </div>
            </div>

            <!-- أثناء تحميل الكتالوج -->
            <div v-if="catalogLoading" class="flex gap-2 overflow-x-auto no-scrollbar" aria-busy="true" aria-live="polite">
                <div
                    v-for="i in 8"
                    :key="i"
                    class="h-[74px] w-36 shrink-0 animate-pulse rounded-xl bg-slate-100 dark:bg-slate-800 sm:w-auto sm:flex-1"
                ></div>
            </div>

            <!--
                على الهاتف شريط أفقي قابل للتمرير: ثمانيةَ عشرَ بطاقة في شبكة
                عمودين كانت تدفع سلة الفاتورة إلى أسفل الشاشة. على الشاشات
                الأوسع تعود شبكة، لأن كل البطاقات تُرى دفعة واحدة هناك.
            -->
            <div
                v-else-if="quickItemsList.length"
                class="-mx-4 flex snap-x snap-mandatory gap-2 overflow-x-auto px-4 pb-1 no-scrollbar sm:mx-0 sm:grid sm:grid-cols-3 sm:overflow-visible sm:px-0 md:grid-cols-4 lg:grid-cols-6"
                role="list"
                aria-label="عناصر سريعة للإضافة"
            >
                <button
                    v-for="item in quickItemsList"
                    :key="`${item.kind}-${item.id}`"
                    type="button"
                    role="listitem"
                    class="group flex w-36 shrink-0 snap-start flex-col justify-between rounded-xl border border-slate-200 bg-slate-50/70 p-2.5 text-right transition hover:border-blue-400 hover:bg-blue-50/60 hover:shadow-2xs focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500/50 active:scale-95 dark:border-slate-800 dark:bg-slate-800/60 dark:hover:border-blue-700 dark:hover:bg-blue-950/40 sm:w-auto"
                    :aria-label="`إضافة ${item.name} بسعر ${docMoney(doc.fromUsd(item.price))}`"
                    :title="`${item.name} — ${docMoney(doc.fromUsd(item.price))}`"
                    @click="addFromPick(item)"
                >
                    <div class="min-w-0">
                        <div class="flex items-center justify-between gap-1">
                            <span
                                class="rounded px-1 py-0.5 text-[9px] font-bold"
                                :class="item.kind === 'SERVICE' ? 'bg-sky-100 text-sky-800 dark:bg-sky-950 dark:text-sky-300' : 'bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300'"
                            >
                                {{ item.kind === 'SERVICE' ? 'خدمة' : 'مادة' }}
                            </span>
                            <span
                                v-if="item.kind === 'MATERIAL'"
                                class="text-[10px] tabular-nums"
                                :class="item.stock > 0 ? 'text-slate-400 dark:text-slate-500' : 'font-semibold text-red-500 dark:text-red-400'"
                            >
                                {{ item.stock > 0 ? `${formatQty(item.stock)} متوفر` : 'نفد' }}
                            </span>
                        </div>
                        <p class="mt-1.5 truncate text-xs font-bold text-slate-800 group-hover:text-blue-700 dark:text-slate-200 dark:group-hover:text-blue-300">
                            {{ item.name }}
                        </p>
                    </div>
                    <div class="mt-2 flex items-center justify-between gap-1 border-t border-slate-200/60 pt-1.5 text-xs font-bold tabular-nums text-slate-900 dark:border-slate-700 dark:text-slate-100">
                        <span>{{ docMoney(doc.fromUsd(item.price)) }}</span>
                        <span class="text-blue-600 opacity-0 transition-opacity group-hover:opacity-100 dark:text-blue-400" aria-hidden="true">＋</span>
                    </div>
                </button>
            </div>

            <div v-else class="flex items-center justify-between gap-3 py-4 text-xs text-slate-400">
                <span>{{ quickItemSearch ? 'لا توجد عناصر مطابقة للتصفية' : 'لا توجد مواد أو خدمات بعد' }}</span>
                <button
                    v-if="quickItemSearch"
                    type="button"
                    class="rounded-lg border border-slate-200 px-2.5 py-1 font-medium text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800"
                    @click="quickItemSearch = ''"
                >
                    مسح التصفية
                </button>
            </div>

            <!-- ما لا يظهر في اللوحة موجود، ومن يملكه حقل التصفية المجاور. -->
            <p
                v-if="quickItemsHidden > 0"
                class="mt-2.5 flex items-center gap-1.5 text-[11px] text-slate-400 dark:text-slate-500"
            >
                <AppIcon name="search" class="text-xs" />
                <span>معروض {{ quickItemsList.length }} من {{ quickItemsAll.length }} — استخدم حقل التصفية للعثور على الباقي</span>
            </p>
        </div>

        <!-- ----------------------------------------------------- The Invoice Items -->
        <div class="rounded-2xl border border-slate-200 bg-white shadow-xs dark:border-slate-800 dark:bg-slate-900">
            <div class="border-b border-slate-100 p-5 dark:border-slate-800">
                <div class="mb-3.5 flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <span class="flex h-6 w-6 items-center justify-center rounded-lg bg-emerald-100 text-xs text-emerald-700 dark:bg-emerald-950 dark:text-emerald-400">
                            🧾
                        </span>
                        <h2 class="font-bold text-slate-900 dark:text-slate-100">
                            {{ isSimple ? 'سلة المشتريات والبنود' : 'بنود الفاتورة' }}
                        </h2>
                        <span
                            v-if="form.items.length"
                            class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold tabular-nums text-slate-700 dark:bg-slate-800 dark:text-slate-300"
                            aria-live="polite"
                        >
                            {{ form.items.length }} بنود · {{ formatQty(totalQuantity) }} قطعة
                        </span>
                        <span
                            v-if="stockIssues.length"
                            class="inline-flex items-center gap-1 rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-semibold text-amber-800 ring-1 ring-inset ring-amber-200 dark:bg-amber-950/60 dark:text-amber-300 dark:ring-amber-900"
                            :title="`${stockIssues.length} بند تجاوز رصيد المستودع`"
                        >
                            <AppIcon name="alert" class="text-xs" />
                            {{ stockIssues.length }} يتجاوز المخزون
                        </span>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <button
                            v-if="canCreateMaterial"
                            type="button"
                            class="inline-flex h-8 items-center gap-1 rounded-xl border border-blue-200 bg-blue-50 px-3 text-xs font-semibold text-blue-700 transition hover:bg-blue-100 dark:border-blue-800 dark:bg-blue-950/60 dark:text-blue-300 dark:hover:bg-blue-900"
                            @click="openQuickAdd(null, {})"
                        >
                            <span aria-hidden="true">＋</span>
                            <span>مادة جديدة</span>
                        </button>
                        <button
                            type="button"
                            class="inline-flex h-8 items-center gap-1 rounded-xl border border-slate-300 bg-white px-3 text-xs font-medium text-slate-700 shadow-2xs transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700"
                            title="إضافة سطر مادة يدوي (F7)"
                            @click="addBlankLine('MATERIAL')"
                        >
                            <span aria-hidden="true">＋</span>
                            <span>سطر مادة</span>
                        </button>
                        <button
                            type="button"
                            class="inline-flex h-8 items-center gap-1 rounded-xl border border-slate-300 bg-white px-3 text-xs font-medium text-slate-700 shadow-2xs transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700"
                            @click="addBlankLine('SERVICE')"
                        >
                            <span aria-hidden="true">＋</span>
                            <span>سطر خدمة</span>
                        </button>
                    </div>
                </div>

                <!-- مسح الباركود والبحث المباشر -->
                <ScanBox
                    ref="scanBox"
                    :allow-create="canCreateMaterial"
                    placeholder="امسح باركود المادة أو الخدمة، أو اكتب الاسم أو الرمز (اضغط F2 للتركيز)..."
                    @pick="addFromPick"
                    @create="onScanCreate"
                />
            </div>

            <!-- حالة عدم وجود بنود -->
            <EmptyState
                v-if="!form.items.length"
                icon="🛒"
                title="سلة الفاتورة فارغة"
                :hint="canCreateMaterial
                    ? 'امسح الباركود بالجهاز، أو اختر من العناصر السريعة أعلاه، أو ابحث بالاسم أو الرمز'
                    : 'امسح الباركود بالجهاز، أو انقر على العناصر السريعة أعلاه، أو ابحث بالاسم'"
                action-label="ابحث أو امسح صنفاً"
                @action="focusScan"
            />

            <!-- ---------------- عرض السلة في الوضع المبسط (Simple Mode Cart) -->
            <div v-else-if="isSimple" class="divide-y divide-slate-100 dark:divide-slate-800">
                <div
                    v-for="(line, i) in form.items"
                    :key="line.key"
                    :data-line-key="line.key"
                    class="flex flex-wrap items-center justify-between gap-3 p-3.5 transition-colors duration-300"
                    :class="[
                        line.key === flashed ? 'bg-emerald-50/90 dark:bg-emerald-950/40' : 'hover:bg-slate-50/70 dark:hover:bg-slate-800/40',
                        lineErrors[line.key]
                            ? 'bg-red-50/70 ring-1 ring-inset ring-red-300 dark:bg-red-950/30 dark:ring-red-800'
                            : line.key === flashed ? 'ring-1 ring-inset ring-emerald-400' : '',
                    ]"
                >
                    <!-- تفاصيل البند -->
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-2">
                            <span class="text-xs font-bold tabular-nums text-slate-400">#{{ i + 1 }}</span>
                            <button
                                type="button"
                                class="rounded-md px-1.5 py-0.5 text-[10px] font-bold transition hover:opacity-80 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500/40"
                                :class="line.line_type === 'SERVICE' ? 'bg-sky-100 text-sky-800 dark:bg-sky-950 dark:text-sky-300' : 'bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300'"
                                title="تبديل النوع بين مادة وخدمة"
                                :aria-label="`تبديل نوع البند ${i + 1} (حالياً ${line.line_type === 'SERVICE' ? 'خدمة' : 'مادة'})`"
                                @click="toggleLineType(line)"
                            >
                                {{ line.line_type === 'SERVICE' ? 'خدمة' : 'مادة' }}
                            </button>
                            <h4 class="truncate text-sm font-bold text-slate-900 dark:text-slate-100">
                                {{ line.description || getLineName(line) }}
                            </h4>
                        </div>

                        <div class="mt-1.5 flex flex-wrap items-center gap-x-3 gap-y-1 text-[11px] text-slate-500 dark:text-slate-400">
                            <!-- السعر قابل للتعديل مباشرةً: البائع كثيراً ما يضبط سعراً
                                 خاصاً، والذهاب إلى النمط التفصيلي لمجرد ذلك خطوة زائدة. -->
                            <label class="inline-flex items-center gap-1.5">
                                <span>السعر</span>
                                <span class="relative inline-flex">
                                    <input
                                        v-model="line.unit_price"
                                        type="number"
                                        step="0.01"
                                        min="0"
                                        inputmode="decimal"
                                        :aria-label="`سعر الوحدة للبند ${i + 1}`"
                                        class="h-7 w-20 rounded-lg border border-slate-200 bg-white px-1.5 pe-4 text-xs font-semibold tabular-nums text-slate-800 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                                    />
                                    <span class="pointer-events-none absolute inset-y-0 left-1.5 flex items-center text-[10px] text-slate-400" aria-hidden="true">{{ doc.symbol.value }}</span>
                                </span>
                            </label>

                            <span v-if="Number(line.discount_amount) > 0" class="text-red-500 dark:text-red-400">
                                خصم {{ docMoney(line.discount_amount) }}
                            </span>

                            <span
                                v-if="line.line_type === 'MATERIAL' && getMaterialStockInfo(line)"
                                class="inline-flex items-center gap-1"
                                :class="getMaterialStockInfo(line).isOut
                                    ? 'font-bold text-red-600 dark:text-red-400'
                                    : getMaterialStockInfo(line).isShort
                                        ? 'font-semibold text-amber-600 dark:text-amber-400'
                                        : ''"
                            >
                                <AppIcon name="package" class="text-[11px]" />
                                {{ getMaterialStockInfo(line).label }}
                            </span>

                            <span v-if="lineErrors[line.key]" class="inline-flex items-center gap-1 font-semibold text-red-600 dark:text-red-400">
                                <AppIcon name="alert" class="text-[11px]" />
                                {{ lineErrors[line.key] }}
                            </span>
                        </div>
                    </div>

                    <!-- أزرار التحكم بالكمية بحجم مريح للمس -->
                    <div class="flex items-center gap-1.5">
                        <button
                            type="button"
                            class="flex h-10 w-10 items-center justify-center rounded-xl border border-slate-300 bg-slate-100 text-lg font-bold text-slate-700 transition hover:bg-slate-200 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500/40 active:scale-90 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"
                            title="إنقاص الكمية"
                            :aria-label="`إنقاص كمية البند ${i + 1}`"
                            @click="decrementQty(line)"
                        >
                            −
                        </button>
                        <input
                            v-model="line.quantity"
                            type="number"
                            step="0.001"
                            min="0.001"
                            inputmode="decimal"
                            :aria-label="`كمية البند ${i + 1}`"
                            class="h-10 w-16 rounded-xl border border-slate-300 bg-white text-center text-sm font-bold tabular-nums text-slate-900 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100 dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                        />
                        <button
                            type="button"
                            class="flex h-10 w-10 items-center justify-center rounded-xl border border-slate-300 bg-slate-100 text-lg font-bold text-slate-700 transition hover:bg-slate-200 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500/40 active:scale-90 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"
                            title="زيادة الكمية"
                            :aria-label="`زيادة كمية البند ${i + 1}`"
                            @click="incrementQty(line)"
                        >
                            +
                        </button>
                    </div>

                    <!-- إجمالي السطر -->
                    <div class="w-24 text-left">
                        <span class="block text-base font-black tabular-nums text-slate-900 dark:text-white">
                            {{ docMoney(Math.max(0, lineTotal(line))) }}
                        </span>
                    </div>

                    <!-- حذف البند -->
                    <button
                        type="button"
                        class="flex h-10 w-10 items-center justify-center rounded-xl text-red-500 transition hover:bg-red-50 hover:text-red-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-red-400/50 dark:hover:bg-red-950/60"
                        title="حذف البند"
                        :aria-label="`حذف البند ${i + 1}`"
                        @click="removeLine(i)"
                    >
                        <AppIcon name="trash" class="h-4 w-4" />
                    </button>
                </div>
            </div>

            <!-- ---------------- عرض الجدول في الوضع التفصيلي (Detailed Mode Table) -->
            <div v-else class="overflow-x-auto">
                <table class="hidden w-full text-right text-sm md:table">
                    <thead class="bg-slate-50/80 text-xs font-semibold text-slate-500 border-b border-slate-100 dark:bg-slate-800/60 dark:text-slate-400 dark:border-slate-800">
                        <tr>
                            <th scope="col" class="w-10 px-3 py-2.5 text-center">#</th>
                            <th scope="col" class="w-20 px-3 py-2.5">النوع</th>
                            <th scope="col" class="px-3 py-2.5">العنصر والتفاصيل</th>
                            <th scope="col" class="w-36 px-3 py-2.5 text-center">الكمية</th>
                            <th scope="col" class="w-32 px-3 py-2.5">سعر الوحدة ({{ doc.symbol.value }})</th>
                            <th scope="col" class="w-28 px-3 py-2.5">الخصم ({{ doc.symbol.value }})</th>
                            <th scope="col" class="w-32 px-3 py-2.5 text-left">الإجمالي</th>
                            <th scope="col" class="w-20 px-3 py-2.5 text-center">إجراءات</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        <tr
                            v-for="(line, i) in form.items"
                            :key="line.key"
                            :data-line-key="line.key"
                            class="transition-colors duration-300"
                            :class="[
                                lineErrors[line.key]
                                    ? 'bg-red-50/70 dark:bg-red-950/30'
                                    : line.key === flashed
                                        ? 'bg-emerald-50/90 dark:bg-emerald-950/40'
                                        : 'hover:bg-slate-50/50 dark:hover:bg-slate-800/40',
                            ]"
                        >
                            <td
                                class="px-3 py-3 text-center align-top text-xs font-medium text-slate-400 tabular-nums"
                                :class="[
                                    lineErrors[line.key]
                                        ? 'border-s-2 border-s-red-300 dark:border-s-red-700'
                                        : line.key === flashed
                                            ? 'border-s-2 border-s-emerald-400'
                                            : '',
                                ]"
                            >
                                {{ i + 1 }}
                            </td>

                            <td class="px-3 py-3 align-top">
                                <button
                                    type="button"
                                    class="rounded-lg px-2 py-1 text-[11px] font-bold tracking-tight transition hover:opacity-80 active:scale-95"
                                    :class="line.line_type === 'SERVICE'
                                        ? 'bg-sky-100 text-sky-800 dark:bg-sky-950 dark:text-sky-300 border border-sky-200 dark:border-sky-800'
                                        : 'bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300 border border-amber-200 dark:border-amber-800'"
                                    title="انقر للتبديل بين مادة وخدمة"
                                    :aria-label="`تبديل نوع السطر ${i + 1}`"
                                    @click="toggleLineType(line)"
                                >
                                    {{ line.line_type === 'SERVICE' ? 'خدمة 🛠' : 'مادة 📦' }}
                                </button>
                            </td>

                            <td class="px-3 py-3 align-top min-w-56">
                                <ItemSelect
                                    v-if="line.line_type === 'SERVICE'"
                                    :items="serviceOptions"
                                    :model-value="line.service_id"
                                    label="الخدمة في السطر"
                                    kind="SERVICE"
                                    placeholder="ابحث عن خدمة..."
                                    :invalid="Boolean(lineErrors[line.key])"
                                    @update:model-value="(id) => onServiceSelected(line, id)"
                                />
                                <ItemSelect
                                    v-else
                                    :items="materialOptions"
                                    :model-value="line.material_id"
                                    label="المادة في السطر"
                                    kind="MATERIAL"
                                    placeholder="ابحث عن مادة..."
                                    :invalid="Boolean(lineErrors[line.key])"
                                    @update:model-value="(id) => onMaterialSelected(line, id)"
                                />

                                <div v-if="line.line_type === 'MATERIAL' && line.material_id" class="mt-1.5">
                                    <span
                                        v-if="getMaterialStockInfo(line)"
                                        class="inline-flex items-center gap-1 rounded-md px-2 py-0.5 text-[11px] font-medium"
                                        :class="[
                                            getMaterialStockInfo(line).isOut
                                                ? 'bg-red-100 text-red-700 dark:bg-red-950/70 dark:text-red-400'
                                                : getMaterialStockInfo(line).isShort
                                                    ? 'bg-amber-100 text-amber-800 dark:bg-amber-950/70 dark:text-amber-400 font-semibold'
                                                    : getMaterialStockInfo(line).isLow
                                                        ? 'bg-yellow-50 text-yellow-800 border border-yellow-200 dark:bg-yellow-950/50 dark:text-yellow-400'
                                                        : 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-400',
                                        ]"
                                    >
                                        <span v-if="getMaterialStockInfo(line).isOut">✕</span>
                                        <span v-else-if="getMaterialStockInfo(line).isShort">⚠</span>
                                        <span v-else>✓</span>
                                        {{ getMaterialStockInfo(line).label }}
                                    </span>
                                </div>
                            </td>

                            <td class="px-3 py-3 align-top">
                                <div class="flex items-center justify-center gap-1">
                                    <button
                                        type="button"
                                        class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-slate-300 bg-slate-50 text-sm font-bold text-slate-700 transition hover:bg-slate-100 active:scale-90 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700"
                                        title="إنقاص الكمية"
                                        :aria-label="`إنقاص كمية السطر ${i + 1}`"
                                        @click="decrementQty(line)"
                                    >
                                        −
                                    </button>
                                    <input
                                        v-model="line.quantity"
                                        type="number"
                                        step="0.001"
                                        min="0.001"
                                        required
                                        inputmode="decimal"
                                        :aria-label="`كمية السطر ${i + 1}`"
                                        class="w-16 rounded-lg border px-1 py-1.5 text-center text-sm font-semibold tabular-nums transition focus:outline-none dark:bg-slate-800 dark:text-slate-100"
                                        :class="stockWarning(line) ? 'border-red-300 text-red-600 focus:border-red-500' : 'border-slate-300 focus:border-blue-500 dark:border-slate-700'"
                                    />
                                    <button
                                        type="button"
                                        class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-slate-300 bg-slate-50 text-sm font-bold text-slate-700 transition hover:bg-slate-100 active:scale-90 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700"
                                        title="زيادة الكمية"
                                        :aria-label="`زيادة كمية السطر ${i + 1}`"
                                        @click="incrementQty(line)"
                                    >
                                        +
                                    </button>
                                </div>
                            </td>

                            <td class="px-3 py-3 align-top">
                                <div class="relative">
                                    <input
                                        v-model="line.unit_price"
                                        type="number"
                                        step="0.01"
                                        min="0"
                                        required
                                        inputmode="decimal"
                                        :aria-label="`سعر الوحدة للسطر ${i + 1}`"
                                        class="w-full rounded-xl border border-slate-300 bg-white px-2.5 py-1.5 pe-6 text-sm tabular-nums focus:border-blue-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                                    />
                                    <span class="pointer-events-none absolute inset-y-0 left-2 flex items-center text-xs text-slate-400">
                                        {{ doc.symbol.value }}
                                    </span>
                                </div>
                            </td>

                            <td class="px-3 py-3 align-top">
                                <div class="relative">
                                    <input
                                        v-model="line.discount_amount"
                                        type="number"
                                        step="0.01"
                                        min="0"
                                        inputmode="decimal"
                                        :aria-label="`خصم السطر ${i + 1}`"
                                        class="w-full rounded-xl border border-slate-300 bg-white px-2.5 py-1.5 pe-6 text-sm tabular-nums focus:border-blue-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                                        :class="lineDiscountOver(line) ? 'border-red-300 text-red-600' : ''"
                                    />
                                    <span class="pointer-events-none absolute inset-y-0 left-2 flex items-center text-xs text-slate-400">
                                        {{ doc.symbol.value }}
                                    </span>
                                </div>
                                <p v-if="lineDiscountOver(line)" class="mt-1 text-[10px] text-red-600">أكبر من الإجمالي</p>
                            </td>

                            <td class="px-3 py-3 text-left align-top font-bold text-slate-900 tabular-nums dark:text-slate-100">
                                {{ docMoney(Math.max(0, lineTotal(line))) }}
                            </td>

                            <td class="px-3 py-3 text-center align-top">
                                <div class="flex items-center justify-center gap-1">
                                    <button
                                        type="button"
                                        class="flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-slate-800 dark:hover:text-slate-200"
                                        title="نسخ هذا السطر"
                                        :aria-label="`نسخ السطر ${i + 1}`"
                                        @click="duplicateLine(i)"
                                    >
                                        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                                            <path d="M7 3.5A1.5 1.5 0 0 1 8.5 2h3.879a1.5 1.5 0 0 1 1.06.44l3.122 3.12a1.5 1.5 0 0 1 .439 1.061V14.5A1.5 1.5 0 0 1 15.5 16h-7A1.5 1.5 0 0 1 7 14.5v-11Z" />
                                            <path d="M4.5 6A1.5 1.5 0 0 0 3 7.5v9A1.5 1.5 0 0 0 4.5 18h7a1.5 1.5 0 0 0 1.5-1.5v-.5a.75.75 0 0 0-1.5 0v.5a.5.5 0 0 1-.5.5h-7a.5.5 0 0 1-.5-.5v-9a.5.5 0 0 1 .5-.5h.5a.75.75 0 0 0 0-1.5h-.5Z" />
                                        </svg>
                                    </button>
                                    <button
                                        type="button"
                                        :aria-label="`حذف السطر ${i + 1}`"
                                        class="flex h-8 w-8 items-center justify-center rounded-lg text-red-500 transition hover:bg-red-50 hover:text-red-700 dark:hover:bg-red-950/60"
                                        title="حذف هذا السطر"
                                        @click="removeLine(i)"
                                    >
                                        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                                            <path fill-rule="evenodd" d="M8.75 1A2.75 2.75 0 0 0 6 3.75v.443c-.795.077-1.584.176-2.365.298a.75.75 0 1 0 .23 1.482l.149-.022.841 10.518A2.75 2.75 0 0 0 7.596 19h4.807a2.75 2.75 0 0 0 2.742-2.53l.841-10.52.149.023a.75.75 0 0 0 .23-1.482A41.03 41.03 0 0 0 14 4.193V3.75A2.75 2.75 0 0 0 11.25 1h-2.5ZM10 4c.84 0 1.673.025 2.5.075V3.75c0-.69-.56-1.25-1.25-1.25h-2.5c-.69 0-1.25.56-1.25 1.25v.325C8.327 4.025 9.16 4 10 4ZM8.58 7.72a.75.75 0 0 0-1.5.06l.3 7.5a.75.75 0 1 0 1.5-.06l-.3-7.5Zm4.34.06a.75.75 0 1 0-1.5-.06l-.3 7.5a.75.75 0 1 0 1.5.06l.3-7.5Z" clip-rule="evenodd" />
                                        </svg>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>

                <!-- بطاقات عرض البنود للهواتف في الوضع التفصيلي -->
                <ul class="divide-y divide-slate-100 md:hidden dark:divide-slate-800">
                    <li
                        v-for="(line, i) in form.items"
                        :key="line.key"
                        :data-line-key="line.key"
                        class="space-y-3 p-4 transition-colors"
                        :class="[
                            lineErrors[line.key]
                                ? 'bg-red-50/70 dark:bg-red-950/30'
                                : line.key === flashed
                                    ? 'bg-emerald-50 dark:bg-emerald-950/40'
                                    : '',
                        ]"
                    >
                        <div class="flex items-center justify-between gap-2 border-b border-slate-100 pb-2 dark:border-slate-800">
                            <div class="flex items-center gap-2">
                                <span class="text-xs font-bold text-slate-400 tabular-nums">#{{ i + 1 }}</span>
                                <button
                                    type="button"
                                    class="rounded-lg px-2 py-0.5 text-[11px] font-bold"
                                    :class="line.line_type === 'SERVICE' ? 'bg-sky-100 text-sky-800 dark:bg-sky-950 dark:text-sky-300' : 'bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300'"
                                    :aria-label="`تبديل نوع السطر ${i + 1}`"
                                    @click="toggleLineType(line)"
                                >
                                    {{ line.line_type === 'SERVICE' ? 'خدمة 🛠' : 'مادة 📦' }}
                                </button>
                            </div>
                            <div class="flex items-center gap-2">
                                <button type="button" class="text-xs text-slate-400 hover:text-slate-600 dark:hover:text-slate-300" :aria-label="`نسخ السطر ${i + 1}`" @click="duplicateLine(i)">نسخ</button>
                                <button type="button" class="text-xs text-red-500 hover:text-red-700" :aria-label="`حذف السطر ${i + 1}`" @click="removeLine(i)">حذف</button>
                            </div>
                        </div>

                        <div>
                            <ItemSelect
                                v-if="line.line_type === 'SERVICE'"
                                :items="serviceOptions"
                                :model-value="line.service_id"
                                label="الخدمة في السطر"
                                kind="SERVICE"
                                placeholder="ابحث عن خدمة..."
                                :invalid="Boolean(lineErrors[line.key])"
                                @update:model-value="(id) => onServiceSelected(line, id)"
                            />
                            <ItemSelect
                                v-else
                                :items="materialOptions"
                                :model-value="line.material_id"
                                label="المادة في السطر"
                                kind="MATERIAL"
                                placeholder="ابحث عن مادة..."
                                :invalid="Boolean(lineErrors[line.key])"
                                @update:model-value="(id) => onMaterialSelected(line, id)"
                            />
                            <p v-if="stockWarning(line)" class="mt-1 text-xs text-red-600 dark:text-red-400">{{ stockWarning(line) }}</p>
                            <p v-if="lineErrors[line.key]" class="mt-1 text-xs font-semibold text-red-600 dark:text-red-400">{{ lineErrors[line.key] }}</p>
                        </div>

                        <div class="grid grid-cols-3 gap-2">
                            <div>
                                <label class="block text-[11px] text-slate-500 dark:text-slate-400">الكمية</label>
                                <div class="mt-1 flex items-center gap-1">
                                    <button type="button" class="flex h-9 w-8 items-center justify-center rounded-lg border border-slate-300 bg-slate-50 text-sm font-bold dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200" :aria-label="`إنقاص كمية السطر ${i + 1}`" @click="decrementQty(line)">−</button>
                                    <input v-model="line.quantity" type="number" step="0.001" min="0.001" inputmode="decimal" class="w-full rounded-lg border border-slate-300 py-1 text-center text-sm font-semibold tabular-nums dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100" />
                                    <button type="button" class="flex h-9 w-8 items-center justify-center rounded-lg border border-slate-300 bg-slate-50 text-sm font-bold dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200" :aria-label="`زيادة كمية السطر ${i + 1}`" @click="incrementQty(line)">+</button>
                                </div>
                            </div>
                            <div>
                                <label class="block text-[11px] text-slate-500 dark:text-slate-400">السعر ({{ doc.symbol.value }})</label>
                                <input v-model="line.unit_price" type="number" step="0.01" min="0" inputmode="decimal" class="mt-1 w-full rounded-lg border border-slate-300 p-1.5 text-sm tabular-nums dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100" />
                            </div>
                            <div>
                                <label class="block text-[11px] text-slate-500 dark:text-slate-400">الخصم ({{ doc.symbol.value }})</label>
                                <input v-model="line.discount_amount" type="number" step="0.01" min="0" inputmode="decimal" class="mt-1 w-full rounded-lg border border-slate-300 p-1.5 text-sm tabular-nums dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100" />
                            </div>
                        </div>

                        <div class="flex items-center justify-between pt-1">
                            <span class="text-xs text-slate-500 dark:text-slate-400">إجمالي السطر:</span>
                            <span class="font-bold tabular-nums text-slate-900 dark:text-slate-100">
                                {{ docMoney(Math.max(0, lineTotal(line))) }}
                            </span>
                        </div>
                    </li>
                </ul>
            </div>
        </div>

        <!-- -------------------- Discounts & Quick Tender (Simple vs Detailed) -->
        <div class="grid gap-5 md:grid-cols-2">
            <!-- كرت الخصم -->
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs dark:border-slate-800 dark:bg-slate-900">
                <div class="mb-3.5 flex items-center gap-2 border-b border-slate-100 pb-3 text-sm font-semibold text-slate-800 dark:border-slate-800 dark:text-slate-200">
                    <span class="flex h-6 w-6 items-center justify-center rounded-lg bg-purple-100 text-xs text-purple-700 dark:bg-purple-950 dark:text-purple-400">
                        🏷
                    </span>
                    {{ isSimple ? 'الخصم السريع على الفاتورة' : 'خصم الفاتورة العام والملاحظات' }}
                </div>

                <div class="space-y-4">
                    <!-- أزرار الاختيار السريع للخصم في كلا الوضعين -->
                    <div class="flex flex-wrap items-center gap-1.5">
                        <button
                            type="button"
                            class="inline-flex h-8 items-center rounded-xl border px-3 text-xs font-bold transition active:scale-95 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500/40"
                            :class="form.discount_type === 'NONE'
                                ? 'border-blue-600 bg-blue-50 text-blue-700 dark:bg-blue-950 dark:text-blue-300 ring-1 ring-blue-500'
                                : 'border-slate-200 text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300'"
                            @click="form.discount_type = 'NONE'; form.discount_value = '0'"
                        >
                            بدون خصم
                        </button>
                        <button
                            v-for="pct in [5, 10, 15, 20]"
                            :key="pct"
                            type="button"
                            class="inline-flex h-8 items-center rounded-xl border px-3 text-xs font-bold transition active:scale-95 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500/40"
                            :class="form.discount_type === 'PERCENT' && Number(form.discount_value) === pct
                                ? 'border-blue-600 bg-blue-50 text-blue-700 dark:bg-blue-950 dark:text-blue-300 ring-1 ring-blue-500'
                                : 'border-slate-200 text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300'"
                            @click="form.discount_type = 'PERCENT'; form.discount_value = String(pct)"
                        >
                            {{ pct }}%
                        </button>
                        <button
                            v-if="!isSimple"
                            v-for="amt in quickFixedDiscounts"
                            :key="amt"
                            type="button"
                            class="inline-flex h-8 items-center rounded-xl border px-3 text-xs font-bold transition active:scale-95 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500/40"
                            :class="form.discount_type === 'FIXED' && Number(form.discount_value) === amt
                                ? 'border-blue-600 bg-blue-50 text-blue-700 dark:bg-blue-950 dark:text-blue-300 ring-1 ring-blue-500'
                                : 'border-slate-200 text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300'"
                            @click="form.discount_type = 'FIXED'; form.discount_value = String(amt)"
                        >
                            {{ amt }} {{ doc.symbol.value }}
                        </button>
                    </div>

                    <div
                        v-if="form.discount_type !== 'NONE' && totals.discount_amount > 0"
                        class="flex items-center justify-between rounded-lg border border-purple-100 bg-purple-50/70 px-3 py-2 text-xs text-purple-900 dark:border-purple-900/60 dark:bg-purple-950/40 dark:text-purple-200"
                    >
                        <span>تم تطبيق خصم الفاتورة</span>
                        <span class="font-bold tabular-nums">−{{ docMoney(totals.discount_amount) }}</span>
                    </div>

                    <!-- الحقول اليدوية للخصم والملاحظات (تظهر في التفصيلي أو إذا طلب المستخدم خصم مخصص) -->
                    <div v-if="!isSimple" class="grid gap-3 sm:grid-cols-2 pt-2">
                        <Field v-slot="{ id }" label="نوع الخصم">
                            <select
                                :id="id"
                                v-model="form.discount_type"
                                class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                                @change="onDiscountTypeChange"
                            >
                                <option value="NONE">بدون خصم</option>
                                <option value="PERCENT">نسبة مئوية (%)</option>
                                <option value="FIXED">مبلغ ثابت ({{ doc.symbol.value }})</option>
                            </select>
                        </Field>

                        <Field v-slot="{ id }" :label="form.discount_type === 'PERCENT' ? 'نسبة الخصم (٪)' : 'قيمة الخصم (' + doc.symbol.value + ')'">
                            <input
                                :id="id"
                                v-model="form.discount_value"
                                type="number"
                                step="0.01"
                                min="0"
                                inputmode="decimal"
                                :disabled="form.discount_type === 'NONE'"
                                class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm tabular-nums focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100 disabled:bg-slate-50 disabled:text-slate-400 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 dark:disabled:bg-slate-900"
                            />
                        </Field>
                    </div>

                    <p v-if="discountCapped" class="rounded-lg bg-amber-50 p-2 text-xs text-amber-800 dark:bg-amber-950/60 dark:text-amber-300">
                        قيمة الخصم أكبر من مجموع الفاتورة — طُبّق الخصم بحدّ المجموع الأقصى.
                    </p>

                    <Field v-if="!isSimple" v-slot="{ id }" label="ملاحظات مطبوعة على الفاتورة">
                        <input
                            :id="id"
                            v-model.trim="form.notes"
                            type="text"
                            placeholder="مثال: شروط الضمان، مدة الاستبدال، أو تفاصيل خاصة..."
                            class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                        />
                    </Field>
                </div>
            </div>

            <!-- كرت الدفع عند الصندوق وحاسبة النقدية والباقي -->
            <div v-if="canCollect" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs dark:border-slate-800 dark:bg-slate-900">
                <div class="mb-3.5 flex items-center justify-between border-b border-slate-100 pb-3 dark:border-slate-800">
                    <div class="flex items-center gap-2 text-sm font-semibold text-slate-800 dark:text-slate-200">
                        <span class="flex h-6 w-6 items-center justify-center rounded-lg bg-emerald-100 text-xs text-emerald-700 dark:bg-emerald-950 dark:text-emerald-400">
                            💵
                        </span>
                        {{ isSimple ? 'المحاسبة النقدية واستلام المبلغ' : 'الدفع عند الصندوق وحاسبة الباقي' }}
                    </div>
                    <span
                        class="rounded-full px-2.5 py-0.5 text-xs font-semibold"
                        :class="paymentStatusBadge.tone"
                    >
                        {{ paymentStatusBadge.text }}
                    </span>
                </div>

                <div class="space-y-4">
                    <!-- أزرار الدفع السريع -->
                    <div class="flex flex-wrap items-center gap-2">
                        <button
                            type="button"
                            class="rounded-xl border px-3.5 py-1.5 text-xs font-semibold transition active:scale-95"
                            :class="paidIsFull
                                ? 'border-emerald-600 bg-emerald-50 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300 ring-2 ring-emerald-400'
                                : 'border-slate-300 text-slate-700 hover:border-emerald-500 hover:text-emerald-700 dark:border-slate-700 dark:text-slate-300'"
                            @click="setFullPayment"
                        >
                            ✓ دفع كامل ({{ docMoney(totals.total) }}) [F9]
                        </button>
                        <button
                            type="button"
                            class="rounded-xl border px-3.5 py-1.5 text-xs font-semibold transition active:scale-95"
                            :class="paidNow === 0
                                ? 'border-blue-600 bg-blue-50 text-blue-700 dark:bg-blue-950 dark:text-blue-300 ring-2 ring-blue-400'
                                : 'border-slate-300 text-slate-700 hover:border-blue-500 hover:text-blue-700 dark:border-slate-700 dark:text-slate-300'"
                            @click="setOnAccountPayment"
                        >
                            على الحساب (آجل)
                        </button>
                    </div>

                    <!-- الحقول الرقمية: المستلم من العميل والمدفوع للفاتورة -->
                    <div class="grid gap-3 sm:grid-cols-2">
                        <Field v-slot="{ id }" label="المستلم نقداً من العميل">
                            <div class="relative">
                                <input
                                    :id="id"
                                    v-model="tenderedAmount"
                                    type="number"
                                    step="0.01"
                                    min="0"
                                    inputmode="decimal"
                                    placeholder="المبلغ المسلَّم..."
                                    class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 pe-8 text-sm font-semibold tabular-nums focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                                    @input="onTenderedInput"
                                />
                                <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-xs text-slate-400">
                                    {{ doc.symbol.value }}
                                </span>
                            </div>
                        </Field>

                        <Field v-slot="{ id }" label="المبلغ المدفوع على الفاتورة">
                            <div class="relative">
                                <input
                                    :id="id"
                                    v-model="form.paid_now"
                                    type="number"
                                    step="0.01"
                                    min="0"
                                    inputmode="decimal"
                                    placeholder="0.00"
                                    class="w-full rounded-xl border px-3 py-2 pe-8 text-sm font-bold tabular-nums focus:outline-none focus:ring-2 focus:ring-blue-100 dark:bg-slate-800 dark:text-slate-100"
                                    :class="overPaid
                                        ? 'border-red-300 focus:border-red-500'
                                        : 'border-slate-300 focus:border-blue-500 dark:border-slate-700'"
                                />
                                <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-xs text-slate-400">
                                    {{ doc.symbol.value }}
                                </span>
                            </div>
                        </Field>
                    </div>

                    <!-- فئات نقدية سريعة للمستلم -->
                    <div v-if="totals.total > 0" class="flex flex-wrap items-center gap-1.5">
                        <span class="text-xs text-slate-400">مبالغ مقترحة:</span>
                        <button
                            v-for="amt in suggestedCashBills"
                            :key="amt"
                            type="button"
                            class="inline-flex h-7 items-center rounded-lg border border-slate-200 bg-slate-50 px-2.5 text-xs font-medium text-slate-700 hover:bg-emerald-50 hover:text-emerald-800 hover:border-emerald-300 dark:border-slate-800 dark:bg-slate-800 dark:text-slate-300"
                            @click="applyCashBill(amt)"
                        >
                            {{ amt }} {{ doc.symbol.value }}
                        </button>
                    </div>

                    <!-- صندوق نتيجة الحساب: الباقي للعميل أو المتبقي على الفاتورة -->
                    <div
                        v-if="changeDue > 0"
                        class="flex items-center justify-between rounded-xl border border-emerald-200 bg-emerald-50/90 p-3 text-sm text-emerald-900 shadow-xs dark:border-emerald-900 dark:bg-emerald-950/60 dark:text-emerald-300"
                    >
                        <div class="flex items-center gap-2">
                            <span class="text-lg">🪙</span>
                            <span class="font-medium">الباقي للعميل (الفكّة الواجب إرجاعها):</span>
                        </div>
                        <span class="text-lg font-extrabold tabular-nums">
                            {{ docMoney(changeDue) }}
                        </span>
                    </div>

                    <div
                        v-else-if="paidNow > 0 && paidNow < totals.total"
                        class="flex items-center justify-between rounded-xl border border-blue-200 bg-blue-50/70 p-3 text-xs text-blue-900 dark:border-blue-900 dark:bg-blue-950/40 dark:text-blue-300"
                    >
                        <span>يتبقى ذمّة على حساب العميل:</span>
                        <strong class="text-sm tabular-nums font-bold">
                            {{ docMoney(totals.total - paidNow) }}
                        </strong>
                    </div>

                    <div v-else-if="overPaid" class="rounded-xl border border-red-200 bg-red-50 p-2.5 text-xs text-red-700 dark:bg-red-950/50 dark:text-red-300">
                        المبلغ المقيد كدفعة أكبر من إجمالي الفاتورة — استعمل حقل «المستلم من العميل» لحساب الباقي.
                    </div>
                </div>
            </div>
        </div>

        <!-- ----------------------------------------- Sticky POS Bottom Action Bar -->
        <div
            ref="bottomBar"
            class="fixed inset-x-0 bottom-0 z-30 border-t border-slate-200 bg-white/95 backdrop-blur-md shadow-[0_-10px_40px_-20px_rgba(15,23,42,0.8)] dark:border-slate-800 dark:bg-slate-900/95 lg:ps-[var(--sidebar-w,16rem)]"
        >
            <div class="mx-auto flex max-w-6xl flex-col gap-3 px-4 py-3 sm:px-6 lg:flex-row lg:items-center lg:justify-between lg:gap-6">
                <!-- ملخص الحسابات المالية -->
                <div class="flex min-w-0 flex-wrap items-center justify-between gap-x-6 gap-y-2 lg:flex-1 lg:justify-start">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-x-2 gap-y-1 text-[11px] text-slate-500 dark:text-slate-400">
                            <span>المجموع: <b class="tabular-nums text-slate-800 dark:text-slate-200">{{ docMoney(totals.subtotal) }}</b></span>
                            <span v-if="totals.discount_amount > 0" class="text-red-500">
                                · الخصم: <b class="tabular-nums">−{{ docMoney(totals.discount_amount) }}</b>
                            </span>
                            <span v-if="paidNow > 0" class="text-emerald-600 dark:text-emerald-400">
                                · المدفوع: <b class="tabular-nums">{{ docMoney(paidNow) }}</b>
                            </span>
                            <span v-if="form.items.length" class="tabular-nums">
                                · {{ form.items.length }} بنود
                            </span>
                        </div>

                        <!-- الإجمالي الصافي بخط كبير وواضح -->
                        <div class="flex items-baseline gap-2" aria-live="polite" aria-atomic="true">
                            <span class="text-xl font-black tabular-nums tracking-tight text-slate-900 dark:text-white sm:text-2xl">
                                {{ docMoney(totals.total) }}
                            </span>
                            <span v-if="secondaryEquivalent" class="text-xs font-semibold text-slate-500 dark:text-slate-400">
                                ({{ secondaryEquivalent }})
                            </span>
                        </div>
                    </div>

                    <!-- رصيد الباقي أو الذمة المتبقية -->
                    <div
                        v-if="paidNow > 0 && !overPaid"
                        class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs dark:border-slate-800 dark:bg-slate-800/60"
                    >
                        <template v-if="paidIsFull">
                            <span class="inline-flex items-center gap-1 font-bold text-emerald-600 dark:text-emerald-400">
                                <span aria-hidden="true">✓</span>
                                <span>مسددة بالكامل</span>
                            </span>
                        </template>
                        <template v-else>
                            <span class="text-slate-500">المتبقي:</span>
                            <strong class="ms-1 text-sm font-bold tabular-nums text-amber-700 dark:text-amber-400">
                                {{ docMoney(Math.max(0, totals.total - paidNow)) }}
                            </strong>
                        </template>
                    </div>
                    <div
                        v-else-if="paidNow === 0 && form.items.length"
                        class="hidden rounded-xl border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs text-slate-500 dark:border-slate-800 dark:bg-slate-800/60 lg:block"
                    >
                        الدفع سيُحدَّد عند الحفظ أو بعد الترحيل
                    </div>
                </div>

                <!-- أزرار الإجراءات الرئيسية -->
                <div class="flex w-full items-center gap-2.5 sm:w-auto">
                    <button
                        type="button"
                        class="flex-1 rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 shadow-xs transition hover:bg-slate-50 active:scale-95 sm:flex-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700"
                        @click="$router.back()"
                    >
                        إلغاء
                    </button>

                    <button
                        type="submit"
                        :disabled="saving || Boolean(savedInvoice) || !form.items.length"
                        :title="!form.items.length ? 'أضف بنداً واحداً على الأقل لحفظ الفاتورة' : (canPost ? 'حفظ واعتماد وترحيل الفاتورة' : 'حفظ الفاتورة كمسودة')"
                        class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl bg-blue-600 px-5 py-2.5 text-sm font-bold text-white shadow-md shadow-blue-500/20 transition hover:bg-blue-700 active:scale-95 disabled:cursor-not-allowed disabled:opacity-50 sm:flex-none sm:px-6"
                    >
                        <svg v-if="saving" class="h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v4a4 4 0 0 0-4 4H4Z"></path>
                        </svg>
                        <AppIcon v-else name="check" class="h-4 w-4" />
                        <span>{{ saving ? 'جارٍ الحفظ...' : (isEdit ? 'حفظ التعديل' : (canPost ? 'حفظ واعتماد' : 'حفظ كمسودة')) }}</span>
                        <span class="hidden text-blue-200 text-xs font-normal font-mono sm:inline">[Ctrl+↵]</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- --------------------------------- نافذة الترحيل وتأكيد القبض المالي -->
        <SalePostModal
            :open="Boolean(savedInvoice)"
            :invoice="savedInvoice"
            :collect="doc.toUsd(form.paid_now)"
            :collect-in-currency="doc.foreign.value ? form.paid_now : ''"
            cancel-label="لاحقاً"
            @close="leaveWithoutPosting"
            @posted="onPosted"
            @stale="goToList"
        />

        <!-- --------------------------- نافذة الإضافة السريعة لمادة غير مسجلة -->
        <MaterialQuickAddModal
            v-if="canCreateMaterial"
            :open="quickOpen"
            :prefill="quickPrefill"
            @close="closeQuickAdd"
            @created="onMaterialCreated"
            @use-existing="onMaterialPicked"
        />

        <!-- ----------------------------- نافذة دليل اختصارات لوحة المفاتيح -->
        <BaseModal
            :open="showShortcutsModal"
            title="اختصارات لوحة المفاتيح لنقطة البيع"
            subtitle="اختصارات سريعة مصممة لإنجاز عمليات البيع والمحاسبة دون الحاجة للفأرة"
            max-width="max-w-lg"
            @close="showShortcutsModal = false"
        >
            <div class="space-y-3 py-2 text-sm">
                <div
                    v-for="s in shortcutKeys"
                    :key="s.key"
                    class="flex items-center justify-between rounded-xl border border-slate-100 bg-slate-50/70 px-3.5 py-2.5 dark:border-slate-800 dark:bg-slate-800/60"
                >
                    <span class="text-slate-700 dark:text-slate-300 font-medium">{{ s.desc }}</span>
                    <kbd class="rounded-lg border border-slate-300 bg-white px-2 py-1 font-mono text-xs font-bold text-slate-800 shadow-2xs dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200">
                        {{ s.key }}
                    </kbd>
                </div>
            </div>
            <div class="mt-4 flex justify-end">
                <button
                    type="button"
                    class="rounded-xl bg-slate-900 px-4 py-2 text-xs font-semibold text-white transition hover:bg-slate-800 dark:bg-slate-700 dark:hover:bg-slate-600"
                    @click="showShortcutsModal = false"
                >
                    فهمت ذلك
                </button>
            </div>
        </BaseModal>
    </form>
</template>

<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import Field from '../../components/ui/FormField.vue';
import EmptyState from '../../components/ui/EmptyState.vue';
import BaseModal from '../../components/ui/BaseModal.vue';
import ScanBox from '../../components/forms/ScanBox.vue';
import CustomerSelect from '../../components/forms/CustomerSelect.vue';
import ItemSelect from '../../components/forms/ItemSelect.vue';
import MaterialQuickAddModal from '../../components/forms/MaterialQuickAddModal.vue';
import SalePostModal from '../../components/sales/SalePostModal.vue';
import { salesApi, servicesApi, materialsApi, customersApi } from '../../services/api';
import { usePermissions } from '../../composables/usePermissions';
import { useToast } from '../../composables/useToast';
import { useConfirm } from '../../composables/useConfirm';
import { useDisplayMode } from '../../composables/useDisplayMode';
import { useCurrencies, fromBase, formatIn } from '../../composables/useCurrencies';
import { apiFieldErrors, apiMessage, formatUsd, formatQty, isoDate } from '../../utils/format';
import { linePrices, useDocumentCurrency } from '../../composables/useDocumentCurrency';
import DocumentCurrencyPicker from '../../components/forms/DocumentCurrencyPicker.vue';
import AppIcon from '../../components/ui/AppIcon.vue';

const route = useRoute();
const router = useRouter();
const toast = useToast();
const confirm = useConfirm();
const { can } = usePermissions();
const { isSimple } = useDisplayMode();
const currencyStore = useCurrencies();

const isEdit = Boolean(route.params.id);
const canPost = can('sales.post');
const canCollect = canPost && can('payments.create') && can('payments.confirm');
const canCreateMaterial = can('materials.create');

const loadedCustomer = ref(null);
const defaultCashCustomer = ref(null);
const showCustomerPickerInSimple = ref(false);
const customerSelect = ref(null);
const services = ref([]);
const materials = ref([]);
const saving = ref(false);
const error = ref('');
const errors = ref({});
const scanBox = ref(null);
const flashed = ref(null);
const savedInvoice = ref(null);
const showShortcutsModal = ref(false);

// حاسبة النقدية المستلمة والباقي للعميل
const tenderedAmount = ref('');

// مسودة غير محفوظة للحماية من إعادة تحميل الصفحة
const hasUnsavedDraft = ref(false);
const unsavedDraftCount = ref(0);
const DRAFT_STORAGE_KEY = 'sales_invoice_form_draft';

// نافذة إضافة مادة جديدة على الطاير
const quickOpen = ref(false);
const quickPrefill = ref({});
let quickTargetLine = null;

// لوحة المواد والخدمات السريعة في الوضع المبسط
const quickItemTab = ref('all'); // 'all', 'materials', 'services'
const quickItemSearch = ref('');
const catalogLoading = ref(true);

const quickTabs = [
    { value: 'all', label: 'الكل', icon: '✨' },
    { value: 'materials', label: 'مواد', icon: '📦' },
    { value: 'services', label: 'خدمات', icon: '🛠' },
];

let keySeq = 0;

const form = reactive({
    customer_id: '',
    invoice_date: isoDate(),
    due_date: '',
    discount_type: 'NONE',
    discount_value: '0',
    // الأسعار والخصم والمدفوع تُكتب بعملة الفاتورة؛ الخادم يقيّد ما يعادلها
    // بالدولار بسعر الصرف هذا.
    currency_code: 'USD',
    exchange_rate: '1',
    notes: '',
    items: [],
    paid_now: '',
});

const doc = useDocumentCurrency(form);

/** A figure on this invoice, in the invoice's own currency. */
function docMoney(value) {
    return doc.money(value);
}

const lineErrors = reactive({});
const bottomBar = ref(null);
const errorBox = ref(null);
let bottomBarObserver = null;

function clearLineError(line) {
    if (line?.key != null) delete lineErrors[line.key];
}

function setLineError(line, message) {
    if (line?.key != null) lineErrors[line.key] = message;
}

const shortcutKeys = [
    { key: 'F2 أو /', desc: 'التركيز على حقل مسح الباركود والبحث' },
    { key: 'F4', desc: 'التركيز على اختيار العميل' },
    { key: 'F7', desc: 'إضافة سطر مادة جديد' },
    { key: 'F9', desc: 'دفع المبلغ كاملاً نقداً' },
    { key: 'Ctrl + Enter أو F8', desc: 'حفظ واعتماد الفاتورة مباشرة' },
    { key: 'F1', desc: 'عرض نافذة الاختصارات هذه' },
    { key: 'Esc', desc: 'إغلاق النوافذ المنبثقة والعودة' },
];

/**
 * رسالة الخطأ في أعلى الصفحة: لا بدّ أن تصل إلى العين حين تخرج الصفحة إلى
 * أعلى الشاشة عند فشل التحقق.
 */
watch(
    () => error.value,
    (message) => {
        if (!message) return;
        nextTick(() => {
            errorBox.value?.scrollIntoView({ behavior: 'smooth', block: 'center' });
        });
    }
);

function onCustomerChange(customer) {
    loadedCustomer.value = customer;
    if (customer && errors.value.customer_id) {
        errors.value = { ...errors.value, customer_id: undefined };
    }
}

async function ensureCashCustomer() {
    if (defaultCashCustomer.value) {
        form.customer_id = defaultCashCustomer.value.id;
        loadedCustomer.value = defaultCashCustomer.value;
        showCustomerPickerInSimple.value = false;
        toast.success(`تم اختيار «${defaultCashCustomer.value.name}»`);
        return;
    }

    try {
        const res = await salesApi.customerOptions({ search: 'نقدي', per_page: 5 });
        const items = res.items || [];
        const found = items.find((c) => c.name.includes('نقدي') || c.name.includes('عام')) || items[0];
        if (found) {
            defaultCashCustomer.value = found;
            form.customer_id = found.id;
            loadedCustomer.value = found;
            showCustomerPickerInSimple.value = false;
            toast.success(`تم اختيار «${found.name}»`);
            return;
        }

        if (can('customers.create')) {
            const { data } = await customersApi.store({ name: 'زبون نقدي' });
            if (data?.id) {
                defaultCashCustomer.value = data;
                form.customer_id = data.id;
                loadedCustomer.value = data;
                showCustomerPickerInSimple.value = false;
                toast.success('تم إنشاء واختيار «زبون نقدي» تلقائياً');
                return;
            }
        }
    } catch {}

    showCustomerPickerInSimple.value = true;
    nextTick(() => customerSelect.value?.focus());
}

function fieldClass(field) {
    return errors.value[field]
        ? 'border-red-300 focus:border-red-500 focus:ring-red-100'
        : 'border-slate-300 focus:border-blue-500 focus:ring-blue-100 dark:border-slate-700';
}

// --------------------------------------------------- Quick Items Palette

const materialOptions = computed(() =>
    materials.value.map((m) => ({
        kind: 'MATERIAL',
        id: m.id,
        name: m.name,
        code: m.sku || m.barcode || '',
        price: m.sale_price,
        stock: Number(m.stock_quantity) || 0,
    }))
);

const serviceOptions = computed(() =>
    services.value.map((s) => ({
        kind: 'SERVICE',
        id: s.id,
        name: s.name,
        code: '',
        price: s.default_price,
        stock: null,
    }))
);

/** كل ما يمرّ بالتصفية، قبل القصّ: اللوحة تعرض جزءاً منه فقط. */
const quickItemsAll = computed(() => {
    let list = [];
    if (quickItemTab.value === 'all' || quickItemTab.value === 'materials') {
        list = list.concat(
            materials.value.map((m) => ({
                kind: 'MATERIAL',
                id: m.id,
                name: m.name,
                code: m.sku || m.barcode || '',
                price: m.sale_price,
                stock: Number(m.stock_quantity) || 0,
                unit_id: m.unit_id,
            }))
        );
    }
    if (quickItemTab.value === 'all' || quickItemTab.value === 'services') {
        list = list.concat(
            services.value.map((s) => ({
                kind: 'SERVICE',
                id: s.id,
                name: s.name,
                code: '',
                price: s.default_price,
                stock: null,
                unit_id: s.unit_id,
            }))
        );
    }

    const term = quickItemSearch.value.trim().toLowerCase();
    if (term) {
        list = list.filter((it) => it.name.toLowerCase().includes(term) || (it.code && it.code.toLowerCase().includes(term)));
    }

    return list;
});

const QUICK_ITEMS_LIMIT = 18;

const quickItemsList = computed(() => quickItemsAll.value.slice(0, QUICK_ITEMS_LIMIT));

/** اللوحة تعرض أول ١٨ عنصراً فقط؛ الباقي موجود ويُبحث عنه بالحقل المجاور. */
const quickItemsHidden = computed(() => Math.max(0, quickItemsAll.value.length - QUICK_ITEMS_LIMIT));

// ------------------------------------------------------------------- Lines

function newLine(lineType, overrides = {}) {
    return {
        key: ++keySeq,
        line_type: lineType,
        service_id: '',
        material_id: '',
        quantity: '1',
        unit_price: '0.00',
        discount_amount: '0',
        description: null,
        unit_id: null,
        is_new: false,
        ...overrides,
    };
}

/**
 * البند الجديد يقع في آخر السلة، وقد تكون السلة أطول من الشاشة: بلا إظهار
 * له لا يعرف الكاشير أين وصل، فيبدو وكأنّ النقرة لم تُحسَب.
 *
 * السطر الواحد مرسوم مرّتين — جدولاً على الشاشات الواسعة وبطاقات على
 * الضيّقة — فالعنصر المرئي هو وحده الذي يُمرَّر إليه.
 */
function revealLine(key) {
    nextTick(() => {
        const rows = document.querySelectorAll(`[data-line-key="${key}"]`);
        const visible = [...rows].find((el) => el.getClientRects().length > 0) || rows[0];
        visible?.scrollIntoView({ behavior: 'smooth', block: 'center' });
    });
}

function addBlankLine(type) {
    const line = newLine(type);
    form.items.push(line);
    flash(line.key);
    revealLine(line.key);
}

let lastRemoved = null;
let lastRemovedIndex = null;

function removeLine(i) {
    const [removed] = form.items.splice(i, 1);
    if (removed) {
        lastRemoved = removed;
        lastRemovedIndex = i;
        if (removed.key != null && lineErrors[removed.key]) {
            delete lineErrors[removed.key];
        }
        toast.info('تم حذف البند', {
            timeout: 5000,
            action: {
                label: 'تراجع',
                onClick: () => {
                    if (lastRemoved) {
                        const idx = Math.min(lastRemovedIndex, form.items.length);
                        form.items.splice(idx, 0, newLine(lastRemoved.line_type, lastRemoved));
                        toast.success('تم استعادة البند');
                        lastRemoved = null;
                    }
                },
            },
        });
    }
}

function duplicateLine(index) {
    const original = form.items[index];
    if (!original) return;
    const copy = newLine(original.line_type, {
        service_id: original.service_id,
        material_id: original.material_id,
        quantity: original.quantity,
        unit_price: original.unit_price,
        discount_amount: original.discount_amount,
        description: original.description,
        unit_id: original.unit_id,
    });
    form.items.splice(index + 1, 0, copy);
    flash(copy.key);
    revealLine(copy.key);
}

const stockIssues = computed(() =>
    form.items.filter((line) => line.line_type === 'MATERIAL' && line.material_id && stockWarning(line))
);

function focusScan() {
    scanBox.value?.focus();
    nextTick(() => {
        window.scrollTo({ top: 0, behavior: 'smooth' });
    });
}

function toggleLineType(line) {
    if (line.line_type === 'SERVICE') {
        line.line_type = 'MATERIAL';
        line.service_id = '';
        line.unit_price = '0.00';
        clearLineError(line);
    } else {
        line.line_type = 'SERVICE';
        line.material_id = '';
        line.unit_price = '0.00';
        clearLineError(line);
    }
}

function incrementQty(line, step = 1) {
    const current = Number(line.quantity) || 0;
    line.quantity = String(Math.max(0.001, Math.round((current + step) * 1000) / 1000));
}

function decrementQty(line, step = 1) {
    const current = Number(line.quantity) || 0;
    if (current > 1) {
        line.quantity = String(Math.max(1, Math.round((current - step) * 1000) / 1000));
    } else if (current > 0.001) {
        line.quantity = String(Math.max(0.001, Math.round((current - 0.1) * 1000) / 1000));
    }
}

async function clearAllLines() {
    if (!form.items.length) return;
    const ok = await confirm({
        title: 'تفريغ الفاتورة',
        message: 'هل أنت متأكد من حذف جميع البنود الحالية من الفاتورة؟',
        confirmLabel: 'تفريغ الكل',
        tone: 'danger',
    });
    if (ok) {
        form.items = [];
        form.paid_now = '';
        tenderedAmount.value = '';
        for (const key of Object.keys(lineErrors)) delete lineErrors[key];
        toast.info('تم تفريغ بنود الفاتورة');
    }
}

function addFromPick(row) {
    const idField = row.kind === 'SERVICE' ? 'service_id' : 'material_id';

    const existing = form.items.find(
        (line) => line.line_type === row.kind
            && Number(line[idField]) === row.id
            && Number(line.unit_price) === Number(doc.fromUsd(row.price))
            && Number(line.discount_amount || 0) === 0
    );

    if (existing) {
        existing.quantity = String(Number(existing.quantity || 0) + 1);
        flash(existing.key);
        revealLine(existing.key);
        return;
    }

    const line = newLine(row.kind, {
        [idField]: row.id,
        unit_price: doc.fromUsd(row.price ?? 0),
        unit_id: row.unit_id ?? null,
        description: row.name,
    });

    form.items.push(line);
    flash(line.key);
    revealLine(line.key);
}

function flash(key) {
    flashed.value = key;
    setTimeout(() => {
        if (flashed.value === key) flashed.value = null;
    }, 1200);
}

function lineTotal(line) {
    return Number(line.quantity || 0) * Number(line.unit_price || 0) - Number(line.discount_amount || 0);
}

function lineDiscountOver(line) {
    const sub = Number(line.quantity || 0) * Number(line.unit_price || 0);
    return Number(line.discount_amount || 0) > sub;
}

/**
 * اختيار عنصر من قائمة البحث: يُنقل السعر والوحدة والاسم إلى السطر.
 * إلغاء الاختيار يُصفّر السعر بدل ترك سعر العنصر السابق على سطرٍ لا وصف له.
 */
function onServiceSelected(line, id) {
    line.service_id = id ?? '';
    line.material_id = '';

    const s = id ? services.value.find((x) => Number(x.id) === Number(id)) : null;
    if (s) {
        line.unit_price = doc.fromUsd(s.default_price ?? 0);
        line.unit_id = s.unit_id;
        line.description = s.name;
    } else {
        line.unit_price = '0.00';
        line.unit_id = null;
        line.description = null;
    }

    clearLineError(line);
}

function onMaterialSelected(line, id) {
    line.material_id = id ?? '';
    line.service_id = '';

    const m = id ? materials.value.find((x) => Number(x.id) === Number(id)) : null;
    if (m) {
        line.unit_price = doc.fromUsd(m.sale_price ?? 0);
        line.unit_id = m.unit_id;
        line.description = m.name;
    } else {
        line.unit_price = '0.00';
        line.unit_id = null;
        line.description = null;
    }

    clearLineError(line);
}

function getLineName(line) {
    if (line.description) return line.description;
    if (line.line_type === 'SERVICE') {
        const s = services.value.find((x) => x.id === Number(line.service_id));
        return s ? s.name : 'خدمة غير محددة';
    }
    const m = materials.value.find((x) => x.id === Number(line.material_id));
    return m ? m.name : 'مادة غير محددة';
}

function getMaterial(line) {
    if (line.line_type !== 'MATERIAL' || !line.material_id) return null;
    return materials.value.find((m) => m.id === Number(line.material_id)) || null;
}

function getMaterialStockInfo(line) {
    const m = getMaterial(line);
    if (!m) return null;
    const stock = Number(m.stock_quantity) || 0;
    const wanted = Number(line.quantity) || 0;
    const isOut = stock <= 0;
    const isShort = wanted > stock;
    const isLow = stock > 0 && stock <= 3;
    return {
        stock,
        wanted,
        isOut,
        isShort,
        isLow,
        label: isOut
            ? 'نفد من المخزون'
            : isShort
                ? `المتوفر ${formatQty(stock)} فقط (تجاوز المخزون)`
                : `المتوفر: ${formatQty(stock)}`,
    };
}

function stockWarning(line) {
    if (line.line_type !== 'MATERIAL' || !line.material_id) return '';
    const material = materials.value.find((m) => m.id === Number(line.material_id));
    if (!material) return '';
    const stock = Number(material.stock_quantity) || 0;
    const wanted = Number(line.quantity) || 0;
    if (wanted <= stock) return '';
    return stock <= 0 ? 'نفد من المخزون' : `المتوفّر ${formatQty(stock)} فقط`;
}

// ------------------------------------------------------------- Quick Material Add

function onScanCreate(term) {
    if (!canCreateMaterial) return;
    openQuickAdd(null, term);
}

function openQuickAdd(line = null, term = {}) {
    quickTargetLine = line;
    quickPrefill.value = typeof term === 'string'
        ? (/^\d{6,}$/.test(term.trim()) ? { barcode: term.trim() } : { name: term.trim() })
        : (term || {});
    quickOpen.value = true;
}

function closeQuickAdd() {
    quickOpen.value = false;
    quickTargetLine = null;
    scanBox.value?.focus();
}

function onMaterialCreated(material) {
    materials.value.push(material);
    attachMaterial(material, true);
    toast.success(`أُضيفت «${material.name}» إلى المواد وإلى الفاتورة`);
}

function onMaterialPicked(material) {
    attachMaterial(material, false);
}

function attachMaterial(material, isNew) {
    if (quickTargetLine) {
        quickTargetLine.material_id = material.id;
        quickTargetLine.unit_price = doc.fromUsd(material.sale_price ?? 0);
        quickTargetLine.unit_id = material.unit_id ?? null;
        quickTargetLine.description = material.name;
        quickTargetLine.is_new = isNew;
        flash(quickTargetLine.key);
        revealLine(quickTargetLine.key);
    } else {
        const line = newLine('MATERIAL', {
            material_id: material.id,
            unit_price: doc.fromUsd(material.sale_price ?? 0),
            unit_id: material.unit_id ?? null,
            description: material.name,
            is_new: isNew,
        });
        form.items.push(line);
        flash(line.key);
    }
    quickOpen.value = false;
    quickTargetLine = null;
    scanBox.value?.focus();
}

// ------------------------------------------------------------------ Totals

const totalQuantity = computed(() =>
    form.items.reduce((sum, line) => sum + (Number(line.quantity) || 0), 0)
);

const totals = computed(() => {
    const subtotal = form.items.reduce((sum, line) => sum + Math.max(0, lineTotal(line)), 0);

    let discount = 0;
    if (form.discount_type === 'PERCENT') discount = (subtotal * Number(form.discount_value || 0)) / 100;
    else if (form.discount_type === 'FIXED') discount = Number(form.discount_value || 0);

    const capped = discount > subtotal;
    if (capped) discount = subtotal;

    return { subtotal, discount_amount: discount, total: subtotal - discount, capped };
});

const discountCapped = computed(() => totals.value.capped && form.discount_type !== 'NONE');

function onDiscountTypeChange() {
    if (form.discount_type === 'NONE') {
        form.discount_value = '0';
    }
}

const quickFixedDiscounts = computed(() => {
    const sub = totals.value.subtotal;
    return [5, 10, 20, 50].map((usd) => Number(doc.fromUsd(usd))).filter((amt) => amt < sub);
});

// --------------------------------------------------- Currency & Equivalents

const secondaryEquivalent = computed(() => {
    // Priced in another currency: what the books will hold in USD.
    if (doc.foreign.value) return formatUsd(doc.toUsd(totals.value.total));

    const list = currencyStore.currencies.value;
    const secondary = list.find((c) => !c.is_base && (Number(c.exchange_rate) || 0) > 1);
    if (!secondary) return '';
    const converted = fromBase(totals.value.total, secondary);
    return formatIn(converted, secondary);
});

// ------------------------------------------------------------ Money Taken / Cash Tender

const paidNow = computed(() => Math.max(0, Number(form.paid_now) || 0));
const overPaid = computed(() => paidNow.value - totals.value.total > 0.005);
const paidIsFull = computed(() =>
    paidNow.value > 0 && Math.abs(paidNow.value - totals.value.total) < 0.005
);

const changeDue = computed(() => {
    const tendered = Number(tenderedAmount.value) || 0;
    if (tendered <= totals.value.total) return 0;
    return Math.max(0, tendered - totals.value.total);
});

const suggestedCashBills = computed(() => {
    const tot = totals.value.total;
    if (tot <= 0) return [];
    // Banknotes scale with the currency: SYP at 13,000 to the dollar is
    // counted in tens of thousands, not fives and tens.
    const unit = doc.foreign.value ? 10 ** Math.max(0, Math.floor(Math.log10(Number(form.exchange_rate) || 1))) : 1;
    const bills = [
        Math.ceil(tot),
        Math.ceil(tot / (5 * unit)) * 5 * unit,
        Math.ceil(tot / (10 * unit)) * 10 * unit,
        Math.ceil(tot / (50 * unit)) * 50 * unit,
        100 * unit,
    ];
    return [...new Set(bills.filter((b) => b >= tot))].slice(0, 4);
});

function onTenderedInput() {
    const tendered = Number(tenderedAmount.value) || 0;
    if (tendered >= totals.value.total && totals.value.total > 0) {
        form.paid_now = totals.value.total.toFixed(2);
    } else if (tendered > 0) {
        form.paid_now = tendered.toFixed(2);
    }
}

function applyCashBill(bill) {
    tenderedAmount.value = String(bill);
    onTenderedInput();
}

function setFullPayment() {
    tenderedAmount.value = totals.value.total.toFixed(doc.decimals.value);
    form.paid_now = totals.value.total.toFixed(doc.decimals.value);
}

function setOnAccountPayment() {
    tenderedAmount.value = '';
    form.paid_now = '';
}

const paymentStatusBadge = computed(() => {
    if (paidIsFull.value) {
        return { text: 'مدفوعة نقداً بالكامل ✓', tone: 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300' };
    }
    if (paidNow.value > 0) {
        return { text: 'دفع جزئي (يتبقى ذمة)', tone: 'bg-blue-100 text-blue-800 dark:bg-blue-950 dark:text-blue-300' };
    }
    return { text: 'على الحساب / آجل', tone: 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300' };
});

// ------------------------------------------------------------- Draft Auto-Save

watch(
    () => [form.customer_id, form.items, form.notes, form.discount_type, form.discount_value, form.currency_code, form.exchange_rate],
    () => {
        if (isEdit || !form.items.length) return;
        try {
            sessionStorage.setItem(
                DRAFT_STORAGE_KEY,
                JSON.stringify({
                    customer_id: form.customer_id,
                    customer: loadedCustomer.value,
                    invoice_date: form.invoice_date,
                    due_date: form.due_date,
                    discount_type: form.discount_type,
                    discount_value: form.discount_value,
                    currency_code: form.currency_code,
                    exchange_rate: form.exchange_rate,
                    notes: form.notes,
                    items: form.items,
                })
            );
        } catch {}
    },
    { deep: true }
);

function restoreDraft() {
    try {
        const raw = sessionStorage.getItem(DRAFT_STORAGE_KEY);
        if (!raw) return;
        const d = JSON.parse(raw);
        form.customer_id = d.customer_id || '';
        loadedCustomer.value = d.customer || null;
        form.invoice_date = d.invoice_date || isoDate();
        form.due_date = d.due_date || '';
        form.discount_type = d.discount_type || 'NONE';
        form.discount_value = d.discount_value || '0';
        form.currency_code = d.currency_code || 'USD';
        form.exchange_rate = d.exchange_rate || '1';
        form.notes = d.notes || '';
        form.items = (d.items || []).map((it) => newLine(it.line_type, it));
        hasUnsavedDraft.value = false;
        toast.success('تمت استعادة المسودة بنجاح');
    } catch {}
}

function discardDraft() {
    sessionStorage.removeItem(DRAFT_STORAGE_KEY);
    hasUnsavedDraft.value = false;
}

// ------------------------------------------------------------------ Saving

function payload() {
    return {
        customer_id: Number(form.customer_id),
        invoice_date: form.invoice_date,
        due_date: form.due_date || null,
        discount_type: form.discount_type,
        discount_value: form.discount_type === 'NONE' ? '0' : form.discount_value,
        ...doc.payloadFields(),
        notes: form.notes || null,
        items: form.items.map((line) => ({
            line_type: line.line_type,
            service_id: line.line_type === 'SERVICE' ? Number(line.service_id) : undefined,
            material_id: line.line_type === 'MATERIAL' ? Number(line.material_id) : undefined,
            quantity: String(line.quantity),
            unit_price: String(line.unit_price),
            discount_amount: String(line.discount_amount || 0),
            unit_id: line.unit_id ? Number(line.unit_id) : undefined,
            description: line.description || null,
        })),
    };
}

async function submit() {
    if (saving.value || savedInvoice.value) return;

    error.value = '';
    errors.value = {};
    for (const key of Object.keys(lineErrors)) delete lineErrors[key];

    // في الوضع المبسط إذا لم يُختر عميل، يتم محاولة ربط الزبون النقدي تلقائياً
    if (!form.customer_id && isSimple.value) {
        await ensureCashCustomer();
    }

    if (!form.customer_id) {
        errors.value = { customer_id: 'اختر العميل أولاً' };
        error.value = 'اختر العميل قبل حفظ الفاتورة.';
        customerSelect.value?.focus();
        window.scrollTo({ top: 0, behavior: 'smooth' });
        return;
    }

    if (!form.items.length) {
        error.value = 'أضف بنداً واحداً على الأقل إلى الفاتورة.';
        window.scrollTo({ top: 0, behavior: 'smooth' });
        return;
    }

    const blank = form.items.findIndex(
        (line) => !(line.line_type === 'SERVICE' ? line.service_id : line.material_id)
    );
    if (blank !== -1) {
        const line = form.items[blank];
        setLineError(line, 'يجب اختيار عنصر لهذا السطر');
        error.value = `السطر ${blank + 1} بلا عنصر مُختار.`;
        return;
    }

    const overDiscountLine = form.items.findIndex((l) => lineDiscountOver(l));
    if (overDiscountLine !== -1) {
        const line = form.items[overDiscountLine];
        setLineError(line, 'الخصم أكبر من إجمالي السطر');
        error.value = `الخصم في السطر ${overDiscountLine + 1} أكبر من إجمالي السطر.`;
        return;
    }

    const outOfStock = form.items.findIndex((line) => line.line_type === 'MATERIAL' && line.material_id && stockWarning(line));
    if (outOfStock !== -1) {
        const line = form.items[outOfStock];
        setLineError(line, stockWarning(line));
        error.value = `تحقّق من الكمية في السطر ${outOfStock + 1} — يتجاوز الرصيد المتوفر.`;
        return;
    }

    saving.value = true;

    try {
        const data = isEdit
            ? await salesApi.update(route.params.id, payload())
            : await salesApi.store(payload());

        const invoice = data.data ?? null;

        sessionStorage.removeItem(DRAFT_STORAGE_KEY);

        if (canPost && invoice?.id && invoice.status === 'DRAFT') {
            toast.success(data.message || 'تم حفظ المسودة');
            savedInvoice.value = invoice;
            return;
        }

        toast.success(data.message || 'تم حفظ المسودة');
        router.replace({ name: 'sales' });
    } catch (e) {
        error.value = apiMessage(e, 'تعذّر الحفظ');
        errors.value = apiFieldErrors(e);
        // The rate moved while the form was open: re-read it so the picker
        // offers today's figure.
        const field = e?.response?.data?.field;
        if (field) errors.value = { ...errors.value, [field]: error.value };
        if (field === 'exchange_rate' || field === 'currency_code') doc.refreshRates();
    } finally {
        saving.value = false;
    }
}

// ------------------------------------------------------- Posting after save

function goToList() {
    savedInvoice.value = null;
    router.replace({ name: 'sales' });
}

function onPosted(invoice) {
    savedInvoice.value = null;
    sessionStorage.removeItem(DRAFT_STORAGE_KEY);

    const no = invoice?.invoice_no ? ` ${invoice.invoice_no}` : '';
    const paid = Number(invoice?.paid_amount) || 0;
    const remaining = Number(invoice?.remaining) || 0;

    if (paid > 0 && remaining <= 0) toast.success(`تم ترحيل الفاتورة${no} مسدَّدةً بالكامل`);
    else if (paid > 0) toast.success(`تم ترحيل الفاتورة${no} — قُبض ${formatUsd(paid)} وتبقّى ${formatUsd(remaining)}`);
    else toast.success(`تم ترحيل الفاتورة${no} وخُصم المخزون وقُيّدت على العميل`);

    router.replace({ name: 'sales' });
}

function leaveWithoutPosting() {
    savedInvoice.value = null;
    toast.success(
        paidNow.value > 0
            ? 'حُفظت المسودة دون ترحيل — لم يُسجَّل أي قبض، يُسجَّل عند الترحيل'
            : 'حُفظت المسودة — تُرحَّل لاحقاً من قائمة فواتير البيع'
    );
    router.replace({ name: 'sales' });
}

// ------------------------------------------------------- Keyboard Shortcuts

function onGlobalKeyDown(e) {
    if (showShortcutsModal.value && e.key === 'Escape') {
        showShortcutsModal.value = false;
        return;
    }

    if (showShortcutsModal.value || quickOpen.value || Boolean(savedInvoice.value)) {
        return;
    }

    const tag = e.target?.tagName?.toLowerCase();
    const isInput = tag === 'input' || tag === 'textarea' || tag === 'select';

    if (e.key === 'F1') {
        e.preventDefault();
        showShortcutsModal.value = !showShortcutsModal.value;
        return;
    }

    if (e.key === 'F2' || (!isInput && e.key === '/')) {
        e.preventDefault();
        scanBox.value?.focus();
        return;
    }

    if (e.key === 'F4') {
        e.preventDefault();
        showCustomerPickerInSimple.value = true;
        nextTick(() => customerSelect.value?.focus());
        return;
    }

    if (e.key === 'F7') {
        e.preventDefault();
        addBlankLine('MATERIAL');
        return;
    }

    if (e.key === 'F9' && canCollect) {
        e.preventDefault();
        setFullPayment();
        return;
    }

    if ((e.ctrlKey && e.key === 'Enter') || e.key === 'F8') {
        e.preventDefault();
        submit();
    }
}

// ----------------------------------------------------------------- Loading

onMounted(async () => {
    window.addEventListener('keydown', onGlobalKeyDown);
    window.addEventListener('beforeunload', onBeforeUnload);

    // شريط الإجراءات السفلي ثابت أسفل الشاشة؛ التنبيهات تُرفع فوقه بدل أن
    // تختفي تحته، فيُضيع البائع رسالة «أُضيفت المادة» تماماً عند أهمّ لحظة.
    await nextTick();
    syncBottomBarHeight();
    if (typeof ResizeObserver !== 'undefined' && bottomBar.value) {
        bottomBarObserver = new ResizeObserver(syncBottomBarHeight);
        bottomBarObserver.observe(bottomBar.value);
    }

    try {
        const servicePromise = servicesApi.index({ per_page: 500 }).catch(() => ({ data: [] }));
        const materialPromise = materialsApi.index({ per_page: 500 }).catch(() => ({ data: [] }));
        const [serviceList, materialList] = await Promise.all([servicePromise, materialPromise]);

        services.value = serviceList.data ?? serviceList ?? [];
        materials.value = materialList.data ?? materialList ?? [];
    } catch (e) {
        error.value = apiMessage(e, 'تعذّر تحميل القوائم');
    } finally {
        catalogLoading.value = false;
    }

    // البحث المسبق عن زبون نقدي لتسهيل عملية الكاشير السريعة
    salesApi.customerOptions({ search: 'نقدي', per_page: 5 }).then((res) => {
        const items = res.items || [];
        const found = items.find((c) => c.name.includes('نقدي') || c.name.includes('عام')) || items[0];
        if (found) {
            defaultCashCustomer.value = found;
            if (isSimple.value && !form.customer_id && !isEdit) {
                form.customer_id = found.id;
                loadedCustomer.value = found;
            }
        }
    }).catch(() => {});

    if (isEdit) {
        try {
            const { data: invoice } = await salesApi.show(route.params.id);

            form.customer_id = invoice.customer_id;
            loadedCustomer.value = invoice.customer ?? null;
            form.invoice_date = invoice.invoice_date;
            form.due_date = invoice.due_date || '';
            form.discount_type = invoice.discount_type;
            form.discount_value = discountValue(invoice);
            form.currency_code = invoice.currency_code || 'USD';
            form.exchange_rate = invoice.exchange_rate || '1';
            form.notes = invoice.notes || '';
            form.items = invoice.items.map((line) => newLine(line.line_type, {
                service_id: line.service_id ?? '',
                material_id: line.material_id ?? '',
                quantity: line.quantity,
                ...linePrices(invoice, line),
                description: line.description,
                unit_id: line.unit_id,
            }));
        } catch (e) {
            error.value = apiMessage(e, 'تعذّر تحميل الفاتورة');
        }
        return;
    }

    try {
        const raw = sessionStorage.getItem(DRAFT_STORAGE_KEY);
        if (raw) {
            const parsed = JSON.parse(raw);
            if (parsed?.items?.length) {
                hasUnsavedDraft.value = true;
                unsavedDraftCount.value = parsed.items.length;
            }
        }
    } catch {}

    await nextTick();
    scanBox.value?.focus();
});

onBeforeUnmount(() => {
    window.removeEventListener('keydown', onGlobalKeyDown);
    window.removeEventListener('beforeunload', onBeforeUnload);
    bottomBarObserver?.disconnect();
    bottomBarObserver = null;
    document.documentElement.style.removeProperty('--app-bottom-bar');
});

/**
 * ارتفاع شريط الإجراءات الثابت يُنشر على الجذر ليُرفع فوقه ما يظهر من
 * تنبيهات في أسفل الشاشة.
 */
function syncBottomBarHeight() {
    const height = bottomBar.value?.offsetHeight || 0;
    document.documentElement.style.setProperty('--app-bottom-bar', `${height}px`);
}

/**
 * فاتورة فيها بنود لم تُحفظ: إغلاق التبويب يُضيّع عمل ساعة. المسودة في
 * sessionStorage تُنقذ من إعادة التحميل وحدها، لا من إغلاق النافذة.
 */
function onBeforeUnload(e) {
    if (!form.items.length || savedInvoice.value || saving.value) return;
    e.preventDefault();
    e.returnValue = '';
}

function discountValue(invoice) {
    return invoice.discount_type === 'NONE' ? '0' : String(invoice.discount_value);
}
</script>
