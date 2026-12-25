<template>
    <div
        class="space-y-6 transition-opacity"
        :class="refreshing ? 'pointer-events-none opacity-50' : ''"
        :aria-busy="refreshing"
    >
        <!-- ===================================================================
             1. Operational Pulse: 4 Key Health Cards
             =================================================================== -->
        <section aria-label="نبض العمليات اليومية" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <!-- Card 1: Today's Sales -->
            <div
                class="group relative overflow-hidden rounded-2xl border border-blue-100 dark:border-blue-900/40 bg-gradient-to-br from-white via-blue-50/20 to-blue-50/50 dark:from-slate-900 dark:via-slate-900 dark:to-blue-950/30 p-5 shadow-xs transition hover:shadow-md"
            >
                <div class="flex items-center justify-between gap-3">
                    <span class="flex items-center gap-2 text-xs font-bold text-blue-700 dark:text-blue-400">
                        <span class="grid h-8 w-8 place-items-center rounded-xl bg-blue-100/80 dark:bg-blue-950/80 text-blue-600 dark:text-blue-400">
                            <AppIcon name="receipt" class="text-base" />
                        </span>
                        <span>مبيعات اليوم</span>
                    </span>
                    <span class="rounded-full bg-blue-100/60 dark:bg-blue-950/60 px-2.5 py-0.5 text-[11px] font-bold tabular-nums text-blue-700 dark:text-blue-300">
                        {{ data.kpis.sales_today.count }} فواتير
                    </span>
                </div>

                <div class="mt-4">
                    <p class="truncate text-3xl font-black tabular-nums tracking-tight text-slate-900 dark:text-white sm:text-4xl">
                        {{ formatUsd(data.kpis.sales_today.amount) }}
                    </p>
                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                        إجمالي المبيعات المعتمدة المسجلة اليوم
                    </p>
                </div>

                <div class="mt-4 flex items-center justify-between border-t border-slate-100 dark:border-slate-800/80 pt-3">
                    <RouterLink
                        v-if="can('sales.create')"
                        :to="{ name: 'sales.create' }"
                        class="inline-flex items-center gap-1 text-xs font-bold text-blue-600 dark:text-blue-400 transition hover:underline"
                    >
                        <span>+ بيع جديد</span>
                    </RouterLink>
                    <RouterLink
                        v-if="can('sales.view')"
                        :to="{ name: 'sales' }"
                        class="inline-flex items-center gap-1 text-xs font-medium text-slate-500 dark:text-slate-400 transition hover:text-slate-900 dark:hover:text-white"
                    >
                        <span>سجل المبيعات</span>
                        <AppIcon name="chevron-left" class="text-xs ltr:rotate-180" />
                    </RouterLink>
                </div>
            </div>

            <!-- Card 2: Cash Collections & Flow -->
            <div
                class="group relative overflow-hidden rounded-2xl border border-emerald-100 dark:border-emerald-900/40 bg-gradient-to-br from-white via-emerald-50/20 to-emerald-50/40 dark:from-slate-900 dark:via-slate-900 dark:to-emerald-950/30 p-5 shadow-xs transition hover:shadow-md"
            >
                <div class="flex items-center justify-between gap-3">
                    <span class="flex items-center gap-2 text-xs font-bold text-emerald-700 dark:text-emerald-400">
                        <span class="grid h-8 w-8 place-items-center rounded-xl bg-emerald-100/80 dark:bg-emerald-950/80 text-emerald-600 dark:text-emerald-400">
                            <AppIcon name="arrow-down-left" class="text-base" />
                        </span>
                        <span>مقبوضات الفترة</span>
                    </span>
                    <span
                        class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[11px] font-bold tabular-nums"
                        :class="netCashFlow < 0 ? 'bg-amber-100 dark:bg-amber-950/60 text-amber-700 dark:text-amber-300' : 'bg-emerald-100 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300'"
                    >
                        تدفق {{ netCashFlow >= 0 ? '+' : '−' }}{{ formatUsd(Math.abs(netCashFlow)) }}
                    </span>
                </div>

                <div class="mt-4">
                    <p class="truncate text-3xl font-black tabular-nums tracking-tight text-slate-900 dark:text-white sm:text-4xl">
                        {{ formatUsd(data.kpis.collected_period) }}
                    </p>
                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                        تحصيلات الصندوق النقدية من العملاء
                    </p>
                </div>

                <div class="mt-4 flex items-center justify-between border-t border-slate-100 dark:border-slate-800/80 pt-3">
                    <RouterLink
                        v-if="can('payments.create')"
                        :to="{ name: 'payments.create', query: { type: 'CUSTOMER' } }"
                        class="inline-flex items-center gap-1 text-xs font-bold text-emerald-600 dark:text-emerald-400 transition hover:underline"
                    >
                        <span>+ سند قبض</span>
                    </RouterLink>
                    <RouterLink
                        v-if="can('payments.view')"
                        :to="{ name: 'payments', query: { type: 'CUSTOMER' } }"
                        class="inline-flex items-center gap-1 text-xs font-medium text-slate-500 dark:text-slate-400 transition hover:text-slate-900 dark:hover:text-white"
                    >
                        <span>سجل المقبوضات</span>
                        <AppIcon name="chevron-left" class="text-xs ltr:rotate-180" />
                    </RouterLink>
                </div>
            </div>

            <!-- Card 3: Workshop Overview (or Purchases if repairs off) -->
            <div
                v-if="data.workshop"
                class="group relative overflow-hidden rounded-2xl border border-indigo-100 dark:border-indigo-900/40 bg-gradient-to-br from-white via-indigo-50/20 to-indigo-50/40 dark:from-slate-900 dark:via-slate-900 dark:to-indigo-950/30 p-5 shadow-xs transition hover:shadow-md"
            >
                <div class="flex items-center justify-between gap-3">
                    <span class="flex items-center gap-2 text-xs font-bold text-indigo-700 dark:text-indigo-400">
                        <span class="grid h-8 w-8 place-items-center rounded-xl bg-indigo-100/80 dark:bg-indigo-950/80 text-indigo-600 dark:text-indigo-400">
                            <AppIcon name="wrench" class="text-base" />
                        </span>
                        <span>أجهزة الصيانة</span>
                    </span>
                    <span
                        v-if="data.workshop.ready_for_pickup > 0"
                        class="inline-flex items-center gap-1.5 rounded-full bg-emerald-100 dark:bg-emerald-950/80 px-2 py-0.5 text-[11px] font-bold text-emerald-800 dark:text-emerald-300 animate-pulse"
                    >
                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                        {{ data.workshop.ready_for_pickup }} جاهزة
                    </span>
                    <span
                        v-else
                        class="rounded-full bg-slate-100 dark:bg-slate-800 px-2 py-0.5 text-[11px] font-bold text-slate-600 dark:text-slate-400"
                    >
                        {{ data.workshop.active_in_shop }} بالمحل
                    </span>
                </div>

                <div class="mt-4">
                    <div class="flex items-baseline gap-2">
                        <p class="truncate text-3xl font-black tabular-nums tracking-tight text-slate-900 dark:text-white sm:text-4xl">
                            {{ data.workshop.active_in_shop }}
                        </p>
                        <span class="text-sm font-bold text-slate-500 dark:text-slate-400">جهاز نشط</span>
                    </div>
                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                        {{ workshopWorkingCount }} قيد العمل · {{ data.workshop.waiting_approval }} بانتظار موافقة
                    </p>
                </div>

                <div class="mt-4 flex items-center justify-between border-t border-slate-100 dark:border-slate-800/80 pt-3">
                    <RouterLink
                        v-if="can('repairs.create')"
                        :to="{ name: 'repairs', query: { create: 1 } }"
                        class="inline-flex items-center gap-1 text-xs font-bold text-indigo-600 dark:text-indigo-400 transition hover:underline"
                    >
                        <span>+ استلام جهاز</span>
                    </RouterLink>
                    <RouterLink
                        v-if="can('repairs.view')"
                        :to="{ name: 'repairs' }"
                        class="inline-flex items-center gap-1 text-xs font-medium text-slate-500 dark:text-slate-400 transition hover:text-slate-900 dark:hover:text-white"
                    >
                        <span>الورشة</span>
                        <AppIcon name="chevron-left" class="text-xs ltr:rotate-180" />
                    </RouterLink>
                </div>
            </div>

            <!-- Alternative Card 3: Purchases if repairs disabled -->
            <div
                v-else
                class="group relative overflow-hidden rounded-2xl border border-orange-100 dark:border-orange-900/40 bg-gradient-to-br from-white via-orange-50/20 to-orange-50/40 dark:from-slate-900 dark:via-slate-900 dark:to-orange-950/30 p-5 shadow-xs transition hover:shadow-md"
            >
                <div class="flex items-center justify-between gap-3">
                    <span class="flex items-center gap-2 text-xs font-bold text-orange-700 dark:text-orange-400">
                        <span class="grid h-8 w-8 place-items-center rounded-xl bg-orange-100/80 dark:bg-orange-950/80 text-orange-600 dark:text-orange-400">
                            <AppIcon name="cart" class="text-base" />
                        </span>
                        <span>مشتريات الفترة</span>
                    </span>
                    <span class="rounded-full bg-orange-100/60 dark:bg-orange-950/60 px-2.5 py-0.5 text-[11px] font-bold tabular-nums text-orange-700 dark:text-orange-300">
                        {{ data.kpis.purchases_period.count }} فواتير
                    </span>
                </div>

                <div class="mt-4">
                    <p class="truncate text-3xl font-black tabular-nums tracking-tight text-slate-900 dark:text-white sm:text-4xl">
                        {{ formatUsd(data.kpis.purchases_period.amount) }}
                    </p>
                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                        إجمالي فواتير الشراء المعتمدة
                    </p>
                </div>

                <div class="mt-4 flex items-center justify-between border-t border-slate-100 dark:border-slate-800/80 pt-3">
                    <RouterLink
                        v-if="can('purchases.create')"
                        :to="{ name: 'purchases.create' }"
                        class="inline-flex items-center gap-1 text-xs font-bold text-orange-600 dark:text-orange-400 transition hover:underline"
                    >
                        <span>+ شراء جديد</span>
                    </RouterLink>
                    <RouterLink
                        v-if="can('purchases.view')"
                        :to="{ name: 'purchases' }"
                        class="inline-flex items-center gap-1 text-xs font-medium text-slate-500 dark:text-slate-400 transition hover:text-slate-900 dark:hover:text-white"
                    >
                        <span>سجل المشتريات</span>
                        <AppIcon name="chevron-left" class="text-xs ltr:rotate-180" />
                    </RouterLink>
                </div>
            </div>

            <!-- Card 4: Net Position & Balances -->
            <div
                class="group relative overflow-hidden rounded-2xl border border-violet-100 dark:border-violet-900/40 bg-gradient-to-br from-white via-violet-50/20 to-violet-50/40 dark:from-slate-900 dark:via-slate-900 dark:to-violet-950/30 p-5 shadow-xs transition hover:shadow-md"
            >
                <div class="flex items-center justify-between gap-3">
                    <span class="flex items-center gap-2 text-xs font-bold text-violet-700 dark:text-violet-400">
                        <span class="grid h-8 w-8 place-items-center rounded-xl bg-violet-100/80 dark:bg-violet-950/80 text-violet-600 dark:text-violet-400">
                            <AppIcon name="scale" class="text-base" />
                        </span>
                        <span>صافي المركز المالي</span>
                    </span>
                    <span
                        class="rounded-full px-2 py-0.5 text-[11px] font-bold tabular-nums"
                        :class="Number(data.kpis.net_position) >= 0 ? 'bg-emerald-100 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300' : 'bg-rose-100 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300'"
                    >
                        {{ Number(data.kpis.net_position) >= 0 ? 'فائض لصالحنا' : 'عجز مستحق' }}
                    </span>
                </div>

                <div class="mt-4">
                    <p
                        class="truncate text-3xl font-black tabular-nums tracking-tight sm:text-4xl"
                        :class="Number(data.kpis.net_position) < 0 ? 'text-rose-600 dark:text-rose-400' : 'text-slate-900 dark:text-white'"
                    >
                        {{ formatUsd(data.kpis.net_position) }}
                    </p>
                    <div class="mt-2 flex items-center justify-between text-xs text-slate-500 dark:text-slate-400">
                        <span>لنا: <strong class="text-emerald-600 dark:text-emerald-400">{{ formatUsd(data.kpis.receivables) }}</strong></span>
                        <span>علينا: <strong class="text-amber-600 dark:text-amber-400">{{ formatUsd(data.kpis.payables) }}</strong></span>
                    </div>
                </div>

                <!-- Mini visual track -->
                <div class="mt-3.5 flex h-2 w-full gap-0.5 overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800" aria-hidden="true">
                    <div
                        class="h-full rounded-s-full bg-emerald-500 transition-all duration-500"
                        :style="{ width: `${positionSplit.receivables}%` }"
                    ></div>
                    <div
                        class="h-full rounded-e-full bg-amber-400 transition-all duration-500"
                        :style="{ width: `${positionSplit.payables}%` }"
                    ></div>
                </div>
            </div>
        </section>

        <!-- ===================================================================
             2. Modern Quick Action Center: High-Impact Operations
             =================================================================== -->
        <section aria-label="مركز الإجراءات السريعة" class="rounded-2xl border border-slate-200/80 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 shadow-xs sm:p-6">
            <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
                <div>
                    <h3 class="flex items-center gap-2 text-base font-extrabold text-slate-900 dark:text-white">
                        <span class="grid h-6 w-6 place-items-center rounded-lg bg-blue-100 dark:bg-blue-950 text-blue-600 dark:text-blue-400 text-xs">
                            <AppIcon name="zap" />
                        </span>
                        <span>مركز العمليات السريعة</span>
                    </h3>
                    <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                        اختصارات مباشرة للبدء بأي حركة يومية بضغطة زر واحدة
                    </p>
                </div>
                <span class="rounded-full bg-slate-100 dark:bg-slate-800 px-2.5 py-1 text-[11px] font-semibold text-slate-500 dark:text-slate-400">
                    {{ actionCards.length }} إجراءات متاحة
                </span>
            </div>

            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
                <RouterLink
                    v-for="action in actionCards"
                    :key="action.title"
                    :to="action.to"
                    class="group relative flex flex-col justify-between rounded-xl border p-4 transition-all duration-200 hover:-translate-y-1 hover:shadow-md focus:outline-none focus:ring-2 focus:ring-blue-500/40"
                    :class="action.cardClass"
                >
                    <div>
                        <div class="flex items-center justify-between">
                            <span
                                class="grid h-10 w-10 place-items-center rounded-xl text-lg shadow-xs transition group-hover:scale-110"
                                :class="action.iconBg"
                            >
                                <AppIcon :name="action.icon" />
                            </span>
                            <AppIcon
                                name="arrow-up-right"
                                class="text-xs opacity-0 transition group-hover:opacity-100 rtl:-scale-x-100"
                                :class="action.arrowColor"
                            />
                        </div>
                        <h4 class="mt-3 text-sm font-bold tracking-tight" :class="action.titleColor">
                            {{ action.title }}
                        </h4>
                        <p class="mt-1 line-clamp-2 text-[11px] leading-relaxed" :class="action.descColor">
                            {{ action.desc }}
                        </p>
                    </div>

                    <div class="mt-3 flex items-center gap-1 text-[11px] font-bold" :class="action.ctaColor">
                        <span>بدء الآن</span>
                        <AppIcon name="chevron-left" class="text-[10px] transition group-hover:-translate-x-0.5 ltr:rotate-180" />
                    </div>
                </RouterLink>
            </div>
        </section>

        <!-- ===================================================================
             3. Urgent Attention Strip: Needs Immediate Action
             =================================================================== -->
        <section aria-label="تنبيهات عاجلة" class="rounded-2xl border border-slate-200/80 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 shadow-xs">
            <div class="flex items-center justify-between gap-3 mb-4">
                <h3 class="flex items-center gap-2 text-sm font-extrabold text-slate-900 dark:text-white">
                    <span class="grid h-6 w-6 place-items-center rounded-lg bg-amber-100 dark:bg-amber-950 text-amber-600 dark:text-amber-400 text-xs">
                        <AppIcon name="alert" />
                    </span>
                    <span>تحتاج انتباهك الآن</span>
                </h3>
                <span v-if="activeAlerts.length" class="text-xs font-semibold text-slate-500 dark:text-slate-400">
                    {{ activeAlerts.length }} تنبيهات قائمة
                </span>
            </div>

            <!-- When alerts exist -->
            <div v-if="activeAlerts.length" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <RouterLink
                    v-for="alert in activeAlerts"
                    :key="alert.label"
                    :to="alert.to"
                    class="group flex items-center justify-between gap-3 rounded-xl border border-slate-200/70 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-800/40 p-3.5 transition hover:border-slate-300 dark:hover:border-slate-700 hover:bg-white dark:hover:bg-slate-800 hover:shadow-xs"
                >
                    <div class="flex items-center gap-3 min-w-0">
                        <span
                            class="grid h-9 w-9 shrink-0 place-items-center rounded-xl text-base"
                            :class="alert.iconTone"
                        >
                            <AppIcon :name="alert.icon" />
                        </span>
                        <div class="min-w-0">
                            <p class="truncate text-xs font-bold text-slate-800 dark:text-slate-200 group-hover:text-blue-600 dark:group-hover:text-blue-400">
                                {{ alert.label }}
                            </p>
                            <p class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400">
                                اضغط للمراجعة الفورية
                            </p>
                        </div>
                    </div>
                    <span
                        class="grid h-7 min-w-7 place-items-center rounded-full px-2 text-xs font-black tabular-nums shadow-2xs"
                        :class="alert.countTone"
                    >
                        {{ alert.count }}
                    </span>
                </RouterLink>
            </div>

            <!-- When all is clear -->
            <div
                v-else
                class="flex items-center gap-3 rounded-xl border border-emerald-200/60 dark:border-emerald-900/40 bg-emerald-50/50 dark:bg-emerald-950/20 p-4 text-emerald-800 dark:text-emerald-300"
            >
                <span class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-emerald-100 dark:bg-emerald-900/60 text-emerald-600 dark:text-emerald-400">
                    <AppIcon name="check-circle" class="text-lg" />
                </span>
                <div class="min-w-0">
                    <p class="text-xs font-bold">كل الأمور ممتازة وتحت السيطرة!</p>
                    <p class="mt-0.5 text-[11px] text-emerald-700/80 dark:text-emerald-400/80">
                        لا توجد فواتير معلقة، ولا أجهزة تنتظر التسليم، والمخزون في مستويات آمنة.
                    </p>
                </div>
            </div>
        </section>

        <!-- ===================================================================
             4. Two-Column Operations Layout: Workshop Pipeline & Live Stream
             =================================================================== -->
        <div class="grid gap-5 lg:grid-cols-12">
            <!-- Left: Workshop Simplified Pipeline (or Top Customers if workshop disabled) -->
            <section
                v-if="data.workshop"
                class="flex flex-col justify-between rounded-2xl border border-slate-200/80 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 shadow-xs sm:p-6 lg:col-span-5"
            >
                <div>
                    <div class="flex items-center justify-between gap-3 mb-4">
                        <div class="flex items-center gap-2.5">
                            <span class="grid h-8 w-8 place-items-center rounded-xl bg-indigo-50 dark:bg-indigo-950 text-indigo-600 dark:text-indigo-400">
                                <AppIcon name="wrench" class="text-base" />
                            </span>
                            <div>
                                <h3 class="text-sm font-bold text-slate-900 dark:text-white">مسار أجهزة الصيانة</h3>
                                <p class="text-[11px] text-slate-500 dark:text-slate-400">الحالة الراهنة للأجهزة في ورشة العمل</p>
                            </div>
                        </div>
                        <RouterLink
                            v-if="can('repairs.view')"
                            :to="{ name: 'repairs' }"
                            class="inline-flex items-center gap-1 rounded-lg bg-slate-100 dark:bg-slate-800 px-2.5 py-1 text-xs font-bold text-slate-700 dark:text-slate-300 transition hover:bg-slate-200 dark:hover:bg-slate-700"
                        >
                            <span>لوحة الصيانة</span>
                            <AppIcon name="arrow-up-right" class="text-[11px] rtl:-scale-x-100" />
                        </RouterLink>
                    </div>

                    <!-- Visual Stepper / Status Blocks -->
                    <div class="space-y-2.5">
                        <RouterLink
                            v-for="stage in workshopStages"
                            :key="stage.key"
                            :to="can('repairs.view') ? { name: 'repairs', query: stage.query } : {}"
                            class="group flex items-center justify-between gap-3 rounded-xl border border-slate-100 dark:border-slate-800/80 p-3 transition hover:border-slate-300 dark:hover:border-slate-700 hover:bg-slate-50/70 dark:hover:bg-slate-800/50"
                        >
                            <div class="flex items-center gap-3">
                                <span class="grid h-8 w-8 place-items-center rounded-lg text-sm" :class="stage.chip">
                                    <AppIcon :name="stage.icon" />
                                </span>
                                <div>
                                    <p class="text-xs font-bold text-slate-800 dark:text-slate-200 group-hover:text-blue-600 dark:group-hover:text-blue-400">
                                        {{ stage.label }}
                                    </p>
                                    <p class="text-[11px] text-slate-500 dark:text-slate-400">
                                        {{ stage.hint }}
                                    </p>
                                </div>
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="text-sm font-black tabular-nums text-slate-900 dark:text-white">
                                    {{ stage.count }}
                                </span>
                                <AppIcon name="chevron-left" class="text-xs text-slate-400 transition group-hover:-translate-x-0.5 ltr:rotate-180" />
                            </div>
                        </RouterLink>
                    </div>
                </div>

                <!-- Workshop bottom summary -->
                <div class="mt-6 grid grid-cols-2 gap-3 border-t border-slate-100 dark:border-slate-800 pt-4">
                    <div class="rounded-xl bg-slate-50 dark:bg-slate-800/50 p-3">
                        <p class="text-[11px] text-slate-500 dark:text-slate-400">مستلمة في الفترة</p>
                        <p class="mt-1 text-lg font-bold tabular-nums text-slate-900 dark:text-white">
                            {{ data.workshop.received_count }} <span class="text-xs font-normal text-slate-500">جهاز</span>
                        </p>
                    </div>
                    <div class="rounded-xl bg-emerald-50/60 dark:bg-emerald-950/30 p-3">
                        <p class="text-[11px] text-emerald-700 dark:text-emerald-400">مسلّمة بنجاح</p>
                        <p class="mt-1 text-lg font-bold tabular-nums text-emerald-800 dark:text-emerald-300">
                            {{ data.workshop.delivered_count }} <span class="text-xs font-normal">({{ formatUsd(data.workshop.delivered_revenue) }})</span>
                        </p>
                    </div>
                </div>
            </section>

            <!-- Fallback Left: Top Customers if workshop disabled -->
            <section
                v-else
                class="flex flex-col justify-between rounded-2xl border border-slate-200/80 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 shadow-xs sm:p-6 lg:col-span-5"
            >
                <div>
                    <div class="flex items-center justify-between gap-3 mb-4">
                        <div class="flex items-center gap-2.5">
                            <span class="grid h-8 w-8 place-items-center rounded-xl bg-blue-50 dark:bg-blue-950 text-blue-600 dark:text-blue-400">
                                <AppIcon name="users" class="text-base" />
                            </span>
                            <div>
                                <h3 class="text-sm font-bold text-slate-900 dark:text-white">أبرز العملاء في الفترة</h3>
                                <p class="text-[11px] text-slate-500 dark:text-slate-400">العملاء الأكثر نشاطاً ومشتريات</p>
                            </div>
                        </div>
                        <RouterLink
                            v-if="can('customers.view')"
                            :to="{ name: 'customers' }"
                            class="inline-flex items-center gap-1 rounded-lg bg-slate-100 dark:bg-slate-800 px-2.5 py-1 text-xs font-bold text-slate-700 dark:text-slate-300"
                        >
                            <span>دليل العملاء</span>
                            <AppIcon name="arrow-up-right" class="text-[11px] rtl:-scale-x-100" />
                        </RouterLink>
                    </div>

                    <ul v-if="data.top_customers && data.top_customers.length" class="space-y-2">
                        <li
                            v-for="customer in data.top_customers.slice(0, 5)"
                            :key="customer.id"
                            class="flex items-center justify-between gap-3 rounded-xl border border-slate-100 dark:border-slate-800 p-2.5"
                        >
                            <div class="min-w-0">
                                <p class="truncate text-xs font-bold text-slate-800 dark:text-slate-200">{{ customer.name }}</p>
                                <p class="text-[11px] text-slate-500 dark:text-slate-400">{{ customer.invoices }} فواتير</p>
                            </div>
                            <span class="text-xs font-extrabold tabular-nums text-slate-900 dark:text-white">
                                {{ formatUsd(customer.total) }}
                            </span>
                        </li>
                    </ul>
                    <EmptyState v-else icon="👥" title="لا توجد بيانات" hint="ستظهر هنا قائمة العملاء" />
                </div>
            </section>

            <!-- Right: Live Operations Feed -->
            <section
                class="flex flex-col justify-between rounded-2xl border border-slate-200/80 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 shadow-xs sm:p-6"
                :class="data.workshop ? 'lg:col-span-7' : 'lg:col-span-7'"
            >
                <div>
                    <div class="flex flex-wrap items-center justify-between gap-3 mb-3">
                        <div class="flex items-center gap-2.5">
                            <span class="grid h-8 w-8 place-items-center rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-400">
                                <AppIcon name="clock" class="text-base" />
                            </span>
                            <div>
                                <h3 class="text-sm font-bold text-slate-900 dark:text-white">آخر الحركات اليومية المباشرة</h3>
                                <p class="text-[11px] text-slate-500 dark:text-slate-400">متابعة لحظية للفواتير والدفعات والمصاريف</p>
                            </div>
                        </div>

                        <!-- Mini type filters -->
                        <div class="flex flex-wrap items-center gap-1">
                            <button
                                v-for="flt in simpleFeedFilters"
                                :key="flt.key"
                                type="button"
                                class="rounded-lg px-2 py-1 text-[11px] font-semibold transition"
                                :class="currentFeedFilter === flt.key
                                    ? 'bg-slate-900 dark:bg-white text-white dark:text-slate-900'
                                    : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800'"
                                @click="currentFeedFilter = flt.key"
                            >
                                {{ flt.label }}
                            </button>
                        </div>
                    </div>

                    <!-- Stream list -->
                    <ul v-if="filteredStream.length" class="space-y-1.5">
                        <li
                            v-for="doc in filteredStream.slice(0, 6)"
                            :key="`${doc.kind}-${doc.id}`"
                            class="group flex items-center justify-between gap-3 rounded-xl border border-slate-100 dark:border-slate-800/80 p-2.5 transition hover:bg-slate-50 dark:hover:bg-slate-800/50"
                        >
                            <div class="flex min-w-0 items-center gap-3">
                                <span
                                    class="grid h-8 w-8 shrink-0 place-items-center rounded-lg text-sm"
                                    :class="doc.direction === 'in' ? 'bg-emerald-50 dark:bg-emerald-950/60 text-emerald-600 dark:text-emerald-400' : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300'"
                                >
                                    <AppIcon :name="feedDocIcon(doc)" />
                                </span>
                                <div class="min-w-0">
                                    <div class="flex items-center gap-2">
                                        <component
                                            :is="docLink(doc) ? RouterLink : 'span'"
                                            :to="docLink(doc) || undefined"
                                            class="truncate text-xs font-bold text-slate-900 dark:text-white transition"
                                            :class="docLink(doc) ? 'group-hover:text-blue-600 dark:group-hover:text-blue-400' : ''"
                                        >
                                            {{ doc.party || doc.kind_label }}
                                        </component>
                                        <span class="rounded bg-slate-100 dark:bg-slate-800 px-1.5 py-0.2 text-[10px] font-semibold text-slate-600 dark:text-slate-400">
                                            {{ doc.kind_label }}
                                        </span>
                                    </div>
                                    <div class="mt-0.5 flex items-center gap-2 text-[11px] text-slate-500 dark:text-slate-400">
                                        <span class="font-mono" dir="ltr">{{ doc.date }}</span>
                                        <span v-if="doc.reference_no" class="font-mono text-slate-400 dark:text-slate-500" dir="ltr">#{{ doc.reference_no }}</span>
                                    </div>
                                </div>
                            </div>

                            <span
                                class="shrink-0 text-xs font-black tabular-nums"
                                :class="doc.direction === 'in' ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-900 dark:text-white'"
                            >
                                {{ doc.direction === 'in' ? '+' : '−' }}{{ formatUsd(doc.amount) }}
                            </span>
                        </li>
                    </ul>
                    <EmptyState v-else icon="🗂" title="لا توجد عمليات تطابق الفلتر" hint="سجل العمليات فارغ حالياً" />
                </div>
            </section>
        </div>

        <!-- ===================================================================
             5. Quick Stock & Fast Movers Snapshot
             =================================================================== -->
        <section aria-label="مراقبة المخزون السريعة" class="grid gap-5 sm:grid-cols-2">
            <!-- Top Movers (Materials) -->
            <div class="rounded-2xl border border-slate-200/80 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 shadow-xs">
                <div class="flex items-center justify-between gap-3 mb-3">
                    <div class="flex items-center gap-2">
                        <span class="grid h-7 w-7 place-items-center rounded-lg bg-violet-100 dark:bg-violet-950 text-violet-600 dark:text-violet-400 text-xs">
                            <AppIcon name="package" />
                        </span>
                        <h4 class="text-xs font-bold text-slate-900 dark:text-white">الأكثر مبيعاً في الفترة</h4>
                    </div>
                    <RouterLink
                        v-if="can('inventory.view')"
                        :to="{ name: 'inventory' }"
                        class="text-[11px] font-bold text-blue-600 dark:text-blue-400 hover:underline"
                    >
                        المستودع
                    </RouterLink>
                </div>

                <ul v-if="data.top_materials && data.top_materials.length" class="space-y-2">
                    <li
                        v-for="mat in data.top_materials.slice(0, 4)"
                        :key="mat.id"
                        class="flex items-center justify-between gap-3 rounded-xl bg-slate-50/60 dark:bg-slate-800/40 p-2.5"
                    >
                        <div class="min-w-0">
                            <p class="truncate text-xs font-bold text-slate-800 dark:text-slate-200">{{ mat.name }}</p>
                            <p class="text-[11px] text-slate-500 dark:text-slate-400">الكمية المباعة: {{ formatQty(mat.quantity) }}</p>
                        </div>
                        <span class="text-xs font-black tabular-nums text-slate-900 dark:text-white">
                            {{ formatUsd(mat.total) }}
                        </span>
                    </li>
                </ul>
                <p v-else class="text-xs text-slate-400 py-4 text-center">لا توجد مبيعات مواد مسجلة</p>
            </div>

            <!-- Urgent Low Stock items -->
            <div class="rounded-2xl border border-slate-200/80 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 shadow-xs">
                <div class="flex items-center justify-between gap-3 mb-3">
                    <div class="flex items-center gap-2">
                        <span class="grid h-7 w-7 place-items-center rounded-lg bg-amber-100 dark:bg-amber-950 text-amber-600 dark:text-amber-400 text-xs">
                            <AppIcon name="alert" />
                        </span>
                        <h4 class="text-xs font-bold text-slate-900 dark:text-white">نواقص المواد وإعادة الطلب</h4>
                    </div>
                    <RouterLink
                        v-if="can('reports.view')"
                        :to="{ name: 'reports', query: { tab: 'low-stock' } }"
                        class="text-[11px] font-bold text-amber-600 dark:text-amber-400 hover:underline"
                    >
                        تقرير النواقص
                    </RouterLink>
                </div>

                <ul v-if="data.low_stock && data.low_stock.length" class="space-y-2">
                    <li
                        v-for="mat in data.low_stock.slice(0, 4)"
                        :key="mat.id"
                        class="flex items-center justify-between gap-3 rounded-xl bg-slate-50/60 dark:bg-slate-800/40 p-2.5"
                    >
                        <div class="min-w-0">
                            <p class="truncate text-xs font-bold text-slate-800 dark:text-slate-200">{{ mat.name }}</p>
                            <p class="text-[11px] text-slate-500 dark:text-slate-400">
                                الحد الأدنى: {{ formatQty(mat.min_stock) }} {{ mat.unit || '' }}
                            </p>
                        </div>
                        <span
                            class="rounded-full px-2 py-0.5 text-[11px] font-bold tabular-nums"
                            :class="mat.is_out_of_stock ? 'bg-rose-100 dark:bg-rose-950/80 text-rose-700 dark:text-rose-300' : 'bg-amber-100 dark:bg-amber-950/80 text-amber-800 dark:text-amber-300'"
                        >
                            {{ mat.is_out_of_stock ? 'نفد تماماً' : `${formatQty(mat.stock_quantity)} متوفر` }}
                        </span>
                    </li>
                </ul>
                <div v-else class="flex items-center gap-2 py-4 text-xs font-semibold text-emerald-600 dark:text-emerald-400 justify-center">
                    <AppIcon name="check-circle" />
                    <span>جميع المواد متوفرة فوق الحد الأدنى</span>
                </div>
            </div>
        </section>
    </div>
