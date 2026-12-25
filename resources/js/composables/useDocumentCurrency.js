import { computed } from 'vue';
import { BASE_CURRENCY } from '../constants/currency';
import { formatIn, roundTo, toBase, useCurrencies } from './useCurrencies';

/**
 * The currency a sales or purchase invoice is priced in.
 *
 * `form` carries `currency_code` and `exchange_rate`; everything the user types
 * on the invoice — unit prices, line discounts, a fixed discount — is in that
 * currency, and the server converts it to USD for the books. Catalogue prices
 * are kept in USD, so a line filled from the catalogue goes through
 * `fromUsd()` at the invoice's rate.
 *
 * `lines` returns the form's lines, so switching the currency can carry the
 * prices already typed (and a fixed discount) across at the new rate.
 */
export function useDocumentCurrency(form, { lines = () => form.items } = {}) {
    const store = useCurrencies();

    const currency = computed(() => store.find(form.currency_code) ?? BASE_CURRENCY);
    const foreign = computed(() => Boolean(form.currency_code) && form.currency_code !== BASE_CURRENCY.code);
    const symbol = computed(() => currency.value.symbol ?? form.currency_code);
    const decimals = computed(() => (foreign.value ? currency.value.decimals ?? 2 : 2));
    const step = computed(() => (decimals.value === 0 ? '1' : (1 / 10 ** decimals.value).toFixed(decimals.value)));

    /** A draft keeps the rate it was priced at; today's may have moved since. */
    const staleRate = computed(() =>
        foreign.value
        && currency.value.exchange_rate
        && Number(currency.value.exchange_rate) !== Number(form.exchange_rate)
    );

    /** A figure in the invoice's currency, formatted with its own decimals. */
    function money(value) {
        return formatIn(value ?? 0, foreign.value ? currency.value : BASE_CURRENCY);
    }

    /** A USD catalogue price in the invoice's currency, as an input string. */
    function fromUsd(usd) {
        const amount = Number(usd);
        if (!Number.isFinite(amount)) return roundTo(0, decimals.value);
        if (!foreign.value) return roundTo(amount, 2);
        return roundTo(amount * Number(form.exchange_rate || 1), decimals.value);
    }

    /** A figure in the invoice's currency → what the books will hold in USD. */
    function toUsd(value) {
        if (!foreign.value) return Number(value) || 0;
        return Number(toBase(value || 0, form.exchange_rate)) || 0;
    }

    /** Re-price every typed figure from `fromRate` to `toRate` (units per USD). */
    function reprice(fromRate, toRate, toDecimals) {
        const factor = Number(toRate) / Number(fromRate || 1);
        const convert = (value) => (value === '' || value === null || value === undefined
            ? value
            : roundTo(Number(value) * factor, toDecimals));

        for (const line of lines() ?? []) {
            line.unit_price = convert(line.unit_price);
            if (line.discount_amount !== undefined) line.discount_amount = convert(line.discount_amount);
        }
        if (form.discount_type === 'FIXED') form.discount_value = convert(form.discount_value);
    }

    function switchTo(code) {
        const next = store.find(code) ?? BASE_CURRENCY;
        const nextRate = next.is_base ? '1' : next.exchange_rate;

        reprice(form.exchange_rate, nextRate, next.is_base ? 2 : next.decimals ?? 2);
        form.currency_code = next.code;
        form.exchange_rate = nextRate;
    }

    /** Take today's rate on a draft priced at an older one; figures stay as typed. */
    function applyCurrentRate() {
        form.exchange_rate = currency.value.exchange_rate;
    }

    /** The fields the API needs to price the invoice. */
    function payloadFields() {
        return { currency_code: form.currency_code || BASE_CURRENCY.code, exchange_rate: form.exchange_rate || '1' };
    }

    return {
        currency, foreign, symbol, decimals, step, staleRate,
        money, fromUsd, toUsd, switchTo, applyCurrentRate, payloadFields,
        currencies: store.currencies, refreshRates: store.refresh,
    };
}

/**
 * A saved line's figures in the invoice's own currency, for loading an
 * invoice back into its form.
 */
export function linePrices(invoice, line) {
    const foreign = invoice?.currency_code && invoice.currency_code !== BASE_CURRENCY.code;
    return {
        unit_price: foreign && line.currency_unit_price !== null ? line.currency_unit_price : line.unit_price,
        discount_amount: foreign && line.currency_discount_amount !== null ? line.currency_discount_amount : line.discount_amount,
    };
}
