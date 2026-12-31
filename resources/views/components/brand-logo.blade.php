@props(['size' => 'md', 'tone' => 'brand', 'subtitle' => null])

@php
    $sizes = [
        'sm' => ['icon' => 'h-8 w-8', 'text' => 'text-2xl'],
        'md' => ['icon' => 'h-10 w-10', 'text' => 'text-4xl'],
        'lg' => ['icon' => 'h-12 w-12', 'text' => 'text-5xl'],
    ][$size] ?? ['icon' => 'h-10 w-10', 'text' => 'text-4xl'];

    $colors = $tone === 'white' ? 'text-white' : 'text-brand-600';
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center gap-2.5 {$colors}"]) }}>
    <svg class="{{ $sizes['icon'] }}" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
        <path d="M20.4 14.2A8.5 8.5 0 1 1 9.8 3.6a7 7 0 0 0 10.6 10.6z"/>
        <path d="M17.6 3.2a.4.4 0 0 1 .38.26l.53 1.33 1.33.53a.4.4 0 0 1 0 .74l-1.33.53-.53 1.33a.4.4 0 0 1-.74 0l-.53-1.33-1.33-.53a.4.4 0 0 1 0-.74l1.33-.53.53-1.33a.4.4 0 0 1 .36-.26z"/>
    </svg>
    <span class="{{ $sizes['text'] }} font-extrabold leading-none tracking-tight">الله</span>
    @if ($subtitle)
        <span class="sr-only">{{ $subtitle }}</span>
    @endif
</span>
