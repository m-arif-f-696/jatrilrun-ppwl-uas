@extends('layouts.runner')

@section('title', 'My Events')

@section('content')
    @php
        $urls = [
            'show' => route('runner.events.show', ['id' => '__ID__']),
            'payment' => route('runner.events.payment', ['id' => '__ID__']),
            'waiting' => route('runner.events.waiting', ['id' => '__ID__']),
            'rejected' => route('runner.events.rejected', ['id' => '__ID__']),
            'expired' => route('runner.events.expired', ['id' => '__ID__']),
        ];
    @endphp
    <div class="flex flex-col gap-8" x-data="myEvents(@js($urls))">
        <p class="text-caption text-ink-soft">Runner / My Events</p>

        <div class="flex flex-col gap-2">
            <h1 class="text-heading font-bold">My Events</h1>
            <p class="text-body text-ink-soft"
                x-text="tab === 'aktif' ? 'Semua registrasi dan riwayat event ada di sini.' : 'Riwayat event yang telah kamu selesaikan.'">
                Semua registrasi dan riwayat event ada di sini.
            </p>
        </div>

        {{-- Tab Aktif / Selesai --}}
        <div class="flex flex-wrap gap-2" role="tablist" aria-label="Filter event">
            <button type="button" role="tab"
                @click="tab = 'aktif'"
                :aria-selected="tab === 'aktif'"
                :class="tab === 'aktif' ? 'text-accent' : 'text-ink'"
                class="h-11 min-w-28 rounded-full bg-surface px-4 text-label font-medium transition-colors duration-150 ease-out hover:bg-surface-subtle hover:text-accent active:bg-brand-soft active:duration-100"
                x-text="'Aktif (' + active.length + ')'">Aktif</button>
            <button type="button" role="tab"
                @click="tab = 'selesai'"
                :aria-selected="tab === 'selesai'"
                :class="tab === 'selesai' ? 'text-accent' : 'text-ink'"
                class="h-11 min-w-28 rounded-full bg-surface px-4 text-label font-medium transition-colors duration-150 ease-out hover:bg-surface-subtle hover:text-accent active:bg-brand-soft active:duration-100"
                x-text="finished.length ? 'Selesai (' + finished.length + ')' : 'Selesai'">Selesai</button>
        </div>

        <p x-show="loading" class="text-body text-ink-soft">Memuat registrasi…</p>
        <p x-cloak x-show="error" role="alert" class="text-body-sm text-error-text" x-text="error"></p>

        {{-- Daftar kartu event --}}
        <div class="flex flex-col gap-6" x-cloak x-show="!loading && list.length">
            <template x-for="e in list" :key="e.id">
                <article class="flex flex-col gap-6 rounded-panel border border-line bg-surface p-6 md:flex-row">
                    <div class="h-[156px] w-full shrink-0 overflow-hidden rounded-sm bg-surface-subtle md:w-64">
                        <img x-show="e.image" :src="e.image" alt="" class="size-full object-cover">
                    </div>
                    <div class="flex min-w-0 flex-col items-start gap-3">
                        <span class="inline-flex h-7 min-w-20 items-center justify-center rounded-full px-2 text-caption"
                            :class="badge(e).cls"
                            x-text="badge(e).text"></span>
                        <h2 class="text-title font-bold" x-text="e.name"></h2>
                        <p class="text-body-sm text-ink-soft" x-text="meta(e)"></p>
                        <x-runner.button href="#" x-bind:href="href(e)" @click="go(e, $event)" class="w-full sm:w-67">
                            <span x-text="action(e)"></span>
                        </x-runner.button>
                    </div>
                </article>
            </template>
        </div>

        {{-- Kosong: tab Selesai (sesuai Figma 90:7386) --}}
        <template x-if="!loading && !error && tab === 'selesai' && !finished.length">
            <div class="flex flex-col gap-8">
                <div class="flex flex-col items-center gap-4 rounded-panel border border-line bg-surface p-10 text-center">
                    <x-runner.icon name="magnifying-glass" class="size-9!" />
                    <p class="text-title font-bold">Riwayat event belum dimuat</p>
                    <p class="max-w-150 text-body-sm text-ink-soft">Belum ada riwayat event yang dapat ditampilkan. Event yang selesai akan muncul di sini.</p>
                </div>
                <div>
                    <x-runner.button :href="url('/events')" class="w-full sm:w-70">Temukan event berikutnya</x-runner.button>
                </div>
            </div>
        </template>

        {{-- Kosong: tab Aktif (belum ada di Figma; memakai pola card yang sama) --}}
        <template x-if="!loading && !error && tab === 'aktif' && !active.length">
            <div class="flex flex-col gap-8">
                <div class="flex flex-col items-center gap-4 rounded-panel border border-line bg-surface p-10 text-center">
                    <x-runner.icon name="magnifying-glass" class="size-9!" />
                    <p class="text-title font-bold">Belum ada registrasi aktif</p>
                    <p class="max-w-150 text-body-sm text-ink-soft">Event yang kamu daftar akan muncul di sini.</p>
                </div>
                <div>
                    <x-runner.button :href="url('/events')" class="w-full sm:w-70">Temukan event berikutnya</x-runner.button>
                </div>
            </div>
        </template>
    </div>
@endsection