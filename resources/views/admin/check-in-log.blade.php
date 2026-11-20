@extends('layouts.admin')

@section('title', 'Log check-in')

@section('content')
    <div class="flex flex-col gap-8" x-data="checkInLog({ mode: 'today' })">
        <p class="text-caption text-ink-soft">{{ request()->is('superadmin*') ? 'Superadmin' : 'Admin' }} / Check-in</p>

        <div class="flex flex-col gap-2">
            <h1 class="text-heading font-bold">Log check-in hari ini</h1>
            <p class="text-body text-ink-soft">Riwayat check-in peserta <span x-text="eventName || 'event'"></span> pada hari ini.</p>
        </div>

        @include('admin.partials.checkin-tabs', ['active' => 'log'])

        <div class="grid gap-6 md:grid-cols-[1fr_364px]">
            <x-ui.input label="Cari BIB / peserta" name="q" placeholder="Cari peserta" x-model="search" @input="searchChanged()" autocomplete="off" />
            <x-ui.select label="Event" name="checkin_event" placeholder="Pilih event" x-model="eventId" :sync-query="false" options-from="eventOptions"
                x-on:change="changeEvent($event.detail.value)" />
        </div>

        <p class="text-body-sm text-ink-soft"><span x-text="counts.checked_in"></span> peserta check-in hari ini</p>

        @include('admin.partials.checkin-table')

        <div class="flex items-center justify-between gap-3" x-cloak x-show="lastPage > 1">
            <x-runner.button variant="secondary" @click="load(page - 1)" x-bind:disabled="page <= 1 || loading">Sebelumnya</x-runner.button>
            <span class="text-body-sm text-ink-soft">Halaman <span x-text="page"></span> dari <span x-text="lastPage"></span></span>
            <x-runner.button variant="secondary" @click="load(page + 1)" x-bind:disabled="page >= lastPage || loading">Berikutnya</x-runner.button>
        </div>
    </div>
@endsection