</template>

<script setup>
import { computed, ref } from 'vue';
import { RouterLink } from 'vue-router';
import AppIcon from '../ui/AppIcon.vue';
import EmptyState from '../ui/EmptyState.vue';
import { usePermissions } from '../../composables/usePermissions';
import { useFeaturesStore } from '../../stores/features';

const props = defineProps({
    data: { type: Object, required: true },
    activeAlerts: { type: Array, default: () => [] },
    tradeMargin: { type: Number, default: 0 },
    netCashFlow: { type: Number, default: 0 },
    positionSplit: { type: Object, default: () => ({ receivables: 0, payables: 0 }) },
    refreshing: { type: Boolean, default: false },
    formatUsd: { type: Function, required: true },
    formatQty: { type: Function, required: true },
});

const { can } = usePermissions();
const features = useFeaturesStore();

const currentFeedFilter = ref('all');

const simpleFeedFilters = [
    { key: 'all', label: 'الكل' },
    { key: 'sales_invoice', label: 'مبيعات' },
    { key: 'purchase_invoice', label: 'مشتريات' },
    { key: 'payment', label: 'سندات' },
    { key: 'expense', label: 'مصاريف' },
];

const filteredStream = computed(() => {
    const list = props.data?.recent_documents ?? [];
    if (currentFeedFilter.value === 'all') return list;
    return list.filter((d) => d.kind === currentFeedFilter.value);
});

