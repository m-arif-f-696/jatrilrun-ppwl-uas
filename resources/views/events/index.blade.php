@extends('layouts.public')

@section('title', 'Event — Jatrilrun')

@php
    $categories = ['all' => 'Semua event', 'trail' => 'Trail Run', 'road' => 'Road Run', 'challenge' => 'Challenge'];
    $typeOptions = ['all' => 'Semua jenis'] + array_slice($categories, 1, null, true);
    $monthOptions = ['all' => 'Semua bulan', 1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'];
@endphp

@section('content')
<section data-surface="light" x-data="exploreEvents({ fallbackImage: @js(asset('images/events/merapi-run.jpg')) })" @page-change.window="load($event.detail)" class="bg-surface px-6 pb-20 pt-38 lg:px-20">
    <div class="mx-auto flex max-w-[1280px] flex-col gap-10">

        <p class="text-label font-medium text-accent">FIND YOUR NEXT CHALLENGE</p>

        <header class="flex flex-col gap-2">
            <h1 class="text-heading font-bold">Event untuk langkah berikutnya.</h1>
            <p class="text-body text-ink-soft">Jelajahi trail run, road run, dan challenge. Pilih pengalaman yang sesuai dengan targetmu.</p>
        </header>

        {{-- Pencarian dan filter --}}
        <form @submit.prevent="apply()" class="flex flex-col gap-6 rounded-panel border border-line p-6">
            <div class="grid gap-6 lg:grid-cols-[560fr_300fr_324fr]">
                <x-ui.input label="Cari event" name="q" placeholder="Nama event" autocomplete="off" x-model="draft.q" />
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

        <p class="text-label font-medium text-ink-soft" x-text="loading ? 'Memuat event…' : count + ' event mendatang'"></p>

        {{-- Daftar event --}}
        <h2 class="sr-only">Daftar event</h2>
        <div class="grid gap-10 transition-opacity duration-200 lg:grid-cols-3" :class="loading ? 'opacity-60' : 'opacity-100'" :aria-busy="loading">
            <x-event.card-dynamic items="events" />
        </div>

        <p x-cloak x-show="error" x-text="error" class="text-body-sm text-error-text"></p>
        <p x-cloak x-show="!loading && !error && !events.length" class="text-body text-ink-soft">
            Belum ada event yang cocok.
        </p>

        {{-- Pagination (server) --}}
        <x-ui.pagination meta="meta" label="event" />

        <x-ui.notice title="Belum menemukan event yang cocok?">Cek jadwal untuk merencanakan race dan pengambilan racepack berikutnya.</x-ui.notice>

        <x-ui.button variant="secondary" size="cta" :href="url('/schedule')" class="min-w-44 self-start">Buka jadwal</x-ui.button>
    </div>
</section>
@endsection