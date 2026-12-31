@extends('layouts.app')

@section('title', 'الإعدادات')
@section('page', 'settings')

@section('content')
    <div x-data="settingsPage()" class="space-y-6">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="text-3xl font-bold text-ink-900">الإعدادات</h1>
                <p class="mt-1 text-sm text-ink-400">إدارة حسابك، توكن الجلسة، وخيارات الأمان.</p>
            </div>

            <button type="button" class="btn btn-danger btn-sm" @click="logout()">
                <x-icon name="logout" class="h-4 w-4" />
                تسجيل الخروج
            </button>
        </div>

        <div class="grid items-start gap-6 lg:grid-cols-2">
            {{-- Profile --}}
            <section class="card card-pad">
                <div class="flex items-center gap-4">
                    <div class="grid h-16 w-16 place-items-center rounded-full bg-brand-50 text-brand-600">
                        <x-icon name="user-circle" class="h-8 w-8" />
                    </div>
                    <div class="min-w-0">
                        <h2 class="truncate text-xl font-bold text-ink-900" x-text="$store.auth.user?.name || '—'"></h2>
                        <p class="mt-1 truncate text-sm text-ink-400" x-text="$store.auth.user?.email || '—'"></p>
                        <span class="badge badge-green mt-2" x-text="role"></span>
                    </div>
                </div>

                <dl class="mt-6 grid grid-cols-2 gap-3">
                    <div class="rounded-shelf bg-shell p-4">
                        <dt class="text-xs text-ink-400">أرقام الواتساب</dt>
                        <dd class="stat-value mt-1 text-2xl" x-text="stats.sessions"></dd>
                    </div>
                    <div class="rounded-shelf bg-shell p-4">
                        <dt class="text-xs text-ink-400">جداول النشر</dt>
                        <dd class="stat-value mt-1 text-2xl" x-text="stats.schedules"></dd>
                    </div>
                </dl>

                <div class="mt-5 flex flex-wrap gap-2">
                    <a href="/whatsapp-numbers" class="btn btn-outline btn-sm">إدارة الأرقام</a>
                    <a href="/content-library" class="btn btn-outline btn-sm">مكتبة المحتوى</a>
                </div>

                <form class="mt-6 border-t border-line pt-5" @submit.prevent="saveTimezone()">
                    <label class="label" for="settings-timezone">المنطقة الزمنية للنشر</label>
                    <div class="flex flex-wrap gap-2">
                        <input id="settings-timezone" class="input min-w-0 flex-1" list="settings-timezones" dir="ltr" x-model="timezone" required>
                        <button type="button" class="btn btn-outline btn-sm" @click="detectTimezone()" title="اكتشاف المنطقة الزمنية من جهازك">تلقائي</button>
                        <button type="submit" class="btn btn-primary btn-sm" :disabled="timezoneBusy" x-text="timezoneBusy ? 'جارٍ الحفظ…' : 'حفظ'"></button>
                    </div>
                    <datalist id="settings-timezones">
                        <template x-for="zone in timezoneChoices" :key="zone"><option :value="zone"></option></template>
                    </datalist>
                    <p class="hint">تُستخدم المنطقة الجديدة في الجداول التي تنشئها أو تعدلها لاحقًا. الجداول الحالية تحتفظ بموعدها.</p>
                </form>
            </section>

            <section class="card card-pad">
                <h2 class="text-xl font-bold text-ink-900">تغيير كلمة المرور</h2>
                <p class="mt-1 text-sm text-ink-400">بعد التغيير ستُلغى كل جلسات الدخول، وستحتاج لتسجيل الدخول مجددًا.</p>
                <form class="mt-5 space-y-4" @submit.prevent="changePassword()">
                    <div><label class="label" for="current-password">كلمة المرور الحالية</label><input id="current-password" class="input" type="password" autocomplete="current-password" x-model="password.current_password" required></div>
                    <div><label class="label" for="new-password">كلمة المرور الجديدة</label><input id="new-password" class="input" type="password" autocomplete="new-password" minlength="8" x-model="password.password" required></div>
                    <div><label class="label" for="confirm-password">تأكيد كلمة المرور الجديدة</label><input id="confirm-password" class="input" type="password" autocomplete="new-password" minlength="8" x-model="password.password_confirmation" required></div>
                    <button type="submit" class="btn btn-primary" :disabled="passwordBusy" x-text="passwordBusy ? 'جارٍ الحفظ…' : 'تغيير كلمة المرور'"></button>
                </form>
            </section>

            {{-- Token --}}
            <section class="card card-pad">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h2 class="text-xl font-bold text-ink-900">توكن الجلسة</h2>
                        <p class="mt-1 text-sm text-ink-400">يُستخدم لتوثيق كل طلبات الـ API من هذا المتصفح. لا تشاركه مع أي شخص.</p>
                    </div>
                    <span class="grid h-10 w-10 place-items-center rounded-field bg-brand-50 text-brand-600">
                        <x-icon name="key" class="h-5 w-5" />
                    </span>
                </div>

                <div class="mt-5 rounded-field border border-line-strong bg-shell p-3">
                    <p class="break-all font-num text-xs leading-6 text-ink-600" dir="ltr" x-text="maskedToken"></p>
                </div>

                <div class="mt-4 flex flex-wrap gap-2">
                    <button type="button" class="btn btn-sm btn-outline" @click="revealed = !revealed">
                        <x-icon name="eye" class="h-4 w-4" />
                        <span x-text="revealed ? 'إخفاء' : 'إظهار'"></span>
                    </button>
                    <button type="button" class="btn btn-sm btn-outline" @click="copyToken()" :disabled="!tokenValue">
                        <x-icon name="copy" class="h-4 w-4" />
                        نسخ
                    </button>
                    <button type="button" class="btn btn-sm btn-danger ms-auto" @click="clearBrowserToken()">
                        مسح وتسجيل الخروج
                    </button>
                </div>

                <div class="mt-5 rounded-shelf border border-amber-100 bg-amber-50 p-3 text-xs leading-6 text-amber-700">
                    التوكن محفوظ في متصفحك فقط. إذا مسحته ستحتاج إلى تسجيل الدخول مرة أخرى.
                </div>
            </section>

            {{-- App info --}}
            <section class="card card-pad">
                <h2 class="text-xl font-bold text-ink-900">عن التطبيق</h2>
                <dl class="mt-4 space-y-3 text-sm">
                    <div class="flex items-center justify-between gap-3 border-b border-line pb-3">
                        <dt class="text-ink-400">واجهة الـ API</dt>
                        <dd class="font-num" dir="ltr">/api/v1</dd>
                    </div>
                    <div class="flex items-center justify-between gap-3 border-b border-line pb-3">
                        <dt class="text-ink-400">بوابة واتساب</dt>
                        <dd class="font-num" dir="ltr">whatsapp-story-api</dd>
                    </div>
                    <div class="flex items-center justify-between gap-3 border-b border-line pb-3">
                        <dt class="text-ink-400">توثيق الـ API</dt>
                        <dd><a class="link" href="/api/documentation" target="_blank" rel="noreferrer">Swagger UI</a></dd>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-ink-400">الحد الأقصى للأرقام</dt>
                        <dd>3 لكل حساب</dd>
                    </div>
                </dl>

                <a href="/test-case" class="btn btn-soft btn-sm mt-5">
                    <x-icon name="graph" class="h-4 w-4" />
                    تجربة الـ API
                </a>
            </section>

            {{-- Danger --}}
            <section class="card card-pad border-danger-100">
                <h2 class="text-xl font-bold text-ink-900">منطقة الخطر</h2>
                <p class="mt-1 text-sm text-ink-400">تسجيل الخروج يلغي التوكن الحالي على هذا الجهاز.</p>

                <div class="mt-5 flex flex-wrap gap-2">
                    <button type="button" class="btn btn-danger" @click="logout()">
                        <x-icon name="logout" class="h-4 w-4" />
                        تسجيل الخروج من كل الجلسات
                    </button>
                </div>
            </section>
        </div>
    </div>
@endsection
