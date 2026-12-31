import api, { token, clearToken } from '../lib/api';
import { notify } from '../lib/toast';
import { detectTimezone, timezoneChoices } from '../lib/timezones';

export default function settingsPage() {
    return {
        user: null,
        tokenValue: token(),
        revealed: false,
        stats: { sessions: 0, schedules: 0 },
        timezone: '',
        timezoneBusy: false,
        timezoneChoices: timezoneChoices(),
        password: { current_password: '', password: '', password_confirmation: '' },
        passwordBusy: false,

        async init() {
            this.user = await this.$store.auth.load(true);
            this.timezone = this.user?.timezone || detectTimezone();

            const [sessions, schedules] = await Promise.all([
                api.get('/whatsapp-sessions').catch(() => ({ sessions: [] })),
                api.get('/status-schedules').catch(() => ({ schedules: [] })),
            ]);

            this.stats.sessions = sessions?.sessions?.length || 0;
            this.stats.schedules = schedules?.schedules?.length || 0;
        },

        get maskedToken() {
            if (!this.tokenValue) {
                return 'لا يوجد توكن محفوظ في هذا المتصفح';
            }

            if (this.revealed) {
                return this.tokenValue;
            }

            return `${this.tokenValue.slice(0, 12)}${'•'.repeat(Math.max(12, Math.min(36, this.tokenValue.length - 12)))}`;
        },

        get role() {
            const isAdmin = this.user?.is_admin || this.user?.role === 'admin';

            return isAdmin ? 'أدمن' : 'مستخدم';
        },

        detectTimezone() {
            this.timezone = detectTimezone();
        },

        async saveTimezone() {
            if (!this.timezone.trim()) {
                notify('اختر منطقة زمنية صحيحة.', 'error');
                return;
            }
            this.timezoneBusy = true;
            try {
                const payload = await api.patch('/auth/timezone', { timezone: this.timezone.trim() });
                this.user = payload.user;
                this.$store.auth.user = payload.user;
                notify('تم حفظ المنطقة الزمنية للجداول الجديدة.');
            } catch (error) { notify(error.message, 'error'); }
            finally { this.timezoneBusy = false; }
        },

        async changePassword() {
            if (this.password.password !== this.password.password_confirmation) {
                notify('تأكيد كلمة المرور غير مطابق.', 'error');
                return;
            }
            this.passwordBusy = true;
            try {
                await api.patch('/auth/password', this.password);
                this.password = { current_password: '', password: '', password_confirmation: '' };
                clearToken();
                notify('تم تغيير كلمة المرور. سجّل الدخول مرة أخرى.');
                window.location.href = '/login';
            } catch (error) { notify(error.message, 'error'); }
            finally { this.passwordBusy = false; }
        },

        async copyToken() {
            if (!this.tokenValue) {
                return;
            }

            try {
                await navigator.clipboard.writeText(this.tokenValue);
                notify('تم نسخ التوكن.');
            } catch {
                notify('تعذر النسخ. اعرض التوكن وانسخه يدويًا.', 'error');
            }
        },

        async clearBrowserToken() {
            const confirmed = await this.$store.confirm.ask({
                title: 'مسح التوكن',
                message: 'سيتم تسجيل خروجك من هذا المتصفح وستحتاج إلى إدخال بياناتك من جديد.',
                confirmLabel: 'مسح وتسجيل الخروج',
            });

            if (!confirmed) {
                return;
            }

            clearToken();
            window.location.href = '/login';
        },

        async logout() {
            const confirmed = await this.$store.confirm.ask({
                title: 'تسجيل الخروج',
                message: 'هل تريد تسجيل الخروج من لوحة التحكم؟',
                confirmLabel: 'تسجيل الخروج',
            });

            if (!confirmed) {
                return;
            }

            await this.$store.auth.logout();
        },
    };
}
