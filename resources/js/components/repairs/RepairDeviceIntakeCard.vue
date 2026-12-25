<template>
    <section class="space-y-4 rounded-2xl border border-slate-200 bg-slate-50/70 p-4" aria-labelledby="intake-title">
        <!-- العنوان وما سُجِّل حتى الآن: من يراجع النموذج قبل الحفظ يعرف من سطر
             واحد هل وُثِّق القفل وكم بنداً فُحص، دون أن يقرأ البطاقة كلّها. -->
        <header class="flex flex-wrap items-start justify-between gap-3">
            <div class="flex items-center gap-2.5">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-blue-100 text-base text-blue-700" aria-hidden="true">🔒</span>
                <div>
                    <h4 id="intake-title" class="text-sm font-bold text-slate-900">قفل الجهاز والفحص السريع</h4>
                    <p class="text-[11px] text-slate-500">يوثّق حالة الجهاز لحظة الاستلام ويحمي المحل والعميل معاً</p>
                </div>
            </div>
            <div class="flex flex-wrap gap-1.5 text-[11px] font-semibold">
                <span class="rounded-full px-2.5 py-1" :class="lockChip.cls">{{ lockChip.text }}</span>
                <span class="rounded-full px-2.5 py-1" :class="checkChip.cls">{{ checkChip.text }}</span>
            </div>
        </header>

        <!-- ------------------------------------------------------------ the lock -->
        <div class="space-y-3 rounded-xl border border-slate-200 bg-white p-3.5">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <p class="text-xs font-bold text-slate-700">قفل الشاشة</p>
                <div class="grid grid-cols-4 rounded-lg bg-slate-100 p-0.5 text-xs font-medium" role="group" aria-label="نوع قفل الشاشة">
                    <button v-for="option in LOCK_TYPES" :key="option.value" type="button"
                        class="rounded-md px-2.5 py-1.5 transition"
                        :class="model.lockType === option.value ? 'bg-white font-bold text-blue-700 shadow-sm' : 'text-slate-600 hover:text-slate-900'"
                        :aria-pressed="model.lockType === option.value"
                        @click="setLockType(option.value)">{{ option.label }}</button>
                </div>
            </div>

            <!-- النمط: يُرسم بالسحب كما يفعل العميل على جهازه، أو بالنقر نقطةً
                 نقطة. الأرقام على النقاط هي ترتيب المرور لا رقم النقطة: هذا ما
                 يحتاجه الفنّي ليفتح الجهاز من أوّل محاولة. -->
            <div v-if="model.lockType === 'pattern'" class="grid items-center gap-4 sm:grid-cols-[auto_1fr]">
                <div class="mx-auto">
                    <svg
                        ref="pad"
                        viewBox="0 0 300 300"
                        class="h-56 w-56 touch-none select-none rounded-2xl bg-slate-900 shadow-inner"
                        role="application"
                        aria-label="لوحة رسم نمط القفل"
                        @pointerdown="onPointerDown"
                        @pointermove="onPointerMove"
                        @pointerup="onPointerUp"
                        @pointercancel="onPointerUp"
                    >
                        <polyline v-if="model.pattern.length > 1" :points="patternPoints" fill="none" stroke="#22d3ee"
                            stroke-width="9" stroke-linecap="round" stroke-linejoin="round" stroke-opacity="0.85" />
                        <line v-if="dragging && cursor && model.pattern.length" :x1="pos(last).x" :y1="pos(last).y" :x2="cursor.x" :y2="cursor.y"
                            stroke="#22d3ee" stroke-width="6" stroke-linecap="round" stroke-opacity="0.45" />
                        <g v-for="dot in 9" :key="dot">
                            <circle :cx="pos(dot).x" :cy="pos(dot).y" r="34" fill="transparent" />
                            <circle v-if="model.pattern[0] === dot" :cx="pos(dot).x" :cy="pos(dot).y" r="30" fill="none"
                                stroke="#34d399" stroke-width="4" />
                            <circle :cx="pos(dot).x" :cy="pos(dot).y" :r="order(dot) ? 22 : 13"
                                :fill="order(dot) ? '#22d3ee' : '#475569'" class="transition-all duration-100" />
                            <text v-if="order(dot)" :x="pos(dot).x" :y="pos(dot).y" dy="0.35em" text-anchor="middle"
                                class="pointer-events-none fill-slate-950 text-[22px] font-bold">{{ order(dot) }}</text>
                        </g>
                    </svg>
                </div>

                <div class="space-y-2.5 text-xs">
                    <p class="leading-relaxed text-slate-600">
                        اسحب إصبعك على النقاط كما يفتح العميل جهازه، أو انقرها بالترتيب.
                        <span class="text-emerald-700">الحلقة الخضراء</span> نقطة البداية.
                    </p>
                    <div class="rounded-lg border border-slate-200 bg-slate-50 p-2.5">
                        <span class="mb-1 block text-[11px] text-slate-400">الترتيب المسجَّل</span>
                        <span v-if="model.pattern.length" class="font-mono text-sm font-bold tracking-wider text-cyan-700" dir="ltr">
                            {{ model.pattern.join(' → ') }}
                        </span>
                        <span v-else class="italic text-slate-400">لم يُرسم بعد</span>
                    </div>
                    <p v-if="model.pattern.length && model.pattern.length < 4" class="text-amber-700">
                        أنماط الهواتف 4 نقاط على الأقل — تأكّد من النمط مع العميل.
                    </p>
                    <div class="flex gap-2">
                        <button type="button" :disabled="!model.pattern.length"
                            class="rounded-lg border border-slate-300 px-3 py-1.5 font-medium text-slate-600 transition hover:bg-slate-50 disabled:opacity-40"
                            @click="undoDot">↶ تراجع</button>
                        <button type="button" :disabled="!model.pattern.length"
                            class="rounded-lg border border-rose-200 px-3 py-1.5 font-medium text-rose-600 transition hover:bg-rose-50 disabled:opacity-40"
                            @click="clearPattern">مسح</button>
                    </div>
                </div>
            </div>

            <div v-else-if="model.lockType === 'pin' || model.lockType === 'password'" class="max-w-sm">
                <label :for="secretId" class="mb-1 block text-xs font-semibold text-slate-700">
                    {{ model.lockType === 'pin' ? 'رمز PIN' : 'كلمة المرور' }}
                </label>
                <div class="relative">
                    <input
                        :id="secretId"
                        :value="model.lockType === 'pin' ? model.pin : model.password"
                        :type="revealed ? 'text' : 'password'"
                        :inputmode="model.lockType === 'pin' ? 'numeric' : 'text'"
                        dir="ltr"
                        maxlength="30"
                        autocomplete="off"
                        autocapitalize="off"
                        spellcheck="false"
                        :placeholder="model.lockType === 'pin' ? '1234' : ''"
                        class="w-full rounded-lg border border-slate-300 py-2 pe-3 ps-16 text-left font-mono text-base tracking-widest focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100"
                        @input="onSecretInput"
                    />
                    <!-- العميل واقف أمام الشاشة: الرمز يُخفى بنقرة بعد التأكّد منه. -->
                    <button type="button" class="absolute inset-y-0 left-0 px-3 text-xs font-medium text-slate-500 hover:text-slate-800"
                        @click="revealed = !revealed">{{ revealed ? 'إخفاء' : 'إظهار' }}</button>
                </div>
                <p class="mt-1 text-[11px] text-slate-400">يُحفظ في الملاحظات الداخلية فقط، ولا يُطبع على إيصال العميل.</p>
            </div>

            <p v-else class="text-xs text-slate-500">الجهاز بلا قفل، أو لم يُعطِ العميل الرمز.</p>
        </div>

        <!-- ---------------------------------------------------------- the checks -->
        <div class="space-y-2.5">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <p class="text-xs font-bold text-slate-700">فحص الوظائف والعيوب المسبقة</p>
                <div class="flex gap-1.5">
                    <!-- الفحص في ثلاثين ثانية: يُعلَّم العاطل أولاً، ثم زرّ واحد للباقي. -->
                    <button type="button" :disabled="!untestedCount"
                        class="rounded-lg border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-xs font-bold text-emerald-700 transition hover:bg-emerald-100 disabled:opacity-40"
                        @click="markRestOk">✓ {{ brokenCount ? 'الباقي سليم' : 'الكل سليم' }}</button>
                    <button type="button" :disabled="checkedCount === 0"
                        class="rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-xs font-medium text-slate-600 transition hover:bg-slate-50 disabled:opacity-40"
                        @click="resetChecks">إعادة</button>
                </div>
            </div>

            <div class="h-1.5 overflow-hidden rounded-full bg-slate-200" role="progressbar" :aria-valuenow="checkedCount" aria-valuemin="0" :aria-valuemax="CHECK_ITEMS.length">
                <div class="flex h-full transition-all duration-300">
                    <div class="bg-emerald-500" :style="{ width: `${(okCount / CHECK_ITEMS.length) * 100}%` }"></div>
                    <div class="bg-rose-500" :style="{ width: `${(brokenCount / CHECK_ITEMS.length) * 100}%` }"></div>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-2 sm:grid-cols-4">
                <div v-for="item in CHECK_ITEMS" :key="item.key"
                    class="rounded-xl border bg-white p-2 transition"
                    :class="tileClass(model.checks[item.key])">
                    <p class="flex items-center gap-1.5 text-xs font-semibold text-slate-800">
                        <span aria-hidden="true">{{ item.icon }}</span>
                        <span class="truncate">{{ item.label }}</span>
                    </p>
                    <!-- نقرة على الخيار المختار تعيده «لم يُفحص»: تصحيح الخطأ لا يحتاج زرّاً ثالثاً. -->
                    <div class="mt-2 grid grid-cols-2 gap-1" role="group" :aria-label="item.label">
                        <button type="button" class="rounded-md border py-1.5 text-[11px] font-semibold transition"
                            :class="model.checks[item.key] === 'ok' ? 'border-emerald-600 bg-emerald-600 text-white' : 'border-slate-200 bg-slate-50 text-slate-500 hover:border-emerald-300 hover:text-emerald-700'"
                            :aria-pressed="model.checks[item.key] === 'ok'"
                            @click="toggleCheck(item.key, 'ok')">✓ سليم</button>
                        <button type="button" class="rounded-md border py-1.5 text-[11px] font-semibold transition"
                            :class="model.checks[item.key] === 'broken' ? 'border-rose-600 bg-rose-600 text-white' : 'border-slate-200 bg-slate-50 text-slate-500 hover:border-rose-300 hover:text-rose-700'"
                            :aria-pressed="model.checks[item.key] === 'broken'"
                            @click="toggleCheck(item.key, 'broken')">✗ عاطل</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- ما سيُحفظ فعلاً، حرفياً: لا مفاجأة حين تُفتح الملاحظات لاحقاً. -->
        <p v-if="preview" class="rounded-lg border border-dashed border-slate-300 bg-white px-3 py-2 text-[11px] leading-relaxed text-slate-500">
            <span class="font-semibold text-slate-600">يُضاف إلى الملاحظات الداخلية:</span>
            {{ preview }}
        </p>
    </section>
