<!doctype html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#E6F0EA" data-light-color="#E6F0EA">
    <title>@yield('title', 'تسجيل الدخول') — بلّغها</title>
    @include('partials.theme-init')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="nativephp-safe-area min-h-screen bg-auth" data-page="@yield('page')">
    <div x-data="authPage()" class="mobile-auth relative flex min-h-screen items-center justify-center p-3 sm:p-6 lg:p-10">
        <button type="button" class="btn-icon absolute left-4 top-4 z-20" @click="$store.theme.toggle()" :aria-label="$store.theme.mode === 'dark' ? 'تفعيل الوضع الفاتح' : 'تفعيل الوضع الداكن'" :title="$store.theme.mode === 'dark' ? 'الوضع الفاتح' : 'الوضع الداكن'">
            <x-icon name="moon" class="h-5 w-5" x-show="$store.theme.mode === 'light'" x-cloak />
            <x-icon name="sun" class="h-5 w-5" x-show="$store.theme.mode === 'dark'" x-cloak />
        </button>
        <main class="grid w-full max-w-[1134px] gap-6 rounded-[10px] bg-white p-3 shadow-[0_4px_24px_rgba(0,0,0,0.04)] sm:p-5 lg:grid-cols-2 lg:gap-10">
            <section class="order-1 flex flex-col justify-center px-2 py-4 sm:px-6 lg:px-10">
                <div class="mx-auto w-full max-w-[455px]">
                    <a href="/" class="mb-8 inline-flex" aria-label="وا ستوري">
                        <x-brand-logo size="md" />
                    </a>

                    @yield('content')
                </div>
            </section>

            <section class="order-2 relative hidden overflow-hidden rounded-[10px] lg:block lg:min-h-[700px]">
                <div class="absolute inset-0 auth-photo"></div>
                <div class="absolute inset-0 auth-tint"></div>
                <div class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-black/45 to-transparent p-8 pt-24 text-white">
                    <p class="text-2xl font-bold leading-relaxed">جدولة ونشر حالات الواتساب تلقائياً</p>
                    <p class="mt-2 text-base text-white/80">مكتبة محتوى، جداول نشر، وربط أرقام — كل ذلك في مكان واحد.</p>
                </div>
            </section>
        </main>
    </div>

    <div class="toast-region">
        <template x-for="toast in $store.toast.items" :key="toast.id">
            <div class="toast" :class="toast.type === 'error' ? 'toast-error' : 'toast-success'">
                <p class="flex-1" x-text="toast.message"></p>
                <button type="button" class="text-ink-300 hover:text-ink-800" @click="$store.toast.remove(toast.id)">✕</button>
            </div>
        </template>
    </div>
</body>
</html>
