import api from '../lib/api';
import { notify } from '../lib/toast';
import { CARD_TEMPLATES, canvasBlob, renderHadithCard, renderSourceCard } from '../lib/hadith-card';

function flatten(nodes, depth = 0) {
    return nodes.flatMap((node) => [{ ...node, depth }, ...flatten(node.children || [], depth + 1)]);
}

export default function hadithStudioPage() {
    return {
        mode: 'hadith', phrase: '', results: [], selected: null,
        quranSurahs: [], quranSurah: '', quranAyah: 1, quranEndAyah: 1, ayahInfo: null,
        source: null, reviewed: false, saved: [], savedPage: 1, savedLastPage: 1,
        existing: null, existingPreview: null, lookupLoading: false, lookupSequence: 0,
        sourceSelectionSequence: 0,
        captionMode: 'none', customCaption: '',
        templateKey: 'sharit', saveFormat: 'image', previewUrl: '', previewOpen: false,
        templatePreviews: {}, templateErrors: {}, previewLoading: false, previewError: '', previewSequence: 0,
        loading: false, searching: false, saving: false, approving: false,
        categoryId: '', categories: [], adhkarCategories: [], adhkarCategory: '',
        adhkarItems: [], adhkarLoading: false,
        adhkar: { title: '', text: '', source: '', reviewed: false, sourceId: '', sourceUrl: '' },

        async init() {
            try {
                await this.$store.auth.load();
                if (!this.$store.auth.isAdmin) {
                    window.location.replace('/dashboard');
                    return;
                }
                const [categories, adhkar, quran] = await Promise.all([
                    api.get('/status-categories/tree'), api.get('/adhkar-source/categories'), api.get('/quran-source/surahs'),
                ]);
                this.categories = flatten(categories?.categories || []);
                this.adhkarCategories = adhkar?.categories || [];
                this.quranSurahs = quran?.surahs || [];
                await this.loadSaved();
            } catch (error) { notify(error.message, 'error'); }
        },

        setMode(mode) {
            this.mode = mode;
            this.source = null;
            this.clearLookup();
            this.sourceSelectionSequence += 1;
            this.selected = null;
            this.ayahInfo = null;
            this.loading = false;
            this.captionMode = 'none';
            this.customCaption = '';
            this.previewUrl = '';
            this.previewOpen = false;
            this.previewSequence += 1;
            this.templatePreviews = {};
            this.templateErrors = {};
            this.previewError = '';
            this.previewLoading = false;
            this.saveFormat = 'image';
            this.reviewed = false;
            this.templateKey = mode === 'quran' ? 'quran-noor' : 'sharit';
            if (mode === 'saved') this.loadSaved();
        },

        get isSahih() { return this.selected?.grade?.trim() === 'صحيح'; },
        get candidate() { return this.mode === 'hadith' ? this.selected : this.ayahInfo; },
        get sourceKind() { return this.source?.kind || (this.mode === 'quran' ? 'quran' : 'hadith'); },
        get templates() { return CARD_TEMPLATES.filter((item) => item.kind === this.sourceKind && item.key !== 'quran-emerald'); },
        get activeTemplate() { return CARD_TEMPLATES.find((item) => item.key === this.templateKey); },
        get outputType() { return this.mode === 'dhikr' ? 'image' : this.saveFormat; },
        get wantsImage() { return this.outputType !== 'text'; },
        get wantsText() { return this.outputType === 'text' || this.outputType === 'both'; },
        get textPreview() {
            if (!this.source) return '';
            const citation = (this.source.reference || this.source.attribution || this.source.provider || '').trim();
            return this.source.text.trim() + (citation ? `\n\n${citation}` : '');
        },
        get textTooLong() { return [...this.textPreview].length > 4096; },
        get ready() {
            return this.mode === 'dhikr'
                ? Boolean(this.adhkar.title.trim() && this.adhkar.text.trim() && this.adhkar.source.trim() && this.adhkar.reviewed)
                : Boolean(this.source?.id);
        },
        get captionSource() { return this.source || this.candidate; },
        get captionText() {
            if (this.captionMode === 'none') return '';
            if (this.captionMode === 'custom') return this.customCaption.trim();
            const item = this.captionSource;
            if (!item) return '';
            if (this.captionMode === 'reference') {
                return `المصدر: ${item.provider || (this.mode === 'quran' ? 'Al Quran Cloud' : 'HadeethEnc')} - ${item.reference || ''}`.trim().slice(0, 1024);
            }
            return (item.title || '').trim().slice(0, 1024);
        },

        clearLookup() {
            this.lookupSequence += 1;
            this.existing = null;
            this.existingPreview = null;
            this.lookupLoading = false;
        },

        async lookupSource(kind, id) {
            const sequence = ++this.lookupSequence;
            this.lookupLoading = true;
            this.existing = null;
            try {
                const result = await api.get('/religious-sources/lookup', { kind, source_id: id });
                if (sequence === this.lookupSequence) this.existing = result?.exists ? result : null;
            } catch (error) {
                if (sequence === this.lookupSequence) notify(`تعذر فحص المحتوى السابق: ${error.message}`, 'error');
            } finally {
                if (sequence === this.lookupSequence) this.lookupLoading = false;
            }
        },

        async useExisting() {
            if (!this.existing?.source) return;
            this.source = this.existing.source;
            this.clearPreview();
            await this.preparePreviews();
        },

        clearPreview() {
            this.previewSequence += 1;
            this.previewUrl = '';
            this.previewError = '';
            this.templatePreviews = {};
            this.templateErrors = {};
            this.previewLoading = false;
        },

        async search() {
            if (this.phrase.trim().length < 3) return notify('اكتب 3 حروف على الأقل للبحث.', 'error');
            this.searching = true;
            this.results = [];
            this.selected = null;
            this.source = null;
            this.clearLookup();
            this.sourceSelectionSequence += 1;
            this.loading = false;
            this.clearPreview();
            try {
                const payload = await api.get('/hadith-source/search', { phrase: this.phrase.trim() });
                this.results = payload?.hadiths || [];
            } catch (error) { notify(error.message, 'error'); }
            finally { this.searching = false; }
        },

        async select(id) {
            const sequence = ++this.sourceSelectionSequence;
            this.loading = true;
            this.selected = null;
            this.source = null;
            this.reviewed = false;
            this.clearLookup();
            this.clearPreview();
            try {
                const payload = await api.get(`/hadith-source/${encodeURIComponent(id)}`);
                if (sequence !== this.sourceSelectionSequence) return;
                this.selected = payload?.hadith || null;
                if (this.selected && !this.isSahih) notify('درجة الحديث ليست «صحيح» في المصدر.', 'error');
                if (this.selected) await this.lookupSource('hadith', this.selected.id);
            } catch (error) { if (sequence === this.sourceSelectionSequence) notify(error.message, 'error'); }
            finally { if (sequence === this.sourceSelectionSequence) this.loading = false; }
        },

        async loadAyah() {
            const surah = this.quranSurahs.find((item) => item.number === Number(this.quranSurah));
            const start = Number(this.quranAyah);
            const end = Number(this.quranEndAyah);
            if (!surah || !Number.isInteger(start) || !Number.isInteger(end)
                || start < 1 || end < start || end > surah.number_of_ayahs || end - start + 1 > 20) {
                return notify('اختر بداية ونهاية متتابعتين من السورة نفسها، بحد أقصى 20 آية.', 'error');
            }
            const sequence = ++this.sourceSelectionSequence;
            this.loading = true;
            this.ayahInfo = null;
            this.source = null;
            this.reviewed = false;
            this.clearLookup();
            this.clearPreview();
            try {
                const payload = await api.get(`/quran-source/range/${surah.number}/${start}/${end}`);
                if (sequence !== this.sourceSelectionSequence) return;
                this.ayahInfo = payload?.passage || null;
                if (this.ayahInfo) await this.lookupSource('quran', this.ayahInfo.id);
            } catch (error) { if (sequence === this.sourceSelectionSequence) notify(error.message, 'error'); }
            finally { if (sequence === this.sourceSelectionSequence) this.loading = false; }
        },

        resetAyahSelection() {
            this.sourceSelectionSequence += 1;
            this.loading = false;
            this.ayahInfo = null;
            this.source = null;
            this.reviewed = false;
            this.clearLookup();
            this.clearPreview();
        },

        async approve() {
            const candidate = this.candidate;
            const kind = this.mode;
            if (!candidate || !this.reviewed || (kind === 'hadith' && !this.isSahih)) return;
            if (this.existing?.source) return this.useExisting();
            this.approving = true;
            try {
                const payload = await api.post('/religious-sources', { kind, source_id: candidate.id, reviewed: true });
                this.source = payload.source;
                this.clearPreview();
                await this.loadSaved();
                await this.preparePreviews();
                notify('حُفظ النص الأصلي ومصدره ومراجعته. اختر نصًا أو تصميم صورة للمكتبة.');
            } catch (error) { notify(error.message, 'error'); }
            finally { this.approving = false; }
        },

        async loadSaved(page = 1) {
            try {
                const payload = await api.get('/religious-sources', { page });
                this.saved = payload?.data || [];
                this.savedPage = payload?.current_page || 1;
                this.savedLastPage = payload?.last_page || 1;
            } catch (error) { notify(error.message, 'error'); }
        },

        selectSaved(item) {
            this.source = item;
            this.clearLookup();
            this.templateKey = item.kind === 'quran' ? 'quran-noor' : 'sharit';
            this.clearPreview();
            this.preparePreviews();
        },

        async loadAdhkar() {
            this.adhkarItems = [];
            this.adhkarLoading = true;
            try {
                if (!this.adhkarCategory) return;
                const payload = await api.get('/adhkar-source/items', { category: this.adhkarCategory });
                this.adhkarItems = payload?.items || [];
            } catch (error) { notify(error.message, 'error'); }
            finally { this.adhkarLoading = false; }
        },

        selectDhikr(item) {
            this.adhkar = {
                title: this.adhkarCategory, text: item.text, source: '', reviewed: false,
                sourceId: item.id, sourceUrl: 'https://github.com/ModatherAli/open-azkar',
            };
            this.previewUrl = '';
        },

        chooseFormat(format) {
            this.saveFormat = format;
            this.previewError = '';
            this.previewOpen = false;
            if (format === 'text') {
                this.previewSequence += 1;
                this.previewLoading = false;
                this.previewUrl = '';
            } else if (this.source) {
                this.previewUrl = this.templatePreviews[this.templateKey] || '';
                if (!this.previewUrl) this.preparePreviews();
            }
        },

        chooseTemplate(key) {
            this.templateKey = key;
            this.previewUrl = this.templatePreviews[key] || '';
            this.previewError = this.templateErrors[key] || '';
            if (this.ready && this.wantsImage && !this.previewUrl && !this.previewError && !this.previewLoading) {
                this.preview();
            }
        },

        async preparePreviews() {
            if (!this.ready || !this.wantsImage || this.mode === 'dhikr') return;
            const sequence = ++this.previewSequence;
            this.previewLoading = true;
            const previews = {};
            const errors = {};
            try {
                for (const template of this.templates) {
                    try {
                        const canvas = await renderSourceCard(this.source, template.key);
                        previews[template.key] = canvas.toDataURL('image/png');
                    } catch (error) {
                        errors[template.key] = error.message;
                    }
                    if (sequence !== this.previewSequence) return;
                }
                this.templatePreviews = previews;
                this.templateErrors = errors;
                this.previewUrl = previews[this.templateKey] || '';
                this.previewError = errors[this.templateKey] || '';
            } finally {
                if (sequence === this.previewSequence) this.previewLoading = false;
            }
        },

        async makeCanvas() {
            return this.mode === 'dhikr'
                ? renderHadithCard({ kind: 'dhikr', text: this.adhkar.text, source: this.adhkar.source })
                : renderSourceCard(this.source, this.templateKey);
        },

        async preview() {
            if (!this.ready) return notify('راجع النص الأصلي واعتمده أولًا.', 'error');
            if (!this.wantsImage) return;
            try {
                const canvas = await this.makeCanvas();
                this.previewUrl = canvas.toDataURL('image/png');
                this.templatePreviews[this.templateKey] = this.previewUrl;
                this.previewError = '';
            } catch (error) { this.previewUrl = ''; this.previewError = error.message; notify(error.message, 'error'); }
        },

        async save() {
            if (!this.ready) return;
            this.saving = true;
            try {
                const isDhikr = this.mode === 'dhikr';
                const source = this.source;
                const category = this.categories.find((item) => item.id === Number(this.categoryId));
                const visibility = category?.user_id ? 'private' : 'public';
                if (this.outputType === 'text') {
                    if (this.textTooLong) throw new Error('النص أطول من حد حالة نصية واحدة. اختر نطاق آيات أقصر.');
                    await api.post('/status-contents', {
                        type: 'text', title: source.title.slice(0, 255),
                        caption: this.captionText || null,
                        visibility, category_id: this.categoryId || null, religious_source_id: source.id,
                    });
                    await this.loadSaved(this.savedPage);
                    if (this.candidate?.id && this.mode !== 'saved') await this.lookupSource(this.mode, this.candidate.id);
                    notify('اتحفظت الحالة كنص في الفولدر المختار، والأصل المُراجع محفوظ للتصميم لاحقًا.');
                    return;
                }
                if (this.outputType === 'both' && this.textTooLong) {
                    throw new Error('النص أطول من حد حالة نصية واحدة. اختر نطاقًا أقصر أو احفظ الصورة فقط.');
                }
                if (!this.previewUrl) throw new Error(this.previewError || 'عاين الصورة قبل حفظها.');
                const canvas = await this.makeCanvas();
                const blob = await canvasBlob(canvas);
                const form = new FormData();
                form.append('type', 'image');
                form.append('title', (isDhikr ? this.adhkar.title.trim() : source.title).slice(0, 255));
                if (isDhikr) form.append('caption', `المصدر: ${this.adhkar.source.trim()}`.slice(0, 1024));
                else if (this.captionText) form.append('caption', this.captionText);
                form.append('visibility', visibility);
                form.append('file', blob, `${isDhikr ? 'dhikr' : source.kind}-${isDhikr ? Date.now() : source.id}-${this.templateKey}.png`);
                form.append('metadata[template_key]', isDhikr ? 'portrait' : this.templateKey);
                if (isDhikr) {
                    form.append('metadata[content_kind]', 'dhikr');
                    form.append('metadata[source_name]', this.adhkar.source.trim());
                    form.append('metadata[source_text]', this.adhkar.text.trim());
                    if (this.adhkar.sourceId) form.append('metadata[source_id]', this.adhkar.sourceId);
                    if (this.adhkar.sourceUrl) form.append('metadata[source_url]', this.adhkar.sourceUrl);
                } else {
                    form.append('religious_source_id', source.id);
                }
                if (this.categoryId) form.append('category_id', this.categoryId);
                await api.upload(this.outputType === 'both' ? '/status-contents/religious-pair' : '/status-contents', form);
                this.previewUrl = canvas.toDataURL('image/png');
                if (!isDhikr) await this.loadSaved(this.savedPage);
                if (!isDhikr && this.candidate?.id && this.mode !== 'saved') await this.lookupSource(this.mode, this.candidate.id);
                notify(this.outputType === 'both'
                    ? 'اتحفظت الصورة والنص معًا في الفولدر المختار.'
                    : 'اتحفظت الصورة في الفولدر المختار. النص الأصلي محفوظ مستقلًا للتصميم مرة أخرى.');
            } catch (error) { notify(error.message, 'error'); }
            finally { this.saving = false; }
        },
    };
}
