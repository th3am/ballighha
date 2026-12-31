import api, { setToken, token } from '../lib/api';
import { notify } from '../lib/toast';
import { detectTimezone, timezoneChoices } from '../lib/timezones';

export default function authPage() {
    return {
        mode: document.body.dataset.page || 'login',
        busy: false,
        error: '',
        showPassword: false,
        form: {
            name: '',
            email: '',
            password: '',
            password_confirmation: '',
            timezone: detectTimezone(),
        },

        timezoneChoices: timezoneChoices(),

        detectTimezone() {
            this.form.timezone = detectTimezone();
        },

        init() {
            if (token()) {
                window.location.href = '/dashboard';
            }
        },

        async submit() {
            this.busy = true;
            this.error = '';

            try {
                const payload = this.mode === 'register'
                    ? await api.post('/auth/register', this.form)
                    : await api.post('/auth/login', {
                        email: this.form.email,
                        password: this.form.password,
                    });

                if (!payload?.token) {
                    throw new Error('تعذر إكمال تسجيل الدخول. حاول مرة أخرى.');
                }

                setToken(payload.token);
                if (this.mode === 'login' && !payload.user?.timezone) {
                    await api.patch('/auth/timezone', { timezone: detectTimezone() }).catch(() => null);
                }
                notify(this.mode === 'register' ? 'تم إنشاء الحساب بنجاح.' : 'تم تسجيل الدخول.');
                window.location.href = '/dashboard';
            } catch (error) {
                this.error = error.message;
            } finally {
                this.busy = false;
            }
        },
    };
}
