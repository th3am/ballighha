import api from '../lib/api';
import { notify } from '../lib/toast';
import { formatDate, formatDateTime, formatTime, prettyPhone, statusLabel, statusTone, sessionLabel, typeLabel } from '../lib/format';

export default function historyPage() {
    return {
        loading: true,
        posts: [],
        meta: { current: 1, last: 1, total: 0 },
        sessions: [],
        schedules: [],
        filters: {
            status: '',
            whatsapp_session_id: '',
            schedule_id: '',
            from: '',
            to: '',
        },
        page: 1,
        detail: null,
        detailOpen: false,
        showFilters: false,
        search: '',

        async init() {
            const [sessions, schedules] = await Promise.all([
                api.get('/whatsapp-sessions').catch(() => ({ sessions: [] })),
                api.get('/status-schedules').catch(() => ({ schedules: [] })),
            ]);

            this.sessions = sessions?.sessions || [];
            this.schedules = schedules?.schedules || [];
            await this.load();
        },

        async load(page = 1) {
            this.loading = true;
            this.page = page;

            try {
                const payload = await api.get('/status-posts', {
                    page,
                    per_page: 15,
                    ...this.filters,
                });

                this.posts = payload?.data || [];
                this.meta = {
                    current: payload?.current_page || 1,
                    last: payload?.last_page || 1,
                    total: payload?.total || this.posts.length,
                };
            } catch (error) {
                notify(error.message, 'error');
            } finally {
                this.loading = false;
            }
        },

        applyFilters() {
            this.load(1);
        },

        get filteredPosts() {
            const term = this.search.trim().toLowerCase();

            if (!term) {
                return this.posts;
            }

            return this.posts.filter((post) => {
                const haystack = [
                    prettyPhone(post.whatsapp_session?.whatsapp_number),
                    post.whatsapp_session?.whatsapp_number,
                    typeLabel(post.type),
                    statusLabel(post.status),
                    post.schedule?.name,
                    post.content?.title,
                ].filter(Boolean).join(' ').toLowerCase();

                return haystack.includes(term);
            });
        },

        resetFilters() {
            this.filters = { status: '', whatsapp_session_id: '', schedule_id: '', from: '', to: '' };
            this.load(1);
        },

        openDetail(post) {
            this.detail = post;
            this.detailOpen = true;
        },

        get pages() {
            const last = this.meta?.last || 1;
            const current = this.meta?.current || 1;
            const result = [];

            for (let index = 1; index <= Math.min(last, 7); index += 1) {
                result.push(index);
            }

            if (current > 4 && last > 7) {
                return [1, 2, 3, '…', current - 1, current, current + 1, '…', last].filter((value, index, array) => array.indexOf(value) === index && value !== '…' || value === '…');
            }

            return result;
        },

        statusLabel,
        statusTone,
        typeLabel,
        formatDate,
        formatDateTime,
        formatTime,
        prettyPhone,
        sessionLabel,

        json(value) {
            return JSON.stringify(value, null, 2);
        },
    };
}
