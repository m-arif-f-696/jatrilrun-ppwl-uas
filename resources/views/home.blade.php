@extends('layouts.public')

@section('title', 'Jatrilrun — Lari. Lampaui batas.')

@php
    // TODO: ganti dengan data event dari backend.
    $events = [
        ['slug' => 'bali-trail-run-2026', 'title' => 'Bali Trail Run 2026', 'date' => '12–15 Okt 2026 · Bali', 'type' => 'trail', 'typeLabel' => 'Trail Run', 'distances' => ['30K', '50K', '100K'], 'image' => 'images/events/bali-trail-run.jpg'],
        ['slug' => 'merapi-run-2026', 'title' => 'Merapi Run 2026', 'date' => '24–25 Nov 2026 · Sleman', 'type' => 'run', 'typeLabel' => 'Run', 'distances' => ['10K', '25K', '50K'], 'image' => 'images/events/merapi-run.jpg'],
        ['slug' => 'jogja-ultra-2026', 'title' => 'Jogja Ultra 2026', 'date' => '6–7 Des 2026 · Yogyakarta', 'type' => 'trail', 'typeLabel' => 'Trail Run', 'distances' => ['15K', '30K', '60K'], 'image' => 'images/events/jogja-ultra.jpg'],
    ];

    $steps = [
        ['Temukan event', 'Bandingkan tanggal, lokasi, jarak, dan informasi rute.'],
        ['Daftar dengan yakin', 'Lengkapi profil dan ikuti instruksi pembayaran.'],
        ['Siap di garis start', 'Pantau verifikasi dan simpan QR ticket dari dashboard.'],
    ];

    $sponsors = ['nike' => 'Nike', 'adidas' => 'Adidas', 'newbalance' => 'New Balance', 'puma' => 'Puma', 'underarmour' => 'Under Armour'];
@endphp

@section('content')

{{-- Hero --}}
<section data-surface="inverse" class="relative flex min-h-[768px] items-end overflow-hidden bg-inverse px-6 pb-16 pt-24 lg:h-[768px] lg:px-20">
    <img src="{{ asset('images/home-hero.jpg') }}" alt="" class="absolute inset-0 size-full object-cover">
    <div class="absolute inset-0 bg-linear-to-r from-black/86 to-black/10"></div>

    <div class="relative mx-auto flex w-full max-w-[1280px] flex-col items-start gap-10 lg:flex-row lg:items-end lg:gap-16">
        <h1 class="text-6xl font-bold text-inverse-ink lg:w-200 lg:text-hero">LARI.<br>LAMPAUI<br>BATAS.</h1>

        <div class="flex w-full max-w-104 flex-col gap-6">
            <p class="text-body text-inverse-ink">Event pilihan, lintasan baru, dan tantangan yang layak dituju. Temukan langkah berikutnya bersama Jatrilrun.</p>

            <div class="flex flex-wrap gap-3">
                <x-ui.button size="lg" icon="arrow-right" :href="url('/events')" class="min-w-54">Jelajahi event</x-ui.button>
                <x-ui.button variant="secondary" size="lg" :href="url('/events')" class="min-w-46">Lihat jadwal</x-ui.button>
            </div>
        </div>
    </div>
</section>

{{-- Sponsor (contoh, bukan klaim sponsor resmi) --}}
<section data-surface="light" class="bg-surface px-6 lg:px-20">
    <div class="mx-auto max-w-[1280px] border-b border-line py-4">
        <ul class="mx-auto flex max-w-[1100px] flex-wrap items-center justify-between">
            @foreach ($sponsors as $file => $name)
                <li class="flex h-18 w-36 items-center justify-center p-1.5">
                    <img src="{{ asset("images/sponsors/{$file}.svg") }}" alt="{{ $name }}" class="size-15">
                </li>
            @endforeach
        </ul>
    </div>
</section>

