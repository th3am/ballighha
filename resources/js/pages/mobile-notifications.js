import api from '../lib/api';
import { notify } from '../lib/toast';

export default function mobileNotificationsPage() {
    return {
        title: '', body: '', busy: false, loading: true, configured: false, devices: 0, campaigns: [], page: 1, lastPage: 1,
        async init() {
            const user = await this.$store.auth.load();
            if (!user || !this.$store.auth.isAdmin) { window.location.replace('/dashboard'); return; }
            await this.load();
        },
        async load(page = 1) {
            this.loading = true;
            try {
                const result = await api.get('/admin/mobile-notifications', { page });
                this.campaigns = result.campaigns.data;
                this.page = result.campaigns.current_page;
                this.lastPage = result.campaigns.last_page;
                this.devices = result.enabled_devices;
                this.configured = result.configured;
            } catch (error) { notify(error.message, 'error'); }
            finally { this.loading = false; }
        },
        async send() {
            if (this.busy) return;
            const confirmed = await this.$store.confirm.ask({
                title: 'تأكيد إرسال الإشعار', message: `سيُرسل الإشعار إلى ${this.devices} جهاز فعّل الإشعارات. هل تريد المتابعة؟`,
                confirmLabel: 'إرسال للجميع',
            });
            if (!confirmed) return;
            this.busy = true;
            try {
                await api.post('/admin/mobile-notifications', { title: this.title.trim(), body: this.body.trim() });
                this.title = ''; this.body = '';
                notify('تمت إضافة الإشعار إلى قائمة الإرسال.');
                await this.load();
            } catch (error) { notify(error.message, 'error'); }
            finally { this.busy = false; }
        },
        async cancel(campaign) {
            if (!await this.$store.confirm.ask({ title: 'إيقاف الإرسال', message: 'سيُلغى الإرسال للأجهزة المتبقية فقط، ولن تُسحب الإشعارات التي أُرسلت.', confirmLabel: 'إيقاف' })) return;
            try { await api.post(`/admin/mobile-notifications/${campaign.id}/cancel`); await this.load(this.page); }
            catch (error) { notify(error.message, 'error'); }
        },
        label(status) { return ({ queued: 'في الانتظار', sending: 'جارٍ الإرسال', completed: 'انتهت المعالجة', cancelled: 'ملغي' })[status] || status; },
    };
}
