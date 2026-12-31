@extends('layouts.auth')

@section('title', 'إنشاء حساب')
@section('page', 'register')

@section('content')
    <h1 class="text-4xl font-bold leading-tight text-ink-900 sm:text-5xl">اهلا بك</h1>
    <p class="mt-3 text-lg font-medium text-ink-800">أنشئ حسابك وابدأ بجدولة حالات الواتساب</p>

    <form class="mt-8 space-y-4" @submit.prevent="submit()">
        <div>
            <label class="sr-only" for="reg-name">الاسم</label>
            <div class="input-group">
                <x-icon name="user" class="icon" />
                <input id="reg-name" type="text" class="input bg-black/[0.02]" autocomplete="name" placeholder="الاسم" x-model="form.name" required>
            </div>
        </div>

        <div>
            <label class="sr-only" for="reg-email">البريد الالكتروني</label>
            <div class="input-group">
                <x-icon name="mail" class="icon" />
                <input id="reg-email" type="email" class="input bg-black/[0.02]" autocomplete="email" placeholder="البريد الالكتروني" x-model="form.email" required>
            </div>
        </div>

        <div>
            <label class="sr-only" for="reg-password">كلمة السر</label>
            <div class="input-group">
                <x-icon name="lock" class="icon" />
                <input
                    id="reg-password"
                    :type="showPassword ? 'text' : 'password'"
                    class="input bg-black/[0.02]"
                    autocomplete="new-password"
                    placeholder="كلمة السر"
                    minlength="8"
                    x-model="form.password"
                    required
                >
                <button type="button" class="absolute inset-y-0 end-3 my-auto grid h-8 w-8 place-items-center rounded-lg text-ink-400 hover:text-brand-600" @click="showPassword = !showPassword" aria-label="إظهار كلمة السر">
                    <x-icon name="eye" class="h-5 w-5" x-show="!showPassword" />
                    <x-icon name="eye-off" class="h-5 w-5" x-show="showPassword" x-cloak />
                </button>
            </div>
        </div>

        <div>
            <label class="sr-only" for="reg-password-confirmation">تأكيد كلمة السر</label>
            <div class="input-group">
                <x-icon name="shield" class="icon" />
                <input
                    id="reg-password-confirmation"
                    :type="showPassword ? 'text' : 'password'"
                    class="input bg-black/[0.02]"
                    autocomplete="new-password"
                    placeholder="تأكيد كلمة السر"
                    minlength="8"
                    x-model="form.password_confirmation"
                    required
                >
            </div>
        </div>

        <div>
            <label class="label" for="reg-timezone">المنطقة الزمنية للنشر</label>
            <div class="flex gap-2">
                <input id="reg-timezone" class="input min-w-0" list="reg-timezones" dir="ltr" x-model="form.timezone" required>
                <button type="button" class="btn btn-outline btn-sm shrink-0" @click="detectTimezone()" title="اكتشاف المنطقة الزمنية من جهازك">تلقائي</button>
            </div>
            <datalist id="reg-timezones">
                <template x-for="zone in timezoneChoices" :key="zone"><option :value="zone"></option></template>
            </datalist>
            <p class="hint">حددناها من جهازك. تأكد منها لأن مواعيد النشر ستعتمد عليها.</p>
        </div>

        <p class="field-error" x-show="error" x-cloak x-text="error"></p>

        <button type="submit" class="btn btn-primary btn-block min-h-[60px] rounded-card text-xl" :disabled="busy">
            <span x-show="!busy">تسجيل الحساب</span>
            <span x-show="busy" x-cloak>جارٍ إنشاء الحساب…</span>
        </button>
    </form>

    <a href="/login" class="btn btn-outline btn-block mt-4 min-h-[60px] rounded-card text-xl text-ink-900">
        تسجيل الدخول
    </a>
@endsection
