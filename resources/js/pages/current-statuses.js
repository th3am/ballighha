import api from '../lib/api';
import { notify } from '../lib/toast';
import { sessionLabel, typeLabel } from '../lib/format';

export default function currentStatusesPage() {
    return {
        sessions: [],
        sessionId: '',
        scope: 'mine',
        statuses: [],
        loadingSessions: true,
        loadingStatuses: false,
        error: '',
        deletingId: '',
        requestId: 0,

        async init() {
            try {
                const payload = await api.get('/whatsapp-sessions');
                this.sessions = payload?.sessions || [];
                const requestedId = new URLSearchParams(window.location.search).get('session');
                const requested = this.sessions.find((session) => String(session.id) === requestedId);
                const ready = this.sessions.find((session) => session.status === 'ready');
                this.sessionId = requested?.id || ready?.id || this.sessions[0]?.id || '';
                if (this.sessionId) await this.loadStatuses();
            } catch (error) {
                this.error = error.message;
            } finally {
                this.loadingSessions = false;
            }
        },

        get selectedSession() {
            return this.sessions.find((session) => String(session.id) === String(this.sessionId)) || null;
        },

        async loadStatuses() {
            const requestId = ++this.requestId;
            const sessionId = this.sessionId;
            const scope = this.scope;
            this.statuses = [];
            this.error = '';
            if (!sessionId) {
                this.loadingStatuses = false;
                return;
            }

            this.loadingStatuses = true;
            try {
                const suffix = scope === 'all' ? '/statuses/all' : '/statuses';
                const payload = await api.get(`/whatsapp-sessions/${sessionId}${suffix}`);
                if (requestId !== this.requestId) return;
                this.statuses = Array.isArray(payload?.statuses) ? payload.statuses : [];
            } catch (error) {
                if (requestId === this.requestId) this.error = error.message;
            } finally {
                if (requestId === this.requestId) this.loadingStatuses = false;
            }
        },

        selectScope(scope) {
            if (scope === this.scope) return;
            this.scope = scope;
            this.loadStatuses();
        },

        onSessionChange() {
            const url = new URL(window.location.href);
            if (this.sessionId) url.searchParams.set('session', this.sessionId);
            else url.searchParams.delete('session');
            window.history.replaceState(null, '', url);
            this.loadStatuses();
        },

        thumbnail(status) {
            const image = status?.media?.thumbnailBase64;
            return image && ['image', 'video'].includes(status.type)
                ? `data:image/jpeg;base64,${image}`
                : '';
        },

        statusTime(seconds) {
            const time = Number(seconds);
            if (!Number.isFinite(time) || time <= 0) return 'غير معروف';
            return new Intl.DateTimeFormat('ar-EG', { dateStyle: 'medium', timeStyle: 'short' })
                .format(new Date(time * 1000));
        },

        async deleteStatus(status) {
            if (!status.fromMe || this.deletingId) return;
            const sessionId = this.sessionId;
            const confirmed = await this.$store.confirm.ask({
                title: 'حذف الحالة',
                message: 'سيتم حذف هذه الحالة من واتساب لهذا الرقم. لا يمكن التراجع عن الحذف.',
                confirmLabel: 'حذف الحالة',
            });
            if (!confirmed || String(sessionId) !== String(this.sessionId)) return;

            this.deletingId = status.id;
            try {
                await api.delete(`/whatsapp-sessions/${sessionId}/statuses/${encodeURIComponent(status.id)}`);
                if (String(sessionId) === String(this.sessionId)) {
                    this.statuses = this.statuses.filter((item) => item.id !== status.id);
                    await this.loadStatuses();
                }
                notify('تم حذف الحالة.');
            } catch (error) {
                notify(error.message, 'error');
            } finally {
                this.deletingId = '';
            }
        },

        sessionLabel,
        typeLabel,
    };
}