const workshopWorkingCount = computed(() => {
    if (!props.data?.workshop) return 0;
    const active = Number(props.data.workshop.active_in_shop) || 0;
    const ready = Number(props.data.workshop.ready_for_pickup) || 0;
    const waiting = Number(props.data.workshop.waiting_approval) || 0;
    return Math.max(0, active - ready - waiting);
});

const workshopStages = computed(() => {
    if (!props.data?.workshop) return [];
    const w = props.data.workshop;
    return [
        {
            key: 'working',
            label: 'قيد الفحص والإصلاح',
            hint: 'على طاولة الصيانة والعمل',
            count: workshopWorkingCount.value,
            query: {},
            icon: 'wrench',
            chip: 'bg-indigo-100 dark:bg-indigo-950/80 text-indigo-700 dark:text-indigo-400',
        },
        {
            key: 'waiting',
            label: 'بانتظار موافقة العميل',
            hint: 'تحتاج تأكيد التكلفة هاتفياً',
            count: w.waiting_approval,
            query: { status: 'WAITING_APPROVAL' },
            icon: 'clock',
            chip: 'bg-amber-100 dark:bg-amber-950/80 text-amber-700 dark:text-amber-400',
        },
        {
            key: 'ready',
            label: 'جاهزة للتسليم للعميل',
            hint: 'أُنجزت وبانتظار الاستلام',
            count: w.ready_for_pickup,
            query: { status: 'READY' },
            icon: 'check-circle',
            chip: 'bg-emerald-100 dark:bg-emerald-950/80 text-emerald-700 dark:text-emerald-400',
        },
    ];
});

