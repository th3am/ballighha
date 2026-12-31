import Alpine from 'alpinejs';
import { installMobileNavigation } from './lib/navigation';
import { pushStore, disablePushForLogout } from './lib/push';

import api, { clearToken, token } from './lib/api';
import { notify, toastStore } from './lib/toast';
import { confirmStore } from './lib/ui';

import authPage from './pages/auth';
import dashboardPage from './pages/dashboard';
import currentStatusesPage from './pages/current-statuses';
import historyPage from './pages/history';
import libraryPage from './pages/library';
import hadithStudioPage from './pages/hadith-studio';
import numbersPage from './pages/numbers';
import schedulesPage from './pages/schedules';
import sendPage from './pages/send';
import settingsPage from './pages/settings';

function authStore() {
    return {
        user: null,
        loaded: false,

        async load(force = false) {
            if (this.loaded && !force) {
                return this.user;
            }

            const payload = await api.get('/auth/me');
            this.user = payload?.user || null;
            this.loaded = true;

            return this.user;
        },

        get isAdmin() {
            return Boolean(this.user?.is_admin || this.user?.role === 'admin');
        },

        get displayName() {
            return this.user?.name || 'المستخدم';
        },

        async logout() {
            await disablePushForLogout().catch(() => {});
            try {
                await api.post('/auth/logout');
            } catch {
                // ignore network/logout errors, the local token is cleared anyway
            }

            clearToken();
            window.location.href = '/login';
        },
    };
}

function themeStore() {
    return {
        mode: document.documentElement.classList.contains('dark') ? 'dark' : 'light',

        set(mode) {
            this.mode = mode === 'dark' ? 'dark' : 'light';
            document.documentElement.classList.toggle('dark', this.mode === 'dark');
            const themeColor = document.querySelector('meta[name="theme-color"]');
            if (themeColor) {
                themeColor.content = this.mode === 'dark' ? '#101916' : themeColor.dataset.lightColor;
            }
            try { localStorage.setItem('wha_story_theme', this.mode); } catch (error) { /* Storage is optional. */ }
        },

        toggle() {
            this.set(this.mode === 'dark' ? 'light' : 'dark');
        },
    };
}

