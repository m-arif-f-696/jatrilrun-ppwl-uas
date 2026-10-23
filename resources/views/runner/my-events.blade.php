@extends('layouts.runner')

@section('title', 'My Events')

@section('content')
    <div class="flex flex-col gap-8" x-data="myEvents()">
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

        {{-- Daftar kartu event --}}
        <div class="flex flex-col gap-6" x-show="list.length">
            <template x-for="e in list" :key="e.id">
                <article class="flex flex-col gap-6 rounded-panel border border-line bg-surface p-6 md:flex-row">
                    <div class="h-[156px] w-full shrink-0 overflow-hidden rounded-sm bg-surface-subtle md:w-64">
                        <img x-show="e.image" :src="e.image" alt="" class="size-full object-cover">
                    </div>
                    <div class="flex min-w-0 flex-col items-start gap-3">
                        <span class="inline-flex h-7 min-w-20 items-center justify-center rounded-full px-2 text-caption"
                            :class="statuses[e.status].badgeClass"
                            x-text="statuses[e.status].badge"></span>
                        <h2 class="text-title font-bold" x-text="e.name"></h2>
                        <p class="text-body-sm text-ink-soft" x-text="meta(e)"></p>
                        {{-- TODO: ganti '#' dengan route detail registrasi / lanjut pembayaran --}}
                        <x-runner.button href="#" x-bind:href="href(e)" class="w-full sm:w-67">
                            <span x-text="statuses[e.status].action"></span>
                        </x-runner.button>
                    </div>
                </article>
            </template>
        </div>

        {{-- Kosong: tab Selesai (sesuai Figma 90:7386) --}}
        <template x-if="tab === 'selesai' && !finished.length">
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
    </div>
@endsection

@push('scripts')
<script>
    function myEvents() {
        return {
            tab: 'aktif',

            // DUMMY: ganti dengan hasil API nanti (endpoint belum diverifikasi).
            // image: isi dengan path foto trail null = kotak abu-abu.
            events: [
                { id: 1, name: 'Bali Trail Run 2026', distance: '30K', date: '12 Oktober 2026', location: 'Bali', status: 'verified', image: "{{ asset('images/events/bali-trail-run.jpg') }}"},
                { id: 2, name: 'Merapi Run 2026', distance: '10K', date: '24 November 2026', location: 'Sleman', status: 'in_progress', image: "{{ asset('images/events/merapi-run.jpg') }}" },
            ],

            statuses: {
                verified:    { badge: 'Verified',    badgeClass: 'bg-success-bg text-on-solid',     action: 'Lihat registrasi' },
                in_progress: { badge: 'In progress', badgeClass: 'bg-warning-bg text-warning-text', action: 'Lanjutkan pembayaran' },
                waiting:     { badge: 'Waiting',     badgeClass: 'bg-warning-bg text-warning-text', action: 'Lihat status' },
                finished:    { badge: 'Selesai',     badgeClass: 'bg-surface-subtle text-ink',      action: 'Lihat registrasi' },
            },

            get active() { return this.events.filter(e => e.status !== 'finished'); },
            get finished() { return this.events.filter(e => e.status === 'finished'); },
            get list() { return this.tab === 'aktif' ? this.active : this.finished; },

            meta(e) { return [e.distance, e.date, e.location].join(' · '); },

                        // Verified/selesai → Detail Registrasi, In progress → Pembayaran.
            init() {
                this.events = this.events.map((e) => e.status === 'in_progress' && window.RunnerData.isWaiting(e.id) ? { ...e, status: 'waiting' } : e);
            },

            href(e) {
                if (e.status === 'waiting') return @json(route('runner.events.waiting', ['id' => '__ID__'])).replace('__ID__', e.id);
                const base = e.status === 'in_progress'
                    ? @json(route('runner.events.payment', ['id' => '__ID__']))
                    : @json(route('runner.events.show', ['id' => '__ID__']));
                return base.replace('__ID__', e.id) + (e.status === 'in_progress' ? '?resume=1' : '');
            },

            // async init() {
            //     const { data } = await window.axios.get('/api/ENDPOINT_REGISTRASI_RUNNER');
            //     this.events = data.data ?? data;
            // },
        };
    }
</script>
@endpush