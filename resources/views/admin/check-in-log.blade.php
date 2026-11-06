@extends('layouts.admin')

@section('title', 'Log check-in')

@section('content')
    {{-- DUMMY: ganti dengan data API log check-in (filter tanggal) saat endpoint siap. --}}
    @php
        $rows = [['08.42', 'A1024', 'Nadia', '50K', 'Raka Admin'], ['08.55', 'A1028', 'Dimas', '30K', 'Raka Admin']];
    @endphp

    <div class="flex flex-col gap-8" x-data="{ q: '', rows: @js($rows) }">
        <p class="text-caption text-ink-soft">{{ request()->is('superadmin*') ? 'Superadmin' : 'Admin' }} / Check-in</p>

        <div class="flex flex-col gap-2">
            <h1 class="text-heading font-bold">Log check-in</h1>
            <p class="text-body text-ink-soft">Riwayat check-in peserta Bali Trail Run 2026.</p>
        </div>

        @include('admin.partials.checkin-tabs', ['active' => 'log'])

        <div class="grid gap-6 md:grid-cols-[1fr_364px]">
            <x-ui.input label="Cari BIB / peserta" name="q" placeholder="Cari peserta" x-model="q" />
            <x-ui.select label="Tanggal" name="date" :options="['2026-10-12' => '12 Oktober 2026']" />
        </div>

        <div class="overflow-x-auto rounded-control border border-line bg-surface">
            <div class="min-w-160">
                <div class="grid h-12 grid-cols-[1fr_1fr_1.6fr_1.4fr_1.4fr] items-center bg-surface-subtle px-4 text-center text-caption text-ink-soft">
                    <span class="text-left">Waktu</span><span>BIB</span><span>Peserta</span><span>Kategori</span><span>Petugas</span>
                </div>
                <template x-for="r in rows.filter((r) => !q.trim() || (r[1] + ' ' + r[2]).toLowerCase().includes(q.trim().toLowerCase()))" :key="r[1]">
                    <div class="grid min-h-14 grid-cols-[1fr_1fr_1.6fr_1.4fr_1.4fr] items-center border-b border-line px-4 py-3 text-center text-body-sm last:border-b-0">
                        <span class="text-left" x-text="r[0]"></span><span x-text="r[1]"></span><span x-text="r[2]"></span><span x-text="r[3]"></span><span x-text="r[4]"></span>
                    </div>
                </template>
            </div>
        </div>
    </div>
@endsection
