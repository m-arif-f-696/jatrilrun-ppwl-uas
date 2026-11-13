@extends('layouts.public')

@section('title', 'Event — Jatrilrun')

@section('content')

<div x-data="eventDetail({ slug: @js($slug), fallbackImage: @js(asset('images/events/merapi-run.jpg')) })">

    {{-- Memuat / gagal / tidak ditemukan --}}
    <section x-cloak x-show="loading || notFound || error" data-surface="light" class="bg-surface px-6 pb-20 pt-38 lg:px-20">
        <div class="mx-auto flex max-w-[1280px] flex-col items-start gap-6">
            <p x-show="loading" class="text-body text-ink-soft">Memuat event…</p>

            <div x-cloak x-show="notFound" class="flex flex-col items-start gap-6">
                <h1 class="text-heading font-bold">Event tidak ditemukan.</h1>
                <p class="text-body text-ink-soft">Event ini belum tersedia atau tautannya salah.</p>
                <x-ui.button variant="secondary" size="cta" :href="url('/events')" class="min-w-44">Kembali ke daftar event</x-ui.button>
            </div>

            <p x-cloak x-show="error" x-text="error" class="text-body-sm text-error-text"></p>
        </div>
    </section>

    <template x-if="event">
        <div>
            {{-- Hero --}}
            <section data-surface="inverse" class="relative flex min-h-[400px] flex-col justify-center gap-4 overflow-hidden bg-inverse px-6 pb-6 pt-20 text-inverse-ink lg:px-20">
                <img x-bind:src="event.image" alt="" class="absolute inset-0 size-full object-cover">
                <div class="absolute inset-0 bg-linear-to-r from-black/86 to-black/10"></div>

                <div class="relative flex max-w-157 flex-col items-start gap-3">
                    <span class="inline-flex items-center gap-1.5 rounded-full px-3 py-2 text-caption text-on-solid"
                        x-bind:class="{
                            'bg-success-bg/65': event.status.tone === 'available',
                            'bg-brand/85': event.status.tone === 'live',
                            'bg-black/50': event.status.tone === 'closed',
                        }">
                        <span x-show="event.status.tone === 'live'" class="size-1.5 rounded-full bg-on-solid"></span>
                        <span x-text="event.status.label"></span>
                    </span>
                    <h1 class="text-4xl/tight font-bold lg:text-display" x-text="event.title"></h1>
                </div>

                <p class="relative text-body" x-text="event.meta"></p>
            </section>

            {{-- Informasi event --}}
            <section data-surface="light" class="bg-surface px-6 pb-20 pt-14 lg:px-20">
                <div class="mx-auto flex max-w-[1280px] flex-col gap-10">

                    <nav aria-label="Breadcrumb" class="flex flex-wrap items-start gap-2">
                        <x-ui.link-pill :href="url('/events')" class="w-20">Event</x-ui.link-pill>
                        <span class="text-body-sm text-ink-soft" aria-hidden="true">/</span>
                        <x-ui.link-pill :href="url()->current()" aria-current="page" class="w-auto" x-text="event.title"></x-ui.link-pill>
                    </nav>

                    <p class="text-label font-medium text-accent">EVENT INFORMATION</p>

                    <div class="flex flex-col gap-3">
                        <h2 class="text-heading font-bold">Tentang event</h2>
                        <p class="max-w-240 whitespace-pre-line text-[18px]/[26px] text-ink-soft" x-text="event.description"></p>
                    </div>

                    <dl class="grid gap-6 md:grid-cols-3 md:gap-10">
                        <template x-for="fact in event.facts" :key="fact.term">
                            <div class="flex flex-col gap-1.5">
                                <dt class="text-caption text-ink-soft" x-text="fact.term"></dt>
                                <dd class="text-label font-medium text-ink" x-text="fact.value"></dd>
                            </div>
                        </template>
                    </dl>

                    <div class="flex flex-col gap-2">
                        <h2 class="text-heading font-bold">Pilih kategori</h2>
                        <p class="text-body text-ink-soft">Periksa detail kategori sebelum melanjutkan pendaftaran.</p>
                    </div>

                    <div class="grid gap-10 lg:grid-cols-3">
                        <x-event.category-card-dynamic items="event.categories" />
                    </div>

                    <p x-show="!event.categories.length" class="text-body text-ink-soft">Kategori belum tersedia.</p>

                    <x-ui.notice title="Periksa informasi kategori">Rute, perlengkapan wajib, dan fasilitas mengikuti informasi resmi pada masing-masing kategori.</x-ui.notice>

                    <x-ui.button variant="secondary" size="cta" :href="url('/schedule')" class="min-w-54 self-start">Jadwal racepack</x-ui.button>
                </div>
            </section>
        </div>
    </template>

</div>

@endsection
