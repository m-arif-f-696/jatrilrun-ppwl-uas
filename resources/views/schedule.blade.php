@extends('layouts.public')

@section('title', 'Jadwal event — Jatrilrun')

@php
    // Bulan yang ditampilkan: ?month=2026-10 (default bulan ini). Data event diambil dari API lewat Alpine.
    try {
        $month = \Illuminate\Support\Carbon::createFromFormat('!Y-m', (string) request('month', now()->format('Y-m')))->startOfMonth();
    } catch (\Throwable) {
        $month = now()->startOfMonth();
    }
@endphp

@section('content')
<div x-data="scheduleCalendar({ month: @js($month->format('Y-m')) })" data-surface="light" class="bg-surface px-6 pb-20 pt-38 lg:px-20">
    <div class="mx-auto flex max-w-[1280px] flex-col gap-8">

        <p class="text-label font-medium text-accent">PLAN YOUR RACE</p>

        <header class="flex flex-col gap-2">
            <h1 class="text-heading font-bold">Kalender langkah berikutnya.</h1>
            <p class="text-body text-ink-soft">Simpan tanggal penting, dari racepack collection hingga garis start.</p>
        </header>

        <p x-cloak x-show="error" x-text="error" class="text-body-sm text-error-text"></p>

        {{-- Navigasi bulan --}}
        <div class="flex items-center justify-center gap-2">
            <a x-bind:href="prevUrl" href="#" aria-label="Bulan sebelumnya"
               class="flex size-11 items-center justify-center rounded-full text-ink transition-colors duration-220 ease-out hover:bg-surface-subtle hover:text-accent active:bg-brand-soft">
                <x-ui.icon name="caret-left" class="size-6" />
            </a>
            <h2 class="w-60 text-center text-heading font-bold capitalize" aria-live="polite" x-text="title">{{ $month->copy()->locale('id')->translatedFormat('F Y') }}</h2>
            <a x-bind:href="nextUrl" href="#" aria-label="Bulan berikutnya"
               class="flex size-11 items-center justify-center rounded-full text-ink transition-colors duration-220 ease-out hover:bg-surface-subtle hover:text-accent active:bg-brand-soft">
                <x-ui.icon name="caret-right" class="size-6" />
            </a>
        </div>

        {{-- Kalender --}}
        <div class="overflow-x-auto rounded-panel border border-line bg-surface">
            <div class="flex min-w-[720px] flex-col gap-2 p-6">
                <div class="grid grid-cols-7 gap-2">
                    <template x-for="weekday in weekdays" :key="weekday">
                        <p class="p-2 text-caption text-ink-soft" x-text="weekday"></p>
                    </template>
                </div>

                <div class="grid grid-cols-7 gap-2">
                    <template x-for="(cell, i) in cells" :key="i">
                        <div class="flex min-h-25 flex-col gap-2 p-3" x-bind:class="cell.highlight ? 'bg-brand-soft' : 'bg-surface-subtle'">
                            <span x-show="cell.inMonth" class="text-label font-medium" x-bind:class="cell.highlight ? 'text-accent' : 'text-ink'" x-text="cell.day"></span>

                            <template x-for="entry in cell.entries" :key="entry.href">
                                <x-ui.link-pill href="#" x-bind:href="entry.href" class="w-full" x-text="entry.label"></x-ui.link-pill>
                            </template>
                        </div>
                    </template>
                </div>
            </div>
        </div>

        {{-- Agenda --}}
        <header class="flex flex-col gap-2">
            <h2 class="text-heading font-bold">Agenda berikutnya</h2>
            <p class="text-body text-ink-soft">Race day dan event berikutnya.</p>
        </header>

        <p x-show="loading" class="text-body text-ink-soft">Memuat jadwal…</p>
        <p x-cloak x-show="!loading && !error && !agenda.length" class="text-body text-ink-soft">Belum ada event terjadwal.</p>

        <template x-for="event in agenda" :key="event.href">
            <div class="flex flex-col gap-8">
                <div class="flex flex-col gap-4 md:flex-row md:items-start md:gap-6">
                    <dl class="flex flex-col gap-1.5 md:w-70">
                        <dt class="text-caption text-ink-soft">Tanggal</dt>
                        <dd class="text-label font-medium text-ink" x-text="event.date"></dd>
                    </dl>

                    <dl class="flex flex-col gap-1.5 md:flex-1">
                        <dt class="text-caption text-ink-soft">Event</dt>
                        <dd class="text-label font-medium text-ink" x-text="event.title"></dd>
                    </dl>

                    <x-ui.button variant="secondary" size="cta" class="min-w-60" href="#" x-bind:href="event.href">Detail event</x-ui.button>
                </div>

                <hr class="border-line">
            </div>
        </template>
    </div>
</div>
@endsection
