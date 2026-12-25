import { onBeforeUnmount, onMounted, readonly, ref, watch } from 'vue';
import api from '../services/apiClient';
import { expenseCategoriesApi, repairsApi, salesApi, techniciansApi, currenciesApi } from '../services/api';
import { failed, markOffline, online, outboxUser, pending, removeEntry, updateEntry } from '../services/offline/outbox';
import { useToast } from './useToast';
import { apiMessage } from '../utils/format';

/**
 * Sends the outbox once the server can be reached again, and says what happened.
 *
 * Entries go one at a time, oldest first. A dead connection, a server error or
 * a lapsed session stops the run and leaves everything queued; a rejection
 * (validation, a business rule, a lost permission) parks that one entry under
 * "failed" for the user to see, and the run moves on to the next.
 */

const syncing = ref(false);
const needsSignIn = ref(false);
const lastSyncedAt = ref(null);
let started = false;

/** Lists and the dashboard listen for this to refresh after entries land. */
export const SYNCED_EVENT = 'offline-synced';

async function send(entry) {
    return api.request({
        method: entry.method,
        url: entry.url,
        data: entry.payload,
        headers: { 'Idempotency-Key': entry.key },
        offlineSync: true,
        timeout: 30000,
    });
}

async function syncNow() {
    if (syncing.value || !outboxUser.value || !pending.value.length) return;

    syncing.value = true;
    const toast = useToast();
    const sent = [];
    let rejected = 0;

    try {
        for (const entry of [...pending.value]) {
            try {
                await sendWithCsrfRetry(entry);
                await removeEntry(entry.id);
                sent.push(entry);
            } catch (e) {
                const status = e?.response?.status;

                if (!e?.response) {
                    markOffline();
                    break;
                }
                if (status === 401) {
                    needsSignIn.value = true;
                    break;
                }
                if (status >= 500 || status === 429) {
                    await updateEntry(entry.id, { attempts: entry.attempts + 1 });
                    break;
                }

                rejected += 1;
                await updateEntry(entry.id, {
                    status: 'failed',
                    attempts: entry.attempts + 1,
                    error: apiMessage(e, 'رفض الخادم هذا السجل'),
                });
            }
        }
    } finally {
        syncing.value = false;
    }

    if (sent.length) {
        needsSignIn.value = false;
        lastSyncedAt.value = Date.now();
        toast.success(`عاد الاتصال: أُرسل ${sent.length} ${sent.length === 1 ? 'سجل محفوظ' : 'سجلات محفوظة'} إلى النظام.`);
        window.dispatchEvent(new CustomEvent(SYNCED_EVENT, { detail: { kinds: [...new Set(sent.map((entry) => entry.kind))] } }));
    }
    if (rejected) {
        toast.error(`${rejected} ${rejected === 1 ? 'سجل لم يُقبل' : 'سجلات لم تُقبل'} عند المزامنة — راجعها من زر المزامنة أعلى الشاشة.`, { timeout: 10000 });
    }
}

/** A session cookie can outlive its CSRF token while the device sat offline. */
async function sendWithCsrfRetry(entry) {
    try {
        return await send(entry);
    } catch (e) {
        if (e?.response?.status !== 419) throw e;
        await api.get('/sanctum/csrf-cookie');
        return send(entry);
    }
}

async function retry(id) {
    await updateEntry(id, { status: 'pending', error: '' });
    await syncNow();
}

async function discard(id) {
    await removeEntry(id);
}

/**
 * Fill the read cache with what the offline forms need, so a device that was
 * never opened offline before still has its customers and categories.
 */
async function prime(auth, features) {
    const tasks = [currenciesApi.options()];
    if (features.isEnabled('repairs') && auth.hasPermission('repairs.create')) {
        tasks.push(repairsApi.customerOptions({ limit: 50 }), repairsApi.brandOptions());
        if (features.isEnabled('technicians')) tasks.push(techniciansApi.options());
    } else if (auth.hasPermission('payments.create')) {
        tasks.push(salesApi.customerOptions({ limit: 50 }));
    }
    if (features.isEnabled('expenses') && auth.hasPermission('expenses.create')) {
        tasks.push(expenseCategoriesApi.index());
    }
    await Promise.allSettled(tasks);
}

/** Called once the signed-in layout is up. */
function start(auth, features) {
    if (started) return;
    started = true;

    // The browser's own event, or any request getting through again.
    watch(online, (isOnline) => {
        if (isOnline) syncNow();
    });
    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'visible') syncNow();
    });
    setInterval(() => {
        if (pending.value.length) syncNow();
    }, 30000);

    if (online.value) {
        syncNow();
        setTimeout(() => prime(auth, features), 3000);
    }
}

/** Re-run `callback` while the calling screen is open, whenever queued entries land. */
export function onOfflineSynced(callback) {
    const handler = (event) => callback(event.detail);
    onMounted(() => window.addEventListener(SYNCED_EVENT, handler));
    onBeforeUnmount(() => window.removeEventListener(SYNCED_EVENT, handler));
}

export function useOffline() {
    return {
        online: readonly(online),
        pending,
        failed,
        syncing: readonly(syncing),
        needsSignIn: readonly(needsSignIn),
        lastSyncedAt: readonly(lastSyncedAt),
        syncNow,
        retry,
        discard,
        start,
    };
}
