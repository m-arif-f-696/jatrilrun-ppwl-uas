@extends('layouts.public')

@section('title', '30K — Bali Trail Run 2026 — Jatrilrun')

@php
    // TODO: ganti dengan data kategori dari backend (per event + kategori).
    $category = [
        'eventName' => 'Bali Trail Run',
        'eventUrl' => url('/events/'.$slug),
        'distance' => '30K',
        'eyebrow' => 'BALI TRAIL RUN 2026',
        'headline' => '30K. Lebih jauh dari rutinitas.',
        'summary' => 'Pahami rute, batas waktu, dan perlengkapan sebelum berada di garis start.',
        'stats' => [
            ['Jarak', '30 KM', 'Kategori trail run'],
            ['Elevation gain', '1.450 M', 'Elevation loss 1.280 m'],
            ['Cut-off time', '8 JAM', 'Start 05.00 WITA'],
            ['Titik tertinggi', '2.100 M', 'Di atas permukaan laut'],
        ],
        'gpx' => ['name' => 'bali-30k.gpx', 'url' => null], // isi url saat file GPX resmi tersedia
        'checkpoints' => [
            ['Aid station 1', 'KM 10', '—'],
            ['Checkpoint 1', 'KM 15', '04:00 dari start'],
            ['Aid station 2', 'KM 22', '—'],
            ['Finish', 'KM 30', '08:00 dari start'],
        ],
        'gear' => ['Hydration vest', 'Peluit', 'Headlamp'],
        'rules' => [
            'Ikuti jalur resmi, patuhi instruksi marshal, dan jaga kebersihan sepanjang rute.',
            'Detail fasilitas, drop bag, serta ketentuan teknis tambahan menunggu pengumuman resmi.',
        ],
        'badge' => ['label' => '30K · Trail Run', 'tone' => 'trail'],
        'price' => 'Rp450.000',
        'facts' => ['Tanggal' => '12 Oktober 2026', 'Lokasi' => 'Bali', 'Kapasitas kategori' => '300 peserta'],
    ];
@endphp

