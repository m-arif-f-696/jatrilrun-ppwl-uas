@extends('layouts.admin')

@section('title', 'Arsip check-in')

@section('content')
    <div class="flex flex-col gap-8" x-data="checkInLog({ mode: 'archive' })" x-init="$watch('date', () => load(1))">
        <p class="text-caption text-ink-soft">{{ request()->is('superadmin*') ? 'Superadmin' : 'Admin' }} / Check-in</p>

        <div class="flex flex-col gap-2">
            <h1 class="text-heading font-bold">Arsip check-in</h1>
            <p class="text-body text-ink-soft">Seluruh riwayat check-in peserta <span x-text="eventName || 'event'"></span>. Filter per tanggal bila perlu.</p>
        </div>

        @include('admin.partials.checkin-tabs', ['active' => 'archive'])

        <div class="grid gap-6 md:grid-cols-3">
            <x-ui.input label="Cari BIB / peserta" name="q" placeholder="Cari peserta" x-model="search" @input="searchChanged()" autocomplete="off" />
            <x-ui.input type="date" label="Tanggal" name="date" placeholder="Semua tanggal" x-model="date" />
            <x-ui.select label="Event" name="checkin_event" placeholder="Pilih event" x-model="eventId" :sync-query="false" options-from="eventOptions"
                x-on:change="changeEvent($event.detail.value)" />
        </div>

        <p class="text-body-sm text-ink-soft"><span x-text="total"></span> check-in ditemukan</p>

        @include('admin.partials.checkin-table')

        <div class="flex items-center justify-between gap-3" x-cloak x-show="lastPage > 1">
            <x-runner.button variant="secondary" @click="load(page - 1)" x-bind:disabled="page <= 1 || loading">Sebelumnya</x-runner.button>
            <span class="text-body-sm text-ink-soft">Halaman <span x-text="page"></span> dari <span x-text="lastPage"></span></span>
            <x-runner.button variant="secondary" @click="load(page + 1)" x-bind:disabled="page >= lastPage || loading">Berikutnya</x-runner.button>
        </div>
    </div>
@endsection
