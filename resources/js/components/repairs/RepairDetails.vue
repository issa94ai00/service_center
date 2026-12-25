<template>
    <div class="space-y-3">
        <dl class="grid gap-x-6 gap-y-3 rounded-xl border border-slate-200 bg-white p-4 sm:grid-cols-2 lg:grid-cols-4">
            <div v-for="entry in entries" :key="entry.label" :class="entry.wide ? 'sm:col-span-2' : ''">
                <dt class="text-[11px] font-medium text-slate-400">{{ entry.label }}</dt>
                <dd class="whitespace-pre-line text-sm text-slate-700" :dir="entry.ltr ? 'ltr' : undefined">{{ entry.value }}</dd>
            </div>
        </dl>

        <!-- ما وُثِّق عند الاستلام، مقروءاً لا وسوماً: الفنّي يفتح الجهاز من
             الرسم، ويرى العيوب المسبقة قبل أن يمسّه. -->
        <div v-if="hasIntake" class="grid gap-3 sm:grid-cols-[auto_1fr]">
            <div v-if="intake.lockType !== 'none'" class="flex items-center gap-3 rounded-xl border border-slate-800 bg-slate-900 p-3 text-white">
                <svg v-if="intake.pattern.length" viewBox="0 0 300 300" class="h-20 w-20 shrink-0 rounded-lg bg-slate-950" aria-hidden="true">
                    <polyline v-if="intake.pattern.length > 1" :points="patternPoints" fill="none" stroke="#22d3ee" stroke-width="12"
                        stroke-linecap="round" stroke-linejoin="round" stroke-opacity="0.8" />
                    <g v-for="dot in 9" :key="dot">
                        <circle v-if="intake.pattern[0] === dot" :cx="pos(dot).x" :cy="pos(dot).y" r="38" fill="none" stroke="#34d399" stroke-width="8" />
                        <circle :cx="pos(dot).x" :cy="pos(dot).y" :r="intake.pattern.includes(dot) ? 24 : 14"
                            :fill="intake.pattern.includes(dot) ? '#22d3ee' : '#334155'" />
                    </g>
                </svg>
                <div class="space-y-0.5">
                    <span class="block text-xs font-bold text-cyan-300">{{ LOCK_LABELS[intake.lockType] }}</span>
                    <span class="block font-mono text-sm tracking-wider text-slate-100" dir="ltr">{{ lockValue }}</span>
                    <span v-if="intake.pattern.length" class="block text-[11px] text-slate-400">الحلقة الخضراء نقطة البداية</span>
                </div>
            </div>
            <div v-if="checked.length" class="rounded-xl border border-slate-200 bg-white p-3">
                <p class="mb-2 text-[11px] font-medium text-slate-400">فحص الاستلام</p>
                <div class="flex flex-wrap gap-1.5">
                    <span v-for="item in checked" :key="item.key" class="rounded-full px-2 py-0.5 text-[11px] font-semibold"
                        :class="item.status === 'broken' ? 'bg-rose-100 text-rose-700' : 'bg-emerald-50 text-emerald-700'">
                        {{ item.status === 'broken' ? '✗' : '✓' }} {{ item.label }}
                    </span>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { computed } from 'vue';
import { formatDateTime, formatMoney } from '../../utils/format';
import { CHECK_ITEMS, parseIntake } from '../../utils/intakeNotes';

const props = defineProps({ row: { type: Object, required: true } });

/** Money is only worth a row once some has actually moved. */
const paid = computed(() => Number(props.row.paid ?? 0));
const due = computed(() => Number(props.row.due ?? 0));

const parsed = computed(() => parseIntake(props.row.notes || ''));
const intake = computed(() => parsed.value.intake);

const LOCK_LABELS = { pattern: 'نمط قفل الشاشة', pin: 'رمز PIN', password: 'كلمة المرور' };

const lockValue = computed(() => {
    const i = intake.value;
    if (i.lockType === 'pattern') return i.pattern.join(' → ');
    return i.lockType === 'pin' ? i.pin : i.password;
});

const pos = (dot) => ({ x: 50 + ((dot - 1) % 3) * 100, y: 50 + Math.floor((dot - 1) / 3) * 100 });
const patternPoints = computed(() => intake.value.pattern.map((d) => `${pos(d).x},${pos(d).y}`).join(' '));

/** Defects first: they are what the technician must not be blamed for. */
const checked = computed(() => CHECK_ITEMS
    .map((item) => ({ ...item, status: intake.value.checks[item.key] }))
    .filter((item) => item.status !== 'untested')
    .sort((a, b) => (a.status === 'broken' ? 0 : 1) - (b.status === 'broken' ? 0 : 1)));

const hasIntake = computed(() => intake.value.lockType !== 'none' || checked.value.length > 0);

const entries = computed(() =>
    [
        { label: 'العطل المذكور', value: props.row.reported_issue, wide: true },
        { label: 'ملاحظات داخلية', value: parsed.value.rest, wide: true },
        { label: 'المرفقات المستلمة', value: props.row.accessories },
        { label: 'نوع الجهاز', value: props.row.device_type },
        { label: 'اللون', value: props.row.color },
        { label: 'السيريال / IMEI', value: props.row.serial_number, ltr: true },
        { label: 'تاريخ الاستلام', value: formatDateTime(props.row.received_at) },
        { label: 'تاريخ التسليم', value: props.row.delivered_at ? formatDateTime(props.row.delivered_at) : '' },
        { label: 'التكلفة المقدرة', value: props.row.estimated_cost != null ? formatMoney(props.row.estimated_cost) : '' },
        { label: 'التكلفة النهائية', value: props.row.final_cost != null ? formatMoney(props.row.final_cost) : '' },
        { label: 'المدفوع', value: paid.value > 0 ? formatMoney(paid.value) : '' },
        {
            label: due.value < 0 ? 'رصيد للعميل' : 'المتبقي',
            value: paid.value > 0 && Math.abs(due.value) >= 0.005 ? formatMoney(Math.abs(due.value)) : '',
        },
        { label: 'فاتورة التسوية', value: props.row.invoice_no ?? '', ltr: true },
    ].filter((entry) => entry.value)
);
</script>
