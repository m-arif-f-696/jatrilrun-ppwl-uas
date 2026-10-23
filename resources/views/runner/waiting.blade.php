@extends('layouts.runner')

@section('title', 'Pembayaran sedang ditinjau')

@section('content')
    <div x-data="waitingPage(@js(request()->route('id')))">
        <template x-if="registration">
            <div class="flex flex-col gap-8">
                <p class="text-caption text-ink-soft">Runner / My Events</p>

                <div class="flex flex-col gap-2">
                    <h1 class="text-heading font-bold">Pembayaran sedang ditinjau</h1>
                    <p class="text-body text-ink-soft">Bukti pembayaran sudah diterima dan menunggu verifikasi admin.</p>
                </div>

                <x-runner.progress :reached="3" />

                <section class="flex flex-col items-center gap-6 rounded-panel border border-line bg-surface p-6 text-center sm:p-10">
                    <x-runner.icon name="clock" class="size-14!" />
                    <span class="inline-flex h-7 min-w-60 items-center justify-center rounded-full bg-warning-bg px-2 text-caption text-warning-text">Waiting confirmation</span>
                    <h2 class="text-heading font-bold">Selanjutnya, tunggu verifikasi.</h2>
                    <p class="max-w-200 text-body text-ink-soft">Kamu tidak perlu mengirim pembayaran ulang. Status dan QR ticket akan diperbarui setelah admin menyetujui pembayaran.</p>
                    <x-runner.button :href="route('runner.events')" class="w-full sm:w-70">Kembali ke My Events</x-runner.button>
                    <p class="text-body-sm text-ink-soft" x-text="registration.event + ' · ' + registration.category + ' · ' + totalText"></p>
                    {{-- TODO: hapus catatan simulasi setelah status pembayaran datang dari API. --}}
                    <p class="text-caption text-ink-soft">Mode simulasi frontend: status ini hanya tersimpan selama sesi browser.</p>
                </section>
            </div>
        </template>
    </div>
@endsection

@push('scripts')
<script>
    function waitingPage(id) {
        const urls = {
            myEvents: @json(route('runner.events')),
            show: @json(route('runner.events.show', ['id' => '__ID__'])),
            payment: @json(route('runner.events.payment', ['id' => '__ID__'])),
        };
        return {
            id,
            registration: null,

            // Guard sisi frontend: id tidak ada → My Events; Verified → Detail; belum kirim bukti → Pembayaran.
            init() {
                const r = window.RunnerData.find(this.id);
                if (!r) return window.location.replace(urls.myEvents);
                if (r.status === 'verified') return window.location.replace(urls.show.replace('__ID__', r.id));
                if (!window.RunnerData.isWaiting(r.id)) return window.location.replace(urls.payment.replace('__ID__', r.id));
                this.registration = r;
            },
            get totalText() { return window.RunnerData.total(this.registration); },
        };
    }
</script>
@endpush