function linkerStore() {
    return {
        open: false,
        mode: 'qr',
        session: null,
        loading: false,
        error: '',
        qrSrc: '',
        qrSvg: '',
        qrRaw: null,
        pairCode: '',
        pairHint: '',
        phone: '',

        // QR polling state. The rhythm is driven by a fixed setInterval, so requests
        // start every 3s no matter how long the server takes to answer.
        pollInterval: 3000,
        pollTimeout: 15000,
        refreshInterval: 20000,
        maxAttempts: 40,
        maxConcurrent: 3,
        attempt: 0,
        statusText: '',
        statusKey: '',
        linked: false,
        inFlight: 0,
        requestId: 0,
        lastHandledId: 0,
        countdown: 0,
        nextAt: 0,
        pollTimer: null,
        timer: null,
        ticker: null,

        openQr(session) {
            this.session = session;
            this.mode = 'qr';
            this.open = true;
            this.linked = false;
            this.qrRaw = null;
            this.qrSrc = '';
            this.qrSvg = '';
            this.startPolling();
        },

        openPair(session) {
            this.stopPolling();
            this.session = session;
            this.mode = 'pair';
            this.open = true;
            this.error = '';
            this.pairCode = '';
            this.pairHint = '';
            this.phone = session?.whatsapp_number || '';
        },

        setMode(mode) {
            if (mode === this.mode) {
                return;
            }

            this.mode = mode;

            if (mode === 'pair') {
                this.stopPolling();
                return;
            }

            if (!this.qrSrc && !this.qrSvg && !this.linked) {
                this.startPolling();
            }
        },

        close() {
            this.stopPolling();
            this.open = false;
            this.loading = false;
        },

        startPolling() {
            this.stopPolling();
            this.attempt = 0;
            this.requestId = 0;
            this.lastHandledId = 0;
            this.error = '';
            this.loading = true;
            this.linked = false;
            this.statusText = 'جاري تجهيز رمز QR…';
            this.statusKey = 'starting';
            this.startTicker();

            // Immediate request, then a hard 3s tick.
            this.fireQr();
            this.nextAt = Date.now() + this.pollInterval;
            this.pollTimer = window.setInterval(() => this.fireQr(), this.pollInterval);
        },

        clearPollTimer() {
            if (this.pollTimer) {
                window.clearInterval(this.pollTimer);
                this.pollTimer = null;
            }
        },

        clearRefreshTimer() {
            if (this.timer) {
                window.clearTimeout(this.timer);
                this.timer = null;
            }
        },

        startTicker() {
            this.stopTicker();
            this.ticker = window.setInterval(() => {
                this.countdown = this.nextAt ? Math.max(0, Math.ceil((this.nextAt - Date.now()) / 1000)) : 0;
            }, 250);
        },

        stopTicker() {
            if (this.ticker) {
                window.clearInterval(this.ticker);
                this.ticker = null;
            }
        },

        stopPolling() {
            this.clearPollTimer();
            this.clearRefreshTimer();
            this.stopTicker();
            this.inFlight = 0;
            this.nextAt = 0;
            this.countdown = 0;
        },

        get pollLabel() {
            if (this.inFlight > 0) {
                return `جارٍ التحقق من الرمز… (محاولة ${this.attempt} من ${this.maxAttempts})`;
            }

            return `التحديث التالي خلال ${Math.max(0, this.countdown)} ث — محاولة ${this.attempt} من ${this.maxAttempts}`;
        },

        qrStatusText(status) {
            const labels = {
                created: 'جاري إنشاء الجلسة على خدمة واتساب…',
                starting: 'جاري تشغيل الجلسة…',
                initializing: 'جاري تهيئة الجلسة… قد تستغرق بعض الثواني',
                loading: 'جاري تحميل بيانات واتساب…',
                qr: 'بانتظار تجهيز رمز QR…',
                pairing: 'بانتظار إدخال كود الربط على هاتفك…',
                authenticated: 'تم التحقق من الجهاز…',
                online: 'الرقم متصل الآن…',
                ready: 'الرقم متصل بالفعل',
                disconnected: 'الجلسة غير متصلة، جاري إعادة التشغيل…',
                failed: 'تعذر تشغيل الجلسة',
            };

            return labels[String(status || '').toLowerCase()] || 'جاري تجهيز رمز QR…';
        },

        extractQr(payload) {
            const candidates = [
                payload?.qrDataUrl,
                payload?.qr,
                payload?.qrCode,
                payload?.dataUrl,
                payload?.image,
                payload?.svg,
                payload?.data?.qr,
                payload?.data?.qrCode,
                payload?.data?.base64,
                payload?.base64,
            ];

            for (const candidate of candidates) {
                if (!candidate) {
                    continue;
                }

                if (typeof candidate === 'string') {
                    if (candidate.startsWith('data:image')) {
                        return { src: candidate };
                    }

                    if (candidate.trim().startsWith('<svg')) {
                        return { svg: candidate };
                    }

                    if (candidate.length > 100) {
                        return { src: `data:image/png;base64,${candidate}` };
                    }

                    continue;
                }

                if (typeof candidate === 'object') {
                    if (typeof candidate.dataUrl === 'string' && candidate.dataUrl) {
                        return { src: candidate.dataUrl };
                    }

                    if (typeof candidate.base64 === 'string' && candidate.base64) {
                        return { src: `data:image/png;base64,${candidate.base64}` };
                    }

                    if (typeof candidate.svg === 'string' && candidate.svg) {
                        return { svg: candidate.svg };
                    }
                }
            }

            return null;
        },

        /** One poll tick. Called immediately and then every `pollInterval` ms. */
        fireQr() {
            if (!this.open || this.mode !== 'qr' || !this.session) {
                this.stopPolling();
                return;
            }

            this.nextAt = Date.now() + this.pollInterval;

            if (this.attempt >= this.maxAttempts) {
                this.fail('لم يظهر رمز QR بعد فترة انتظار طويلة. أعد المحاولة، أو اربط الرقم بكود الربط.');
                return;
            }

            // If the gateway is very slow, do not stack an unbounded number of calls.
            if (this.inFlight >= this.maxConcurrent) {
                return;
            }

            this.attempt += 1;
            this.inFlight += 1;
            this.loading = this.qrSrc === '' && this.qrSvg === '';

            const requestId = ++this.requestId;

            api.get(`/whatsapp-sessions/${this.session.id}/qr?attempts=1`, undefined, { timeout: this.pollTimeout })
                .then((payload) => {
                    if (requestId < this.lastHandledId) {
                        return;
                    }

                    this.lastHandledId = requestId;
                    const qr = this.extractQr(payload);

                    if (qr) {
                        this.showQr(qr);
                        return;
                    }

                    this.qrRaw = payload || null;
                    const status = payload?.session?.status || '';
                    this.statusKey = status || 'qr';
                    this.statusText = this.qrStatusText(status);
                    this.error = '';
                    this.loading = this.qrSrc === '' && this.qrSvg === '';
                })
                .catch((error) => {
                    if (requestId < this.lastHandledId) {
                        return;
                    }

                    this.lastHandledId = requestId;

                    if (error.status === 409) {
                        this.markLinked();
                        return;
                    }

                    const markup = typeof error.payload === 'string' && /<html|<!doctype/i.test(error.payload);

                    if (!error.status || error.status >= 500 || markup) {
                        if (markup || error.status >= 500) {
                            this.statusText = 'خدمة واتساب لا تستجيب حاليًا… إعادة المحاولة';
                        } else if (!this.statusText) {
                            this.statusText = 'بانتظار استجابة خدمة واتساب…';
                        }

                        this.loading = this.qrSrc === '' && this.qrSvg === '';
                        return;
                    }

                    this.fail(error.message || 'تعذر تحميل رمز QR.');
                })
                .finally(() => {
                    this.inFlight = Math.max(0, this.inFlight - 1);
                });
        },

        showQr(qr) {
            if (qr.src) {
                this.qrSrc = qr.src;
                this.qrSvg = '';
            } else {
                this.qrSvg = qr.svg;
                this.qrSrc = '';
            }

            this.qrRaw = null;
            this.error = '';
            this.loading = false;
            this.linked = false;
            this.attempt = 0;
            this.statusText = '';
            this.statusKey = 'qr';

            this.clearPollTimer();
            this.stopTicker();
            this.nextAt = 0;
            this.countdown = 0;
            this.scheduleRefresh();
        },

        scheduleRefresh() {
            this.clearRefreshTimer();

            if (!this.open) {
                return;
            }

            this.timer = window.setTimeout(() => this.refreshQr(), this.refreshInterval);
        },

        async refreshQr() {
            if (!this.open || this.mode !== 'qr' || !this.session) {
                return;
            }

            try {
                const payload = await api.get(`/whatsapp-sessions/${this.session.id}/qr?attempts=1`, undefined, { timeout: this.pollTimeout });
                const qr = this.extractQr(payload);

                if (qr) {
                    this.showQr(qr);
                    return;
                }
            } catch (error) {
                if (error.status === 409) {
                    this.markLinked();
                    return;
                }
            }

            this.scheduleRefresh();
        },

        markLinked() {
            this.linked = true;
            this.loading = false;
            this.error = '';
            this.statusText = 'تم ربط الرقم بالفعل.';
            this.stopPolling();
            notify('تم ربط الرقم بنجاح.');
            window.dispatchEvent(new CustomEvent('wha:session-updated'));
        },

        fail(message) {
            this.loading = false;
            this.statusText = '';
            this.error = message;
            this.stopPolling();
        },

        async requestPair() {
            if (!this.session) {
                return;
            }

            this.loading = true;
            this.error = '';
            this.pairCode = '';

            try {
                const payload = await api(`/whatsapp-sessions/${this.session.id}/pairing-code`, {
                    method: 'POST',
                    timeout: 25000,
                    body: {
                        phoneNumber: this.phone || undefined,
                    },
                });

                const code = payload?.code || payload?.pairingCode || payload?.pairCode || payload?.data?.code;

                if (code) {
                    this.pairCode = String(code);
                } else {
                    this.pairHint = payload?.message || 'لم يصل كود الربط، أعد المحاولة.';
                    this.error = this.pairHint;
                }
            } catch (error) {
                this.error = error.message;
            } finally {
                this.loading = false;
            }
        },

        async copy(value) {
            try {
                await navigator.clipboard.writeText(value);
                notify('تم النسخ.');
            } catch {
                notify('تعذر النسخ تلقائيًا.', 'error');
            }
        },
    };
}

