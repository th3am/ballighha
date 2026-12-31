import api from '../lib/api';
import { notify } from '../lib/toast';
import { DAY_LABELS, DAY_ORDER, dayLabel, formatDateTime, sessionLabel, typeLabel } from '../lib/format';
import { detectTimezone } from '../lib/timezones';

const PENDING_KEY = 'wha_story_pending_schedule_selection';
const WORK_DAYS = ['sunday', 'monday', 'tuesday', 'wednesday', 'thursday'];

function freshForm(sessionId = '') {
    return {
        editId: null, name: '', session_id: sessionId, category_id: '', scope: 'all', content_ids: [],
        repeat: 'daily', days: ['saturday'], time: '09:00', order: 'random', busy: false,
    };
}

export default function schedulesPage() {
    return {
        loading: true, foldersLoading: false, schedules: [], sessions: [], folders: [],
        contents: [], contentTotal: 0, form: freshForm(),
        preview: { open: false, loading: false, schedule: null, items: [] },
        itemPreview: { open: false, item: null },

        async init() {
            await Promise.all([this.$store.auth.load(), this.loadSchedules(), this.loadSessions(), this.loadFolders()]);
            this.consumePendingSelection();
        },
        get scheduleTimezone() { return this.$store.auth.user?.timezone || detectTimezone(); },
        async loadSchedules() {
            this.loading = true;
            try { this.schedules = (await api.get('/status-schedules'))?.schedules || []; }
            catch (error) { notify(error.message, 'error'); }
            finally { this.loading = false; }
        },
        async loadSessions() {
            try {
                this.sessions = (await api.get('/whatsapp-sessions'))?.sessions || [];
                const ready = this.sessions.find((item) => item.status === 'ready');
                this.form.session_id = ready?.id || this.sessions[0]?.id || '';
            } catch (error) { notify(error.message, 'error'); }
        },
        async loadFolders() {
            try {
                const tree = (await api.get('/status-categories/tree'))?.categories || [];
                this.folders = this.flatten(tree);
            } catch (error) { notify(error.message, 'error'); }
        },
        flatten(nodes, depth = 0) {
            return nodes.flatMap((node) => [{ ...node, depth }, ...this.flatten(node.children || [], depth + 1)]);
        },
        get chosenFolder() {
            return this.folders.find((item) => String(item.id) === String(this.form.category_id));
        },
        get chosenDays() {
            if (this.form.repeat === 'daily') return [...DAY_ORDER];
            if (this.form.repeat === 'workdays') return WORK_DAYS;
            return this.form.days;
        },
        get activeSchedules() { return this.schedules.filter((item) => item.is_active); },
        simpleEditable(schedule) {
            const rule = schedule.rules?.[0];
            return schedule.rules?.length === 1 && rule?.status_category_id
                && rule.content_type === 'auto' && rule.content_source === 'both'
                && !rule.allow_fallback && Number(rule.prevent_repeat_days) === 0
                && !schedule.starts_at && !schedule.ends_at;
        },
        async chooseFolder() {
            const id = this.form.category_id;
            this.contents = []; this.contentTotal = 0; this.form.content_ids = []; this.form.scope = 'all';
            if (!id) return;
            this.foldersLoading = true;
            try {
                const payload = await api.get('/status-contents', {
                    category_id: id, include_descendants: 1, active: 1, per_page: 100,
                });
                if (String(this.form.category_id) !== String(id)) return;
                this.contents = payload?.data || [];
                this.contentTotal = payload?.total || 0;
            } catch (error) { notify(error.message, 'error'); }
            finally { this.foldersLoading = false; }
        },
        toggleContent(id) {
            const key = Number(id);
            this.form.content_ids = this.form.content_ids.includes(key)
                ? this.form.content_ids.filter((item) => item !== key)
                : [...this.form.content_ids, key];
        },
        toggleDay(day) {
            this.form.days = this.form.days.includes(day)
                ? this.form.days.filter((item) => item !== day)
                : [...this.form.days, day];
        },
        setRepeat(value) {
            if (value === 'custom' && this.form.repeat !== 'custom' && this.form.days.length === 7) {
                this.form.days = ['saturday'];
            }
            this.form.repeat = value;
        },
        openItemPreview(item) {
            this.itemPreview = { open: true, item };
        },
        async save() {
            if (this.form.name.trim().length < 3) {
                notify('اكتب اسمًا واضحًا للجدول من 3 أحرف على الأقل.', 'error'); return;
            }
            if (!this.form.session_id || !this.form.category_id) {
                notify('اختر رقم الواتساب والفولدر أولاً.', 'error'); return;
            }
            if (!this.contentTotal) {
                notify('الفولدر فارغ. أضف محتوى إليه من المكتبة أولاً.', 'error'); return;
            }
            if (this.form.scope === 'selected' && !this.form.content_ids.length) {
                notify('حدد حالة واحدة على الأقل أو اختر كل محتوى الفولدر.', 'error'); return;
            }
            if (!this.chosenDays.length || !this.form.time) {
                notify('اختر يومًا واحدًا ووقت النشر على الأقل.', 'error'); return;
            }
            this.form.busy = true;
            const payload = {
                name: this.form.name.trim(),
                whatsapp_session_id: Number(this.form.session_id),
                category_id: Number(this.form.category_id),
                content_ids: this.form.scope === 'selected' ? this.form.content_ids : [],
                days: this.chosenDays, time: this.form.time, timezone: this.scheduleTimezone, order: this.form.order,
            };
            try {
                if (this.form.editId) {
                    await api.patch(`/status-schedules/${this.form.editId}/simple`, payload);
                    notify('تم تحديث الجدول.');
                } else {
                    await api.post('/status-schedules/simple', payload);
                    notify('تم تفعيل النشر التلقائي.');
                }
                this.resetForm();
                await this.loadSchedules();
            } catch (error) { notify(error.message, 'error'); }
            finally { this.form.busy = false; }
        },
        resetForm() {
            this.form = freshForm(this.form.session_id);
            this.contents = []; this.contentTotal = 0;
        },
        async edit(schedule) {
            const rule = schedule.rules?.[0];
            if (!this.simpleEditable(schedule)) {
                notify('هذا جدول قديم متعدد القواعد؛ يمكن إيقافه أو حذفه من هنا.', 'error'); return;
            }
            const days = rule.days || [];
            this.form = {
                ...freshForm(schedule.whatsapp_session_id), editId: schedule.id,
                name: schedule.name,
                category_id: rule.status_category_id,
                repeat: DAY_ORDER.every((day) => days.includes(day)) ? 'daily'
                    : WORK_DAYS.length === days.length && WORK_DAYS.every((day) => days.includes(day)) ? 'workdays' : 'custom',
                days, time: String(rule.time).slice(0, 5),
                order: rule.selection_mode === 'sequence' ? 'sequence' : 'random',
            };
            await this.chooseFolder();
            this.form.content_ids = rule.content_ids || [];
            this.form.scope = this.form.content_ids.length ? 'selected' : 'all';
            document.getElementById('schedule-form')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
        },
        async toggleSchedule(schedule) {
            try {
                await api.post(`/status-schedules/${schedule.id}/${schedule.is_active ? 'pause' : 'resume'}`);
                notify(schedule.is_active ? 'توقف النشر مؤقتًا.' : 'تم تفعيل النشر.');
                await this.loadSchedules();
            } catch (error) { notify(error.message, 'error'); }
        },
        async removeSchedule(schedule) {
            if (!await this.$store.confirm.ask({
                title: 'حذف الجدول',
                message: `سيُحذف جدول «${schedule.name}» نهائيًا. المحتوى داخل المكتبة لن يُحذف.`,
                confirmLabel: 'حذف الجدول',
            })) return;
            try {
                await api.delete(`/status-schedules/${schedule.id}`);
                notify('تم حذف الجدول.'); await this.loadSchedules();
            } catch (error) { notify(error.message, 'error'); }
        },
        async openPreview(schedule) {
            this.preview = { open: true, loading: true, schedule, items: [] };
            try {
                this.preview.items = (await api.get(`/status-schedules/${schedule.id}/preview`, { days: 7 }))?.upcoming || [];
            } catch (error) { notify(error.message, 'error'); }
            finally { this.preview.loading = false; }
        },
        consumePendingSelection() {
            const raw = localStorage.getItem(PENDING_KEY);
            if (!raw) return;
            localStorage.removeItem(PENDING_KEY);
            try {
                const selection = JSON.parse(raw);
                if (!selection.category_id) {
                    notify('اختر فولدرًا من المكتبة ثم أعد اختيار المحتوى.', 'error'); return;
                }
                this.form.category_id = selection.category_id;
                this.chooseFolder().then(() => {
                    this.form.content_ids = (selection.content_ids || []).map(Number);
                    this.form.scope = this.form.content_ids.length ? 'selected' : 'all';
                });
            } catch { notify('تعذر قراءة اختيار المكتبة.', 'error'); }
        },
        scheduleSummary(schedule) {
            const rule = schedule.rules?.[0];
            if (!rule) return 'لا توجد أوقات نشر لهذا الجدول';
            const days = rule.days || [];
            const repeat = days.length === 7 ? 'كل يوم' : days.map(dayLabel).join('، ');
            const source = rule.category?.name || schedule.name;
            const scope = rule.content_ids?.length ? `${rule.content_ids.length} حالة محددة` : 'كل محتوى الفولدر';
            const more = schedule.rules.length > 1 ? ` · ${schedule.rules.length} مواعيد في هذا الجدول` : '';
            return `${source} · ${scope} · ${repeat} · ${String(rule.time).slice(0, 5)} (${schedule.timezone})${more}`;
        },
        typeLabel, formatDateTime, sessionLabel,
        daysList: DAY_ORDER, dayLabels: DAY_LABELS,
    };
}
