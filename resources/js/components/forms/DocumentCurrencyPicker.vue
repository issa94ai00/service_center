<template>
    <!-- عملة الفاتورة: تظهر فقط حين توجد عملة غير الدولار. الأسعار تُكتب بها،
         والخادم يقيّد ما يعادلها بالدولار بسعر الصرف المكتوب هنا. -->
    <div v-if="options.length > 1" class="flex flex-wrap items-center gap-2 text-sm">
        <label class="text-slate-600 dark:text-slate-300" :for="id">عملة الفاتورة</label>
        <select
            :id="id"
            :value="doc.currency.value.code"
            :disabled="disabled"
            class="rounded-lg border border-slate-300 px-2 py-1.5 text-sm font-semibold focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
            @change="doc.switchTo($event.target.value)"
        >
            <option v-for="c in options" :key="c.code" :value="c.code">{{ c.code }} — {{ c.name ?? c.code }}</option>
        </select>
        <span v-if="doc.foreign.value" class="text-xs text-slate-500 dark:text-slate-400">
            1 {{ BASE_SYMBOL }} = <b class="tabular-nums">{{ formatRate(rate) }}</b> {{ doc.symbol.value }}
            <button
                v-if="doc.staleRate.value && !disabled"
                type="button"
                class="ms-1 font-medium text-blue-600 underline-offset-2 hover:underline"
                @click="doc.applyCurrentRate()"
            >
                سعر اليوم {{ formatRate(doc.currency.value.exchange_rate) }}
            </button>
        </span>
    </div>
</template>

<script setup>
import { computed } from 'vue';
import { BASE_SYMBOL } from '../../constants/currency';
import { formatRate } from '../../composables/useCurrencies';

const props = defineProps({
    /** The object returned by useDocumentCurrency(). */
    doc: { type: Object, required: true },
    /** The form's exchange_rate, passed so the label follows it. */
    rate: { type: [String, Number], default: '1' },
    /** The invoice's own currency, kept selectable if it was switched off since. */
    code: { type: String, default: 'USD' },
    disabled: { type: Boolean, default: false },
    id: { type: String, default: 'document-currency' },
});

const options = computed(() => {
    const list = props.doc.currencies.value;
    if (!props.code || list.some((c) => c.code === props.code)) return list;
    return [...list, { code: props.code }];
});
</script>
