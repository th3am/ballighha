import api from '../lib/api';
import { notify } from '../lib/toast';
import { formatDate, formatTime, prettyPhone, statusLabel, statusTone, timeAgo, typeLabel } from '../lib/format';
import { withSessionInfo } from '../lib/session-info';

export default function dashboardPage() {
    return {
        loading: true,
        sessions: [],
        published: [],
        posts: [],
        schedules: [],
        contentTotal: 0,

        async init() {
            this.onSessionUpdated = () => this.load();
            window.addEventListener('wha:session-updated', this.onSessionUpdated);
            await this.load();
        },

        destroy() {
            window.removeEventListener('wha:session-updated', this.onSessionUpdated);
        },

        async load() {
            this.loading = true;

            const [sessions, published, posts, schedules, contents] = await Promise.all([
                api.get('/whatsapp-sessions').catch(() => ({ sessions: [] })),
                api.get('/status-posts/published', { per_page: 100 }).catch(() => ({ data: [] })),
                api.get('/status-posts', { per_page: 50 }).catch(() => ({ data: [] })),
                api.get('/status-schedules').catch(() => ({ schedules: [] })),
                api.get('/status-contents', { per_page: 1 }).catch(() => ({ total: 0 })),
            ]);

            this.sessions = sessions?.sessions || [];
            const current = this.sessions;
            withSessionInfo(current).then((enriched) => {
                if (this.sessions === current) this.sessions = enriched;
            });
            this.published = published?.data || [];
            this.posts = posts?.data || [];
            this.schedules = schedules?.schedules || [];
            this.contentTotal = contents?.total || 0;
            this.loading = false;
        },

        get connected() {
            return this.sessions.filter((session) => session.status === 'ready');
        },

        get waitingCount() {
            return this.sessions.filter((session) => ['created', 'starting', 'qr', 'pairing', 'loading'].includes(session.status)).length;
        },

        get offlineCount() {
            return Math.max(this.sessions.length - this.connected.length - this.waitingCount, 0);
        },

        get pendingPosts() {
            return this.posts.filter((post) => ['pending', 'processing'].includes(post.status));
        },

        get metrics() {
            return [
                {
                    key: 'connected',
                    label: 'الأرقام المتصلة',
                    value: this.connected.length,
                    caption: `${this.sessions.length} رقم مسجل`,
                    icon: 'whatsapp',
                    tone: 'green',
                    href: '/whatsapp-numbers',
                },
                {
                    key: 'scheduled',
                    label: 'الحالات المجدولة',
                    value: this.schedules.length,
                    caption: `${this.activeRulesCount} قاعدة نشر`,
                    icon: 'calendar-clock',
                    tone: 'green',
                    href: '/scheduled-statuses',
                },
                {
                    key: 'published',
                    label: 'الحالات المنشورة',
                    value: this.published.length,
                    caption: `${this.weekPublished} هذا الأسبوع`,
                    icon: 'send',
                    tone: 'green',
                    href: '/status-history',
                },
                {
                    key: 'waiting',
                    label: 'في الانتظار',
                    value: this.pendingPosts.length,
                    caption: 'بانتظار التنفيذ',
                    icon: 'clock',
                    tone: 'amber',
                    href: '/scheduled-statuses',
                },
            ];
        },

        get activeRulesCount() {
            return this.schedules.reduce((total, schedule) => total + (schedule.rules?.length || 0), 0);
        },

        get weekPublished() {
            const weekAgo = Date.now() - 7 * 24 * 60 * 60 * 1000;

            return this.published.filter((post) => {
                const stamp = new Date(post.published_at || post.scheduled_for || 0).getTime();
                return stamp >= weekAgo;
            }).length;
        },

        get contentTotalCount() {
            return this.contentTotal;
        },

        get upcoming() {
            return [...this.posts]
                .filter((post) => ['pending', 'processing'].includes(post.status))
                .sort((a, b) => new Date(a.scheduled_for) - new Date(b.scheduled_for))
                .slice(0, 6);
        },

        get recentSessions() {
            return this.sessions.slice(0, 3);
        },

        get dailySeries() {
            const days = 14;
            const buckets = [];
            const today = new Date();
            today.setHours(0, 0, 0, 0);

            for (let index = days - 1; index >= 0; index -= 1) {
                const day = new Date(today);
                day.setDate(day.getDate() - index);
                buckets.push({ date: day, value: 0 });
            }

            this.published.forEach((post) => {
                const stamp = new Date(post.published_at || post.scheduled_for || 0);
                if (Number.isNaN(stamp.getTime())) {
                    return;
                }
                stamp.setHours(0, 0, 0, 0);
                const bucket = buckets.find((item) => item.date.getTime() === stamp.getTime());
                if (bucket) {
                    bucket.value += 1;
                }
            });

            return buckets;
        },

        get chart() {
            const series = this.dailySeries;
            const width = 340;
            const height = 150;
            const padX = 10;
            const padY = 14;
            const max = Math.max(...series.map((item) => item.value), 1);
            const step = series.length > 1 ? (width - padX * 2) / (series.length - 1) : 0;

            const points = series.map((item, index) => ({
                x: padX + index * step,
                y: height - padY - (item.value / max) * (height - padY * 2),
                value: item.value,
                label: `${item.date.getDate()}/${item.date.getMonth() + 1}`,
            }));

            const line = points
                .map((point, index) => {
                    if (index === 0) {
                        return `M ${point.x.toFixed(1)} ${point.y.toFixed(1)}`;
                    }

                    const previous = points[index - 1];
                    const midX = ((previous.x + point.x) / 2).toFixed(1);

                    return `C ${midX} ${previous.y.toFixed(1)} ${midX} ${point.y.toFixed(1)} ${point.x.toFixed(1)} ${point.y.toFixed(1)}`;
                })
                .join(' ');

            const area = `${line} L ${points[points.length - 1].x.toFixed(1)} ${height} L ${points[0].x.toFixed(1)} ${height} Z`;

            return { points, line, area, width, height, total: series.reduce((sum, item) => sum + item.value, 0) };
        },

        get typeBreakdown() {
            const counts = { text: 0, image: 0, video: 0 };

            this.published.forEach((post) => {
                if (counts[post.type] !== undefined) {
                    counts[post.type] += 1;
                }
            });

            const total = Object.values(counts).reduce((sum, value) => sum + value, 0) || 1;
            const palette = { text: '#8CAF9B', video: '#D2BA94', image: '#9A5F5F' };

            let offset = 0;
            const segments = Object.entries(counts).map(([type, value]) => {
                const percent = Math.round((value / total) * 100);
                const segment = {
                    type,
                    label: typeLabel(type),
                    value,
                    percent,
                    color: palette[type],
                    start: offset,
                    end: offset + (value / total) * 100,
                };
                offset += (value / total) * 100;
                return segment;
            });

            const gradient = segments
                .filter((segment) => segment.value > 0)
                .map((segment) => `${segment.color} ${segment.start.toFixed(1)}% ${segment.end.toFixed(1)}%`)
                .join(', ');

            return { segments, gradient: gradient || '#EAF2ED 0% 100%', total };
        },

        statusLabel,
        statusTone,
        formatDate,
        formatTime,
        timeAgo,
        prettyPhone,

        async refresh() {
            await this.load();
            notify('تم تحديث لوحة التحكم.');
        },
    };
}
