@extends('layouts.runner')

@section('title', 'QR Ticket')

@section('content')
    @php
        $urls = [
            'myEvents' => route('runner.events'),
            'tickets' => route('runner.tickets'),
            'show' => route('runner.events.show', ['id' => '__ID__']),
        ];
    @endphp
    <div x-data="runnerTickets(@js($urls))">
        <p x-show="loading" class="text-body text-ink-soft">Memuat tiket…</p>

        <template x-if="registration">
            <div class="flex flex-col gap-8">
                <p class="text-caption text-ink-soft">Runner / QR Ticket</p>

                <div class="flex flex-col gap-2">
                    <h1 class="text-heading font-bold">QR Ticket</h1>
                    <p class="text-body text-ink-soft">Tunjukkan tiket terverifikasi kepada petugas saat check-in.</p>
                </div>

                {{-- Pilih event (hanya event Verified) --}}
                <div class="flex flex-col gap-2">
                    <label for="event-select" class="text-label font-medium">Pilih event</label>
                    <div class="relative">
                        <select id="event-select" x-on:change="go($event.target.value)"
                            class="h-13 w-full appearance-none rounded-control border border-line bg-surface px-4 pr-12 text-body-sm text-ink transition-colors duration-150 ease-out hover:border-ink-soft">
                            <template x-for="v in verified" :key="v.id">
                                <option :value="v.id" :selected="v.id === registration.id" x-text="v.name + ' · ' + v.distance"></option>
                            </template>
                        </select>
                        <x-runner.icon name="caret-down" class="pointer-events-none absolute right-4 top-1/2 size-4 -translate-y-1/2" />
                    </div>
                </div>

                <div class="grid items-start gap-10 lg:grid-cols-[520px_minmax(0,1fr)]">
                    {{-- Tiket --}}
                    <section class="flex flex-col items-center gap-6 rounded-panel border border-line bg-surface p-8 text-center">
                        <span class="inline-flex h-7 min-w-30 items-center justify-center rounded-full bg-success-bg px-2 text-caption text-on-solid">Verified</span>
                        <h2 class="text-section font-bold" x-text="registration.name"></h2>
                        <p class="text-body-sm text-ink-soft" x-text="subtitle"></p>

                        <div class="h-px w-full bg-line"></div>

                        {{-- QR asli: isi "registration_id:token", dibuat dari GET /api/registrations/{id}/ticket --}}
                        <div class="rounded-control border border-line bg-white p-6">
                            <div x-cloak x-show="qrSrc" class="relative" :style="{ width: qrSize + 'px', height: qrSize + 'px' }">
                                <img :src="qrSrc" alt="QR ticket" :width="qrSize" :height="qrSize" class="block">
                                {{-- Logo di tengah QR: 20% lebar QR (diatur di logoSize). Jangan di atas ±25% supaya tetap terbaca. --}}
                                <span class="absolute left-1/2 top-1/2 flex -translate-x-1/2 -translate-y-1/2 items-center justify-center rounded-md bg-white p-1"
                                    :style="{ width: logoSize + 'px', height: logoSize + 'px' }">
                                    <img src="{{ asset('images/logo/logo-dark.svg') }}" alt="" class="max-h-full max-w-full object-contain"
                                        x-on:error="$el.parentElement.style.display = 'none'">
                                </span>
                            </div>
                            <div x-show="!qrSrc" class="flex size-50 items-center justify-center text-center">
                                <p class="text-caption text-ink-soft" x-text="error || 'Membuat QR…'"></p>
                            </div>
                        </div>

                        <template x-if="ticket">
                            <div class="flex flex-col items-center gap-6">
                                <p class="text-heading font-bold" x-text="ticket.bib"></p>
                                <p class="text-body" x-text="ticket.participant + ' · ' + ticket.category"></p>
                            </div>
                        </template>

                        <div class="h-px w-full bg-line"></div>

                        <p class="w-full text-left text-caption text-ink-soft">Jangan bagikan QR ticket ke orang lain.</p>
                    </section>

                    {{-- Panduan check-in --}}
                    <section class="flex flex-col gap-6">
                        <div class="flex flex-col gap-2">
                            <h2 class="text-heading font-bold">Siap di garis start.</h2>
                            <p class="text-body text-ink-soft">Persiapkan tiket sebelum tiba di lokasi.</p>
                        </div>

                        <ol class="flex flex-col gap-6">
                            @foreach ([
                                ['01', 'Buka tiket ini', 'Pastikan QR dan nomor BIB terlihat jelas.'],
                                ['02', 'Siapkan identitas', 'Gunakan identitas yang sesuai data registrasi.'],
                                ['03', 'Ikuti arahan petugas', 'Petugas akan memverifikasi dan mencatat check-in.'],
                            ] as [$no, $title, $desc])
                                <li class="flex gap-4">
                                    <span class="text-section font-bold text-accent">{{ $no }}</span>
                                    <div class="flex flex-col gap-2">
                                        <h3 class="text-title font-bold">{{ $title }}</h3>
                                        <p class="text-body-sm text-ink-soft">{{ $desc }}</p>
                                    </div>
                                </li>
                            @endforeach
                        </ol>

                        <x-runner.button href="#" x-bind:href="detailUrl" variant="secondary" class="w-full sm:w-56 sm:self-start">
                            Detail registrasi
                        </x-runner.button>
                    </section>
                </div>
            </div>
        </template>
    </div>
@endsection
