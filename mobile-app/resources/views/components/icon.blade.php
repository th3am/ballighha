@props(['name' => 'dot', 'class' => 'h-5 w-5', 'stroke' => 1.8])

@php
    $paths = [
        'home' => '<path d="M3 10.6 12 3.5l9 7.1V20a1 1 0 0 1-1 1h-5.2v-6.3H9.2V21H4a1 1 0 0 1-1-1z"/>',
        'chart' => '<path d="M4 20V9"/><path d="M10 20V4"/><path d="M16 20v-7"/><path d="M22 20H2"/>',
        'graph' => '<path d="M3 20h18"/><path d="M6 16V9"/><path d="M11 16V5"/><path d="M16 16v-4"/><path d="M21 16v-9"/>',
        'phone' => '<path d="M7 3h7l1 5-3 2 4 4-2 3 5 1v3h-3c-6 0-10-4-10-10z"/>',
        'whatsapp' => '<path d="M21 11.5a8.5 8.5 0 0 1-12.6 7.5L3 21l2-5.3A8.5 8.5 0 1 1 21 11.5z"/><path d="M8.8 8.4c.3-.6 1.4-.7 1.7-.1l.8 1.5c.2.4.1.8-.2 1.1l-.6.6c.5 1.1 1.4 2 2.5 2.5l.6-.6c.3-.3.7-.4 1.1-.2l1.5.8c.6.3.5 1.4-.1 1.7-1 .5-2.3.4-3.6-.3a9.6 9.6 0 0 1-4.3-4.3c-.7-1.3-.8-2.6-.3-3.6z"/>',
        'send' => '<path d="M21.5 2.5 2.9 9.7c-.8.3-.8 1.5 0 1.8l7 2.6 2.6 7c.3.8 1.5.8 1.8 0z"/><path d="M21.5 2.5 9.9 14.1"/>',
        'calendar' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M8 3v4M16 3v4M3 10h18"/>',
        'calendar-clock' => '<path d="M21 12V6a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v13a2 2 0 0 0 2 2h7"/><path d="M8 3v4M16 3v4M3 10h18"/><circle cx="17.5" cy="17.5" r="4.5"/><path d="M17.5 15.5v2.2l1.6 1"/>',
        'folder' => '<path d="M3 7.5A2.5 2.5 0 0 1 5.5 5h3.7l2 2.4h7.3A2.5 2.5 0 0 1 21 9.9v7.6A2.5 2.5 0 0 1 18.5 20h-13A2.5 2.5 0 0 1 3 17.5z"/>',
        'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7.5V12l3 2"/>',
        'settings' => '<circle cx="12" cy="12" r="3.2"/><path d="M19.4 15a1.6 1.6 0 0 0 .3 1.8l.1.1a1.9 1.9 0 1 1-2.7 2.7l-.1-.1a1.6 1.6 0 0 0-1.8-.3 1.6 1.6 0 0 0-1 1.5v.2a1.9 1.9 0 1 1-3.8 0v-.1a1.6 1.6 0 0 0-1-1.5 1.6 1.6 0 0 0-1.8.3l-.1.1a1.9 1.9 0 1 1-2.7-2.7l.1-.1a1.6 1.6 0 0 0 .3-1.8 1.6 1.6 0 0 0-1.5-1H2.5a1.9 1.9 0 1 1 0-3.8h.2a1.6 1.6 0 0 0 1.5-1 1.6 1.6 0 0 0-.3-1.8l-.1-.1a1.9 1.9 0 1 1 2.7-2.7l.1.1a1.6 1.6 0 0 0 1.8.3h.1a1.6 1.6 0 0 0 1-1.5V2.5a1.9 1.9 0 1 1 3.8 0v.2a1.6 1.6 0 0 0 1 1.5 1.6 1.6 0 0 0 1.8-.3l.1-.1a1.9 1.9 0 1 1 2.7 2.7l-.1.1a1.6 1.6 0 0 0-.3 1.8v.1a1.6 1.6 0 0 0 1.5 1h.2a1.9 1.9 0 1 1 0 3.8h-.2a1.6 1.6 0 0 0-1.5 1z"/>',
        'bell' => '<path d="M18 8.5a6 6 0 1 0-12 0c0 6.2-2.5 8-2.5 8h17S18 14.7 18 8.5z"/><path d="M13.7 20a2 2 0 0 1-3.4 0"/>',
        'moon' => '<path d="M20.9 13a9 9 0 0 1-9.9-9.9A9 9 0 1 0 20.9 13z"/>',
        'sun' => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/>',
        'search' => '<circle cx="11" cy="11" r="7"/><path d="m16.2 16.2 4.3 4.3"/>',
        'plus' => '<path d="M12 5v14M5 12h14"/>',
        'minus' => '<path d="M5 12h14"/>',
        'x' => '<path d="M6 6l12 12M18 6 6 18"/>',
        'check' => '<path d="m20 6.5-11 11-5-5"/>',
        'check-circle' => '<circle cx="12" cy="12" r="9"/><path d="m8.5 12.3 2.4 2.4 4.8-5"/>',
        'chevron-down' => '<path d="m6 9.5 6 6 6-6"/>',
        'chevron-left' => '<path d="m14.5 6-6 6 6 6"/>',
        'chevron-right' => '<path d="m9.5 6 6 6-6 6"/>',
        'trash' => '<path d="M3.5 6.5h17"/><path d="M8.5 6.5V4h7v2.5"/><path d="M6 6.5 7 20a1.5 1.5 0 0 0 1.5 1.4h7A1.5 1.5 0 0 0 17 20l1-13.5"/><path d="M10.5 11v6M13.5 11v6"/>',
        'edit' => '<path d="M15.2 4.3a2.1 2.1 0 0 1 3 3L8 17.5l-4 1 1-4z"/><path d="M13.8 5.7l3 3"/>',
        'qr' => '<rect x="3.5" y="3.5" width="7" height="7" rx="1"/><rect x="13.5" y="3.5" width="7" height="7" rx="1"/><rect x="3.5" y="13.5" width="7" height="7" rx="1"/><path d="M13.5 13.5h3v3h-3zM20.5 13.5v3M20.5 20.5h-3M13.5 20.5h1"/>',
        'link' => '<path d="M10 13.5a4 4 0 0 0 5.7 0l2.6-2.6a4 4 0 0 0-5.7-5.7L11.3 6.5"/><path d="M14 10.5a4 4 0 0 0-5.7 0l-2.6 2.6a4 4 0 0 0 5.7 5.7l1.3-1.3"/>',
        'logout' => '<path d="M15 17l5-5-5-5"/><path d="M20 12H9"/><path d="M12 3.5H5.5A1.5 1.5 0 0 0 4 5v14a1.5 1.5 0 0 0 1.5 1.5H12"/>',
        'user' => '<circle cx="12" cy="8" r="3.8"/><path d="M4.5 20.5c0-3.6 3.4-6 7.5-6s7.5 2.4 7.5 6"/>',
        'users' => '<circle cx="9.5" cy="8.5" r="3.4"/><path d="M3 20c0-3.2 2.9-5.5 6.5-5.5S16 16.8 16 20"/><path d="M16.5 5.5a3.2 3.2 0 0 1 0 6.2"/><path d="M18 14.6c2 .7 3.4 2.4 3.4 4.9"/>',
        'image' => '<rect x="3" y="4.5" width="18" height="15" rx="2.5"/><circle cx="8.5" cy="10" r="1.6"/><path d="m4 17 5-4.5 4 3.5 3-2.5 4 3.5"/>',
        'video' => '<rect x="3" y="5.5" width="12.5" height="13" rx="2.5"/><path d="m15.5 10.5 5-3v9l-5-3z"/>',
        'mic' => '<rect x="9" y="3" width="6" height="12" rx="3"/><path d="M5 11a7 7 0 0 0 14 0M12 18v3M8 21h8"/>',
        'text' => '<path d="M5 6h14M5 12h10M5 18h7"/>',
        'play' => '<path d="M8 5.5 18.5 12 8 18.5z"/>',
        'pause' => '<path d="M9 5v14M15 5v14"/>',
        'refresh' => '<path d="M20 11a8 8 0 1 0-2.4 5.6"/><path d="M20 5v6h-6"/>',
        'more' => '<circle cx="12" cy="5.5" r="1.4" fill="currentColor" stroke="none"/><circle cx="12" cy="12" r="1.4" fill="currentColor" stroke="none"/><circle cx="12" cy="18.5" r="1.4" fill="currentColor" stroke="none"/>',
        'more-h' => '<circle cx="5.5" cy="12" r="1.4" fill="currentColor" stroke="none"/><circle cx="12" cy="12" r="1.4" fill="currentColor" stroke="none"/><circle cx="18.5" cy="12" r="1.4" fill="currentColor" stroke="none"/>',
        'eye' => '<path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12S18 18.5 12 18.5 2.5 12 2.5 12z"/><circle cx="12" cy="12" r="3"/>',
        'eye-off' => '<path d="M4 4l16 16"/><path d="M9.5 5.9A9.6 9.6 0 0 1 12 5.5c6 0 9.5 6.5 9.5 6.5a16 16 0 0 1-2.7 3.6"/><path d="M6.3 8.1A16 16 0 0 0 2.5 12S6 18.5 12 18.5c1 0 1.9-.2 2.8-.5"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/>',
        'upload' => '<path d="M12 16V4.5"/><path d="m7.5 9 4.5-4.5L16.5 9"/><path d="M4 15v3.5A1.5 1.5 0 0 0 5.5 20h13a1.5 1.5 0 0 0 1.5-1.5V15"/>',
        'download' => '<path d="M12 4v11.5"/><path d="m7.5 11 4.5 4.5L16.5 11"/><path d="M4 15v3.5A1.5 1.5 0 0 0 5.5 20h13a1.5 1.5 0 0 0 1.5-1.5V15"/>',
        'alert' => '<path d="M12 4 2.8 19.5h18.4z"/><path d="M12 9.5v4.5"/><circle cx="12" cy="17" r=".9" fill="currentColor" stroke="none"/>',
        'shield' => '<path d="M12 3.5 5 6v6c0 4 3 7 7 8.5 4-1.5 7-4.5 7-8.5V6z"/><path d="m9 12 2.2 2.2L15.5 10"/>',
        'key' => '<circle cx="8" cy="8" r="4.5"/><path d="m11.2 11.2 8.3 8.3"/><path d="m16.5 16.5 2-2M19 19l2-2"/>',
        'copy' => '<rect x="9" y="9" width="11.5" height="11.5" rx="2"/><path d="M15 5.5A2.5 2.5 0 0 0 12.5 3H6a2.5 2.5 0 0 0-2.5 2.5V12"/>',
        'filter' => '<path d="M3.5 5.5h17l-6.5 7.5V20l-4-2v-5z"/>',
        'grid' => '<rect x="3.5" y="3.5" width="7" height="7" rx="1.5"/><rect x="13.5" y="3.5" width="7" height="7" rx="1.5"/><rect x="3.5" y="13.5" width="7" height="7" rx="1.5"/><rect x="13.5" y="13.5" width="7" height="7" rx="1.5"/>',
        'list' => '<path d="M8 6h13M8 12h13M8 18h13"/><circle cx="4" cy="6" r="1.2" fill="currentColor" stroke="none"/><circle cx="4" cy="12" r="1.2" fill="currentColor" stroke="none"/><circle cx="4" cy="18" r="1.2" fill="currentColor" stroke="none"/>',
        'menu' => '<path d="M4 7h16M4 12h16M4 17h16"/>',
        'mail' => '<rect x="3" y="5.5" width="18" height="13" rx="2"/><path d="m3.8 7 8.2 6 8.2-6"/>',
        'lock' => '<rect x="4.5" y="10.5" width="15" height="10" rx="2.5"/><path d="M8 10.5V8a4 4 0 0 1 8 0v2.5"/>',
        'user-circle' => '<circle cx="12" cy="12" r="9"/><circle cx="12" cy="10" r="3.2"/><path d="M6.3 18.7c1.2-2.2 3.2-3.4 5.7-3.4s4.5 1.2 5.7 3.4"/>',
        'sparkles' => '<path d="M12 3.5 13.7 9l5.5 1.7L13.7 12.4 12 18l-1.7-5.6L4.8 10.7 10.3 9z"/><path d="M18.5 16.5 19.3 19l2.5.8-2.5.8-.8 2.5-.8-2.5-2.5-.8 2.5-.8z"/>',
        'save' => '<path d="M5 4.5h11L19.5 8v11.5A1 1 0 0 1 18.5 20h-13a1 1 0 0 1-1-1V5.5a1 1 0 0 1 1-1z"/><path d="M8 4.5v5h7v-5"/><rect x="8" y="13" width="8" height="7" rx="1"/>',
        'arrow-up' => '<path d="M12 19V5"/><path d="m6.5 10.5 5.5-5.5 5.5 5.5"/>',
        'arrow-left' => '<path d="M20 12H4"/><path d="m9.5 6.5-5.5 5.5 5.5 5.5"/>',
        'external' => '<path d="M14 4h6v6"/><path d="m20 4-9 9"/><path d="M18 14v4.5a1.5 1.5 0 0 1-1.5 1.5H5.5A1.5 1.5 0 0 1 4 18.5V7.5A1.5 1.5 0 0 1 5.5 6H10"/>',
        'religion' => '<path d="M20.5 14.4A8.5 8.5 0 1 1 9.6 3.5a7 7 0 0 0 10.9 10.9z"/><path d="M18 3.2l.8 2 2 .8-2 .8-.8 2-.8-2-2-.8 2-.8z"/>',
        'dot' => '<circle cx="12" cy="12" r="4" fill="currentColor" stroke="none"/>',
        'layers' => '<path d="m12 3.5 8.5 4.6-8.5 4.6-8.5-4.6z"/><path d="m3.5 12.2 8.5 4.6 8.5-4.6"/><path d="m3.5 16.5 8.5 4.6 8.5-4.6"/>',
        'pause-circle' => '<circle cx="12" cy="12" r="9"/><path d="M10 9v6M14 9v6"/>',
        'play-circle' => '<circle cx="12" cy="12" r="9"/><path d="M10 9l5 3-5 3z"/>',
        'history' => '<path d="M3.5 12a8.5 8.5 0 1 0 2.6-6.1"/><path d="M3.5 4.5V10H9"/><path d="M12 7.5V12l3 2"/>',
    ];

    $inner = $paths[$name] ?? $paths['dot'];
@endphp

<svg
    xmlns="http://www.w3.org/2000/svg"
    viewBox="0 0 24 24"
    fill="none"
    stroke="currentColor"
    stroke-width="{{ $stroke }}"
    stroke-linecap="round"
    stroke-linejoin="round"
    aria-hidden="true"
    {{ $attributes->merge(['class' => $class]) }}
>
    {!! $inner !!}
</svg>
