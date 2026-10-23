@props(['href' => null, 'variant' => 'primary', 'type' => 'button'])
@php
    $base = 'inline-flex h-12 items-center justify-center gap-2 rounded-control px-4 py-3 font-button text-label font-semibold whitespace-nowrap transition-[background-color,border-color,color,box-shadow] duration-220 ease-out active:duration-100';
    $variants = [
        'primary'   => 'bg-brand text-on-solid shadow-btn-rest hover:bg-brand-hover hover:shadow-btn-hover active:bg-brand-pressed active:shadow-btn-pressed',
        'secondary' => 'border border-line bg-surface text-ink hover:border-inverse hover:bg-inverse hover:text-on-solid hover:shadow-[0_2px_8px_rgba(23,23,23,0.10)] active:border-inverse active:bg-inverse active:text-on-solid active:shadow-btn-pressed',
        'ghost'     => 'text-accent',
        'danger'    => 'bg-error-bg text-error-text hover:bg-error-text hover:text-on-solid active:bg-error-text active:text-on-solid active:shadow-btn-pressed',
    ];
    $classes = $base.' '.$variants[$variant].($variant === 'ghost' ? ' group' : '');
    // Ghost: teks bergaris bawah saat hover/ditekan (pola sama dengan ui/button & navbar/item).
    $label = $variant === 'ghost'
        ? new \Illuminate\Support\HtmlString('<span class="underline decoration-from-font decoration-transparent [text-underline-position:from-font] transition-[text-decoration-color] duration-220 ease-out group-hover:decoration-current group-active:decoration-current motion-reduce:transition-none">'.e($slot).'</span>')
        : $slot;
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>{{ $label }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>{{ $label }}</button>
@endif