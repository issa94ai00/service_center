import { computed, ref } from 'vue';
import { idb } from './db';

/**
 * Entries made while offline, waiting to be sent.
 *
 * Only creates that are safe to apply late go through here: a repair intake, an
 * expense, a customer receipt (saved as a draft). Sales and purchases move stock
 * and invoice numbers, so they stay online only.
 *
 * Each entry keeps the Idempotency-Key its first attempt was sent with. If
 * that attempt did reach the server and only the answer was lost, the resend
 * gets the original record back, not a duplicate (App\Http\Middleware\Idempotent).
 */

const items = ref([]);
const userId = ref(null);
let loaded = null;

/** Reachability as the app sees it: the browser's flag, corrected by real requests. */
export const online = ref(typeof navigator === 'undefined' ? true : navigator.onLine);

export function markOnline() {
    online.value = true;
}

export function markOffline() {
    online.value = false;
}

if (typeof window !== 'undefined') {
    window.addEventListener('online', markOnline);
    window.addEventListener('offline', markOffline);
}

function load() {
    loaded ??= idb.all('outbox').then((rows) => {
        items.value = rows.sort((a, b) => a.createdAt - b.createdAt);
    });
    return loaded;
}

/** Whose entries are shown and sent. Another user's entries on this device are left alone. */
export function setOutboxUser(id) {
    userId.value = id ?? null;
    load();
}

export const mine = computed(() => items.value.filter((item) => item.userId === userId.value));
export const pending = computed(() => mine.value.filter((item) => item.status === 'pending'));
export const failed = computed(() => mine.value.filter((item) => item.status === 'failed'));
export const outboxUser = computed(() => userId.value);

export function newKey() {
    if (globalThis.crypto?.randomUUID) return crypto.randomUUID();
    return `${Date.now().toString(36)}-${Math.random().toString(36).slice(2, 12)}`;
}

/** "2026-10-22T14:05", the shape the forms send for a timestamp. */
function localStamp(date = new Date()) {
    const pad = (n) => String(n).padStart(2, '0');
    return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}T${pad(date.getHours())}:${pad(date.getMinutes())}`;
}

/**
 * Keep a create that could not reach the server. Returns the entry, or null
 * when there is no signed-in user or no storage (the caller then reports the
 * error as before).
 *
 * `options.stamp` names a field that records when it happened — a device's
 * received_at — and is filled with now if empty, so syncing tomorrow does not
 * date the intake tomorrow.
 */
export async function enqueue({ method, url, payload, key, kind, label, stamp }) {
    await load();
    if (!userId.value) return null;

    const body = { ...(payload ?? {}) };
    if (stamp && !body[stamp]) body[stamp] = localStamp();

    const entry = {
        id: key,
        key,
        userId: userId.value,
        kind,
        label,
        method,
        url,
        payload: body,
        createdAt: Date.now(),
        status: 'pending',
        error: '',
        attempts: 0,
    };

    // Storage can refuse (quota, private window): then nothing is promised.
    await idb.put('outbox', JSON.parse(JSON.stringify(entry)));
    const stored = await idb.get('outbox', entry.id);
    if (!stored) return null;

    items.value = [...items.value.filter((item) => item.id !== entry.id), entry];
    return entry;
}

export async function updateEntry(id, patch) {
    const entry = items.value.find((item) => item.id === id);
    if (!entry) return;
    const next = { ...entry, ...patch };
    await idb.put('outbox', JSON.parse(JSON.stringify(next)));
    items.value = items.value.map((item) => (item.id === id ? next : item));
}

export async function removeEntry(id) {
    await idb.delete('outbox', id);
    items.value = items.value.filter((item) => item.id !== id);
}
