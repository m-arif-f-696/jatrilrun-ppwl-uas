@extends('layouts.public')

@section('title', 'Event — Jatrilrun')

@php
    // TODO: ganti dengan data event dari backend.
    $events = [
        ['slug' => 'bali-trail-run-2026', 'title' => 'Bali Trail Run 2026', 'date' => '12–15 Okt 2026 · Bali', 'location' => 'Bali', 'month' => 10, 'category' => 'trail', 'type' => 'trail', 'typeLabel' => 'Trail Run', 'distances' => ['30K', '50K', '100K'], 'image' => 'images/events/bali-trail-run.jpg'],
        ['slug' => 'merapi-run-2026', 'title' => 'Merapi Run 2026', 'date' => '24–25 Nov 2026 · Sleman', 'location' => 'Sleman', 'month' => 11, 'category' => 'road', 'type' => 'run', 'typeLabel' => 'Run', 'distances' => ['10K', '25K', '50K'], 'image' => 'images/events/merapi-run.jpg'],
        ['slug' => 'jogja-ultra-2026', 'title' => 'Jogja Ultra 2026', 'date' => '6–7 Des 2026 · Yogyakarta', 'location' => 'Yogyakarta', 'month' => 12, 'category' => 'trail', 'type' => 'trail', 'typeLabel' => 'Trail Run', 'distances' => ['15K', '30K', '60K'], 'image' => 'images/events/jogja-ultra.jpg'],
    ];

    // Data ringkas untuk filter di sisi klien (urutan sama dengan kartu).
    $index = collect($events)->map(fn ($e) => [
        'category' => $e['category'],
        'month' => $e['month'],
        'text' => mb_strtolower($e['title'].' '.$e['location']),
    ])->all();

    $categories = ['all' => 'Semua event', 'trail' => 'Trail Run', 'road' => 'Road Run', 'challenge' => 'Challenge'];
    $typeOptions = ['all' => 'Semua jenis'] + array_slice($categories, 1, null, true);
    $monthOptions = ['all' => 'Semua bulan', 1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'];
@endphp

@section('content')
<section data-surface="light" x-data="exploreEvents(@js($index))" class="bg-surface px-6 pb-20 pt-38 lg:px-20">
    <div class="mx-auto flex max-w-[1280px] flex-col gap-10">

        <p class="text-label font-medium text-accent">FIND YOUR NEXT CHALLENGE</p>

        <header class="flex flex-col gap-2">
            <h1 class="text-heading font-bold">Event untuk langkah berikutnya.</h1>
            <p class="text-body text-ink-soft">Jelajahi trail run, road run, dan challenge. Pilih pengalaman yang sesuai dengan targetmu.</p>
        </header>

        {{-- Pencarian dan filter --}}
        <form @submit.prevent="apply()" class="flex flex-col gap-6 rounded-panel border border-line p-6">
            <div class="grid gap-6 lg:grid-cols-[560fr_300fr_324fr]">
                <x-ui.input label="Cari event" name="q" placeholder="Nama event atau lokasi" autocomplete="off" x-model="draft.q" />
                <x-ui.select label="Jenis event" name="category" :options="$typeOptions" x-model="draft.category" />
                <x-ui.select label="Bulan" name="month" :options="$monthOptions" x-model="draft.month" />
            </div>

            <div class="flex flex-wrap gap-4">
                <x-ui.button type="submit" size="cta" class="min-w-40">Cari event</x-ui.button>
                <x-ui.button variant="link" size="link" class="min-w-36" @click="reset()">Reset filter</x-ui.button>
            </div>
        </form>

        {{-- Tab kategori --}}
        <div role="tablist" aria-label="Kategori event" class="flex flex-wrap gap-2">
            @foreach ($categories as $key => $label)
                <x-ui.link-pill
                    role="tab"
                    :selected="$loop->first"
                    class="{{ $loop->first ? 'w-30' : 'w-28' }}"
                    @click="setCategory('{{ $key }}')"
                    x-bind:data-selected="applied.category === '{{ $key }}'"
                    x-bind:aria-selected="applied.category === '{{ $key }}'"
                >{{ $label }}</x-ui.link-pill>
            @endforeach
        </div>

        <p class="text-label font-medium text-ink-soft" x-text="count + ' event mendatang'">{{ count($events) }} event mendatang</p>

        {{-- Daftar event --}}
        <h2 class="sr-only">Daftar event</h2>
        <div class="grid gap-10 lg:grid-cols-3">
            @foreach ($events as $event)
                <div x-show="matches({{ $loop->index }})" class="contents">
                    <x-event.card :slug="$event['slug']" :href="route('events.show', $event['slug'])" :title="$event['title']" :date="$event['date']" :type="$event['type']" :type-label="$event['typeLabel']" :distances="$event['distances']" :image="$event['image']" />
                </div>
            @endforeach
        </div>

        <x-ui.notice title="Belum menemukan event yang cocok?">Cek jadwal untuk merencanakan race dan pengambilan racepack berikutnya.</x-ui.notice>

        <x-ui.button variant="secondary" size="cta" :href="url('/schedule')" class="min-w-44 self-start">Buka jadwal</x-ui.button>
    </div>
</section>
@endsection