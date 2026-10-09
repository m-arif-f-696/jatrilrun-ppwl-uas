@props(['tone' => 'trail'])

@php
    $tones = [
        'trail' => 'bg-category-trail',
        'run' => 'bg-category-run',
    ];
@endphp

<span {{ $attributes->class([
    'inline-flex h-7 min-w-25 items-center justify-center whitespace-nowrap rounded-full px-2 text-caption text-on-solid',
    $tones[$tone],
]) }}>{{ $slot }}</span>
