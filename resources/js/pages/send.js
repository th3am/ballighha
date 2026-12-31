import api from '../lib/api';
import { notify } from '../lib/toast';
import { prettyPhone, statusLabel, sessionLabel, statusTone } from '../lib/format';
import { VoiceRecorder } from '../lib/voice-recorder';

export default function sendPage() {
    return {
        sessions: [],
        sessionId: '',
        tab: 'text',
        busy: false,
        result: null,
        resultMeta: '',
        storiesOpen: false,
        stories: [],
        storiesLoading: false,
        storiesLoaded: false,
        deleteId: '',
        text: 'سبحان الله وبحمده، سبحان الله العظيم',
        font: '0',
        background: '#037432',
        imageFile: null,
        imageCaption: '',
        videoFile: null,
        videoCaption: '',
        voiceFile: null,
        voiceRecorded: false,
        voiceBackground: '#1B4332',
        voicePreviewUrl: '',
        recording: false,
        recorder: null,

        async init() {
            const payload = await api.get('/whatsapp-sessions').catch(() => ({ sessions: [] }));
            this.sessions = payload?.sessions || [];
            const ready = this.sessions.find((session) => session.status === 'ready');
            this.sessionId = ready?.id || this.sessions[0]?.id || '';
            if (ready) this.loadStories();
        },

        get selectedSession() {
            return this.sessions.find((session) => String(session.id) === String(this.sessionId)) || null;
        },

        get readySessions() {
            return this.sessions.filter((session) => session.status === 'ready');
        },

        setTab(type) {
            if (this.recording) {
                this.recorder?.cancel();
                this.recorder = null;
                this.recording = false;
            }
            this.tab = type;
        },

        pickFile(type, event) {
            const file = event.target.files?.[0] || null;
            if (type === 'image') this.imageFile = file;
            if (type === 'video') this.videoFile = file;
            if (type === 'audio') this.setVoiceFile(file);
        },

        setVoiceFile(file, recorded = false) {
            if (this.voicePreviewUrl) URL.revokeObjectURL(this.voicePreviewUrl);
            this.voiceFile = file;
            this.voiceRecorded = Boolean(file && recorded);
            this.voicePreviewUrl = file ? URL.createObjectURL(file) : '';
        },

        async startRecording() {
            this.recorder?.cancel();
            this.recorder = new VoiceRecorder((file) => this.finishRecording(file));
            try {
                await this.recorder.start();
                this.recording = true;
                this.setVoiceFile(null);
            } catch (error) { notify(error.message, 'error'); }
        },

        async finishRecording(file = null) {
            try { this.setVoiceFile(file || await this.recorder.stop(), true); }
            catch (error) { notify(error.message, 'error'); }
            finally { this.recording = false; this.recorder = null; }
        },

        async send() {
            if (!this.sessionId) {
                notify('اختر رقم واتساب أولاً.', 'error');
                return;
            }

            const file = { image: this.imageFile, video: this.videoFile, audio: this.voiceFile }[this.tab];
            if (this.tab !== 'text' && !file) {
                notify('اختر ملفًا أو سجل صوتًا أولاً.', 'error');
                return;
            }

            this.busy = true;

            try {
                if (this.tab === 'text') {
                    this.resultMeta = 'POST /status/send-text';
                    this.result = await api.post(`/whatsapp-sessions/${this.sessionId}/status/send-text`, {
                        text: this.text,
                        font: Number(this.font),
                        backgroundColor: this.background,
                    }, { timeout: 130000 });
                    notify('تم إرسال الحالة النصية.');
                }

                if (this.tab !== 'text') {
                    const type = this.tab;
                    const form = new FormData();
                    form.set('type', type);
                    form.set('file', file);
                    if (type === 'audio') form.set('backgroundColor', this.voiceBackground);
                    if (type === 'audio' && this.voiceRecorded) form.set('recorded', '1');
                    const caption = type === 'image' ? this.imageCaption : this.videoCaption;
                    if (type !== 'audio' && caption) form.set('caption', caption);
                    this.resultMeta = 'POST /status/send-test-media';
                    this.result = await api(`/whatsapp-sessions/${this.sessionId}/status/send-test-media`, {
                        method: 'POST', form, timeout: 130000,
                    });
                    notify('تم نشر الحالة التجريبية دون حفظها في المكتبة.');
                }
                await this.loadStories();
            } catch (error) {
                this.resultMeta = 'خطأ';
                this.result = error.payload || { message: error.message };
                notify(error.message, 'error');
            } finally {
                this.busy = false;
            }
        },

        async loadStories() {
            if (!this.sessionId) {
                notify('اختر رقم واتساب أولاً.', 'error');
                return;
            }

            this.storiesLoading = true;
            this.storiesOpen = true;
            const sessionId = this.sessionId;

            try {
                const payload = await api.get(`/whatsapp-sessions/${sessionId}/statuses`);
                if (String(this.sessionId) !== String(sessionId)) return;
                this.stories = Array.isArray(payload?.statuses) ? payload.statuses : [];
                this.storiesLoaded = true;
                if (!this.stories.length) {
                    notify('لا توجد حالات منشورة حاليًا لهذا الرقم.');
                }
            } catch (error) {
                if (String(this.sessionId) !== String(sessionId)) return;
                notify(error.message, 'error');
                this.stories = [];
                this.storiesLoaded = false;
            } finally {
                if (String(this.sessionId) === String(sessionId)) this.storiesLoading = false;
            }
        },

        onSessionChange() {
            this.stories = [];
            this.storiesLoaded = false;
            this.storiesLoading = false;
            if (this.sessionId) this.loadStories();
        },

        storyTime(seconds) {
            if (!Number.isFinite(Number(seconds))) return '—';
            return new Intl.DateTimeFormat('ar-EG', { dateStyle: 'medium', timeStyle: 'short' })
                .format(new Date(Number(seconds) * 1000));
        },

        storyType(type) {
            return { text: 'نص', image: 'صورة', video: 'فيديو', audio: 'صوت' }[type] || 'حالة';
        },

        storySource(source) {
            return source === 'sync' ? 'من واتساب' : 'من الموقع';
        },

        storyThumbnail(story) {
            const value = story?.media?.thumbnailBase64;
            if (!value || !['image', 'video'].includes(story.type)) return '';
            return `data:image/jpeg;base64,${value}`;
        },

        async deleteStatus(statusId) {
            const id = statusId || this.deleteId;

            if (!id) {
                return;
            }

            const confirmed = await this.$store.confirm.ask({
                title: 'حذف الحالة',
                message: 'سيتم إرسال طلب حذف هذه الحالة من واتساب.',
                confirmLabel: 'حذف الحالة',
            });

            if (!confirmed) {
                return;
            }

            this.deleteId = id;
            try {
                await api.delete(`/whatsapp-sessions/${this.sessionId}/statuses/${encodeURIComponent(id)}`);
                notify('تم حذف الحالة.');
                await this.loadStories();
            } catch (error) {
                notify(error.message, 'error');
            } finally {
                this.deleteId = '';
            }
        },

        statusLabel,
        statusTone,
        prettyPhone,
        sessionLabel,

        json(value) {
            return JSON.stringify(value, null, 2);
        },
    };
}
