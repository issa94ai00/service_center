<template>
    <div class="relative">
        <div class="relative">
            <span class="pointer-events-none absolute inset-y-0 start-2.5 flex items-center text-slate-400" aria-hidden="true">
                <AppIcon name="search" class="h-3.5 w-3.5" />
            </span>

            <input
                ref="input"
                v-model="query"
                type="text"
                role="combobox"
                aria-autocomplete="list"
                :aria-expanded="open"
                :aria-controls="listboxId"
                :aria-label="label"
                autocomplete="off"
                :placeholder="placeholder"
                class="w-full rounded-xl border bg-white py-1.5 pe-7 ps-8 text-sm transition focus:outline-none focus:ring-2"
                :class="invalid
                    ? 'border-red-300 focus:border-red-500 focus:ring-red-100'
                    : 'border-slate-300 focus:border-blue-500 focus:ring-blue-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100'"
                @focus="onFocus"
                @click="onClick"
                @input="onInput"
                @keydown.down.prevent="move(1)"
                @keydown.up.prevent="move(-1)"
                @keydown.enter.prevent="onEnter"
                @keydown.esc.prevent="close"
                @blur="onBlur"
            />

            <button
                v-if="selected"
                type="button"
                class="absolute inset-y-0 end-1 flex w-6 items-center justify-center rounded-md text-slate-400 transition hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-slate-700 dark:hover:text-slate-200"
                aria-label="إزالة الاختيار"
                @mousedown.prevent
                @click="clear"
            >
                <AppIcon name="close" class="h-3.5 w-3.5" />
            </button>
        </div>

        <ul
            v-if="open && filtered.length"
            :id="listboxId"
            role="listbox"
            class="absolute z-40 mt-1 max-h-64 w-full min-w-56 overflow-y-auto overscroll-contain rounded-xl border border-slate-200 bg-white py-1 shadow-lg dark:border-slate-700 dark:bg-slate-800"
        >
            <li
                v-for="(item, index) in filtered"
                :key="item.id"
                role="option"
                :aria-selected="index === highlight"
                class="flex cursor-pointer items-center justify-between gap-3 px-2.5 py-1.5 text-sm transition"
                :class="index === highlight
                    ? 'bg-blue-50 dark:bg-blue-950/60'
                    : 'hover:bg-slate-50 dark:hover:bg-slate-700/50'"
                @mousedown.prevent
                @mouseenter="highlight = index"
                @click="choose(item)"
            >
                <span class="min-w-0 flex-1">
                    <span class="block truncate font-medium text-slate-900 dark:text-slate-100">{{ item.name }}</span>
                    <span v-if="item.code" class="block truncate text-[11px] text-slate-400" dir="ltr">{{ item.code }}</span>
                </span>

                <span class="shrink-0 text-end">
                    <span class="block text-xs font-semibold tabular-nums text-slate-700 dark:text-slate-200">
                        {{ formatUsd(item.price) }}
                    </span>
                    <span
                        v-if="item.kind === 'MATERIAL'"
                        class="block text-[10px]"
                        :class="Number(item.stock) > 0 ? 'text-slate-400' : 'font-semibold text-red-500'"
                    >
                        {{ Number(item.stock) > 0 ? `متوفّر ${formatQty(item.stock)}` : 'نفد من المخزون' }}
                    </span>
                </span>
            </li>
        </ul>

        <p
            v-else-if="open"
            class="absolute z-40 mt-1 w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs text-slate-500 shadow-lg dark:border-slate-700 dark:bg-slate-800 dark:text-slate-400"
        >
            {{ query.trim() ? `لا يوجد عنصر يطابق «${query.trim()}»` : 'لا توجد عناصر لعرضها' }}
        </p>
    </div>
</template>

<script setup>
/**
 * A searchable picker over an in-memory catalogue of materials or services.
 *
 * A native <select> is unusable once the catalogue grows: a phone shop with a
 * few hundred materials turns every line into a list nobody scrolls through,
 * and each option ends up carrying the name, the code, the price and the stock
 * in one run-on label. This box keeps the same data visible while typing, so
 * the clerk reaches the right row in two keystrokes.
 */
