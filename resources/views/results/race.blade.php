@extends('layouts.public')

@section('title', 'Race results — Jatrilrun')

{{-- $slug: slug event, $categoryId: id kategori (opsional). Data: GET /api/events/{slug}/results (hanya event completed). --}}
@section('content')
<div data-surface="light" x-data="raceResults({ slug: @js($slug), categoryId: @js($categoryId) })" class="bg-surface px-6 pb-20 pt-38 lg:px-20">
    <div class="mx-auto flex max-w-[1280px] flex-col gap-8">

        {{-- Memuat / tidak ditemukan / gagal --}}
        <div x-cloak x-show="loading || notFound || error" class="flex flex-col items-start gap-6">
            <p x-show="loading" class="text-body text-ink-soft">Memuat hasil lomba…</p>

            <div x-cloak x-show="notFound" class="flex flex-col items-start gap-6">
                <h1 class="text-heading font-bold">Hasil lomba belum tersedia.</h1>
                <p class="text-body text-ink-soft">Hasil event ini belum dipublikasikan oleh penyelenggara atau tautannya salah.</p>
                <x-ui.button variant="secondary" size="cta" :href="url('/results')" class="min-w-62">Kembali ke daftar hasil</x-ui.button>
            </div>

            <p x-cloak x-show="error" x-text="error" class="text-body-sm text-error-text"></p>
        </div>

        <template x-if="event">
            <div class="flex flex-col gap-8">
                <nav aria-label="Breadcrumb" class="flex flex-wrap items-start gap-2">
                    <x-ui.link-pill :href="url('/results')" class="w-20">Result</x-ui.link-pill>
                    <span class="text-body-sm text-ink-soft" aria-hidden="true">/</span>
                    <x-ui.link-pill :href="url()->current()" aria-current="page" class="w-auto" x-text="event.name"></x-ui.link-pill>
                </nav>

                <p class="text-label font-medium text-accent" x-text="event.name.toUpperCase()"></p>

                <header class="flex flex-col gap-2">
                    <h1 class="text-heading font-bold">Race results</h1>
                    <p class="text-body text-ink-soft" x-text="`Hasil perlombaan ${categoryName === 'Semua kategori' ? 'semua kategori' : 'kategori ' + categoryName}. Cari nama atau nomor BIB peserta.`"></p>
                </header>

                {{-- Filter --}}
                <div class="grid gap-6 lg:grid-cols-[620fr_306fr_306fr]">
                    <x-ui.input label="Cari peserta" name="q" placeholder="Nama atau nomor BIB" autocomplete="off" x-model="q" />
                    <x-ui.select label="Kategori" name="category" x-model="category" :sync-query="false" options-from="categoryOptions" />
                    <x-ui.select label="Gender" name="gender" :options="['all' => 'Semua', 'male' => 'Laki-laki', 'female' => 'Perempuan']" x-model="gender" :sync-query="false" />
                </div>

                {{-- Ringkasan --}}
                <dl class="grid gap-6 md:grid-cols-3">
                    <div class="flex flex-col gap-3 rounded-panel border border-line p-6">
                        <dt class="text-body-sm text-ink-soft">Kategori</dt>
                        <dd class="text-heading font-bold text-ink" x-text="categoryName"></dd>
                        <dd class="text-caption text-ink-soft" x-text="event.name"></dd>
                    </div>
                    <div class="flex flex-col gap-3 rounded-panel border border-line p-6">
                        <dt class="text-body-sm text-ink-soft">Finisher ditampilkan</dt>
                        <dd class="text-heading font-bold text-ink" x-text="finishers"></dd>
                        <dd class="text-caption text-ink-soft" x-text="categoryName"></dd>
                    </div>
                    <div class="flex flex-col gap-3 rounded-panel border border-line p-6">
                        <dt class="text-body-sm text-ink-soft">Status lainnya</dt>
                        <dd class="text-heading font-bold text-ink" x-text="others + ' DNF / DNS / DSQ'"></dd>
                        <dd class="text-caption text-ink-soft">Tidak menyelesaikan, tidak start, atau didiskualifikasi</dd>
                    </div>
                </dl>

                {{-- Tabel hasil --}}
                <div class="overflow-hidden rounded-control border border-line">
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[800px] table-auto text-left">
                            <caption class="sr-only" x-text="'Hasil lomba ' + event.name"></caption>
                            <thead class="bg-surface-subtle text-caption text-ink-soft">
                                <tr>
                                    <th scope="col" class="p-4 text-left font-normal">Peringkat</th>
                                    <th scope="col" class="p-4 text-center font-normal">Peserta</th>
                                    <th scope="col" class="p-4 text-center font-normal">BIB</th>
                                    <th scope="col" class="p-4 text-center font-normal">Kategori</th>
                                    <th scope="col" class="p-4 text-center font-normal">Waktu finish</th>
                                    <th scope="col" class="p-4 text-center font-normal">Status</th>
                                </tr>
                            </thead>
                            <tbody class="text-body-sm text-ink">
                                <template x-for="row in rows" :key="row.id">
                                    <tr class="border-t border-line first:border-t-0">
                                        <td class="p-4 text-left" x-text="row.rank"></td>
                                        <th scope="row" class="p-4 text-center font-normal" x-text="row.name"></th>
                                        <td class="p-4 text-center" x-text="row.bib"></td>
                                        <td class="p-4 text-center" x-text="row.category"></td>
                                        <td class="p-4 text-center" x-text="row.finish_time ?? '—'"></td>
                                        <td class="p-4 text-center">
                                            <span class="inline-flex h-7 min-w-0 items-center justify-center whitespace-nowrap rounded-full px-3 text-caption"
                                                :class="statusClass(row.status)" x-text="statusLabel(row.status)"></span>
                                        </td>
                                    </tr>
                                </template>

                                <tr x-cloak x-show="count === 0" class="border-t border-line">
                                    <td colspan="6" class="p-4 text-ink-soft">Tidak ada peserta yang cocok dengan filter.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <p class="text-caption text-ink-soft" x-text="'Menampilkan ' + count + ' peserta'"></p>

                <x-ui.button variant="secondary" size="cta" :href="url('/results')" class="min-w-62 self-start">Kembali ke daftar hasil</x-ui.button>
            </div>
        </template>
    </div>
</div>
@endsection
