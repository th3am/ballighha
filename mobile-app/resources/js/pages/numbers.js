import api from '../lib/api';
import { notify } from '../lib/toast';
import { formatDate, prettyPhone, statusLabel, statusTone, timeAgo } from '../lib/format';
import { withSessionInfo } from '../lib/session-info';

export default function numbersPage() {
    return {
        loading: true,
        sessions: [],
        createOpen: false,
        busy: false,
        form: { whatsapp_number: '' },
        error: '',
        renewing: null,
        deleting: [],

        async init() {
            this.onSessionUpdated = () => this.load();
            window.addEventListener('wha:session-updated', this.onSessionUpdated);
            await this.load();
        },

        destroy() {
            window.removeEventListener('wha:session-updated', this.onSessionUpdated);
        },

        async load() {
            this.loading = true;

            try {
                const payload = await api.get('/whatsapp-sessions');
                this.sessions = payload?.sessions || [];
                const current = this.sessions;
                withSessionInfo(current).then((enriched) => {
                    if (this.sessions === current) this.sessions = enriched;
                });
            } catch (error) {
                notify(error.message, 'error');
            } finally {
                this.loading = false;
            }
        },

        get connected() {
            return this.sessions.filter((session) => session.status === 'ready');
        },

        get waiting() {
            return this.sessions.filter((session) => ['created', 'starting', 'qr', 'pairing', 'loading'].includes(session.status));
        },

        get offline() {
            return Math.max(this.sessions.length - this.connected.length - this.waiting.length, 0);
        },

        openCreate() {
            this.form.whatsapp_number = '';
            this.error = '';
            this.createOpen = true;
        },

        async createSession() {
            this.busy = true;
            this.error = '';

            try {
                await api.post('/whatsapp-sessions', { whatsapp_number: this.form.whatsapp_number.trim() });
                notify('تم إنشاء الجلسة. اربطها عبر QR أو كود الربط.');
                this.createOpen = false;
                await this.load();
            } catch (error) {
                this.error = error.message;
            } finally {
                this.busy = false;
            }
        },

        openQr(session) {
            this.$store.linker.openQr(session);
        },

        openPair(session) {
            this.$store.linker.openPair(session);
        },

        async remove(session) {
            if (this.deleting.length) return;
            this.deleting.push(session.id);
            try {
            const confirmed = await this.$store.confirm.ask({
                title: 'حذف رقم واتساب نهائيًا',
                message: `سيتم حذف ${prettyPhone(session.whatsapp_number)} وملفات جلسته وجدولاته وسجل نشره من بلّغها. لن يُحذف حساب واتساب أو محتوى المكتبة. لإضافة الرقم لاحقًا ستحتاج ربطه من جديد. هل تريد المتابعة؟`,
                confirmLabel: 'حذف الرقم والجلسة',
            });

            if (!confirmed) {
                return;
            }

            try {
                await api.delete(`/whatsapp-sessions/${session.id}`);
                this.sessions = this.sessions.filter(item => item.id !== session.id);
                notify('تم حذف الرقم وجلسة الخدمة.');
                await this.load();
            } catch (error) {
                notify(error.message, 'error');
            }
            } finally { this.deleting = this.deleting.filter(id => id !== session.id); }
        },

        async logout(session) {
            const confirmed = await this.$store.confirm.ask({
                title: 'تسجيل الخروج من واتساب',
                message: 'سيتم إلغاء الربط من واتساب وستحتاج إلى مسح QR مرة أخرى.',
                confirmLabel: 'تسجيل الخروج',
            });

            if (!confirmed) {
                return;
            }

            try {
                await api.post(`/whatsapp-sessions/${session.id}/logout`);
                notify('تم تسجيل الخروج من الرقم.');
                await this.load();
            } catch (error) {
                notify(error.message, 'error');
            }
        },

        async start(session) {
            await this.run(session, 'start', 'تم تشغيل الجلسة.');
        },

        async stop(session) {
            notify('لإلغاء الربط استخدم تسجيل الخروج.', 'error');
        },

        async kill(session) {
            const confirmed = await this.$store.confirm.ask({
                title: 'إيقاف إجباري',
                message: 'الإيقاف الإجباري يغلق الجلسة فورًا. استخدمه فقط إذا كانت الجلسة معلقة.',
                confirmLabel: 'إيقاف إجباري',
            });

            if (!confirmed) {
                return;
            }

            notify('الإيقاف الإجباري غير متاح في الخدمة الجديدة.', 'error');
        },

        async run(session, action, message) {
            this.renewing = session.id;

            try {
                await api.post(`/whatsapp-sessions/${session.id}/${action}`);
                notify(message);
                await this.load();
            } catch (error) {
                notify(error.message, 'error');
            } finally {
                this.renewing = null;
            }
        },

        statusLabel,
        statusTone,
        formatDate,
        timeAgo,
        prettyPhone,
    };
}
