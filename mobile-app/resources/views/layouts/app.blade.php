<!doctype html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#037432" data-light-color="#037432">
    <title>@yield('title', 'لوحة التحكم') — بلّغها</title>
    @include('partials.theme-init')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="nativephp-safe-area min-h-screen bg-white" data-page="@yield('page')">
    <div x-data="appShell()" x-init="boot()" class="min-h-screen">
        <div
            x-show="sidebarOpen"
            x-cloak
            x-transition.opacity
            class="fixed inset-0 z-40 bg-black/40 lg:hidden"
            @click="sidebarOpen = false"
        ></div>

        @php($page = trim($__env->yieldContent('page')))
        @include('partials.sidebar')

        <div class="flex min-h-screen flex-col lg:ps-[280px]">
            <header class="flex h-[76px] shrink-0 items-center justify-between gap-4 px-5 sm:px-8 lg:px-10">
                <div class="flex items-center gap-3">
                    <button type="button" class="btn-icon lg:hidden" @click="sidebarOpen = true" aria-label="فتح القائمة">
                        <x-icon name="menu" class="h-5 w-5" />
                    </button>

                    <div class="flex items-center gap-2.5">
                        <div class="text-end leading-tight">
                            <p class="text-sm text-ink-500">أهلاً بك</p>
                            <p class="text-sm font-medium text-ink-900" x-text="$store.auth.user?.name || 'المستخدم'"></p>
                        </div>
                        <div class="grid h-10 w-10 place-items-center rounded-full bg-[#DDDDDD] text-ink-800 dark:bg-[#34443a]">
                            <x-icon name="user-circle" class="h-6 w-6" />
                        </div>
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    <button type="button" class="btn-icon" @click="$store.theme.toggle()" :aria-label="$store.theme.mode === 'dark' ? 'تفعيل الوضع الفاتح' : 'تفعيل الوضع الداكن'" :title="$store.theme.mode === 'dark' ? 'الوضع الفاتح' : 'الوضع الداكن'">
                        <x-icon name="moon" class="h-5 w-5" x-show="$store.theme.mode === 'light'" x-cloak />
                        <x-icon name="sun" class="h-5 w-5" x-show="$store.theme.mode === 'dark'" x-cloak />
                    </button>
                    <a href="/status-history" class="relative grid h-10 w-10 place-items-center rounded-full text-ink-800 transition hover:bg-brand-50 hover:text-brand-700" aria-label="التنبيهات">
                        <x-icon name="bell" class="h-6 w-6" />
                        <span class="absolute end-2 top-2 h-2 w-2 rounded-full bg-amber-300"></span>
                    </a>
                </div>
            </header>

            <main class="mobile-main flex-1 px-4 pb-16 pt-1 sm:px-8 lg:px-10">
                @yield('content')
            </main>
        </div>

        @include('partials.mobile-nav')

        @include('partials.linker-modal')
        @include('partials.confirm-modal')

        <div class="toast-region">
            <template x-for="toast in $store.toast.items" :key="toast.id">
                <div
                    class="toast"
                    :class="toast.type === 'error' ? 'toast-error' : 'toast-success'"
                    x-transition:enter="transition ease-out duration-200"
                    x-transition:enter-start="opacity-0 translate-y-2"
                    x-transition:enter-end="opacity-100 translate-y-0"
                >
                    <span class="mt-0.5" :class="toast.type === 'error' ? 'text-danger-600' : 'text-brand-600'">
                        <svg x-show="toast.type !== 'error'" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="m8.5 12.3 2.4 2.4 4.8-5"/></svg>
                        <svg x-show="toast.type === 'error'" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 8v5"/><circle cx="12" cy="16.3" r=".9" fill="currentColor"/></svg>
                    </span>
                    <p class="flex-1" x-text="toast.message"></p>
                    <button type="button" class="text-ink-300 transition hover:text-ink-800" @click="$store.toast.remove(toast.id)" aria-label="إغلاق">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M6 6l12 12M18 6 6 18"/></svg>
                    </button>
                </div>
            </template>
        </div>
    </div>
</body>
</html>
