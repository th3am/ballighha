@php
    $nav = [
        ['label' => 'إشعارات التطبيق', 'href' => '/admin/mobile-notifications', 'key' => 'mobile-notifications', 'icon' => 'bell', 'admin' => true],
        ['label' => 'لوحة التحكم', 'href' => '/dashboard', 'key' => 'dashboard', 'icon' => 'home'],
        ['label' => 'أرقام الواتساب', 'href' => '/whatsapp-numbers', 'key' => 'whatsapp-numbers', 'icon' => 'whatsapp'],
        ['label' => 'الحالات الحالية', 'href' => '/current-statuses', 'key' => 'current-statuses', 'icon' => 'eye'],
        ['label' => 'جدولة الحالات', 'href' => '/scheduled-statuses', 'key' => 'scheduled-statuses', 'icon' => 'calendar-clock'],
        ['label' => 'حالة تجريبية', 'href' => '/send-status', 'key' => 'send-status', 'icon' => 'check-circle'],
        ['label' => 'مكتبة المحتوى', 'href' => '/content-library', 'key' => 'content-library', 'icon' => 'layers'],
        ['label' => 'استوديو المحتوى الديني', 'href' => '/hadith-studio', 'key' => 'hadith-studio', 'icon' => 'sparkles', 'admin' => true],
        ['label' => 'سجل النشر', 'href' => '/status-history', 'key' => 'status-history', 'icon' => 'history'],
    ];

    $tools = [
        ['label' => 'تجربة API', 'href' => '/test-case', 'key' => 'test-case', 'icon' => 'graph'],
        ['label' => 'الإعدادات', 'href' => '/settings', 'key' => 'settings', 'icon' => 'settings'],
    ];

    $current = $page ?? '';
@endphp

<aside
    class="fixed inset-y-0 start-0 z-50 flex h-screen w-[280px] flex-col overflow-hidden rounded-e-card bg-shell transition-transform duration-300"
    :class="sidebarOpen ? 'translate-x-0' : 'translate-x-full lg:translate-x-0'"
>
    <a href="/dashboard" class="flex h-[104px] shrink-0 items-center justify-center" aria-label="وا ستوري">
        <x-brand-logo size="md" />
    </a>

    <nav class="sidebar-nav min-h-0 flex-1 overflow-y-auto px-4 pb-4">
        <ul class="space-y-1.5">
            @foreach ($nav as $item)
                <li @if (!empty($item['admin'])) x-cloak x-show="$store.auth.isAdmin" @endif>
                    <a
                        href="{{ $item['href'] }}"
                        class="nav-link {{ $current === $item['key'] ? 'nav-link-active' : '' }}"
                        @if ($current === $item['key']) aria-current="page" @endif
                    >
                        <x-icon :name="$item['icon']" class="h-6 w-6 shrink-0 {{ $current === $item['key'] ? 'text-brand-600' : 'text-ink-800' }}" />
                        <span>{{ $item['label'] }}</span>
                    </a>
                </li>
            @endforeach
        </ul>

        <p class="mt-6 mb-2 px-5 text-xs font-medium text-ink-400">أدوات</p>
        <ul class="space-y-1.5">
            @foreach ($tools as $item)
                <li>
                    <a
                        href="{{ $item['href'] }}"
                        class="nav-link {{ $current === $item['key'] ? 'nav-link-active' : '' }}"
                        @if ($current === $item['key']) aria-current="page" @endif
                    >
                        <x-icon :name="$item['icon']" class="h-6 w-6 shrink-0 {{ $current === $item['key'] ? 'text-brand-600' : 'text-ink-800' }}" />
                        <span>{{ $item['label'] }}</span>
                    </a>
                </li>
            @endforeach
        </ul>
    </nav>

    <div class="pointer-events-none mt-auto h-[210px] w-full shrink-0 opacity-90 sidebar-art" aria-hidden="true"></div>

    <div class="border-t border-line px-5 py-3" x-data="{ open: false }">
        <div class="relative">
            <button type="button" class="flex w-full items-center justify-between gap-3 text-sm font-medium text-ink-500" @click="open = !open">
                <span class="flex items-center gap-2">
                    <x-icon name="shield" class="h-4 w-4" />
                    <span x-text="$store.auth.user?.email || 'غير مسجل'"></span>
                </span>
                <x-icon name="chevron-down" class="h-4 w-4 transition" x-bind:class="open ? 'rotate-180' : ''" />
            </button>

            <div
                x-show="open"
                x-cloak
                x-transition.opacity
                @click.outside="open = false"
                class="absolute bottom-10 end-0 z-10 w-full rounded-shelf border border-line bg-white p-2 shadow-pop"
            >
                <a href="/settings" class="flex items-center gap-2 rounded-lg px-3 py-2 text-sm text-ink-800 hover:bg-brand-50">
                    <x-icon name="settings" class="h-4 w-4 text-brand-600" />
                    الإعدادات
                </a>
                <button type="button" class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-sm text-danger-600 hover:bg-danger-50" @click="$store.auth.logout()">
                    <x-icon name="logout" class="h-4 w-4" />
                    تسجيل الخروج
                </button>
            </div>
        </div>
    </div>
</aside>
