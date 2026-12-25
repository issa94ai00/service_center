<template>
    <!-- فاتورة سُعِّرت بعملة غير الدولار: إجماليها كما اتُّفق عليه، تحت رقمها
         بالدولار الذي يدخل الدفاتر. -->
    <span
        v-if="isForeign(invoice) && invoice.currency_total !== null && invoice.currency_total !== undefined"
        class="block text-[11px] font-normal tabular-nums text-slate-500"
        :title="`سعر الصرف: 1 ${BASE_SYMBOL} = ${formatRate(invoice.exchange_rate)} ${currency.symbol}`"
    >
        {{ formatIn(invoice.currency_total, currency) }}
    </span>
</template>

<script setup>
import { computed } from 'vue';
import { BASE_SYMBOL } from '../../constants/currency';
import { formatIn, formatRate, isForeign, useCurrencies } from '../../composables/useCurrencies';

const props = defineProps({
    /** A sales or purchase invoice: currency_code, currency_total, exchange_rate. */
    invoice: { type: Object, required: true },
});

const { find } = useCurrencies();
const currency = computed(() => find(props.invoice.currency_code)
    ?? { code: props.invoice.currency_code, symbol: props.invoice.currency_code, decimals: 2 });
</script>
