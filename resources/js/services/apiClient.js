import axios from 'axios';
import { isCacheable, recall, remember } from './offline/readCache';
import { enqueue, markOffline, markOnline, newKey } from './offline/outbox';

const api = axios.create({
    baseURL: '/api',
    withCredentials: true,
    headers: {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
    },
    xsrfCookieName: 'XSRF-TOKEN',
    xsrfHeaderName: 'X-XSRF-TOKEN',
});

/**
 * A create that may be kept for later (`offline: { kind, label, stamp? }` in
 * the request config) carries its idempotency key from the first attempt, and
 * gives up on a dead connection after a while instead of hanging the form.
 */
api.interceptors.request.use((config) => {
    if (config.offline && !config.headers['Idempotency-Key']) {
        config.headers['Idempotency-Key'] = newKey();
        config.timeout ??= 20000;
    }
    return config;
});

function parseBody(data) {
    if (typeof data !== 'string') return data ?? {};
    try {
        return JSON.parse(data);
    } catch {
        return {};
    }
}

api.interceptors.response.use(
    (response) => {
        markOnline();
        if (isCacheable(response.config)) remember(response.config, response.data);
        return response;
    },
    async (error) => {
        const config = error.config ?? {};
        // No response at all: offline, DNS, or timed out. A cancelled request is neither.
        const unreachable = !error.response && !axios.isCancel(error);

        if (unreachable) {
            markOffline();

            if (isCacheable(config)) {
                const hit = await recall(config);
                if (hit) return { data: hit.data, status: 200, statusText: 'OK', headers: {}, config, fromCache: true };
            }

            if (config.offline && !config.offlineSync) {
                const entry = await enqueue({
                    method: config.method,
                    url: config.url,
                    payload: parseBody(config.data),
                    key: config.headers['Idempotency-Key'],
                    ...config.offline,
                });
                if (entry) {
                    return {
                        data: {
                            queued: true,
                            offline_id: entry.id,
                            message: 'لا يوجد اتصال: حُفظ على هذا الجهاز وسيُرسل تلقائياً عند عودة الاتصال.',
                            data: null,
                        },
                        status: 202,
                        statusText: 'Queued',
                        headers: {},
                        config,
                    };
                }
            }

            return Promise.reject(error);
        }

        markOnline();

        // A 401 on the "who am I" probe just means a guest is browsing (e.g. the
        // public home page); the router guard decides whether they need to sign in.
        // The outbox handles its own 401: it waits for the next sign-in.
        const isSessionProbe = ['/user', '/admin/me'].includes(config.url);
        if (error.response?.status === 401 && !isSessionProbe && !config.offlineSync) {
            const inLogin = window.location.pathname === '/login';
            if (!inLogin) {
                window.location.href = '/login';
            }
        }
        return Promise.reject(error);
    }
);

export default api;
