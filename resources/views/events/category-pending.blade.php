@extends('layouts.public')

@php
    // TODO: ganti dengan data event dan kategori dari backend.
    // Kategori yang belum punya info cukup ditulis ['distance' => 'xxK'].
    $events = [
        'bali-trail-run-2026' => [
            'name' => 'Bali Trail Run',
            'title' => 'Bali Trail Run 2026',
            'categories' => [
                '50k' => ['distance' => '50K', 'summary' => 'Kuota 200 peserta · Level 3', 'price' => 'Rp750.000', 'cta' => ['label' => 'Daftar kategori 50K', 'light' => true]],
                '100k' => ['distance' => '100K'],
            ],
        ],
        'merapi-run-2026' => [
            'name' => 'Merapi Run',
            'title' => 'Merapi Run 2026',
            'categories' => [
                '10k' => ['distance' => '10K', 'summary' => 'Merapi Run 2026 · 24 November 2026', 'price' => 'Rp300.000', 'cta' => ['label' => 'Lanjutkan registrasi 10K', 'light' => false]],
                '25k' => ['distance' => '25K'],
                '50k' => ['distance' => '50K'],
            ],
        ],
        'jogja-ultra-2026' => [
            'name' => 'Jogja Ultra',
            'title' => 'Jogja Ultra 2026',
            'categories' => [
                '15k' => ['distance' => '15K'],
                '30k' => ['distance' => '30K'],
                '60k' => ['distance' => '60K'],
            ],
        ],
    ];

    $event = $events[$slug] ?? abort(404);
    $item = $event['categories'][$categorySlug] ?? abort(404);

    $category = [
        'eventName' => $event['name'],
        'eventUrl' => url('/events/'.$slug),
        'distance' => $item['distance'],
        'eyebrow' => 'RACE CATEGORY',
        'headline' => $item['distance'].' · '.$event['title'],
        'summary' => $item['summary'] ?? 'Detail kategori belum disediakan',
        'sections' => [
            ['Rute & elevasi', 'Peta rute, jarak checkpoint, elevasi, dan cut-off time menunggu informasi resmi penyelenggara.'],
            ['Perlengkapan & aturan', 'Daftar perlengkapan wajib dan ketentuan teknis akan ditampilkan setelah dikonfirmasi penyelenggara.'],
        ],
        'price' => $item['price'] ?? 'Segera diumumkan',
        'cta' => $item['cta'] ?? null,
        'note' => 'Informasi rute, elevasi, perlengkapan, dan cut-off akan diperbarui oleh penyelenggara.',
    ];
@endphp

@section('title', $category['headline'].' — Jatrilrun')

@section('content')
<div data-surface="light" class="bg-surface px-6 pb-24 pt-32 lg:px-40">
    <div class="mx-auto flex max-w-[1120px] flex-col gap-10">

        <x-ui.breadcrumb :items="[['Event', url('/events'), 'w-20'], [$category['eventName'], $category['eventUrl'], 'w-32'], [$category['distance'], null, 'w-20']]" />

        <p class="text-label font-medium text-accent">{{ $category['eyebrow'] }}</p>

        <header class="flex flex-col gap-2">
            <h1 class="text-4xl/tight font-bold lg:text-display">{{ $category['headline'] }}</h1>
            <p class="text-body text-ink-soft">{{ $category['summary'] }}</p>
        </header>

        <div class="flex flex-col gap-8">
            @foreach ($category['sections'] as [$title, $text])
                <section class="flex flex-col gap-4 rounded-panel bg-surface-subtle p-8">
                    <h2 class="text-section font-bold">{{ $title }}</h2>
                    <p class="text-body text-ink-soft">{{ $text }}</p>
                </section>
            @endforeach
        </div>

        <section class="flex flex-col gap-6 rounded-panel bg-inverse p-10 text-inverse-ink">
            <p class="text-4xl/tight font-bold lg:text-display">{{ $category['price'] }}</p>
            <p class="text-body text-on-dark-secondary">{{ $category['note'] }}</p>

            <x-ui.notice title="Periksa informasi resmi sebelum mendaftar">Pastikan informasi teknis kategori sudah lengkap sebelum hari perlombaan.</x-ui.notice>

            @if ($category['cta'] === null)
                <x-ui.button variant="secondary" size="xl" class="min-w-66 self-start" :href="null" :disabled="true">Pendaftaran belum tersedia</x-ui.button>
            @elseif ($category['cta']['light'])
                <x-ui.button variant="secondary" size="xl" class="min-w-66 self-start" href="#">{{ $category['cta']['label'] }}</x-ui.button>
            @else
                <x-ui.button size="xl" class="min-w-66 self-start" href="#">{{ $category['cta']['label'] }}</x-ui.button>
            @endif
        </section>

        <x-ui.button variant="link" size="cta" class="min-w-55 self-start" :href="$category['eventUrl']">Kembali ke event</x-ui.button>
    </div>
</div>
@endsection