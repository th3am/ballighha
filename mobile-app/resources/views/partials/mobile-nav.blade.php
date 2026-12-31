@php
    $tabs = [
        ['label' => 'الرئيسية', 'href' => '/dashboard', 'key' => 'dashboard', 'icon' => 'home'],
        ['label' => 'الأرقام', 'href' => '/whatsapp-numbers', 'key' => 'whatsapp-numbers', 'icon' => 'whatsapp'],
        ['label' => 'الجدولة', 'href' => '/scheduled-statuses', 'key' => 'scheduled-statuses', 'icon' => 'calendar-clock'],
        ['label' => 'المكتبة', 'href' => '/content-library', 'key' => 'content-library', 'icon' => 'layers'],
        ['label' => 'الإعدادات', 'href' => '/settings', 'key' => 'settings', 'icon' => 'settings'],
    ];
@endphp

<nav data-mobile-navigation class="mobile-nav lg:hidden" aria-label="التنقل الرئيسي">
    @foreach ($tabs as $tab)
        <a href="{{ $tab['href'] }}" class="mobile-nav-link {{ $page === $tab['key'] ? 'is-active' : '' }}" @if ($page === $tab['key']) aria-current="page" @endif>
            <x-icon :name="$tab['icon']" class="h-[22px] w-[22px]" />
            <span>{{ $tab['label'] }}</span>
        </a>
    @endforeach
</nav>
