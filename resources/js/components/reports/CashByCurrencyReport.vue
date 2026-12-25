<template>
    <div class="space-y-5 px-4 pb-4">
        <!-- الدرج يُعدّ بعملاته لا بالدولار: بطاقة لكل عملة برصيدها كما هو،
             وإجمالي واحد بالدولار بسعر اليوم للمقارنة فقط. -->
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            <div class="rounded-2xl border border-slate-200 bg-slate-50 p-5">
                <div class="text-sm text-slate-500">ما يعادل النقد كلّه</div>
                <div class="mt-1 break-words text-2xl font-bold tabular-nums text-slate-900 sm:text-3xl">{{ formatUsd(report.total_usd) }}</div>
                <p class="mt-2 text-xs text-slate-500">بسعر صرف اليوم، حتى <span dir="ltr">{{ to }}</span></p>
            </div>

            <div v-for="c in report.currencies" :key="c.code" class="rounded-2xl border border-slate-200 p-5">
                <div class="flex items-baseline justify-between gap-2">
                    <span class="text-sm text-slate-500">{{ c.name }}</span>
                    <span class="text-xs font-semibold text-slate-400">{{ c.code }}</span>
                </div>
                <div class="mt-1 break-words text-xl font-bold tabular-nums" :class="Number(c.closing) < 0 ? 'text-red-700' : 'text-slate-900'">
                    {{ formatIn(c.closing, c) }}
                </div>
                <div v-if="!c.is_base" class="mt-0.5 text-xs text-slate-400">
                    ≈ {{ formatUsd(c.closing_usd) }} · 1 {{ BASE_SYMBOL }} = {{ formatRate(c.exchange_rate) }} {{ c.symbol }}
                </div>
            </div>
        </div>

        <div class="overflow-x-auto rounded-xl border border-slate-200">
            <table class="w-full min-w-[640px] text-right text-sm">
                <thead class="bg-slate-50 text-xs font-semibold text-slate-500">
                    <tr>
                        <th scope="col" class="px-4 py-3">العملة</th>
                        <th scope="col" class="px-4 py-3">طريقة الدفع</th>
                        <th scope="col" class="px-4 py-3 text-left">رصيد أول المدة</th>
                        <th scope="col" class="px-4 py-3 text-left">المقبوض</th>
                        <th scope="col" class="px-4 py-3 text-left">المدفوع</th>
                        <th scope="col" class="px-4 py-3 text-left">رصيد آخر المدة</th>
                    </tr>
                </thead>
                <tbody v-for="c in report.currencies" :key="c.code" class="divide-y divide-slate-100 border-b border-slate-200 last:border-b-0">
                    <tr v-for="(m, index) in c.by_method" :key="m.method" class="transition hover:bg-slate-50">
                        <td class="px-4 py-3 font-medium text-slate-700">{{ index === 0 ? c.name : '' }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ paymentMethodLabel(m.method) }}</td>
                        <td class="px-4 py-3 text-left tabular-nums text-slate-600">{{ formatIn(m.opening, c) }}</td>
                        <td class="px-4 py-3 text-left tabular-nums text-emerald-700">{{ formatIn(m.received, c) }}</td>
                        <td class="px-4 py-3 text-left tabular-nums text-red-700">{{ formatIn(m.paid, c) }}</td>
                        <td class="px-4 py-3 text-left font-semibold tabular-nums text-slate-900">{{ formatIn(m.closing, c) }}</td>
                    </tr>
                    <tr v-if="c.by_method.length > 1" class="bg-slate-50 font-semibold text-slate-900">
                        <td class="px-4 py-2"></td>
                        <td class="px-4 py-2 text-xs text-slate-500">مجموع {{ c.code }}</td>
                        <td class="px-4 py-2 text-left tabular-nums">{{ formatIn(c.opening, c) }}</td>
                        <td class="px-4 py-2 text-left tabular-nums">{{ formatIn(c.received, c) }}</td>
                        <td class="px-4 py-2 text-left tabular-nums">{{ formatIn(c.paid, c) }}</td>
                        <td class="px-4 py-2 text-left tabular-nums">{{ formatIn(c.closing, c) }}</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <p class="text-xs text-slate-400">
            يشمل سندات القبض والصرف المعتمدة، والمصاريف، والنقد المردود على المرتجعات. المبالغ بالعملة التي سُلِّمت بها فعلاً.
        </p>
    </div>
</template>

<script setup>
import { BASE_SYMBOL } from '../../constants/currency';
import { paymentMethodLabel } from '../../constants/paymentMethods';
import { formatIn, formatRate } from '../../composables/useCurrencies';
import { formatUsd } from '../../utils/format';

defineProps({
    report: { type: Object, required: true },
    to: { type: String, default: '' },
});
</script>
