import { idb } from './db';

/**
 * The last answer to the screens that should still open offline.
 *
 * Only these GETs are kept: the dashboard, the session and settings the app
 * needs to start, and what the three offline forms (repair intake, expense,
 * customer receipt) need to be filled in. Everything else — reports, stock,
 * invoices — stays online only, as before.
 */
const CACHEABLE = [
    /^\/user$/,
    /^\/features$/,
    /^\/settings$/,
    /^\/currencies\/options$/,
    /^\/dashboard$/,
    /^\/repairs$/,
    /^\/repairs\/(customer-options|brand-options)$/,
    /^\/sales\/customer-options$/,
    /^\/technicians\/options$/,
    /^\/expenses$/,
    /^\/expense-categories$/,
    /^\/payments$/,
    /^\/payments\/open-invoices$/,
];

/** Pickers that search by name or phone: offline they search what was already seen. */
const SEARCHABLE = /customer-options$/;

function pathOf(config) {
    return (config.url ?? '').split('?')[0];
}

export function isCacheable(config) {
    return (config.method ?? 'get').toLowerCase() === 'get' && CACHEABLE.some((re) => re.test(pathOf(config)));
}

function keyOf(config) {
    const params = Object.entries(config.params ?? {})
        .filter(([, value]) => value !== undefined && value !== null && value !== '')
        .sort(([a], [b]) => a.localeCompare(b));
    return `${pathOf(config)}?${new URLSearchParams(params).toString()}`;
}

export async function remember(config, data) {
    await idb.put('reads', { data, savedAt: Date.now() }, keyOf(config));
}

/**
 * The stored answer for this request, or null. A body that is an object is
 * tagged `_offline: { savedAt }` so a screen can say how old the figures are.
 */
export async function recall(config) {
    const entry = (await idb.get('reads', keyOf(config))) ?? (await searchSeen(config));
    if (!entry) return null;

    const data = entry.data && typeof entry.data === 'object' && !Array.isArray(entry.data)
        ? { ...entry.data, _offline: { savedAt: entry.savedAt } }
        : entry.data;

    return { data, savedAt: entry.savedAt };
}

/** A new search term offline: filter every customer list already stored. */
async function searchSeen(config) {
    const path = pathOf(config);
    if (!SEARCHABLE.test(path)) return null;

    const term = String(config.params?.search ?? '').trim().toLowerCase();
    const keys = (await idb.keys('reads')).filter((key) => SEARCHABLE.test(key.split('?')[0]));
    if (!keys.length) return null;

    const seen = new Map();
    let savedAt = 0;
    for (const key of keys) {
        const entry = await idb.get('reads', key);
        for (const item of entry?.data?.data ?? []) seen.set(item.id, item);
        savedAt = Math.max(savedAt, entry?.savedAt ?? 0);
    }

    const digits = term.replace(/\D/g, '');
    const items = [...seen.values()].filter((item) => {
        if (!term) return true;
        const name = `${item.name ?? ''} ${item.company ?? ''}`.toLowerCase();
        const phones = `${item.phone ?? ''} ${item.mobile ?? ''}`.replace(/\D/g, '');
        return name.includes(term) || (digits && phones.includes(digits));
    });

    const limit = Number(config.params?.limit) || 20;
    const slice = items.slice(0, limit);

    return {
        data: { data: slice, meta: { total: items.length, returned: slice.length, truncated: items.length > limit } },
        savedAt,
    };
}

/** Signing out (or in as someone else) must not leave one user's screens to the next. */
export function forgetReads() {
    return idb.clear('reads');
}
