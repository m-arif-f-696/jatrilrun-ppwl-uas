@extends('layouts.public')

@section('title', 'Jadwal event — Jatrilrun')

@php
    // TODO: ganti dengan data jadwal dari backend.
    $agenda = [
        ['title' => 'Bali Trail Run 2026', 'short' => 'Bali Trail', 'slug' => 'bali-trail-run-2026', 'date' => '12–15 Oktober 2026', 'start' => '2026-10-12', 'end' => '2026-10-15', 'racepack' => '2026-10-11'],
        ['title' => 'Merapi Run 2026', 'short' => 'Merapi Run', 'slug' => 'merapi-run-2026', 'date' => '24–25 November 2026', 'start' => '2026-11-24', 'end' => '2026-11-25'],
        ['title' => 'Jogja Ultra 2026', 'short' => 'Jogja Ultra', 'slug' => 'jogja-ultra-2026', 'date' => '6–7 Desember 2026', 'start' => '2026-12-06', 'end' => '2026-12-07'],
    ];

    // Bulan yang ditampilkan: ?month=2026-10 (default bulan ini).
    try {
        $month = \Illuminate\Support\Carbon::createFromFormat('!Y-m', (string) request('month', now()->format('Y-m')))->startOfMonth();
    } catch (\Throwable) {
        $month = now()->startOfMonth();
    }

    // Tanggal => daftar entri kalender.
    $byDate = [];
    foreach ($agenda as $event) {
        foreach (\Carbon\CarbonPeriod::create($event['start'], $event['end']) as $day) {
            $byDate[$day->toDateString()][] = ['label' => $event['short'], 'href' => url('/events/'.$event['slug'])];
        }
        if (! empty($event['racepack'])) {
            $byDate[$event['racepack']][] = ['label' => 'Racepack', 'href' => url('/racepack')];
        }
    }

    $monthTitle = $month->copy()->locale('id')->translatedFormat('F Y');
    $offset = $month->dayOfWeekIso - 1; // Senin = 0
    $daysInMonth = $month->daysInMonth;
    $cells = (int) (ceil(($offset + $daysInMonth) / 7) * 7);
    $weekdays = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];
    $prevUrl = url()->current().'?month='.$month->copy()->subMonth()->format('Y-m');
    $nextUrl = url()->current().'?month='.$month->copy()->addMonth()->format('Y-m');
@endphp

@section('content')
<div data-surface="light" class="bg-surface px-6 pb-20 pt-38 lg:px-20">
    <div class="mx-auto flex max-w-[1280px] flex-col gap-8">

        <p class="text-label font-medium text-accent">PLAN YOUR RACE</p>

        <header class="flex flex-col gap-2">
            <h1 class="text-heading font-bold">Kalender langkah berikutnya.</h1>
            <p class="text-body text-ink-soft">Simpan tanggal penting, dari racepack collection hingga garis start.</p>
        </header>

        {{-- Navigasi bulan --}}
        <div class="flex items-center justify-center gap-2">
            <a href="{{ $prevUrl }}" aria-label="Bulan sebelumnya"
               class="flex size-11 items-center justify-center rounded-full text-ink transition-colors duration-220 ease-out hover:bg-surface-subtle hover:text-accent active:bg-brand-soft">
                <x-ui.icon name="caret-left" class="size-6" />
            </a>
            <h2 class="w-60 text-center text-heading font-bold" aria-live="polite">{{ $monthTitle }}</h2>
            <a href="{{ $nextUrl }}" aria-label="Bulan berikutnya"
               class="flex size-11 items-center justify-center rounded-full text-ink transition-colors duration-220 ease-out hover:bg-surface-subtle hover:text-accent active:bg-brand-soft">
                <x-ui.icon name="caret-right" class="size-6" />
            </a>
        </div>

        {{-- Kalender --}}
        <div class="overflow-x-auto rounded-panel border border-line bg-surface">
            <div class="flex min-w-[720px] flex-col gap-2 p-6">
                <div class="grid grid-cols-7 gap-2">
                    @foreach ($weekdays as $weekday)
                        <p class="p-2 text-caption text-ink-soft">{{ $weekday }}</p>
                    @endforeach
                </div>

                <div class="grid grid-cols-7 gap-2">
                    @for ($i = 0; $i < $cells; $i++)
                        @php
                            $day = $i - $offset + 1;
                            $inMonth = $day >= 1 && $day <= $daysInMonth;
                            $entries = $inMonth ? ($byDate[$month->copy()->day($day)->toDateString()] ?? []) : [];
                            $highlight = count($entries) > 0;
                        @endphp

                        <div @class(['flex min-h-25 flex-col gap-2 p-3', 'bg-surface-subtle' => ! $highlight, 'bg-brand-soft' => $highlight])>
                            @if ($inMonth)
                                <span @class(['text-label font-medium', 'text-ink' => ! $highlight, 'text-accent' => $highlight])>{{ $day }}</span>

                                @foreach ($entries as $entry)
                                    <x-ui.link-pill :href="$entry['href']" class="w-full">{{ $entry['label'] }}</x-ui.link-pill>
                                @endforeach
                            @endif
                        </div>
                    @endfor
                </div>
            </div>
        </div>

        {{-- Agenda --}}
        <header class="flex flex-col gap-2">
            <h2 class="text-heading font-bold">Agenda berikutnya</h2>
            <p class="text-body text-ink-soft">Racepack, race day, dan event berikutnya.</p>
        </header>

        @foreach ($agenda as $event)
            <div class="flex flex-col gap-4 md:flex-row md:items-start md:gap-6">
                <dl class="flex flex-col gap-1.5 md:w-70">
                    <dt class="text-caption text-ink-soft">Tanggal</dt>
                    <dd class="text-label font-medium text-ink">{{ $event['date'] }}</dd>
                </dl>

                <dl class="flex flex-col gap-1.5 md:flex-1">
                    <dt class="text-caption text-ink-soft">Event</dt>
                    <dd class="text-label font-medium text-ink">{{ $event['title'] }}</dd>
                </dl>

                <x-ui.button variant="secondary" size="cta" class="min-w-60" :href="url('/events/'.$event['slug'])">Detail event</x-ui.button>
            </div>

            <hr class="border-line">
        @endforeach
    </div>
</div>
@endsection
