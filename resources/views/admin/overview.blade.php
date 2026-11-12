@extends('layouts.admin')

@section('title', 'Overview')

@section('content')
    {{-- DUMMY: angka & aktivitas statis, ganti dengan data API saat endpoint admin siap. --}}
    @php
        $stats = [
            ['label' => 'Total registrasi', 'value' => '245', 'hint' => 'Seluruh event yang dikelola'],
            ['label' => 'Menunggu verifikasi', 'value' => '18', 'hint' => 'Pembayaran perlu ditinjau'],
            ['label' => 'Sudah check-in', 'value' => '126', 'hint' => 'Peserta tercatat'],
        ];
        $activities = [
            ['Ahmad', 'pembayaran terverifikasi', 'Bali Trail Run 2026', '2 menit lalu'],
            ['Nadia', 'permintaan kategori 30K → 50K', 'Bali Trail Run 2026', '10 menit lalu'],
            ['Raka', 'check-in BIB A1025', 'Bali Trail Run 2026', '15 menit lalu'],
        ];
    @endphp

    <div class="flex flex-col gap-8">
        <p class="text-caption text-ink-soft">{{ request()->is('superadmin*') ? 'Superadmin' : 'Admin' }} / Overview</p>

        <div class="flex flex-col gap-2">
            <h1 class="text-heading font-bold">Overview</h1>
            <p class="text-body text-ink-soft">Ringkasan operasional event dan antrean yang perlu ditangani.</p>
        </div>

        <div class="grid gap-6 md:grid-cols-3">
            @foreach ($stats as $s)
                <div class="flex flex-col gap-3 rounded-card border border-line bg-surface p-6">
                    <p class="text-body-sm text-ink-soft">{{ $s['label'] }}</p>
                    <p class="text-heading font-bold">{{ $s['value'] }}</p>
                    <p class="text-caption text-ink-soft">{{ $s['hint'] }}</p>
                </div>
            @endforeach
        </div>

        <x-runner.notice title="Prioritaskan antrean pembayaran">
            18 pembayaran menunggu verifikasi. Periksa bukti dan nominal sebelum menyetujui.
        </x-runner.notice>

        <div class="flex flex-wrap gap-4">
            <x-runner.button :href="url('/'.request()->segment(1).'/payments')" class="w-full sm:w-56">Tinjau pembayaran</x-runner.button>
            <x-runner.button :href="url('/'.request()->segment(1).'/check-in')" variant="secondary" class="w-full sm:w-46">Buka check-in</x-runner.button>
        </div>

        <h2 class="text-section font-bold">Aktivitas terbaru</h2>

        <div class="overflow-hidden rounded-card border border-line bg-surface">
            <div class="hidden grid-cols-[1fr_2fr_1.5fr_1fr] bg-surface-subtle px-4 py-3 text-center text-caption text-ink-soft md:grid">
                <span class="text-left">Peserta</span><span>Aktivitas</span><span>Event</span><span>Waktu</span>
            </div>
            @foreach ($activities as [$name, $action, $event, $time])
                <div class="grid gap-1 border-b border-line px-4 py-4 text-body-sm last:border-b-0 md:grid-cols-[1fr_2fr_1.5fr_1fr] md:items-center md:gap-0 md:text-center {{ $loop->first ? 'md:border-t-0' : '' }}">
                    <span class="font-medium md:text-left md:font-normal">{{ $name }}</span>
                    <span>{{ $action }}</span>
                    <span class="text-ink-soft md:text-ink">{{ $event }}</span>
                    <span class="text-ink-soft md:text-ink">{{ $time }}</span>
                </div>
            @endforeach
        </div>
    </div>
@endsection