</template>

<script setup>
import { computed, ref, useId } from 'vue';
import { bridgeDot, CHECK_ITEMS, formatIntake } from '../../utils/intakeNotes';

/** The intake itself, owned by the form (see utils/intakeNotes for its shape). */
const model = defineModel({ type: Object, required: true });

const LOCK_TYPES = [
    { value: 'none', label: 'بدون' },
    { value: 'pin', label: 'PIN' },
    { value: 'pattern', label: 'نمط' },
    { value: 'password', label: 'كلمة مرور' },
];

const secretId = useId();
const revealed = ref(true);

function setLockType(type) {
    model.value.lockType = type;
}

function onSecretInput(event) {
    if (model.value.lockType === 'pin') {
        // Digits only, and Arabic-Indic ones typed on an Arabic keyboard count.
        model.value.pin = event.target.value
            .replace(/[٠-٩]/g, (d) => String('٠١٢٣٤٥٦٧٨٩'.indexOf(d)))
            .replace(/\D/g, '');
        event.target.value = model.value.pin;
    } else {
        model.value.password = event.target.value;
    }
}

// --------------------------------------------------------------- the pattern

const pad = ref(null);
const dragging = ref(false);
const cursor = ref(null);

const pos = (dot) => ({ x: 50 + ((dot - 1) % 3) * 100, y: 50 + Math.floor((dot - 1) / 3) * 100 });
const order = (dot) => model.value.pattern.indexOf(dot) + 1;
const last = computed(() => model.value.pattern[model.value.pattern.length - 1]);
const patternPoints = computed(() => model.value.pattern.map((d) => `${pos(d).x},${pos(d).y}`).join(' '));