import { computed, ref, useId, watch } from 'vue';
import { formatUsd, formatQty } from '../../utils/format';
import AppIcon from '../ui/AppIcon.vue';

const props = defineProps({
    /** Rows to search: `{ id, name, code, price, stock, kind }`. */
    items: { type: Array, default: () => [] },
    modelValue: { type: [Number, String], default: null },
    placeholder: { type: String, default: 'ابحث عن عنصر...' },
    /** Tells screen readers which column this box edits. */
    label: { type: String, default: '' },
    invalid: { type: Boolean, default: false },
    /** 'MATERIAL' rows show their stock; 'SERVICE' rows have none to show. */
    kind: { type: String, default: 'MATERIAL' },
});

const emit = defineEmits(['update:modelValue', 'change']);

const listboxId = `item-select-${useId()}`;

const input = ref(null);
const query = ref('');
const open = ref(false);
const highlight = ref(0);

/** How many rows the dropdown shows before it stops; the list scrolls. */
const ROW_LIMIT = 60;

const selected = computed(
    () => props.items.find((item) => Number(item.id) === Number(props.modelValue)) || null
);

const filtered = computed(() => {
    const term = query.value.trim().toLowerCase();

    // The box still shows the chosen item and the clerk opens it again: what
    // they are after is the whole catalogue, not the one row they picked.
    const untouched = selected.value && query.value === selected.value.name;
    if (!term || untouched) return props.items.slice(0, ROW_LIMIT);

    const rows = props.items.filter((item) => {
        const name = (item.name || '').toLowerCase();
        const code = (item.code || '').toLowerCase();
        return name.includes(term) || code.includes(term);
    });

    return rows.slice(0, ROW_LIMIT);
});

/**
 * The text belongs to the clerk, not to the catalogue: it is overwritten only
 * when the selection changes from the outside (loading an invoice, clearing
 * the row) — never while somebody is mid-word.
 */
watch(
    () => props.modelValue,
    (value) => {
        query.value = selected.value ? selected.value.name : '';
    },
    { immediate: true }
);

function onFocus() {
    openList();
}

function onClick() {
    // The field keeps focus after a choice, so a second click has to reopen
    // the list on its own.
    if (!open.value) openList();
}

function openList() {
    open.value = true;
    highlight.value = Math.max(
        0,
        filtered.value.findIndex((item) => Number(item.id) === Number(props.modelValue))
    );

    // The text is either empty or a whole item name: highlighting it lets the
    // next keystroke replace it instead of appending to it.
    requestAnimationFrame(() => input.value?.select());
}

function onInput() {
    open.value = true;
    highlight.value = 0;
}

function move(step) {
    open.value = true;
    const last = filtered.value.length;
    if (!last) return;
    highlight.value = (highlight.value + step + last) % last;
}

function onEnter() {
    const row = filtered.value[highlight.value];
    if (row) choose(row);
}

function choose(item) {
    query.value = item.name;
    open.value = false;
    // The name stays selected so the next keystroke searches afresh instead of
    // appending to the item that was just picked.
    requestAnimationFrame(() => input.value?.select());
    emit('update:modelValue', item.id);
    emit('change', item);
}

function clear() {
    query.value = '';
    open.value = false;
    emit('update:modelValue', null);
    emit('change', null);
    input.value?.focus();
}

function close() {
    open.value = false;
}

/**
 * Leaving the box with something typed that matches no row means the clerk
 * never made a choice: the row must show as empty rather than keep the price
 * of whatever happened to be selected before.
 */
function onBlur() {
    // A short delay: clicking a result fires blur first, and closing the list
    // on the spot would swallow the click.
    setTimeout(() => {
        open.value = false;

        if (!selected.value || query.value !== selected.value.name) {
            query.value = '';
            if (props.modelValue !== null && props.modelValue !== '') {
                emit('update:modelValue', null);
                emit('change', null);
            }
        }
    }, 120);
}

function focus() {
    input.value?.focus();
}

defineExpose({ focus });
</script>