@section('content')
<div data-surface="light" class="bg-surface px-6 pb-24 pt-32 lg:px-40">
    <div class="mx-auto flex max-w-[1120px] flex-col gap-12">

        <x-ui.breadcrumb :items="[['Event', url('/events'), 'w-20'], [$category['eventName'], $category['eventUrl'], 'w-32'], [$category['distance'], null, 'w-20']]" />

        <p class="text-label font-medium text-accent">{{ $category['eyebrow'] }}</p>

        <header class="flex flex-col gap-2">
            <h1 class="text-4xl/tight font-bold lg:text-headline-sm">{{ $category['headline'] }}</h1>
            <p class="text-body text-ink-soft">{{ $category['summary'] }}</p>
        </header>

        {{-- Statistik rute --}}
        <dl class="grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($category['stats'] as [$label, $value, $note])
                <div class="flex flex-col gap-3 rounded-panel bg-surface-subtle p-6">
                    <dt class="text-body-sm text-ink-soft">{{ $label }}</dt>
                    <dd class="text-heading font-bold text-ink">{{ $value }}</dd>
                    <dd class="text-caption text-ink-soft">{{ $note }}</dd>
                </div>
            @endforeach
        </dl>

        {{-- Rute dan checkpoint --}}
        <section class="flex flex-col gap-8">
            <div class="flex flex-col gap-2">
                <h2 class="text-section font-bold">Rute &amp; elevasi</h2>
                <p class="text-body-sm text-ink-soft">Kenali lintasan sebelum race day.</p>
            </div>

            <div class="flex flex-col items-center gap-4 rounded-panel bg-surface-subtle p-8 text-center">
                <x-ui.icon name="map-pin" class="size-12 text-ink" />
                <h3 class="text-title font-bold">Rute akan tampil di sini</h3>
                <p class="max-w-160 text-body-sm text-ink-soft">Peta dan profil elevasi mengikuti file GPX resmi dari penyelenggara.</p>
                <x-ui.badge tone="neutral" class="min-w-40">{{ $category['gpx']['name'] }}</x-ui.badge>
                <x-ui.button variant="tonal" size="cta" class="min-w-46" :href="$category['gpx']['url']" :disabled="! $category['gpx']['url']">Unduh GPX</x-ui.button>
                <p class="text-caption text-ink-soft">GPX resmi akan tersedia setelah diperbarui penyelenggara.</p>
            </div>

            <div class="flex flex-col gap-2">
                <h2 class="text-section font-bold">Checkpoint &amp; aid station</h2>
                <p class="text-body-sm text-ink-soft">Rencanakan ritme lari dan kebutuhan logistikmu.</p>
            </div>

            <div class="overflow-hidden rounded-control border border-line bg-surface">
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[640px] table-fixed text-left">
                        <thead class="bg-surface-subtle text-caption text-ink-soft">
                            <tr>
                                <th scope="col" class="w-2/5 p-4 font-normal">Titik</th>
                                <th scope="col" class="w-1/5 p-4 font-normal">Jarak</th>
                                <th scope="col" class="w-2/5 p-4 font-normal">Batas waktu</th>
                            </tr>
                        </thead>
                        <tbody class="text-body-sm text-ink">
                            @foreach ($category['checkpoints'] as [$point, $distance, $limit])
                                <tr class="border-t border-line">
                                    <th scope="row" class="p-4 font-normal">{{ $point }}</th>
                                    <td class="p-4">{{ $distance }}</td>
                                    <td class="p-4">{{ $limit }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        {{-- Perlengkapan dan aturan --}}
        <div class="flex flex-col gap-10">
            <section class="flex flex-col gap-6 rounded-panel bg-surface-subtle p-8">
                <h2 class="text-section font-bold">Perlengkapan wajib</h2>

                <ul class="flex flex-col gap-6">
                    @foreach ($category['gear'] as $item)
                        <li class="flex items-start gap-3 text-body text-ink">
                            <x-ui.icon name="check-circle" class="mt-[3px] size-5 shrink-0" />
                            {{ $item }}
                        </li>
                    @endforeach
                </ul>

                <p class="text-caption text-ink-soft">Periksa pembaruan teknis dari penyelenggara sebelum race day.</p>
            </section>

            <section class="flex flex-col gap-6 rounded-panel bg-surface-subtle p-8">
                <h2 class="text-section font-bold">Aturan &amp; fasilitas</h2>

                @foreach ($category['rules'] as $rule)
                    <p class="text-body-sm text-ink-soft">{{ $rule }}</p>
                @endforeach

                <x-ui.button variant="link" size="cta" class="min-w-40 self-start" :href="url('/faq')">Lihat FAQ</x-ui.button>
            </section>
        </div>

        {{-- Registrasi --}}
        <section class="flex flex-col gap-6 rounded-panel bg-inverse p-10 text-inverse-ink">
            <x-ui.badge :tone="$category['badge']['tone']" class="min-w-36 self-start">{{ $category['badge']['label'] }}</x-ui.badge>

            <p class="text-4xl/tight font-bold lg:text-headline-sm">{{ $category['price'] }}</p>
            <p class="text-body-sm text-on-dark-secondary">Biaya pendaftaran per peserta</p>

            <hr class="border-line-strong">

            <dl class="grid gap-6 md:grid-cols-3 md:gap-8">
                @foreach ($category['facts'] as $term => $value)
                    <div class="flex flex-col gap-1.5">
                        <dt class="text-caption text-on-dark-secondary">{{ $term }}</dt>
                        <dd class="text-label font-medium text-inverse-ink">{{ $value }}</dd>
                    </div>
                @endforeach
            </dl>

            {{-- TODO: arahkan ke alur registrasi (belum ada desainnya di slicing ini) --}}
            <x-ui.button size="xl" class="min-w-66 self-start" href="#">Daftar sekarang</x-ui.button>

            <p class="text-body-sm text-on-dark-secondary">Lengkapi profil runner sebelum mengonfirmasi registrasi.</p>

            <x-ui.link-pill theme="dark" :href="$category['eventUrl']" class="w-55 self-start border border-line-strong">Kembali ke event</x-ui.link-pill>
        </section>
    </div>
</div>
@endsection
