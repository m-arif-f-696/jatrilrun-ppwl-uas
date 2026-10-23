@extends('layouts.runner')

@section('title', 'Detail registrasi')

@section('content')
    <div x-data="eventDetail(@js(request()->route('id')))">
        <template x-if="registration">
            <div class="flex flex-col gap-8">
                <p class="text-caption text-ink-soft">Runner / My Events</p>

                <div class="flex flex-col gap-2">
                    <h1 class="text-heading font-bold">Detail registrasi</h1>
                    <p class="text-body text-ink-soft" x-text="'Informasi peserta dan persiapan ' + registration.event + '.'"></p>
                </div>

                <x-runner.progress :reached="4" />

                <x-runner.notice tone="success" icon="check-circle" title="Registrasimu sudah terverifikasi">
                    QR ticket sudah tersedia. Simpan tiket dan periksa perlengkapan sebelum race day.
                </x-runner.notice>

                <div class="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_400px]">
                    {{-- Data registrasi --}}
                    <section class="flex flex-col gap-6 rounded-panel border border-line bg-surface p-6">
                        <span class="inline-flex h-7 min-w-30 items-center justify-center self-start rounded-full bg-success-bg px-2 text-caption text-on-solid">Verified</span>
                        <h2 class="text-section font-bold" x-text="registration.event"></h2>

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
                            <p x-text="'Jarak ' + registration.distance + ' · Elevation gain ' + registration.elevation + ' · COT ' + registration.cot"></p>
                            <p x-text="'Perlengkapan: ' + registration.gear + '.'"></p>
                        </div>

                        <x-runner.button href="#" x-bind:href="categoryUrl" variant="secondary" class="w-full sm:w-62 sm:self-start">
                            Detail kategori &amp; rute
                        </x-runner.button>
                    </section>

                    {{-- Akses tiket --}}
                    <aside class="flex flex-col gap-6 rounded-panel border border-line bg-surface p-6">
                        <x-runner.icon name="ticket" class="size-9!" />
                        <h2 class="text-title font-bold">Tiket siap digunakan</h2>
                        <p class="text-body-sm text-ink-soft">Buka QR ticket saat pengambilan racepack dan check-in.</p>

                        <x-runner.button href="#" x-bind:href="ticketUrl" class="w-full">Buka QR ticket</x-runner.button>

                        <div class="h-px bg-line"></div>

                        <div class="flex flex-col gap-1.5">
                            <p class="text-caption text-ink-soft">Racepack collection</p>
                            <p class="text-label font-medium" x-text="registration.racepack"></p>
                        </div>

                        <x-runner.link href="#" x-bind:href="urls.racepack">Lihat informasi racepack</x-runner.link>
                    </aside>
                </div>
            </div>
        </template>
    </div>
@endsection

@push('scripts')
<script>
    function eventDetail(id) {
        const urls = {
            myEvents: @json(route('runner.events')),
            payment: @json(route('runner.events.payment', ['id' => '__ID__'])),
            ticket: @json(route('runner.tickets')),
            category: @json(route('events.category', ['slug' => '__SLUG__', 'categorySlug' => '__CAT__'])),
            racepack: @json(route('racepack')),
        };

        return {
            id,
            urls,
            registration: null,

            // Guard sisi frontend: id tidak ada → My Events; belum Verified → Pembayaran.
            init() {
                const r = window.RunnerData.find(this.id);
                if (!r) return window.location.replace(urls.myEvents);
                if (r.status !== 'verified') return window.location.replace(urls.payment.replace('__ID__', r.id));
                this.registration = r;
            },

            get fields() {
                const r = this.registration;
                return [
                    { label: 'Peserta', value: r.participant },
                    { label: 'Nomor BIB', value: r.bib },
                    { label: 'Kategori', value: r.category },
                    { label: 'Tanggal', value: r.date },
                    { label: 'Lokasi', value: r.location },
                    { label: 'Start', value: r.start },
                ];
            },
            get ticketUrl() {
                return urls.ticket + '?event=' + this.registration.id;
            },
            get categoryUrl() {
                return urls.category.replace('__SLUG__', this.registration.slug).replace('__CAT__', this.registration.category_slug);
            },
        };
    }
</script>
@endpush