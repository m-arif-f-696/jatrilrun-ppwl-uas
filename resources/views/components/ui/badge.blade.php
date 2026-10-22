@props(['tone' => 'trail'])

@php
    $tones = [
        'trail' => 'bg-category-trail text-on-solid',
        'run' => 'bg-category-run text-on-solid',
        'neutral' => 'bg-surface-subtle text-ink-soft',
        'success' => 'border border-success-bg bg-success-bg text-on-solid',
    ];
@endphp

<span {{ $attributes->class([
    'inline-flex h-7 min-w-25 items-center justify-center whitespace-nowrap rounded-full px-2 text-caption',
    $tones[$tone],
]) }}>{{ $slot }}</span>
