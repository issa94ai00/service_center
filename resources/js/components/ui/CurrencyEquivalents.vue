<template>
    <!-- رصيد بالدولار وما يعادله بالعملات المختارة للعرض («إظهار على
         الفواتير»)، بسعر اليوم: المحل يعدّ بالليرة حتى لو حاسب بالدولار. -->
    <span v-if="lines.length" class="block text-[11px] font-normal tabular-nums opacity-75" :title="title">
        <template v-for="(line, index) in lines" :key="line.code">
            <template v-if="index"> · </template>≈ {{ line.text }}
        </template>
    </span>
</template>

<script setup>
import { computed } from 'vue';
import { BASE_SYMBOL } from '../../constants/currency';
import { formatIn, formatRate, fromBase, useCurrencies } from '../../composables/useCurrencies';

const props = defineProps({
    /** A USD figure; its sign is left to the caller's own wording. */
    amount: { type: [String, Number], default: 0 },
});

const { currencies } = useCurrencies();

const shown = computed(() => currencies.value.filter((c) => !c.is_base && c.show_on_invoices));

const lines = computed(() => {
    const usd = Math.abs(Number(props.amount) || 0);
    if (!usd) return [];
    return shown.value.map((c) => ({ code: c.code, text: formatIn(fromBase(usd, c), c) }));
});

const title = computed(() => shown.value
    .map((c) => `1 ${BASE_SYMBOL} = ${formatRate(c.exchange_rate)} ${c.symbol}`)
    .join(' · '));
</script>