function appShell() {
    return {
        sidebarOpen: false,

        async boot() {
            if (!token()) {
                window.location.replace('/login');
                return;
            }

            try {
                await Alpine.store('auth').load();
                void Alpine.store('push').sync();
            } catch (error) {
                if (error.status === 401) {
                    return;
                }

                notify(error.message, 'error');
            }
        },
    };
}

window.Alpine = Alpine;

Alpine.store('toast', toastStore());
Alpine.store('confirm', confirmStore());
Alpine.store('auth', authStore());
Alpine.store('push', pushStore());
Alpine.store('theme', themeStore());
Alpine.store('linker', linkerStore());

Alpine.data('appShell', appShell);
Alpine.data('authPage', authPage);
Alpine.data('dashboardPage', dashboardPage);
Alpine.data('currentStatusesPage', currentStatusesPage);
Alpine.data('numbersPage', numbersPage);
Alpine.data('sendPage', sendPage);
Alpine.data('schedulesPage', schedulesPage);
Alpine.data('libraryPage', libraryPage);
Alpine.data('hadithStudioPage', hadithStudioPage);
Alpine.data('historyPage', historyPage);
Alpine.data('settingsPage', settingsPage);

installMobileNavigation(document.querySelector('[data-mobile-navigation]'));
Alpine.start();
