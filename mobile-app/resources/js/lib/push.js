import api from './api';
import { notify } from './toast';

async function native(action, body = {}) {
    const response = await fetch(`/api/native-push/${action}`, {
        method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json' }, body: JSON.stringify(body),
    });
    if (!response.ok) throw new Error('تعذر الوصول إلى إعدادات الإشعارات.');
    return response.json();
}

async function register(state, enabled) {
    await api.put('/mobile-push/device', {
        installation_id: state.installation_id, token: state.token, app_version: state.app_version, enabled,
    });
    sessionStorage.setItem('ballighha_push_sync', String(Date.now()));
}

export function pushStore() {
    return {
        available: false, enabled: false, granted: false, busy: false,
        async refresh() {
            try {
                const state = await native('status');
                this.available = Boolean(state.available);
                this.enabled = Boolean(state.enabled);
                this.granted = Boolean(state.granted);
                return state;
            } catch { return null; }
        },
        async sync() {
            const state = await this.refresh();
            if (!state?.available || !state.enabled) return;
            if (!state.granted) {
                await api.delete(`/mobile-push/device/${state.installation_id}`).catch(() => {});
                await native('enabled', { enabled: false });
                this.enabled = false;
            } else if (state.token && Date.now() - Number(sessionStorage.getItem('ballighha_push_sync') || 0) > 300000) {
                await register(state, true).catch(() => {});
            }
        },
        async toggle() {
            if (this.busy) return;
            this.busy = true;
            try {
                if (this.enabled) {
                    await disablePushForLogout();
                    this.enabled = false;
                    notify('تم إيقاف إشعارات التطبيق.');
                    return;
                }
                await native('request');
                let state;
                for (let attempt = 0; attempt < 20; attempt++) {
                    state = await this.refresh();
                    if (state?.granted && state.token) break;
                    await new Promise(resolve => setTimeout(resolve, 1500));
                }
                if (!state?.granted || !state.token) throw new Error('لم تُفعّل الإشعارات. اسمح بها من إعدادات Android وتأكد من الاتصال وخدمات Google Play.');
                await register(state, true);
                await native('enabled', { enabled: true });
                this.enabled = true;
                notify('تم تفعيل تنبيهات بلّغها والتحديثات.');
            } catch (error) { notify(error.message, 'error'); }
            finally { this.busy = false; }
        },
    };
}

export async function disablePushForLogout() {
    const state = await native('status').catch(() => null);
    if (!state?.available) return;
    // Stop local display even when the server is temporarily offline.
    await native('enabled', { enabled: false });
    sessionStorage.removeItem('ballighha_push_sync');
    if (state.installation_id) await api.delete(`/mobile-push/device/${state.installation_id}`).catch(() => {});
}
