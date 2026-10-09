{{-- Status event untuk hero gelap. tone: available (hijau) | live (oranye + titik putih). --}}
@props(['tone' => 'available'])

@php
    $tones = [
        'available' => 'bg-success-bg/65',
        'live' => 'bg-brand/85',
    ];
@endphp

<span {{ $attributes->class(['inline-flex items-center gap-1.5 rounded-full px-3 py-2 text-caption text-on-solid', $tones[$tone]]) }}>
    @if ($tone === 'live')
        <span class="size-1.5 rounded-full bg-on-solid"></span>
    @endif
    {{ $slot }}
</span>
