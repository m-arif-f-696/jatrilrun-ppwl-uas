{{-- Tab Check-in. Prop: $active (live|log|archive). --}}
@php
    $tabs = [
        'live' => ['Live QR', url('/'.request()->segment(1).'/check-in')],
        'log' => ['Log hari ini', url('/'.request()->segment(1).'/check-in/log')],
        'archive' => ['Arsip', url('/'.request()->segment(1).'/check-in/archive')],
    ];
@endphp
<nav class="flex flex-wrap gap-2" aria-label="Check-in">
    @foreach ($tabs as $key => [$label, $href])
        <a href="{{ $href }}" @if ($active === $key) aria-current="page" @endif
            class="inline-flex h-11 items-center rounded-full bg-surface px-5 text-label font-medium transition-colors duration-150 ease-out hover:bg-surface-subtle {{ $active === $key ? 'text-accent' : 'text-ink' }}">{{ $label }}</a>
    @endforeach
</nav>