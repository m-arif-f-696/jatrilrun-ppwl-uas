@extends('layouts.runner')

@section('title', 'Overview')

@section('content')
    @php
        $urls = [
            'show' => route('runner.events.show', ['id' => '__ID__']),
            'payment' => route('runner.events.payment', ['id' => '__ID__']),
            'waiting' => route('runner.events.waiting', ['id' => '__ID__']),
        ];
    @endphp
    <div class="flex flex-col gap-8" x-data="runnerOverview(@js($urls))">
        <p class="text-caption text-ink-soft">Runner / Overview</p>

        <div class="flex flex-col gap-2">
            <h1 class="text-heading font-bold"
                x-text="'Siap untuk langkah berikutnya' + ($store.user.firstName ? ', ' + $store.user.firstName : '') + '?'">
                Siap untuk langkah berikutnya?
            </h1>
            <p class="text-body text-ink-soft">Pantau event dan selesaikan kebutuhan race-mu di sini.</p>
        </div>

        <div class="grid gap-6 md:grid-cols-3">
            <x-runner.stat-card label="Event aktif" value="" hint="Event yang sedang kamu ikuti" x-text-value="registrations.length" />
            <x-runner.stat-card label="Terverifikasi" value="" hint="QR ticket sudah tersedia" x-text-value="verified.length" />
            <x-runner.stat-card label="Perlu tindakan" value="" hint="Lanjutkan pembayaran" x-text-value="pending.length" />
        </div>

        <p x-cloak x-show="error" role="alert" class="text-body-sm text-error-text" x-text="error"></p>

        <template x-if="pending.length">
            <div class="flex flex-col gap-8">
                <div class="flex items-center gap-4 rounded-sm border border-line bg-notice-warning px-5 py-4" role="status">
                    <span class="w-[3px] self-stretch rounded-[1.5px] bg-warning-text"></span>
                    <x-runner.icon name="clock" />
                    <div class="flex min-w-0 flex-1 flex-col gap-1">
                        <p class="text-label font-medium" x-text="(pending.length === 1 ? 'Satu' : pending.length) + ' registrasi perlu dilanjutkan'"></p>
                        <p class="text-body-sm text-ink-soft" x-text="'Registrasi ' + pending[0].name + ' belum selesai. Lanjutkan pembayaran untuk mengamankan pendaftaran.'"></p>
                    </div>
                </div>

                <div class="flex flex-wrap gap-4">
                    <x-runner.button href="#" x-bind:href="href(pending[0])" @click="go(pending[0], $event)" class="w-full sm:w-56">Lanjutkan registrasi</x-runner.button>
                    <x-runner.button :href="url('/events')" variant="secondary" class="w-full sm:w-46">Jelajahi event</x-runner.button>
                </div>
            </div>
        </template>

        <h2 class="text-section font-bold">Event aktifmu</h2>

        <p x-show="loading" class="text-body text-ink-soft">Memuat registrasi…</p>

        {{-- Kosong: belum ada di Figma --}}
        <div x-cloak x-show="!loading && !error && !registrations.length" class="flex flex-col items-start gap-6">
            <p class="text-body text-ink-soft">Belum ada event aktif. Event yang kamu daftar akan muncul di sini.</p>
            <x-runner.button :href="url('/events')" class="w-full sm:w-56">Jelajahi event</x-runner.button>
        </div>

        <div class="flex flex-col gap-6">
            <template x-for="r in registrations" :key="r.id">
                <article class="flex flex-col gap-6 rounded-panel border border-line bg-surface p-6 md:flex-row md:items-start">
                    <div class="flex flex-1 flex-col items-start gap-3">
                        <h3 class="text-title font-bold" x-text="r.name"></h3>
                        <p class="text-body-sm text-ink-soft" x-text="meta(r)"></p>
                        <span class="inline-flex h-7 min-w-20 items-center justify-center rounded-full px-2 text-caption"
                            :class="badgeClass(r)"
                            x-text="badgeText(r)"></span>
                    </div>
                    <x-runner.button href="#" x-bind:href="href(r)" @click="go(r, $event)" variant="secondary" class="w-full md:w-67">
                        <span x-text="action(r)"></span>
                    </x-runner.button>
                </article>
            </template>
        </div>
    </div>
@endsection