import api from '../lib/api';
import { notify } from '../lib/toast';

const PRESETS = [
    { label: 'الجلسات', method: 'GET', path: '/whatsapp-sessions', body: '' },
    { label: 'سجل النشر', method: 'GET', path: '/status-posts', body: '' },
    { label: 'الجداول', method: 'GET', path: '/status-schedules', body: '' },
    { label: 'المحتوى', method: 'GET', path: '/status-contents', body: '' },
    { label: 'شجرة التصنيفات', method: 'GET', path: '/status-categories/tree', body: '' },
    { label: 'إضافة جلسة', method: 'POST', path: '/whatsapp-sessions', body: '{\n  "whatsapp_number": "201011626776"\n}' },
];

export default function playgroundPage() {
    return {
        method: 'GET',
        path: '/whatsapp-sessions',
        body: '',
        busy: false,
        response: null,
        responseMeta: '',
        status: null,
        duration: null,

        get presets() {
            return PRESETS;
        },

        usePreset(preset) {
            this.method = preset.method;
            this.path = preset.path;
            this.body = preset.body;
        },

        async run() {
            this.busy = true;
            this.response = null;
            this.responseMeta = '';
            const started = performance.now();

            try {
                const options = { method: this.method };

                if (!['GET', 'HEAD'].includes(this.method) && this.body.trim()) {
                    try {
                        options.body = JSON.parse(this.body);
                    } catch {
                        throw new Error('صيغة JSON غير صحيحة في جسم الطلب.');
                    }
                }

                const payload = await api(this.path, options);
                this.response = payload;
                this.status = 200;
                this.responseMeta = `${this.method} ${this.path}`;
            } catch (error) {
                this.response = error.payload || { message: error.message };
                this.status = error.status || 0;
                this.responseMeta = `${this.method} ${this.path}`;
                notify(error.message, 'error');
            } finally {
                this.duration = Math.round(performance.now() - started);
                this.busy = false;
            }
        },

        json(value) {
            return JSON.stringify(value, null, 2);
        },
    };
}
