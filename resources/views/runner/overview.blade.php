@extends('layouts.runner')

@section('title', 'Overview')

@section('content')
    <div class="flex flex-col gap-8" x-data="runnerOverview()">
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

        <template x-if="pending.length">
            <div class="flex flex-col gap-8">
                <div class="flex items-center gap-4 rounded-sm border border-line bg-notice-warning px-5 py-4" role="status">
                    <span class="w-[3px] self-stretch rounded-[1.5px] bg-warning-text"></span>
                    <x-runner.icon name="clock" />
                    <div class="flex min-w-0 flex-1 flex-col gap-1">
                        <p class="text-label font-medium" x-text="(pending.length === 1 ? 'Satu' : pending.length) + ' registrasi perlu dilanjutkan'"></p>
                        <p class="text-body-sm text-ink-soft" x-text="'Registrasi ' + pending[0].event_name + ' belum selesai. Lanjutkan pembayaran untuk mengamankan pendaftaran.'"></p>
                    </div>
                </div>

                <div class="flex flex-wrap gap-4">
                    <x-runner.button href="#" x-bind:href="paymentUrl(pending[0].id)" class="w-full sm:w-56">Lanjutkan registrasi</x-runner.button>
                    <x-runner.button :href="url('/events')" variant="secondary" class="w-full sm:w-46">Jelajahi event</x-runner.button>
                </div>
            </div>
        </template>

        <h2 class="text-section font-bold">Event aktifmu</h2>

        <div class="flex flex-col gap-6">
            <template x-for="r in registrations" :key="r.id">
                <article class="flex flex-col gap-6 rounded-panel border border-line bg-surface p-6 md:flex-row md:items-start">
                    <div class="flex flex-1 flex-col items-start gap-3">
                        <h3 class="text-title font-bold" x-text="r.event_name"></h3>
                        <p class="text-body-sm text-ink-soft" x-text="meta(r)"></p>
                        <span class="inline-flex h-7 min-w-20 items-center justify-center rounded-full px-2 text-caption"
                            :class="r.status === 'verified' ? 'bg-success-bg text-on-solid' : 'bg-warning-bg text-warning-text'"
                            x-text="r.status === 'verified' ? 'Verified' : (r.status === 'waiting' ? 'Waiting' : 'In progress')"></span>
                    </div>
                    <x-runner.button href="#" x-bind:href="r.status === 'verified' ? showUrl(r.id) : paymentUrl(r.id)" variant="secondary" class="w-full md:w-67">
                        <span x-text="r.status === 'verified' ? 'Lihat registrasi' : (r.status === 'waiting' ? 'Lihat status' : 'Lanjutkan')"></span>
                    </x-runner.button>
                </article>
            </template>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    function runnerOverview() {
        return {
            // DUMMY: ganti dengan hasil API di init() di bawah
            registrations: [
                { id: 1, event_name: 'Bali Trail Run 2026', distance: '30K', date: '12 Oktober 2026', bib: 'A1023', status: 'verified' },
                { id: 2, event_name: 'Merapi Run 2026', distance: '10K', date: '24 November 2026', status: 'in_progress', step: 2, total_steps: 4 },
            ],
            // Registrasi yang bukti bayarnya sudah dikirim (simulasi) tampil "waiting", tidak lagi "perlu tindakan".
            init() {
                this.registrations = this.registrations.map((r) => r.status === 'in_progress' && window.RunnerData.isWaiting(r.id) ? { ...r, status: 'waiting' } : r);
            },
            paymentUrl(id) {
                if (window.RunnerData.isWaiting(id)) return @json(route('runner.events.waiting', ['id' => '__ID__'])).replace('__ID__', id);
                return @json(route('runner.events.payment', ['id' => '__ID__'])).replace('__ID__', id) + '?resume=1'; },
            showUrl(id) { return @json(route('runner.events.show', ['id' => '__ID__'])).replace('__ID__', id); },
            get verified() { return this.registrations.filter(r => r.status === 'verified'); },
            get pending() { return this.registrations.filter(r => r.status === 'in_progress'); },
            meta(r) {
                const tail = r.status === 'verified' ? 'BIB ' + r.bib : (r.status === 'waiting' ? 'Menunggu verifikasi' : 'Langkah ' + r.step + ' dari ' + r.total_steps);
                return [r.distance, r.date, tail].join(' · ');
            },
            // async init() {
            //     const { data } = await window.axios.get('/api/ENDPOINT_REGISTRASI_RUNNER');
            //     this.registrations = data.data ?? data;
            // },
        };
    }
</script>
@endpush