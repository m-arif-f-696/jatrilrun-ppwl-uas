@props(['variant' => 'primary', 'size' => 'md', 'href' => null, 'type' => 'button', 'icon' => null])

@php
    $variants = [
        'primary' => 'bg-brand text-on-solid shadow-btn-rest hover:bg-brand-hover hover:shadow-btn-hover active:bg-brand-pressed active:shadow-btn-pressed',
        'secondary' => 'border border-line bg-surface text-ink hover:border-inverse hover:bg-inverse hover:text-on-solid active:bg-inverse active:text-on-solid',
        'inverse' => 'bg-inverse text-on-solid',
        'dark' => 'bg-inverse text-on-solid hover:bg-brand active:bg-brand-pressed',
        'nav' => 'bg-inverse text-on-solid hover:bg-brand active:bg-brand-pressed group-data-[tone=dark]/nav:bg-surface group-data-[tone=dark]/nav:text-ink group-data-[tone=dark]/nav:hover:bg-brand group-data-[tone=dark]/nav:hover:text-on-solid',
        'link' => 'text-accent',
    ];
    $sizes = [
        'md' => 'h-13 gap-3 rounded-control px-4 text-label',
        'sm' => 'h-11 gap-3 rounded-sm px-4 text-label',
        'lg' => 'h-13 gap-2 rounded-editorial px-6 text-base/6',
        'cta' => 'h-12 gap-3 rounded-control px-4 text-label',
        'link' => 'h-12 gap-2 rounded-control px-4 text-label',
    ];
    $tag = $href ? 'a' : 'button';
@endphp

<{{ $tag }}
    @if ($href) href="{{ $href }}" @else type="{{ $type }}" @endif
    {{ $attributes->class([
        'group inline-flex select-none items-center justify-center whitespace-nowrap font-button font-semibold transition duration-150 disabled:cursor-not-allowed disabled:opacity-50 disabled:shadow-none',
        $variants[$variant],
        $sizes[$size],
    ]) }}
>

@if ($variant === 'link')
    <span class="underline decoration-from-font decoration-transparent [text-underline-position:from-font] transition-[text-decoration-color] duration-220 ease-out group-hover:decoration-current group-active:decoration-current motion-reduce:transition-none">{{ $slot }}</span>
@else
    {{ $slot }}
@endif

    @if ($icon)
        <span class="flex h-6 w-7 items-center">
            <x-ui.icon :name="$icon" class="size-6 transition-transform duration-200 group-hover:translate-x-1 motion-reduce:transform-none" />
        </span>
    @endif
</{{ $tag }}>