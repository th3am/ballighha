import api from '../lib/api';
import { notify } from '../lib/toast';
import { formatDate, typeLabel } from '../lib/format';
import { VoiceRecorder } from '../lib/voice-recorder';

const PENDING_KEY = 'wha_story_pending_schedule_selection';

export default function libraryPage() {
    return {
        loading: true,
        tree: [],
        flat: [],
        contents: [],
        meta: { current: 1, last: 1, total: 0 },
        currentFolder: null,
        filters: { type: '', visibility: '', category_id: '' },
        selected: [],
        busy: false,
        recorder: null,
        dragging: null,
        dropTarget: '',
        externalDragActive: false,

        upload: {
            open: false,
            busy: false,
            file: null,
            fileName: '',
            recording: false,
            recorded: false,
            previewUrl: '',
            dragOver: false,
            data: {
                type: 'text',
                title: '',
                body: '',
                caption: '',
                category_id: '',
                visibility: 'private',
                is_active: true,
                backgroundColor: '#1B4332',
            },
        },

        categoryModal: {
            open: false,
            busy: false,
            editId: null,
            data: { name: '', parent_id: '', is_active: true },
        },
        moveModal: { open: false, busy: false, target_id: '' },
        captionModal: { open: false, busy: false, id: null, value: '' },

        async init() {
            await Promise.all([this.$store.auth.load(), this.loadTree(), this.loadContents(1)]);
        },

        async loadTree() {
            const payload = await api.get('/status-categories/tree', { include_counts: 1 }).catch(() => ({ categories: [] }));
            this.tree = payload?.categories || [];
            this.flat = this.flatten(this.tree);
            if (this.currentFolder) {
                this.currentFolder = this.flat.find((node) => node.id === this.currentFolder.id) || null;
                this.filters.category_id = this.currentFolder?.id || '';
            }
        },

        flatten(nodes, depth = 0) {
            return nodes.flatMap((node) => [
                { ...node, depth },
                ...this.flatten(node.children || [], depth + 1),
            ]);
        },

        async loadContents(page = 1) {
            this.loading = true;
            this.selected = [];

            try {
                const payload = await api.get('/status-contents', {
                    page,
                    per_page: 18,
                    type: this.filters.type || undefined,
                    visibility: this.filters.visibility || undefined,
                    category_id: this.filters.category_id || undefined,
                    include_descendants: this.currentFolder ? 0 : 1,
                });

                this.contents = payload?.data || [];
                this.meta = {
                    current: payload?.current_page || 1,
                    last: payload?.last_page || 1,
                    total: payload?.total || this.contents.length,
                };
            } catch (error) {
                notify(error.message, 'error');
            } finally {
                this.loading = false;
            }
        },

        get isAdmin() {
            return this.$store.auth.isAdmin;
        },

        get currentUserId() {
            return Number(this.$store.auth.user?.id);
        },

        canManageFolder(node) {
            return node && (Number(node.user_id) === this.currentUserId
                || (node.user_id === null && this.isAdmin));
        },

        isProtectedFolder(node) {
            return Boolean(node && node.user_id === null);
        },

        get currentFolderIsProtected() {
            return this.isProtectedFolder(this.currentFolder);
        },

        canWriteToFolder(node) {
            return !this.isProtectedFolder(node) || this.isAdmin;
        },

        syncUploadFolderVisibility() {
            const folder = this.flat.find((node) => String(node.id) === String(this.upload.data.category_id));
            if (this.isProtectedFolder(folder)) this.upload.data.visibility = 'public';
            else if (!this.isAdmin) this.upload.data.visibility = 'private';
        },

        canManageContent(item) {
            if (!item || (this.isProtectedFolder(item.category) && !this.isAdmin)) return false;
            return Number(item.user_id) === this.currentUserId || this.isAdmin;
        },

        canUseAsParent(node) {
            return node && (this.isAdmin ? node.user_id === null : Number(node.user_id) === this.currentUserId);
        },

        get eligibleParents() {
            const edited = this.flat.find((node) => node.id === this.categoryModal.editId);
            const excluded = new Set();
            const visit = (node) => {
                excluded.add(node.id);
                (node.children || []).forEach(visit);
            };
            if (edited) visit(edited);
            return this.flat.filter((node) => this.canUseAsParent(node) && !excluded.has(node.id));
        },

        get totalContents() {
            return this.tree.reduce((sum, node) => sum + (node.contents_count || 0), 0);
        },

        get counts() {
            return {
                folders: this.flat.length,
                contents: this.meta.total,
            };
        },

        get childFolders() {
            return this.currentFolder
                ? this.flat.filter((node) => String(node.parent_id) === String(this.currentFolder.id))
                : this.tree;
        },

        goUp() {
            const parent = this.flat.find((node) => node.id === this.currentFolder?.parent_id) || null;
            this.openFolder(parent);
        },

        openFolder(node) {
            this.currentFolder = node;
            this.filters.category_id = node?.id || '';
            this.selected = [];
            this.loadContents(1);
        },

        applyFilters() {
            this.loadContents(1);
        },

        resetFilters() {
            this.filters = { type: '', visibility: '', category_id: '' };
            this.currentFolder = null;
            this.loadContents(1);
        },

        isSelected(id) {
            return this.selected.includes(String(id));
        },

        toggleSelect(id) {
            const key = String(id);

            this.selected = this.selected.includes(key)
                ? this.selected.filter((item) => item !== key)
                : [...this.selected, key];
        },

        get allSelected() {
            return this.contents.length > 0 && this.contents.every((item) => this.isSelected(item.id));
        },

        toggleAll() {
            if (this.allSelected) {
                this.selected = [];
                return;
            }

            this.selected = this.contents.map((item) => String(item.id));
        },

        openUpload(folder = this.currentFolder) {
            if (!this.canWriteToFolder(folder)) {
                notify('هذا فولدر أساسي محمي؛ الأدمن فقط يمكنه رفع محتوى داخله.', 'error');
                return;
            }

            this.stopRecorder();
            this.setUploadPreview(null);
            this.upload.open = true;
            this.upload.file = null;
            this.upload.fileName = '';
            this.upload.dragOver = false;
            this.upload.recording = false;
            this.upload.recorded = false;
            this.upload.data = {
                type: 'text',
                title: '',
                body: '',
                caption: '',
                category_id: folder?.id || '',
                visibility: this.isProtectedFolder(folder) ? 'public' : 'private',
                is_active: true,
                backgroundColor: '#1B4332',
            };
        },

        chooseUploadType(type) {
            this.stopRecorder();
            this.upload.data.type = type;
            this.upload.file = null;
            this.upload.fileName = '';
            this.upload.recorded = false;
            this.setUploadPreview(null);
            const input = document.getElementById('up-file');
            if (input) input.value = '';
        },

        pickFile(event) {
            if (!this.acceptUploadFiles(event.target.files)) event.target.value = '';
        },

        isExternalFileDrag(event) {
            return Array.from(event.dataTransfer?.types || []).includes('Files');
        },

        enterExternalDrag(event) {
            if (this.isExternalFileDrag(event)) this.externalDragActive = true;
        },

        overExternalDrag(event) {
            if (!this.isExternalFileDrag(event)) return;
            event.preventDefault();
            event.dataTransfer.dropEffect = this.canWriteToFolder(this.currentFolder) ? 'copy' : 'none';
            this.externalDragActive = true;
        },

        leaveExternalDrag(event) {
            if (!event.relatedTarget && (event.clientX <= 0 || event.clientY <= 0
                || event.clientX >= window.innerWidth || event.clientY >= window.innerHeight)) {
                this.externalDragActive = false;
            }
        },

        dropExternalFile(event) {
            if (!this.isExternalFileDrag(event)) return;
            event.preventDefault();
            this.externalDragActive = false;
            if (!this.upload.open) this.openUpload();
            if (this.upload.open) this.acceptUploadFiles(event.dataTransfer.files);
        },

        dropUploadFile(event) {
            this.upload.dragOver = false;
            this.externalDragActive = false;
            this.acceptUploadFiles(event.dataTransfer.files);
        },

        fileType(file) {
            const mime = (file.type || '').toLowerCase();
            const ext = file.name.toLowerCase().split('.').pop();
            if (['image/jpeg', 'image/png', 'image/webp'].includes(mime)) return 'image';
            if (['audio/ogg', 'audio/webm', 'audio/mp4', 'audio/x-m4a', 'audio/mpeg'].includes(mime)) return 'audio';
            if (['video/mp4', 'video/quicktime', 'video/webm'].includes(mime)) return 'video';
            if (!mime || mime === 'application/octet-stream') {
                if (['jpg', 'jpeg', 'png', 'webp'].includes(ext)) return 'image';
                if (['ogg', 'm4a', 'mp3'].includes(ext)) return 'audio';
                if (['mp4', 'mov', 'webm'].includes(ext)) return 'video';
            }
            return null;
        },

        acceptUploadFiles(files) {
            if (!files?.length) return false;
            if (files.length !== 1) {
                notify('اختر ملفًا واحدًا في كل مرة لإضافة بياناته وكابشنه.', 'error');
                return false;
            }
            const file = files[0];
            const type = this.fileType(file);
            if (!type) {
                notify('الصيغ المدعومة: JPG وPNG وWebP للصور، MP4 وMOV وWebM للفيديو، وOGG وM4A وMP3 للصوت.', 'error');
                return false;
            }
            const limit = type === 'video' ? 100 : 10;
            if (file.size > limit * 1024 * 1024) {
                notify(`الحد الأقصى لملف ${type === 'video' ? 'الفيديو' : 'الصورة أو الصوت'} ${limit} ميجابايت.`, 'error');
                return false;
            }
            this.stopRecorder();
            this.upload.file = file;
            this.upload.fileName = file.name;
            this.upload.recorded = false;
            this.upload.data.type = type;
            this.upload.data.body = '';
            this.setUploadPreview(file);
            return true;
        },

        setUploadPreview(file) {
            if (this.upload.previewUrl) URL.revokeObjectURL(this.upload.previewUrl);
            this.upload.previewUrl = file ? URL.createObjectURL(file) : '';
        },

        async startRecording() {
            this.stopRecorder();
            this.recorder = new VoiceRecorder((file) => this.finishRecording(file));
            try {
                await this.recorder.start();
                this.upload.recording = true;
                this.upload.file = null;
                this.upload.fileName = '';
                this.setUploadPreview(null);
            } catch (error) { notify(error.message, 'error'); }
        },

        async finishRecording(file = null) {
            try {
                const recorded = file || await this.recorder.stop();
                this.upload.file = recorded;
                this.upload.fileName = recorded.name;
                this.upload.recorded = true;
                this.upload.data.type = 'audio';
                this.setUploadPreview(recorded);
            } catch (error) { notify(error.message, 'error'); }
            finally { this.upload.recording = false; this.recorder = null; }
        },

        stopRecorder() {
            this.recorder?.cancel();
            this.recorder = null;
            this.upload.recording = false;
        },

        closeUpload() {
            this.stopRecorder();
            this.setUploadPreview(null);
            this.upload.open = false;
            this.upload.dragOver = false;
        },

        async saveContent() {
            const data = this.upload.data;

            const selectedFolder = this.flat.find((node) => String(node.id) === String(data.category_id));
            if (!this.canWriteToFolder(selectedFolder)) {
                notify('لا يمكن رفع المحتوى داخل الفولدرات الأساسية إلا بواسطة الأدمن.', 'error');
                return;
            }

            if (data.type === 'text' && !data.body.trim()) {
                notify('اكتب نص المحتوى أولاً.', 'error');
                return;
            }

            if (data.type !== 'text' && !this.upload.file) {
                notify('ارفع ملفًا أو سجل صوتًا أولاً.', 'error');
                return;
            }

            this.upload.busy = true;

            try {
                const form = new FormData();
                form.set('type', data.type);
                form.set('visibility', data.visibility);
                form.set('is_active', data.is_active ? '1' : '0');

                if (data.title) form.set('title', data.title);
                if (data.body) form.set('body', data.body);
                if (data.caption) form.set('caption', data.caption);
                if (data.category_id) form.set('category_id', data.category_id);
                if (this.upload.file) form.set('file', this.upload.file);
                if (data.type === 'audio') form.set('metadata[backgroundColor]', data.backgroundColor);
                if (data.type === 'audio' && this.upload.recorded) form.set('recorded', '1');

                await api('/status-contents', { method: 'POST', form, timeout: 130000 });
                notify('تم حفظ المحتوى في المكتبة.');
                this.closeUpload();
                await this.loadTree();
                await this.loadContents(this.meta.current);
            } catch (error) {
                notify(error.message, 'error');
            } finally {
                this.upload.busy = false;
            }
        },

        async removeContent(item) {
            const confirmed = await this.$store.confirm.ask({
                title: 'حذف المحتوى',
                message: 'سيتم حذف هذا العنصر من المكتبة نهائيًا.',
                confirmLabel: 'حذف',
            });

            if (!confirmed) {
                return;
            }

            try {
                await api.delete(`/status-contents/${item.id}`);
                notify('تم حذف المحتوى.');
                await this.loadTree();
                await this.loadContents(this.meta.current);
            } catch (error) {
                notify(error.message, 'error');
            }
        },

        openCategoryModal(node = null) {
            this.categoryModal.open = true;
            this.categoryModal.editId = node?.id || null;
            this.categoryModal.data = node
                ? { name: node.name, parent_id: node.parent_id || '', is_active: node.is_active }
                : { name: '', parent_id: this.canUseAsParent(this.currentFolder) ? this.currentFolder.id : '', is_active: true };
        },

        async saveCategory() {
            if (!this.categoryModal.data.name.trim()) {
                notify('اكتب اسم التصنيف.', 'error');
                return;
            }

            this.categoryModal.busy = true;

            try {
                const data = {
                    name: this.categoryModal.data.name.trim(),
                    parent_id: this.categoryModal.data.parent_id || null,
                    is_active: this.categoryModal.data.is_active,
                };
                if (this.categoryModal.editId) {
                    await api.patch(`/status-categories/${this.categoryModal.editId}`, data);
                    notify('تم تعديل الفولدر.');
                } else {
                    await api.post('/status-categories', data);
                    notify('تم إنشاء الفولدر.');
                }
                this.categoryModal.open = false;
                await this.loadTree();
            } catch (error) {
                notify(error.message, 'error');
            } finally {
                this.categoryModal.busy = false;
            }
        },

        async removeCategory(node) {
            if (!this.canManageFolder(node)) return;
            if (!await this.$store.confirm.ask({
                title: 'حذف الفولدر',
                message: `سيُحذف «${node.name}». انقل محتواه والفولدرات الفرعية والجداول المرتبطة به أولاً.`,
                confirmLabel: 'حذف الفولدر',
            })) return;

            try {
                await api.delete(`/status-categories/${node.id}`);
                notify('تم حذف الفولدر.');
                await this.loadTree();
                await this.loadContents(1);
            } catch (error) { notify(error.message, 'error'); }
        },

        startFolderDrag(event, node) {
            if (!this.canManageFolder(node)) return;
            this.dragging = { type: 'folder', id: node.id, user_id: node.user_id };
            event.dataTransfer.effectAllowed = 'move';
            event.dataTransfer.setData('application/x-wha-library-item', String(node.id));
        },

        startContentDrag(event, item) {
            if (!this.canManageContent(item)) return;
            const ids = this.isSelected(item.id)
                ? this.contents.filter((entry) => this.isSelected(entry.id) && this.canManageContent(entry)).map((entry) => entry.id)
                : [item.id];
            this.dragging = { type: 'content', ids };
            event.dataTransfer.effectAllowed = 'move';
            event.dataTransfer.setData('application/x-wha-library-item', String(item.id));
        },

        canDropOn(node) {
            if (!this.dragging) return false;
            if (!node) return true;
            if (this.dragging.type === 'content') return this.canWriteToFolder(node);
            if (this.dragging.user_id !== node.user_id) return false;
            if (this.dragging.id === node.id) return false;
            let parent = node;
            while (parent) {
                if (parent.id === this.dragging.id) return false;
                parent = this.flat.find((entry) => entry.id === parent.parent_id);
            }
            return true;
        },

        dragOver(event, node) {
            event.preventDefault();
            if (this.isExternalFileDrag(event)) {
                event.dataTransfer.dropEffect = this.canWriteToFolder(node) ? 'copy' : 'none';
                this.dropTarget = this.canWriteToFolder(node) ? (node ? String(node.id) : 'root') : '';
                return;
            }
            if (!this.canDropOn(node)) {
                event.dataTransfer.dropEffect = 'none';
                return;
            }
            event.dataTransfer.dropEffect = 'move';
            this.dropTarget = node ? String(node.id) : 'root';
        },

        dragLeave(event) {
            if (!event.currentTarget.contains(event.relatedTarget)) this.dropTarget = '';
        },

        endDrag() {
            this.dragging = null;
            this.dropTarget = '';
        },

        async dropOn(event, node) {
            event.preventDefault();
            if (this.isExternalFileDrag(event)) {
                event.stopPropagation();
                this.dropTarget = '';
                this.externalDragActive = false;
                this.openUpload(node);
                if (this.upload.open) this.acceptUploadFiles(event.dataTransfer.files);
                return;
            }
            if (!this.canDropOn(node)) return;
            const item = this.dragging;
            this.endDrag();
            try {
                if (item.type === 'folder') {
                    await api.patch(`/status-categories/${item.id}`, { parent_id: node?.id || null });
                } else {
                    for (const id of item.ids) {
                        await api.patch(`/status-contents/${id}`, { category_id: node?.id || null });
                    }
                    this.selected = [];
                }
                notify('تم نقل العنصر.');
            } catch (error) { notify(error.message, 'error'); }
            finally {
                await this.loadTree();
                await this.loadContents(1);
            }
        },

        openVideoCaption(item) {
            if (item.type !== 'video' || !this.canManageContent(item)) return;
            this.captionModal = { open: true, busy: false, id: item.id, value: item.caption || '' };
        },

        async saveVideoCaption() {
            if (this.captionModal.busy || !this.captionModal.open) return;
            this.captionModal.busy = true;
            try {
                const value = this.captionModal.value.trim();
                const payload = await api.patch(`/status-contents/${this.captionModal.id}`, { caption: value || null });
                const item = this.contents.find((content) => content.id === this.captionModal.id);
                if (item) item.caption = payload.content.caption;
                this.captionModal.open = false;
                notify('تم حفظ كابشن الفيديو.');
            } catch (error) { notify(error.message, 'error'); }
            finally { this.captionModal.busy = false; }
        },

        openMoveModal() {
            if (!this.movableSelectedIds.length) {
                notify('حدد ملفًا تملكه لنقله.', 'error');
                return;
            }
            this.moveModal = { open: true, busy: false, target_id: this.currentFolder?.id || '' };
        },

        get movableSelectedIds() {
            return this.contents.filter((item) => this.isSelected(item.id) && this.canManageContent(item))
                .map((item) => item.id);
        },

        get writableFolders() {
            return this.flat.filter((folder) => this.canWriteToFolder(folder));
        },

        async moveSelected() {
            const ids = this.movableSelectedIds;
            if (!ids.length) return;
            this.moveModal.busy = true;
            try {
                for (const id of ids) {
                    await api.patch(`/status-contents/${id}`, { category_id: this.moveModal.target_id || null });
                }
                this.moveModal.open = false;
                this.selected = [];
                notify('تم نقل الملفات.');
            } catch (error) { notify(error.message, 'error'); }
            finally {
                this.moveModal.busy = false;
                await this.loadTree();
                await this.loadContents(1);
            }
        },

        scheduleSelected() {
            if (!this.selected.length) {
                notify('حدد محتوى واحدًا على الأقل.', 'error');
                return;
            }

            if (!this.currentFolder) {
                notify('افتح فولدرًا أولاً ثم اختر الحالات التي تريد جدولتها.', 'error');
                return;
            }

            localStorage.setItem(PENDING_KEY, JSON.stringify({
                category_id: this.currentFolder?.id || null,
                content_ids: this.selected.map((value) => Number(value)),
            }));

            window.location.href = '/scheduled-statuses';
        },

        scheduleFolder() {
            if (!this.currentFolder) {
                notify('اختر فولدرًا أولاً.', 'error');
                return;
            }

            localStorage.setItem(PENDING_KEY, JSON.stringify({
                category_id: this.currentFolder.id,
                content_ids: [],
            }));

            window.location.href = '/scheduled-statuses';
        },

        goToPage(page) {
            if (page < 1 || page > this.meta.last) {
                return;
            }

            this.loadContents(page);
        },

        typeLabel,
        formatDate,

        get pages() {
            const result = [];
            const last = Math.min(this.meta.last, 9);

            for (let index = 1; index <= last; index += 1) {
                result.push(index);
            }

            return result;
        },
    };
}
