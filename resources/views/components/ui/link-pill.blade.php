{{-- Link / tab berbentuk pill. Tanpa href => <button>. theme: light (default) | dark. --}}
@props(['href' => null, 'selected' => false, 'theme' => 'light'])

@php
    $tag = $href ? 'a' : 'button';
    $themes = [
        'light' => 'bg-surface text-ink hover:bg-surface-subtle hover:text-accent active:bg-brand-soft active:text-accent data-[selected=true]:text-accent',
        'dark' => 'bg-inverse text-inverse-ink active:bg-brand-soft active:text-ink',
    ];
@endphp

<{{ $tag }}
    @if ($href) href="{{ $href }}" @else type="button" @endif
    @if ($selected) data-selected="true" @endif
    {{ $attributes->class([
        'inline-flex h-11 items-center justify-center rounded-full px-3 text-label font-medium transition-colors duration-220 ease-out',
        $themes[$theme],
    ]) }}
>{{ $slot }}</{{ $tag }}>
