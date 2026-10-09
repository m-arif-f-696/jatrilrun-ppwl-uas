@extends('layouts.public')

@section('title', 'Bali Trail Run 2026 — Jatrilrun')

@php
    // TODO: ganti dengan data detail event dari backend (per slug).
    $events = [
        'bali-trail-run-2026' => [
            'title' => 'Bali Trail Run 2026',
            'breadcrumb' => 'Bali Trail Run',
            'status' => ['tone' => 'available', 'label' => 'Pendaftaran tersedia'],
            'summary' => 'Jelajahi jalur pegunungan Bali. Temukan kategori yang sesuai dan persiapkan race-mu dengan informasi yang jelas.',
            'meta' => '12–15 Oktober 2026 · Bali',
            'image' => 'images/events/bali-trail-run.jpg', // opsional: ganti ke foto hero khusus (1440×400)
            'headline' => 'Trail run di jalur pegunungan Bali.',
            'description' => 'Bali Trail Run 2026 menghadirkan pilihan kategori 30K, 50K, dan 100K. Pelajari detail rute, perlengkapan wajib, serta jadwal racepack sebelum mendaftar. Informasi resmi penyelenggara menjadi acuan utama pada hari perlombaan.',
            'facts' => ['Tanggal' => '12–15 Oktober 2026', 'Lokasi' => 'Bali', 'Jadwal Pendaftaran' => 'Mengikuti pengumuman resmi'],
            'categories' => [
                ['distance' => '30K', 'price' => 'Rp450.000', 'info' => '1.450 m elevasi · COT 8 jam'],
                ['distance' => '50K', 'price' => 'Rp750.000', 'info' => 'Detail rute mengikuti pengumuman resmi'],
                ['distance' => '100K', 'price' => 'Segera diumumkan', 'info' => 'Informasi kategori sedang disiapkan'],
            ],
        ],
        'merapi-run-2026' => [
            'title' => 'Merapi Run 2026',
            'breadcrumb' => 'Merapi Run',
            'status' => ['tone' => 'available', 'label' => 'Pendaftaran tersedia'],
            'summary' => 'Lari di kawasan lereng Merapi. Pilih kategori yang sesuai dan siapkan race-mu dengan informasi yang jelas.',
            'meta' => '24–25 November 2026 · Sleman',
            'image' => 'images/events/merapi-run.jpg',
            'headline' => 'Road run di kawasan lereng Merapi.',
            'description' => 'Merapi Run 2026 menghadirkan pilihan kategori 10K, 25K, dan 50K. Informasi resmi penyelenggara menjadi acuan utama pada hari perlombaan.',
            'facts' => ['Tanggal' => '24–25 November 2026', 'Lokasi' => 'Sleman', 'Jadwal Pendaftaran' => 'Mengikuti pengumuman resmi'],
            'categories' => [
                ['distance' => '10K', 'price' => 'Segera diumumkan', 'info' => 'Informasi kategori sedang disiapkan'],
                ['distance' => '25K', 'price' => 'Segera diumumkan', 'info' => 'Informasi kategori sedang disiapkan'],
                ['distance' => '50K', 'price' => 'Segera diumumkan', 'info' => 'Informasi kategori sedang disiapkan'],
            ],
        ],

        'jogja-ultra-2026' => [
            'title' => 'Jogja Ultra 2026',
            'breadcrumb' => 'Jogja Ultra',
            'status' => ['tone' => 'available', 'label' => 'Pendaftaran tersedia'],
            'summary' => 'Tantang dirimu di jalur ultra Yogyakarta. Pilih kategori yang sesuai dan siapkan race-mu dengan informasi yang jelas.',
            'meta' => '6–7 Desember 2026 · Yogyakarta',
            'image' => 'images/events/jogja-ultra.jpg',
            'headline' => 'Trail run ultra di Yogyakarta.',
            'description' => 'Jogja Ultra 2026 menghadirkan pilihan kategori 15K, 30K, dan 60K. Informasi resmi penyelenggara menjadi acuan utama pada hari perlombaan.',
            'facts' => ['Tanggal' => '6–7 Desember 2026', 'Lokasi' => 'Yogyakarta', 'Jadwal Pendaftaran' => 'Mengikuti pengumuman resmi'],
            'categories' => [
                ['distance' => '15K', 'price' => 'Segera diumumkan', 'info' => 'Informasi kategori sedang disiapkan'],
                ['distance' => '30K', 'price' => 'Segera diumumkan', 'info' => 'Informasi kategori sedang disiapkan'],
                ['distance' => '60K', 'price' => 'Segera diumumkan', 'info' => 'Informasi kategori sedang disiapkan'],
            ],
        ],
    ];

    $event = $events[$slug] ?? abort(404);