{{-- Event terbaru --}}
<section data-surface="light" class="bg-surface-subtle px-6 py-20 lg:px-20">
    <div class="mx-auto flex max-w-[1280px] flex-col items-center gap-10">
        <header class="flex w-full flex-col gap-2">
            <h2 class="text-4xl/tight font-medium lg:text-headline-sm">PILIH LINTASANMU.</h2>
            <p class="text-body text-ink-soft">Tiga Event Terbaru.</p>
        </header>

        <div class="grid w-full gap-10 lg:grid-cols-3">
            @foreach ($events as $event)
                <x-event.card :slug="$event['slug']" :href="route('events.show', $event['slug'])" :title="$event['title']" :date="$event['date']" :type="$event['type']" :type-label="$event['typeLabel']" :distances="$event['distances']" :image="$event['image']" />
            @endforeach
        </div>

        <x-ui.button variant="link" size="link" icon="arrow-right" :href="url('/events')">Semua Event</x-ui.button>
    </div>
</section>

{{-- Tentang Jatrilrun --}}
<section data-surface="light" class="bg-surface px-6 py-24 lg:px-20">
    <div class="mx-auto flex max-w-[1280px] flex-col gap-12">
        <div class="flex flex-col gap-4 lg:flex-row lg:gap-20">
            <p class="text-caption text-ink-soft lg:w-60">01 / WHY JATRILRUN</p>
            <h2 class="text-4xl/tight font-medium lg:w-240 lg:text-headline-lg">BUKAN SEKADAR<br>GARIS FINIS.</h2>
        </div>

        <hr class="border-line">

        <div class="flex flex-col gap-10 lg:flex-row lg:items-center lg:gap-20">
            <img src="{{ asset('images/events/merapi-run.jpg') }}" alt="" class="h-110 w-full object-cover lg:w-112">

            <div class="flex flex-col gap-6 lg:w-188">
                <p class="text-body text-ink-soft lg:max-w-170">Jatrilrun menghubungkan pelari dengan informasi event, registrasi, pembayaran, dan tiket dalam satu alur yang mudah dipahami.</p>

                <ol class="flex flex-col gap-6">
                    @foreach ($steps as $i => [$title, $text])
                        <li class="flex gap-6">
                            <span class="text-section font-bold text-accent">{{ sprintf('%02d', $i + 1) }}</span>
                            <div class="flex flex-col gap-2">
                                <h3 class="text-title font-bold text-ink">{{ $title }}</h3>
                                <p class="text-body-sm text-ink-soft">{{ $text }}</p>
                            </div>
                        </li>
                    @endforeach
                </ol>

                <x-ui.button size="lg" class="self-start" :href="url('/register')">Mulai perjalananmu</x-ui.button>
            </div>
        </div>
    </div>
</section>

{{-- Komunitas --}}
<section data-surface="inverse" class="bg-inverse px-6 py-20 text-inverse-ink lg:p-20">
    <div class="mx-auto flex max-w-[1280px] flex-col gap-10">
        <div class="flex flex-col gap-6 lg:flex-row lg:items-end lg:gap-20">
            <div class="flex flex-col gap-5 lg:w-190">
                <p class="text-caption text-on-dark-secondary">02 / THE COMMUNITY</p>
                <h2 class="text-4xl/tight font-medium lg:text-headline-md">DI LUAR LINTASAN.</h2>
            </div>
            <p class="text-body text-on-dark-secondary lg:w-110">Cerita pelari, suasana race day, dan langkah-langkah yang tidak selalu terlihat.</p>
        </div>

        <img src="{{ asset('images/events/jogja-ultra.jpg') }}" alt="" class="h-140 w-full object-cover">

        <div class="flex flex-wrap items-center gap-4">
            @foreach (['instagram' => 'Instagram', 'youtube' => 'YouTube'] as $network => $name)
                <x-social.link :network="$network" class="inline-flex h-14 w-61 items-center justify-center gap-3 rounded-control border border-line-strong bg-inverse p-4 text-label font-medium text-on-solid transition-colors hover:border-brand hover:bg-brand active:border-brand-pressed active:bg-brand-pressed">
                    <x-ui.icon :name="$network . '-logo'" class="size-6" />
                    {{ $name }}
                </x-social.link>
            @endforeach

            <p class="ml-auto text-caption text-on-dark-secondary">FOLLOW THE JOURNEY</p>
        </div>
    </div>
</section>

@endsection