const actionCards = computed(() => {
    const list = [
        {
            title: 'فاتورة بيع',
            desc: 'تسجيل مبيعات فورية للعملاء',
            icon: 'receipt',
            to: { name: 'sales.create' },
            permission: 'sales.create',
            cardClass: 'border-blue-200 dark:border-blue-900/60 bg-blue-50/40 dark:bg-blue-950/20 hover:border-blue-400 dark:hover:border-blue-700',
            iconBg: 'bg-blue-600 text-white shadow-blue-500/20',
            titleColor: 'text-blue-950 dark:text-blue-100',
            descColor: 'text-blue-700/70 dark:text-blue-300/70',
            ctaColor: 'text-blue-700 dark:text-blue-400',
            arrowColor: 'text-blue-600 dark:text-blue-400',
        },
        {
            title: 'استلام صيانة',
            desc: 'تسجيل وفحص جهاز جديد',
            icon: 'wrench',
            to: { name: 'repairs', query: { create: 1 } },
            permission: 'repairs.create',
            feature: 'repairs',
            cardClass: 'border-indigo-200 dark:border-indigo-900/60 bg-indigo-50/40 dark:bg-indigo-950/20 hover:border-indigo-400 dark:hover:border-indigo-700',
            iconBg: 'bg-indigo-600 text-white shadow-indigo-500/20',
            titleColor: 'text-indigo-950 dark:text-indigo-100',
            descColor: 'text-indigo-700/70 dark:text-indigo-300/70',
            ctaColor: 'text-indigo-700 dark:text-indigo-400',
            arrowColor: 'text-indigo-600 dark:text-indigo-400',
        },
        {
            title: 'سند قبض',
            desc: 'تحصيل دفعات نقدية من عميل',
            icon: 'arrow-down-left',
            to: { name: 'payments.create', query: { type: 'CUSTOMER' } },
            permission: 'payments.create',
            cardClass: 'border-emerald-200 dark:border-emerald-900/60 bg-emerald-50/40 dark:bg-emerald-950/20 hover:border-emerald-400 dark:hover:border-emerald-700',
            iconBg: 'bg-emerald-600 text-white shadow-emerald-500/20',
            titleColor: 'text-emerald-950 dark:text-emerald-100',
            descColor: 'text-emerald-700/70 dark:text-emerald-300/70',
            ctaColor: 'text-emerald-700 dark:text-emerald-400',
            arrowColor: 'text-emerald-600 dark:text-emerald-400',
        },
        {
            title: 'فاتورة شراء',
            desc: 'إدخال بضاعة ومواد من مورد',
            icon: 'cart',
            to: { name: 'purchases.create' },
            permission: 'purchases.create',
            cardClass: 'border-orange-200 dark:border-orange-900/60 bg-orange-50/40 dark:bg-orange-950/20 hover:border-orange-400 dark:hover:border-orange-700',
            iconBg: 'bg-orange-600 text-white shadow-orange-500/20',
            titleColor: 'text-orange-950 dark:text-orange-100',
            descColor: 'text-orange-700/70 dark:text-orange-300/70',
            ctaColor: 'text-orange-700 dark:text-orange-400',
            arrowColor: 'text-orange-600 dark:text-orange-400',
        },
        {
            title: 'تسجيل مصروف',
            desc: 'إثبات نفقات ومصاريف المحل',
            icon: 'trending-down',
            to: { name: 'expenses', query: { create: 1 } },
            permission: 'expenses.create',
            cardClass: 'border-rose-200 dark:border-rose-900/60 bg-rose-50/40 dark:bg-rose-950/20 hover:border-rose-400 dark:hover:border-rose-700',
            iconBg: 'bg-rose-600 text-white shadow-rose-500/20',
            titleColor: 'text-rose-950 dark:text-rose-100',
            descColor: 'text-rose-700/70 dark:text-rose-300/70',
            ctaColor: 'text-rose-700 dark:text-rose-400',
            arrowColor: 'text-rose-600 dark:text-rose-400',
        },
        {
            title: 'صرف خبير',
            desc: 'تسوية وصرف مستحقات الخبراء',
            icon: 'user-cog',
            to: { name: 'payments.create', query: { type: 'TECHNICIAN' } },
            permission: 'payments.create',
            feature: 'technicians',
            cardClass: 'border-amber-200 dark:border-amber-900/60 bg-amber-50/40 dark:bg-amber-950/20 hover:border-amber-400 dark:hover:border-amber-700',
            iconBg: 'bg-amber-600 text-white shadow-amber-500/20',
            titleColor: 'text-amber-950 dark:text-amber-100',
            descColor: 'text-amber-700/70 dark:text-amber-300/70',
            ctaColor: 'text-amber-700 dark:text-amber-400',
            arrowColor: 'text-amber-600 dark:text-amber-400',
        },
    ];

    return list
        .filter((a) => can(a.permission))
        .filter((a) => !a.feature || features.isEnabled(a.feature));
});

const DOC_ROUTES = {
    sales_invoice: { name: 'sales.edit', permission: 'sales.view' },
    purchase_invoice: { name: 'purchases.edit', permission: 'purchases.view' },
    payment: { name: 'payments.edit', permission: 'payments.create' },
};

function docLink(doc) {
    const target = DOC_ROUTES[doc.kind];
    if (!target || !can(target.permission)) return null;
    return { name: target.name, params: { id: doc.id } };
}

function feedDocIcon(doc) {
    if (doc.kind === 'payment') {
        return doc.direction === 'in' ? 'arrow-down-left' : 'arrow-up-right';
    }
    if (doc.kind === 'sales_invoice') return 'receipt';
    if (doc.kind === 'purchase_invoice') return 'cart';
    if (doc.kind === 'expense') return 'trending-down';
    return 'file';
}
</script>