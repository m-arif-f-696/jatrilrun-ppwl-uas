@extends('layouts.public')

@section('title', 'Race results — Bali Trail Run 2026 — Jatrilrun')

@php
    // TODO: ganti dengan data hasil lomba dari backend.
    $rows = [
        ['rank' => '01', 'name' => 'Ahmad', 'bib' => 'A1023', 'category' => '30K', 'gender' => 'male', 'time' => '03:42:18', 'status' => 'finisher'],
        ['rank' => '02', 'name' => 'Nadia', 'bib' => 'A1024', 'category' => '30K', 'gender' => 'female', 'time' => '04:01:32', 'status' => 'finisher'],
        ['rank' => '—', 'name' => 'Raka', 'bib' => 'A1025', 'category' => '30K', 'gender' => 'male', 'time' => '—', 'status' => 'dnf'],
    ];

    $statuses = [
        'finisher' => ['label' => 'Finisher', 'tone' => 'success'],
        'dnf' => ['label' => 'DNF', 'tone' => 'neutral'],
    ];

    // Data ringkas untuk filter di sisi klien (urutan sama dengan baris tabel).
    $index = collect($rows)->map(fn ($r) => [
        'category' => $r['category'],
        'gender' => $r['gender'],
        'status' => $r['status'],
        'text' => mb_strtolower($r['name'].' '.$r['bib']),
    ])->all();

    $categoryOptions = ['30K' => '30K', '50K' => '50K', '100K' => '100K'];
    $genderOptions = ['all' => 'Semua', 'male' => 'Laki-laki', 'female' => 'Perempuan'];
    $finishers = collect($rows)->where('status', 'finisher')->count();
    $dnf = collect($rows)->where('status', 'dnf')->count();
@endphp

@section('content')
<div data-surface="light" x-data="raceResults(@js($index), '30K')" class="bg-surface px-6 pb-20 pt-38 lg:px-20">
    <div class="mx-auto flex max-w-[1280px] flex-col gap-8">

        <x-ui.breadcrumb :items="[['Result', url('/results'), 'w-20'], ['Bali Trail Run', null, 'w-32']]" />

        <p class="text-label font-medium text-accent">BALI TRAIL RUN 2026</p>

        <x-ui.page-header title="Race results" subtitle="Hasil perlombaan kategori 30K. Cari nama atau nomor BIB peserta." />

        {{-- Filter --}}
        <div class="grid gap-6 lg:grid-cols-[620fr_306fr_306fr]">
            <x-ui.input label="Cari peserta" name="q" placeholder="Nama atau nomor BIB" autocomplete="off" x-model="q" />
            <x-ui.select label="Kategori" name="category" :options="$categoryOptions" x-model="category" />
            <x-ui.select label="Gender" name="gender" :options="$genderOptions" x-model="gender" />
        </div>

        {{-- Ringkasan --}}
        <dl class="grid gap-6 md:grid-cols-3">
            <div class="flex flex-col gap-3 rounded-panel border border-line p-6">
                <dt class="text-body-sm text-ink-soft">Kategori</dt>
                <dd class="text-heading font-bold text-ink" x-text="category">30K</dd>
                <dd class="text-caption text-ink-soft">Bali Trail Run</dd>
            </div>
            <div class="flex flex-col gap-3 rounded-panel border border-line p-6">
                <dt class="text-body-sm text-ink-soft">Finisher ditampilkan</dt>
                <dd class="text-heading font-bold text-ink" x-text="finishers">{{ $finishers }}</dd>
                <dd class="text-caption text-ink-soft" x-text="'Kategori ' + category">Kategori 30K</dd>
            </div>
            <div class="flex flex-col gap-3 rounded-panel border border-line p-6">
                <dt class="text-body-sm text-ink-soft">Status lainnya</dt>
                <dd class="text-heading font-bold text-ink" x-text="dnf + ' DNF'">{{ $dnf }} DNF</dd>
                <dd class="text-caption text-ink-soft">Did not finish</dd>
            </div>
        </dl>

        {{-- Tabel hasil --}}
        <div class="overflow-hidden rounded-control border border-line">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[800px] table-auto text-left">
                    <caption class="sr-only">Hasil lomba Bali Trail Run 2026</caption>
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
                        @foreach ($rows as $row)
                            <tr x-show="matches({{ $loop->index }})" class="border-t border-line first:border-t-0">
                                <td class="p-4 text-left">{{ $row['rank'] }}</td>
                                <th scope="row" class="p-4 text-center font-normal">{{ $row['name'] }}</th>
                                <td class="p-4 text-center">{{ $row['bib'] }}</td>
                                <td class="p-4 text-center">{{ $row['category'] }}</td>
                                <td class="p-4 text-center">{{ $row['time'] }}</td>
                                <td class="p-4 text-center">
                                    <x-ui.badge :tone="$statuses[$row['status']]['tone']" class="!min-w-0 !px-3">{{ $statuses[$row['status']]['label'] }}</x-ui.badge>
                                </td>
                            </tr>
                        @endforeach

                        <tr x-cloak x-show="count === 0" class="border-t border-line">
                            <td colspan="6" class="p-4 text-ink-soft">Tidak ada peserta yang cocok dengan filter.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <p class="text-caption text-ink-soft" x-text="'Menampilkan ' + count + ' peserta'">Menampilkan {{ count($rows) }} peserta</p>

        <x-ui.button variant="secondary" size="cta" :href="url('/results')" class="min-w-62 self-start">Kembali ke daftar hasil</x-ui.button>
    </div>
</div>
@endsection
