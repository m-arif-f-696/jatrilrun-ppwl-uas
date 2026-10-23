@props(['tone' => 'warning', 'icon' => 'clock', 'title'])
@php
    $tones = [
        'warning' => ['box' => 'bg-notice-warning', 'bar' => 'bg-warning-text'],
        'success' => ['box' => 'bg-[var(--color-notice-success,#dcebdf)]', 'bar' => 'bg-success-bg'],
    ];
    $t = $tones[$tone] ?? $tones['warning'];
@endphp

<div {{ $attributes->merge(['class' => 'flex items-center gap-4 rounded-sm border border-line px-5 py-4 '.$t['box']]) }} role="status">
    <span class="w-[3px] self-stretch rounded-[1.5px] {{ $t['bar'] }}"></span>
    <x-runner.icon :name="$icon" />
    <div class="flex min-w-0 flex-1 flex-col gap-1">
        <p class="text-label font-medium">{{ $title }}</p>
        <p class="text-body-sm text-ink-soft">{{ $slot }}</p>
    </div>
</div>