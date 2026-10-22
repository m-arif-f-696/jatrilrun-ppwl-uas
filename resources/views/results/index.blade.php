@extends('layouts.public')

@section('title', 'Hasil event — Jatrilrun')

@php
    // TODO: ganti dengan data arsip event selesai dari backend.
    $events = [
        ['slug' => 'bali-trail-run-2026', 'title' => 'Bali Trail Run 2026', 'date' => '12–15 Sep 2026 · Bali', 'location' => 'Bali', 'start' => '2026-09-12', 'end' => '2026-09-15', 'type' => 'trail', 'typeLabel' => 'Trail Run', 'distances' => ['30K', '50K', '100K'], 'image' => 'images/events/bali-trail-run.jpg'],
        ['slug' => 'merapi-run-2026', 'title' => 'Merapi Run 2026', 'date' => '24–25 Agu 2026 · Sleman', 'location' => 'Sleman', 'start' => '2026-08-24', 'end' => '2026-08-25', 'type' => 'run', 'typeLabel' => 'Run', 'distances' => ['10K', '25K', '50K'], 'image' => 'images/events/merapi-run.jpg'],
        ['slug' => 'jogja-ultra-2026', 'title' => 'Jogja Ultra 2026', 'date' => '6–7 Jun 2026 · Yogyakarta', 'location' => 'Yogyakarta', 'start' => '2026-06-06', 'end' => '2026-06-07', 'type' => 'trail', 'typeLabel' => 'Trail Run', 'distances' => ['15K', '30K', '60K'], 'image' => 'images/events/jogja-ultra.jpg'],
    ];

    // Data ringkas untuk filter di sisi klien (urutan sama dengan kartu).
    $index = collect($events)->map(fn ($e) => [
        'start' => $e['start'],
        'end' => $e['end'],
        'text' => mb_strtolower($e['title'].' '.$e['location']),
    ])->all();

    $perPage = 9;
    $pages = max(1, (int) ceil(count($events) / $perPage));
    $page = min($pages, max(1, (int) request('page', 1)));
@endphp

@section('content')
<div data-surface="light" x-data="resultsArchive(@js($index))" class="bg-surface px-6 pb-20 pt-38 lg:px-20">
    <div class="mx-auto flex max-w-[1280px] flex-col gap-10">

        <p class="text-label font-medium text-accent">THE FINISH LINE</p>

        <header class="flex flex-col gap-2">
            <h1 class="text-heading font-bold">Setiap finish punya cerita.</h1>
            <p class="text-body text-ink-soft">Temukan hasil event yang sudah selesai. Cari nama event atau gunakan rentang tanggal pelaksanaan.</p>
        </header>

        {{-- Pencarian, rentang tanggal, urutan --}}
        <div class="flex flex-col gap-4">
            <form @submit.prevent="apply()" class="grid items-end gap-4 md:grid-cols-2 lg:grid-cols-[600fr_240fr_240fr_152fr]">
                <x-ui.input label="Nama event" name="q" iconStart="magnifying-glass" placeholder="Cari nama event yang sudah selesai…" autocomplete="off" x-model="draft.q" class="md:col-span-2 lg:col-span-1" />
                <x-ui.input label="Dari tanggal" name="from" type="date" iconEnd="calendar-blank" x-model="draft.from" />
                <x-ui.input label="Sampai tanggal" name="to" type="date" iconEnd="calendar-blank" x-model="draft.to" />
                <x-ui.button type="submit" iconLeft="funnel" class="w-full">Terapkan</x-ui.button>
            </form>

            <div class="flex flex-wrap items-center gap-4">
                <p class="flex-1 text-label font-medium text-ink" x-text="count + ' event selesai'">{{ count($events) }} event selesai</p>
                <x-ui.button variant="link" size="compact" class="min-w-30" @click="reset()">Reset filter</x-ui.button>
                <label for="sort" class="text-body-sm text-ink-soft">Urutkan</label>
                <x-ui.select label="Urutkan" name="sort" compact hideLabel :options="['newest' => 'Terbaru', 'oldest' => 'Terlama']" x-model="sort" class="w-45" />
            </div>

            <p class="text-caption text-ink-soft">Cari berdasarkan nama event. Kosongkan tanggal untuk melihat seluruh arsip.</p>
        </div>

        {{-- Daftar event --}}
        <h2 class="sr-only">Daftar hasil event</h2>
        <div class="grid gap-10 lg:grid-cols-3">
            @foreach ($events as $event)
                <div x-show="matches({{ $loop->index }})" :style="{ order: order({{ $loop->index }}) }">
                    <x-event.card
                        base="results"
                        :slug="$event['slug']"
                        cta="Lihat hasil"
                        :title="$event['title']" :date="$event['date']" :type="$event['type']" :type-label="$event['typeLabel']"
                        :distances="$event['distances']" :image="$event['image']" />
                </div>
            @endforeach
        </div>

        <p x-cloak x-show="count === 0" class="text-body text-ink-soft">Tidak ada event yang cocok dengan filter.</p>

        {{-- Pagination --}}
        <nav aria-label="Halaman" class="flex flex-wrap items-center gap-3">
            <p class="flex-1 text-caption text-ink-soft" x-text="'Halaman {{ $page }} · ' + count + ' event selesai'">Halaman {{ $page }} · {{ count($events) }} event selesai</p>

            <x-ui.button variant="tonal" size="compact" class="min-w-32" :href="$page > 1 ? url()->current().'?page='.($page - 1) : null" :disabled="$page <= 1">Sebelumnya</x-ui.button>

            @for ($p = 1; $p <= $pages; $p++)
                @if ($p === $page)
                    <span aria-current="page" class="flex size-11 items-center justify-center rounded-control bg-brand font-button text-label font-semibold text-on-solid shadow-btn-rest">{{ $p }}</span>
                @else
                    <a href="{{ url()->current().'?page='.$p }}" class="flex size-11 items-center justify-center rounded-control bg-surface-subtle font-button text-label font-semibold text-ink-soft transition-colors duration-220 ease-out hover:bg-line hover:text-ink active:bg-brand-soft">{{ $p }}</a>
                @endif
            @endfor

            <x-ui.button variant="tonal" size="compact" class="min-w-30" :href="$page < $pages ? url()->current().'?page='.($page + 1) : null" :disabled="$page >= $pages">Berikutnya</x-ui.button>
        </nav>

        <x-ui.notice title="Tentang hasil perlombaan">Hasil mengikuti pembaruan penyelenggara. DNF berarti peserta tidak menyelesaikan perlombaan.</x-ui.notice>
    </div>
</div>
@endsection