/** Pointer position in the pad's 300×300 drawing space, whatever size it renders at. */
function toPad(event) {
    const rect = pad.value.getBoundingClientRect();
    return { x: ((event.clientX - rect.left) / rect.width) * 300, y: ((event.clientY - rect.top) / rect.height) * 300 };
}

function dotAt(point) {
    for (let dot = 1; dot <= 9; dot++) {
        const p = pos(dot);
        if (Math.hypot(p.x - point.x, p.y - point.y) <= 36) return dot;
    }
    return null;
}

function addDot(dot) {
    const seq = model.value.pattern;
    if (!dot || seq.includes(dot)) return;
    const mid = seq.length ? bridgeDot(seq[seq.length - 1], dot, seq) : null;
    if (mid) seq.push(mid);
    seq.push(dot);
}

function onPointerDown(event) {
    dragging.value = true;
    pad.value.setPointerCapture?.(event.pointerId);
    cursor.value = toPad(event);
    addDot(dotAt(cursor.value));
}

function onPointerMove(event) {
    if (!dragging.value) return;
    cursor.value = toPad(event);
    addDot(dotAt(cursor.value));
}

function onPointerUp() {
    dragging.value = false;
    cursor.value = null;
}

function undoDot() {
    model.value.pattern.pop();
}