@endphp

@section('content')

{{-- Hero --}}
<section data-surface="inverse" class="relative flex min-h-[400px] flex-col justify-center gap-4 overflow-hidden bg-inverse px-6 pb-6 pt-20 text-inverse-ink lg:px-20">
    <img src="{{ asset($event['image']) }}" alt="" class="absolute inset-0 size-full object-cover">
    <div class="absolute inset-0 bg-linear-to-r from-black/86 to-black/10"></div>

    <div class="relative flex max-w-157 flex-col items-start gap-3">
        <x-ui.event-status :tone="$event['status']['tone']">{{ $event['status']['label'] }}</x-ui.event-status>
        <h1 class="text-4xl/tight font-bold lg:text-display/15">{{ $event['title'] }}</h1>
    </div>

    <p class="relative max-w-127 text-body">{{ $event['summary'] }}</p>
    <p class="relative text-body">{{ $event['meta'] }}</p>
</section>

{{-- Informasi event --}}
<section data-surface="light" class="bg-surface px-6 pb-20 pt-14 lg:px-20">
    <div class="mx-auto flex max-w-[1280px] flex-col gap-10">

        <nav aria-label="Breadcrumb" class="flex items-start gap-2">
            <x-ui.link-pill :href="url('/events')" class="w-20">Event</x-ui.link-pill>
            <span class="text-body-sm text-ink-soft" aria-hidden="true">/</span>
            <x-ui.link-pill :href="url()->current()" aria-current="page" class="w-32">{{ $event['breadcrumb'] }}</x-ui.link-pill>
        </nav>

        <p class="text-label font-medium text-accent">EVENT INFORMATION</p>

        <div class="flex flex-col gap-3">
            <h2 class="text-heading font-bold">Tentang event</h2>
            <p class="max-w-240 text-title font-medium text-ink-soft">{{ $event['headline'] }}</p>
            <p class="max-w-240 text-[18px]/[26px] text-ink-soft">{{ $event['description'] }}</p>
        </div>

        <dl class="grid gap-6 md:grid-cols-3 md:gap-10">
            @foreach ($event['facts'] as $term => $value)
                <div class="flex flex-col gap-1.5">
                    <dt class="text-caption text-ink-soft">{{ $term }}</dt>
                    <dd class="text-label font-medium text-ink">{{ $value }}</dd>
                </div>
            @endforeach
        </dl>

        <div class="flex flex-col gap-2">
            <h2 class="text-heading font-bold">Pilih kategori</h2>
            <p class="text-body text-ink-soft">Periksa detail kategori sebelum melanjutkan pendaftaran.</p>
        </div>

        <div class="grid gap-10 lg:grid-cols-3">
            @foreach ($event['categories'] as $category)
                <x-event.category-card :href="url('/events')" :distance="$category['distance']" :price="$category['price']" :info="$category['info']" />
            @endforeach
        </div>

        <x-ui.notice title="Periksa informasi kategori">Rute, perlengkapan wajib, dan fasilitas mengikuti informasi resmi pada masing-masing kategori.</x-ui.notice>

        <x-ui.button variant="secondary" size="cta" :href="url('/schedule')" class="min-w-54 self-start">Jadwal racepack</x-ui.button>
    </div>
</section>

@endsection
