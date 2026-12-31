@extends('layouts.auth')

@section('title', 'تسجيل الدخول')
@section('page', 'login')

@section('content')
    <h1 class="text-4xl font-bold leading-tight text-ink-900 sm:text-5xl">اهلا بك</h1>
    <p class="mt-3 text-lg font-medium text-ink-800">جدولة ونشر حالات الواتساب تلقائياً</p>

    <form class="mt-8 space-y-4" @submit.prevent="submit()">
        <div>
            <label class="sr-only" for="login-email">البريد الالكتروني</label>
            <div class="input-group">
                <x-icon name="mail" class="icon" />
                <input
                    id="login-email"
                    type="email"
                    class="input bg-black/[0.02]"
                    autocomplete="email"
                    placeholder="البريد الالكتروني"
                    x-model="form.email"
                    required
                >
            </div>
        </div>

        <div>
            <label class="sr-only" for="login-password">كلمة السر</label>
            <div class="input-group">
                <x-icon name="lock" class="icon" />
                <input
                    id="login-password"
                    :type="showPassword ? 'text' : 'password'"
                    class="input bg-black/[0.02]"
                    autocomplete="current-password"
                    placeholder="كلمة السر"
                    x-model="form.password"
                    required
                >
                <button type="button" class="absolute inset-y-0 end-3 my-auto grid h-8 w-8 place-items-center rounded-lg text-ink-400 hover:text-brand-600" @click="showPassword = !showPassword" aria-label="إظهار كلمة السر">
                    <x-icon name="eye" class="h-5 w-5" x-show="!showPassword" />
                    <x-icon name="eye-off" class="h-5 w-5" x-show="showPassword" x-cloak />
                </button>
            </div>
        </div>

        <p class="field-error" x-show="error" x-cloak x-text="error"></p>

        <button type="submit" class="btn btn-primary btn-block min-h-[60px] rounded-card text-xl" :disabled="busy">
            <span x-show="!busy">تسجيل الدخول</span>
            <span x-show="busy" x-cloak>جارٍ الدخول…</span>
        </button>
    </form>

    <p class="mt-6 text-center text-sm text-danger-600">ليس لديك حساب؟</p>

    <a href="/register" class="btn btn-outline btn-block mt-2 min-h-[60px] rounded-card text-xl text-ink-900">
        انشاء حساب جديد
    </a>
@endsection