function clearPattern() {
    model.value.pattern.splice(0);
}

// ---------------------------------------------------------------- the checks

const okCount = computed(() => Object.values(model.value.checks).filter((v) => v === 'ok').length);
const brokenCount = computed(() => Object.values(model.value.checks).filter((v) => v === 'broken').length);
const checkedCount = computed(() => okCount.value + brokenCount.value);
const untestedCount = computed(() => CHECK_ITEMS.length - checkedCount.value);

function toggleCheck(key, status) {
    model.value.checks[key] = model.value.checks[key] === status ? 'untested' : status;
}

function markRestOk() {
    for (const item of CHECK_ITEMS) {
        if (model.value.checks[item.key] === 'untested') model.value.checks[item.key] = 'ok';
    }
}

function resetChecks() {
    for (const item of CHECK_ITEMS) model.value.checks[item.key] = 'untested';
}

function tileClass(status) {
    if (status === 'broken') return 'border-rose-300 bg-rose-50/40';
    if (status === 'ok') return 'border-emerald-200';
    return 'border-slate-200';
}

// ------------------------------------------------------------------- summary

const lockChip = computed(() => {
    const m = model.value;
    const done = 'bg-cyan-100 text-cyan-800';
    const pending = 'bg-amber-100 text-amber-800';
    if (m.lockType === 'pattern') {
        return m.pattern.length ? { text: `🔐 نمط · ${m.pattern.length} نقاط`, cls: done } : { text: 'نمط لم يُرسم', cls: pending };
    }
    if (m.lockType === 'pin') {
        return m.pin ? { text: `🔐 PIN · ${m.pin.length} أرقام`, cls: done } : { text: 'PIN لم يُدخل', cls: pending };
    }
    if (m.lockType === 'password') {
        return m.password ? { text: '🔐 كلمة مرور', cls: done } : { text: 'كلمة المرور فارغة', cls: pending };
    }
    return { text: 'بلا قفل', cls: 'bg-slate-200 text-slate-600' };
});

const checkChip = computed(() => {
    const total = CHECK_ITEMS.length;
    if (!checkedCount.value) return { text: `لم يُفحص · 0/${total}`, cls: 'bg-slate-200 text-slate-600' };
    const defects = brokenCount.value ? ` · ${brokenCount.value === 1 ? 'عيب واحد' : `${brokenCount.value} عيوب`}` : '';
    return {
        text: `فُحص ${checkedCount.value}/${total}${defects}`,
        cls: brokenCount.value ? 'bg-rose-100 text-rose-700' : 'bg-emerald-100 text-emerald-700',
    };
});

const preview = computed(() => formatIntake(model.value));
</script>
