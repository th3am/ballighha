@extends('layouts.app')

@section('title', 'الإعدادات')
@section('page', 'settings')

@section('content')
    <div x-data="settingsPage()" class="space-y-6">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="text-3xl font-bold text-ink-900">الإعدادات</h1>
                <p class="mt-1 text-sm text-ink-400">إدارة حسابك ومواعيد النشر وكلمة المرور.</p>
            </div>

            <button type="button" class="btn btn-danger btn-sm" @click="logout()">
                <x-icon name="logout" class="h-4 w-4" />
                تسجيل الخروج
            </button>
        </div>

        <div class="grid items-start gap-6 lg:grid-cols-2">
            <section class="card card-pad" x-show="$store.push.available" x-cloak>
                <div class="flex items-center justify-between gap-4">
                    <div><h2 class="text-lg font-bold">إشعارات بلّغها</h2><p class="mt-1 text-sm text-ink-500">تنبيهات التطبيق والإصدارات الجديدة.</p></div>
                    <button type="button" role="switch" :aria-checked="$store.push.enabled" :disabled="$store.push.busy" @click="$store.push.toggle()" class="relative h-7 w-12 shrink-0 rounded-full transition-colors" :class="$store.push.enabled ? 'bg-brand-600' : 'bg-ink-300'" aria-label="تفعيل إشعارات بلّغها">
                        <span class="absolute top-1 h-5 w-5 rounded-full bg-white transition-all" :class="$store.push.enabled ? 'left-1' : 'left-6'"></span>
                    </button>
                </div>
                <p class="mt-3 text-sm text-ink-500" role="status" x-show="$store.push.busy">جارٍ تحديث إعدادات الإشعارات…</p>
            </section>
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

        </div>
    </div>
@endsection
