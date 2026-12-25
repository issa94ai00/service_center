/**
 * The app's own offline storage: one IndexedDB database, two stores.
 *
 *  - `reads`  the last answer to each screen's GET, shown while offline.
 *  - `outbox` entries made offline, waiting to be sent.
 *
 * Private windows and blocked site data can refuse IndexedDB; every helper then
 * resolves empty instead of throwing, and the app simply behaves as it did
 * before offline support (online only).
 */

const NAME = 'repair-offline';
const VERSION = 1;

let opening = null;

function open() {
    if (opening) return opening;

    opening = new Promise((resolve) => {
        try {
            const request = indexedDB.open(NAME, VERSION);
            request.onupgradeneeded = () => {
                const db = request.result;
                if (!db.objectStoreNames.contains('reads')) db.createObjectStore('reads');
                if (!db.objectStoreNames.contains('outbox')) db.createObjectStore('outbox', { keyPath: 'id' });
            };
            request.onsuccess = () => resolve(request.result);
            request.onerror = () => resolve(null);
            request.onblocked = () => resolve(null);
        } catch {
            resolve(null);
        }
    });

    return opening;
}

async function run(store, mode, action) {
    const db = await open();
    if (!db) return undefined;

    return new Promise((resolve) => {
        try {
            const tx = db.transaction(store, mode);
            const request = action(tx.objectStore(store));
            tx.oncomplete = () => resolve(request?.result);
            tx.onerror = () => resolve(undefined);
            tx.onabort = () => resolve(undefined);
        } catch {
            resolve(undefined);
        }
    });
}

export const idb = {
    get: (store, key) => run(store, 'readonly', (s) => s.get(key)),
    all: async (store) => (await run(store, 'readonly', (s) => s.getAll())) ?? [],
    keys: async (store) => (await run(store, 'readonly', (s) => s.getAllKeys())) ?? [],
    put: (store, value, key) => run(store, 'readwrite', (s) => (key === undefined ? s.put(value) : s.put(value, key))),
    delete: (store, key) => run(store, 'readwrite', (s) => s.delete(key)),
    clear: (store) => run(store, 'readwrite', (s) => s.clear()),
};
