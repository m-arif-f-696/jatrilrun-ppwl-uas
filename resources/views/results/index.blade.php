@extends('layouts.public')

@section('title', 'Hasil event — Jatrilrun')

@section('content')
<div data-surface="light" x-data="resultsArchive({ fallbackImage: @js(asset('images/events/merapi-run.jpg')) })" class="bg-surface px-6 pb-20 pt-38 lg:px-20">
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
                <p class="flex-1 text-label font-medium text-ink" x-text="loading ? 'Memuat event…' : count + ' event selesai'"></p>
                <x-ui.button variant="link" size="compact" class="min-w-30" @click="reset()">Reset filter</x-ui.button>
                <label for="sort" class="text-body-sm text-ink-soft">Urutkan</label>
                <x-ui.select label="Urutkan" name="sort" compact hideLabel :options="['newest' => 'Terbaru', 'oldest' => 'Terlama']" x-model="sort" class="w-45" />
            </div>

            <p class="text-caption text-ink-soft">Cari berdasarkan nama event. Kosongkan tanggal untuk melihat seluruh arsip.</p>
        </div>

        {{-- Daftar event --}}
        <h2 class="sr-only">Daftar hasil event</h2>
        <div class="grid gap-10 lg:grid-cols-3">
            <x-event.card-dynamic items="paged" cta="Lihat hasil" />
        </div>

        <p x-cloak x-show="error" x-text="error" class="text-body-sm text-error-text"></p>
        <p x-cloak x-show="!loading && !error && count === 0" class="text-body text-ink-soft">Tidak ada event yang cocok dengan filter.</p>

        {{-- Pagination --}}
        <nav x-cloak x-show="pages > 1" aria-label="Halaman" class="flex flex-wrap items-center gap-3">
            <p class="flex-1 text-caption text-ink-soft" x-text="'Halaman ' + Math.min(page, pages) + ' · ' + count + ' event selesai'"></p>

            <x-ui.button variant="tonal" size="compact" class="min-w-32" @click="go(page - 1)" x-bind:disabled="page <= 1">Sebelumnya</x-ui.button>

            <template x-for="p in pages" :key="p">
                <button type="button" @click="go(p)" x-text="p"
                    :aria-current="p === page ? 'page' : null"
                    class="flex size-11 items-center justify-center rounded-control font-button text-label font-semibold transition-colors duration-220 ease-out"
                    :class="p === page ? 'bg-brand text-on-solid shadow-btn-rest' : 'bg-surface-subtle text-ink-soft hover:bg-line hover:text-ink active:bg-brand-soft'"></button>
            </template>

            <x-ui.button variant="tonal" size="compact" class="min-w-30" @click="go(page + 1)" x-bind:disabled="page >= pages">Berikutnya</x-ui.button>
        </nav>

        <x-ui.notice title="Tentang hasil perlombaan">Hasil mengikuti pembaruan penyelenggara. DNF berarti peserta tidak menyelesaikan perlombaan.</x-ui.notice>
    </div>
</div>
@endsection
