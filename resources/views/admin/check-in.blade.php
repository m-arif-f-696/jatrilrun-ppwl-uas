@extends('layouts.admin')

@section('title', 'Check-in')

@section('content')
    <div class="flex flex-col gap-8" x-data="qrScanner()">
        <p class="text-caption text-ink-soft">{{ request()->is('superadmin*') ? 'Superadmin' : 'Admin' }} / Check-in</p>

        <div class="flex flex-col gap-2">
            <h1 class="text-heading font-bold">Check-in</h1>
            <p class="text-body text-ink-soft"><span x-text="eventName || 'Pilih event'"></span> · Verifikasi tiket di lokasi event.</p>
        </div>

        @include('admin.partials.checkin-tabs', ['active' => 'live'])

        <div class="max-w-140">
            <x-ui.select label="Event" name="checkin_event" placeholder="Pilih event" x-model="eventId" :sync-query="false" options-from="eventOptions"
                x-on:change="changeEvent($event.detail.value)" />
        </div>

        <div class="grid items-start gap-6 lg:grid-cols-[3fr_2fr]">
            <section class="flex flex-col gap-6 rounded-panel border border-line bg-surface p-6">
                <div class="relative flex h-100 items-center justify-center overflow-hidden bg-inverse text-inverse-ink">
                    <div id="qr-reader" x-cloak x-show="camera" class="absolute inset-0 size-full [&>video]:size-full [&>video]:object-cover"></div>
                    <p x-show="!camera" class="px-4 text-center text-body-sm" x-text="error || 'Kamera belum diaktifkan'"></p>
                </div>
                <x-runner.button class="w-full" @click="toggleCamera()" x-bind:disabled="!eventId">
                    <span x-text="camera ? 'Matikan kamera' : 'Aktifkan kamera'"></span>
                </x-runner.button>
                <p class="text-caption text-ink-soft">Arahkan kamera ke QR tiket peserta. Check-in dicatat otomatis setelah QR terbaca.</p>
            </section>

            <section class="flex flex-col gap-4 rounded-panel border border-line bg-surface p-6">
                <h2 class="text-section font-bold">Cari peserta manual</h2>
                <p class="text-body-sm text-ink-soft">Gunakan UUID registrasi (minimal 8 karakter) saat kamera atau QR tidak dapat digunakan.</p>
                <x-ui.input label="UUID registrasi" name="registration_id" placeholder="3f2b9c1e" x-model="manualId" @keydown.enter.prevent="find()" autocomplete="off" />
                <x-runner.button variant="secondary" class="w-full" @click="find()" x-bind:disabled="searching">
                    <span x-text="searching ? 'Mencari…' : 'Cari peserta'">Cari peserta</span>
                </x-runner.button>
                <p x-cloak x-show="manualMessage" class="text-body-sm text-error-text" role="status" x-text="manualMessage"></p>
            </section>
        </div>

        <div class="flex flex-wrap items-baseline justify-between gap-2">
            <h2 class="text-section font-bold">Check-in terbaru</h2>
            <p class="text-body-sm text-ink-soft"><span x-text="counts.checked_in"></span> hari ini · <span x-text="counts.pending"></span> belum check-in</p>
        </div>
        @include('admin.partials.checkin-table')

        @include('admin.partials.checkin-modal')
    </div>
@endsection
