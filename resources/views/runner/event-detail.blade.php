@extends('layouts.runner')

@section('title', 'Detail registrasi')

@section('content')
    @php
        $urls = [
            'myEvents' => route('runner.events'),
            'payment' => route('runner.events.payment', ['id' => '__ID__']),
            'waiting' => route('runner.events.waiting', ['id' => '__ID__']),
            'rejected' => route('runner.events.rejected', ['id' => '__ID__']),
            'expired' => route('runner.events.expired', ['id' => '__ID__']),
            'ticket' => route('runner.tickets'),
            'events' => url('/events'),
            'racepack' => route('racepack'),
            'refund' => route('runner.refund'),
        ];
    @endphp
    <div x-data="runnerEventDetail(@js(request()->route('id')), @js($urls))">
        <p x-show="loading" class="text-body text-ink-soft">Memuat registrasi…</p>

        {{-- Gagal memuat / registrasi belum Verified (ditolak, kedaluwarsa, dibatalkan) --}}
        <div x-cloak x-show="!loading && !registration && !cancelledRegistration && error" class="flex flex-col items-start gap-6">
            <p role="alert" class="text-body text-error-text" x-text="error"></p>
            <x-runner.button :href="route('runner.events')" variant="secondary">Kembali ke My Events</x-runner.button>
        </div>

        <template x-if="registration">
            <div class="flex flex-col gap-8">
                <p class="text-caption text-ink-soft">Runner / My Events</p>

                <div class="flex flex-col gap-2">
                    <h1 class="text-heading font-bold">Detail registrasi</h1>
                    <p class="text-body text-ink-soft" x-text="'Informasi peserta dan persiapan ' + registration.name + '.'"></p>
                </div>

                <x-runner.progress :reached="4" free-expr="registration.isFree" />

                <x-runner.notice tone="success" icon="check-circle" title="Registrasimu sudah terverifikasi">
                    QR ticket sudah tersedia. Simpan tiket dan periksa perlengkapan sebelum race day.
                </x-runner.notice>

                <div class="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_400px]">
                    {{-- Data registrasi --}}
                    <section class="flex flex-col gap-6 rounded-panel border border-line bg-surface p-6">
                        <span class="inline-flex h-7 min-w-30 items-center justify-center self-start rounded-full bg-success-bg px-2 text-caption text-on-solid">Verified</span>
                        <h2 class="text-section font-bold" x-text="registration.name"></h2>

                        <dl class="grid gap-6 sm:grid-cols-2">
                            <template x-for="f in fields" :key="f.label">
                                <div class="flex flex-col gap-1.5">
                                    <dt class="text-caption text-ink-soft" x-text="f.label"></dt>
                                    <dd class="text-label font-medium" x-text="f.value"></dd>
                                </div>
                            </template>
                        </dl>

                        <div class="h-px bg-line"></div>

                        <h3 class="text-title font-bold">Persiapan race</h3>
                        <div class="text-body-sm text-ink-soft">
                            <template x-for="line in prepLines" :key="line">
                                <p x-text="line"></p>
                            </template>
                        </div>

                        <div class="flex flex-wrap gap-3">
                            <x-runner.button
                                href="#"
                                x-bind:href="googleCalendarUrl"
                                x-show="googleCalendarUrl !== '#'"
                                target="_blank"
                                rel="noopener noreferrer"
                                variant="primary"
                                class="w-full sm:w-62"
                            >
                                Add to Google Calendar
                            </x-runner.button>

                            <x-runner.button href="#" x-bind:href="categoryUrl" variant="secondary" class="w-full sm:w-62">
                                Detail kategori &amp; rute
                            </x-runner.button>

                        </div>
                    </section>

                    {{-- Akses tiket --}}
                    <aside class="flex flex-col gap-6 rounded-panel border border-line bg-surface p-6">
                        <x-runner.icon name="ticket" class="size-9!" />
                        <h2 class="text-title font-bold">Tiket siap digunakan</h2>
                        <p class="text-body-sm text-ink-soft">Buka QR ticket saat pengambilan racepack dan check-in.</p>

                        <x-runner.button href="#" x-bind:href="ticketUrl" class="w-full">Buka QR ticket</x-runner.button>

                        <div class="h-px bg-line"></div>

                        <x-runner.link href="#" x-bind:href="urls.racepack">Lihat informasi racepack</x-runner.link>
                    </aside>
                </div>
            </div>
        </template>

        <template x-if="cancelledRegistration">
            <div class="flex flex-col gap-8">
                <p class="text-caption text-ink-soft">Runner / My Events</p>

                <div class="flex flex-col gap-2">
                    <h1 class="text-heading font-bold">Registrasi dibatalkan</h1>
                    <p class="text-body text-ink-soft">Registrasi kamu untuk event ini telah dibatalkan.</p>
                </div>

                <x-runner.progress :reached="2" failed="cancelled" />

                <section class="flex flex-col items-center gap-6 rounded-panel border border-line bg-surface p-6 text-center sm:p-10">
                    <x-runner.icon name="x-circle" class="size-14!" />
                    <span class="inline-flex h-7 min-w-60 items-center justify-center rounded-full bg-surface-subtle px-2 text-caption text-ink">Cancelled</span>
                    <h2 class="text-heading font-bold">Registrasi ini telah dibatalkan.</h2>
                    <p class="max-w-200 text-body text-ink-soft">Slot yang sebelumnya dipesan sudah dilepas. Kamu dapat mendaftar kembali jika kuota event masih tersedia.</p>
                    <p x-show="cancelledRegistration.notes" class="max-w-200 text-body-sm text-ink-soft" x-text="'Catatan: ' + cancelledRegistration.notes"></p>
                    <x-runner.button :href="route('runner.events')" class="w-full sm:w-70">Kembali ke My Events</x-runner.button>
                    <p class="text-body-sm text-ink-soft" x-text="cancelledRegistration.name + ' · ' + cancelledRegistration.distance + ' · ' + cancelledRegistration.total"></p>
                </section>
            </div>
        </template>

        {{-- Event dibatalkan penyelenggara: refund 100% dibuat otomatis, runner tinggal melengkapi rekening --}}
        <x-ui.confirm-modal
            show="cancelledNotice"
            on-confirm="goToRefund()"
            variant="danger"
            icon="x-circle"
            title="Event ini dibatalkan"
            description="Penyelenggara membatalkan event ini. Refund 100% dibuat otomatis; lengkapi rekening tujuan agar admin dapat mentransfer pengembalian dana."
            confirm-label="Lengkapi rekening refund"
            cancel-label="Nanti saja" />
    </div>
@endsection