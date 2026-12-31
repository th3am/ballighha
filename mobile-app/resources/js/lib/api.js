const TOKEN_KEY = 'wha_story_api_token';

export const API_BASE = '/api/v1';

export function token() {
    return localStorage.getItem(TOKEN_KEY) || '';
}

export function setToken(value) {
    if (value) {
        localStorage.setItem(TOKEN_KEY, value);
    } else {
        localStorage.removeItem(TOKEN_KEY);
    }
}

export function clearToken() {
    localStorage.removeItem(TOKEN_KEY);
}

export class ApiError extends Error {
    constructor(message, status, payload) {
        super(message);
        this.name = 'ApiError';
        this.status = status;
        this.payload = payload;
    }
}

function gatewayUnavailable() {
    return 'تعذر الوصول إلى خدمة واتساب. تأكد من تشغيل خدمة الحالات ثم أعد المحاولة.';
}

function extractMessage(payload, fallback) {
    if (!payload) {
        return fallback;
    }

    const isMarkup = (value) => typeof value === 'string' && /<html|<!doctype|<\/html>|<body/i.test(value);

    if (typeof payload === 'string') {
        return isMarkup(payload) ? gatewayUnavailable() : payload;
    }

    if (payload.errors && typeof payload.errors === 'object') {
        const first = Object.values(payload.errors)[0];
        if (Array.isArray(first) && first.length) {
            return first[0];
        }
        if (typeof first === 'string') {
            return first;
        }
    }

    const message = payload.message || payload.error;

    if (typeof message === 'string' && message.trim() !== '') {
        return isMarkup(message) ? gatewayUnavailable() : message;
    }

    return fallback;
}

export async function api(path, options = {}) {
    const { method = 'GET', body, query, form, signal, timeout = 30000 } = options;
    const headers = new Headers({ Accept: 'application/json' });
    const currentToken = token();

    if (currentToken) {
        headers.set('Authorization', `Bearer ${currentToken}`);
    }

    let requestBody;

    if (form instanceof FormData) {
        requestBody = form;
    } else if (body !== undefined) {
        headers.set('Content-Type', 'application/json');
        requestBody = JSON.stringify(body);
    }

    const url = new URL(API_BASE + path, window.location.origin);

    if (query) {
        Object.entries(query).forEach(([key, value]) => {
            if (value !== null && value !== undefined && value !== '') {
                url.searchParams.set(key, value);
            }
        });
    }

    const controller = new AbortController();
    const timer = window.setTimeout(() => controller.abort(), timeout);

    if (signal) {
        signal.addEventListener('abort', () => controller.abort(), { once: true });
    }

    let response;

    try {
        response = await fetch(url, { method, headers, body: requestBody, signal: controller.signal });
    } catch (error) {
        if (error.name === 'AbortError') {
            throw new ApiError('انتهت مدة الانتظار قبل وصول رد من الخادم. تحقق من خدمة واتساب ثم أعد المحاولة.', 0, null);
        }
        throw new ApiError('تعذر الاتصال بالخادم. تحقق من الشبكة ثم أعد المحاولة.', 0, null);
    } finally {
        window.clearTimeout(timer);
    }

    const text = await response.text();
    let payload = null;

    if (text) {
        try {
            payload = JSON.parse(text);
        } catch {
            payload = text;
        }
    }

    if (!response.ok) {
        if (response.status === 401) {
            clearToken();
            if (!window.location.pathname.startsWith('/login')) {
                window.location.href = '/login';
            }
        }

        throw new ApiError(
            extractMessage(payload, `فشل الطلب (${response.status}).`),
            response.status,
            payload
        );
    }

    return payload;
}

api.get = (path, query, options = {}) => api(path, { ...options, query });
api.post = (path, body, options = {}) => api(path, { ...options, method: 'POST', body });
api.patch = (path, body) => api(path, { method: 'PATCH', body });
api.put = (path, body) => api(path, { method: 'PUT', body });
api.delete = (path) => api(path, { method: 'DELETE' });
api.upload = (path, form) => api(path, { method: 'POST', form });

export default api;
