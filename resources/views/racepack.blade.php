@extends('layouts.public')

@section('title', 'Racepack collection — Jatrilrun')

@php
    // TODO: ganti dengan data jadwal racepack dari backend.
    $collections = [
        ['day' => '11', 'month' => 'OKT 2026', 'name' => 'Bali Trail Run 2026', 'time' => '10.00–18.00 WITA', 'place' => 'Race Village, Bali'],
        ['day' => '23', 'month' => 'NOV 2026', 'name' => 'Merapi Run 2026', 'time' => '10.00–17.00 WIB', 'place' => 'Race Village, Sleman'],
        ['day' => '05', 'month' => 'DES 2026', 'name' => 'Jogja Ultra 2026', 'time' => '10.00–17.00 WIB', 'place' => 'Race Village, Jogja'],
    ];
@endphp

@section('content')
<div data-surface="light" class="bg-surface px-6 pb-20 pt-38 lg:px-20">
    <div class="mx-auto flex max-w-[1280px] flex-col gap-10">

        <p class="text-label font-medium text-accent">BEFORE THE START</p>

        <x-ui.page-header title="Racepack collection" subtitle="Siapkan dokumenmu dan datang sesuai jadwal pengambilan racepack." />

        <x-ui.notice title="Bawa identitas dan QR ticket">Tunjukkan identitas peserta serta QR ticket dengan status terverifikasi saat pengambilan.</x-ui.notice>

        <ul class="flex flex-col gap-10">
            @foreach ($collections as $item)
                <li class="flex flex-col gap-6 rounded-card border border-line p-6 md:flex-row md:items-center">
                    <div class="flex h-25.5 w-30 shrink-0 flex-col items-center justify-center gap-1 bg-brand-soft text-accent">
                        <span class="text-heading font-bold">{{ $item['day'] }}</span>
                        <span class="text-caption">{{ $item['month'] }}</span>
                    </div>

                    <div class="flex flex-1 flex-col gap-3">
                        <h2 class="text-title font-bold text-ink">{{ $item['name'] }}</h2>

                        <dl class="grid gap-4 sm:grid-cols-[312px_1fr]">
                            <div class="flex flex-col gap-1">
                                <dt class="text-caption text-ink-soft">Waktu</dt>
                                <dd class="text-body text-ink">{{ $item['time'] }}</dd>
                            </div>
                            <div class="flex flex-col gap-1">
                                <dt class="text-caption text-ink-soft">Lokasi</dt>
                                <dd class="text-body text-ink">{{ $item['place'] }}</dd>
                            </div>
                        </dl>
                    </div>

                    {{-- TODO: arahkan ke halaman QR ticket (belum ada desainnya di slicing ini) --}}
                    <x-ui.button size="cta" class="w-full md:w-60" href="#">Buka QR ticket</x-ui.button>
                </li>
            @endforeach
        </ul>

        <x-ui.button variant="secondary" size="cta" :href="url('/schedule')" class="min-w-58 self-start">Lihat jadwal lengkap</x-ui.button>
    </div>
</div>
@endsection