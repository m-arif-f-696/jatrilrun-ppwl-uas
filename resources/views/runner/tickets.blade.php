@extends('layouts.runner')

@section('title', 'QR Ticket')

@section('content')
    <div x-data="ticketsPage()">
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
                                <option :value="v.id" :selected="v.id === registration.id" x-text="v.event + ' · ' + v.category"></option>
                            </template>
                        </select>
                        <x-runner.icon name="caret-down" class="pointer-events-none absolute right-4 top-1/2 size-4 -translate-y-1/2" />
                    </div>
                </div>

                <div class="grid items-start gap-10 lg:grid-cols-[520px_minmax(0,1fr)]">
                    {{-- Tiket --}}
                    <section class="flex flex-col items-center gap-6 rounded-panel border border-line bg-surface p-8 text-center">
                        <span class="inline-flex h-7 min-w-30 items-center justify-center rounded-full bg-success-bg px-2 text-caption text-on-solid">Verified</span>
                        <h2 class="text-section font-bold" x-text="registration.event"></h2>
                        <p class="text-body-sm text-ink-soft" x-text="registration.date + ' · ' + registration.location"></p>

                        <div class="h-px w-full bg-line"></div>

                        <div class="rounded-control border border-line bg-surface p-6">
                            <x-runner.icon name="qr-code" class="size-50!" />
                        </div>
                        {{-- QR placeholder seperti di Figma; QR asli menunggu data dari backend. --}}
                        <p class="text-caption text-ink-soft">QR contoh · pratinjau desain</p>

                        <p class="text-heading font-bold" x-text="registration.bib"></p>
                        <p class="text-body" x-text="registration.participant + ' · ' + registration.category"></p>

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

@push('scripts')
<script>
    function ticketsPage() {
        const urls = {
            myEvents: @json(route('runner.events')),
            tickets: @json(route('runner.tickets')),
            show: @json(route('runner.events.show', ['id' => '__ID__'])),
        };

        return {
            registration: null,
            verified: [],

            // Guard sisi frontend: hanya event Verified. ?event= tidak valid / belum Verified → My Events.
            init() {
                this.verified = window.RunnerData.verified();
                const param = new URLSearchParams(window.location.search).get('event');
                const r = param === null ? this.verified[0] : this.verified.find((v) => String(v.id) === param);
                if (!r) return window.location.replace(urls.myEvents);
                this.registration = r;
            },

            get detailUrl() {
                return urls.show.replace('__ID__', this.registration.id);
            },
            go(id) {
                window.location.href = urls.tickets + '?event=' + id;
            },
        };
    }
</script>
@endpush