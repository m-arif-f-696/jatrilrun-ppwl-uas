@extends('layouts.admin')

@section('title', 'Overview')

@section('content')
    <div class="flex flex-col gap-8"
        x-data="registrationStat('/api/dashboard/{{ request()->is('superadmin*') ? 'superadmin' : 'admin' }}/stats')"
        x-init="fetchStats()">
        <p class="text-caption text-ink-soft">{{ request()->is('superadmin*') ? 'Superadmin' : 'Admin' }} / Overview</p>

        <div class="flex flex-col gap-2">
            <h1 class="text-heading font-bold">Overview</h1>
            <p class="text-body text-ink-soft">Ringkasan operasional event dan antrean yang perlu ditangani.</p>
        </div>

        {{-- Skeleton Loading --}}
        <template x-if="loading">
            <div class="grid gap-6 md:grid-cols-3">
                <div class="h-32 animate-pulse rounded-card border border-line bg-surface-subtle"></div>
                <div class="h-32 animate-pulse rounded-card border border-line bg-surface-subtle"></div>
                <div class="h-32 animate-pulse rounded-card border border-line bg-surface-subtle"></div>
            </div>
        </template>

        {{-- Grid Statistik --}}
        <template x-if="!loading">
            <div class="grid gap-6 md:grid-cols-3">
                {{-- Kartu 1: Total Registrasi --}}
                <div class="flex flex-col gap-3 rounded-card border border-line bg-surface p-6">
                    <p class="text-body-sm text-ink-soft">Total registrasi</p>
                    <p class="text-heading font-bold" x-text="stats.total_registrations"></p>
                    <p class="text-caption text-ink-soft">Seluruh event yang dikelola</p>
                </div>

                {{-- Kartu 2: Menunggu Verifikasi --}}
                <div class="flex flex-col gap-3 rounded-card border border-line bg-surface p-6">
                    <p class="text-body-sm text-ink-soft">Menunggu verifikasi</p>
                    <p class="text-heading font-bold" x-text="stats.waiting_registrations"></p>
                    <p class="text-caption text-ink-soft">Pembayaran perlu ditinjau</p>
                </div>

                {{-- Kartu 3: Sudah Check-in --}}
                <div class="flex flex-col gap-3 rounded-card border border-line bg-surface p-6">
                    <p class="text-body-sm text-ink-soft">Sudah check-in</p>
                    <p class="text-heading font-bold" x-text="stats.checked_in_registrations"></p>
                    <p class="text-caption text-ink-soft">Peserta tercatat</p>
                </div>
            </div>
        </template>

        {{-- Angka di Notice juga bisa dibuat dinamis --}}
        <x-ui.notice title="Prioritaskan antrean pembayaran">
            <span x-text="stats.waiting_registrations"></span> pembayaran menunggu verifikasi. Periksa bukti dan nominal sebelum menyetujui.
        </x-ui.notice>

        <div class="flex flex-wrap gap-4">
            <x-runner.button :href="url('/'.request()->segment(1).'/payments')" class="w-full sm:w-56">Tinjau pembayaran</x-runner.button>
            <x-runner.button :href="url('/'.request()->segment(1).'/check-in')" variant="secondary" class="w-full sm:w-46">Buka check-in</x-runner.button>
        </div>

        <h2 class="text-section font-bold">Aktivitas terbaru</h2>

        <div x-data="activityLog()" class="overflow-hidden rounded-card border border-line bg-surface">
            <div class="hidden grid-cols-[1fr_2fr_1.5fr_1fr] bg-surface-subtle px-4 py-3 text-center text-caption text-ink-soft md:grid">
                <span class="text-left">Pelaku</span><span>Aktivitas</span><span>Event</span><span>Waktu</span>
            </div>

            <template x-for="log in items" :key="log.id">
                <div class="grid gap-2 border-b border-line px-4 py-4 text-body-sm last:border-b-0 md:grid-cols-[1fr_2fr_1.5fr_1fr] md:items-center md:gap-0 md:text-center">
                    <span class="font-medium md:text-left md:font-normal" x-text="actor(log)"></span>
                    <div class="flex flex-col gap-1 md:items-center">
                        <span x-text="message(log)"></span>
                        <template x-if="log.from_category || log.to_category">
                            <span class="flex flex-wrap items-center justify-center gap-1 text-caption text-ink-soft">
                                <span x-show="log.from_category" class="rounded-full bg-surface-subtle px-2 py-0.5" x-text="log.from_category?.name"></span>
                                <span x-show="log.from_category && log.to_category" aria-hidden="true">→</span>
                                <span x-show="log.to_category" class="rounded-full bg-surface-subtle px-2 py-0.5" x-text="log.to_category?.name"></span>
                            </span>
                        </template>
                    </div>
                    <span class="text-ink-soft md:text-ink" x-text="log.event_name ?? '-'"></span>
                    <time class="text-ink-soft md:text-ink" :datetime="log.created_at" x-text="formatDate(log.created_at)"></time>
                </div>
            </template>

            <div x-cloak x-show="loading" class="flex flex-col gap-3 p-6">
                <div class="h-5 animate-pulse rounded-control bg-surface-subtle"></div>
                <div class="h-5 w-3/4 animate-pulse rounded-control bg-surface-subtle"></div>
            </div>

            <div x-cloak x-show="!loading && !items.length && !error" class="p-8 text-center text-body-sm text-ink-soft">
                Belum ada aktivitas.
            </div>

            <div x-cloak x-show="error" class="flex flex-col items-center gap-3 p-8 text-center">
                <p class="text-body-sm text-error-text" x-text="error"></p>
                <button type="button" class="font-medium text-accent underline underline-offset-4" @click="retry()">Coba lagi</button>
            </div>

            <div x-show="hasMore" x-intersect.margin.200px="loadMore()" class="flex min-h-4 justify-center p-2" aria-hidden="true">
                <span x-cloak x-show="loading" class="text-caption text-ink-soft">Memuat aktivitas...</span>
            </div>
        </div>
    </div>
@endsection
