import api, { clearToken } from '../lib/api';
import { notify } from '../lib/toast';
import { detectTimezone, timezoneChoices } from '../lib/timezones';

export default function settingsPage() {
    return {
        user: null,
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
