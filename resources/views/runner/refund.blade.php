@extends('layouts.runner')

@section('title', 'Refund Request')

@section('content')
    <div x-data="refundPage()">
        <div class="flex flex-col gap-8">
            <p class="text-caption text-ink-soft">Runner / Refund Request</p>

            <div class="flex flex-col gap-2">
                <h1 class="text-heading font-bold">Refund Request</h1>
                <p class="text-body text-ink-soft">Periksa kebijakan event dan estimasi pengembalian dana.</p>
            </div>

            {{-- Card konfirmasi (Figma 2026:9895) --}}
            <x-runner.action-card open="confirming" icon="receipt" title="Ajukan refund?">
                <p class="text-body-sm text-ink-soft"
                    x-text="(reg ? reg.event + ' · ' + reg.category + '. ' : '') + 'Estimasi refund ' + estimateText + '. Permintaan akan ditinjau berdasarkan ketentuan event.'"></p>
                <x-runner.notice title="Tinjau sebelum mengirim" class="w-full">
                    Pastikan alasan dan data yang kamu masukkan sudah benar.
                </x-runner.notice>
                <x-slot:actions>
                    <x-runner.button variant="danger" x-on:click="confirmSubmit()" class="w-full">Ya, ajukan refund</x-runner.button>
                    <x-runner.button variant="secondary" x-on:click="confirming = false" class="w-full">Kembali periksa data</x-runner.button>
                </x-slot:actions>
            </x-runner.action-card>

            {{-- Card hasil (Figma 2026:9886) --}}
            <x-runner.action-card open="submitted" close="closeResult()" icon="check-circle" title="Permintaan terkirim"
                description="Permintaan menunggu tinjauan admin. Status registrasi belum berubah sampai ada persetujuan.">
                <span class="inline-flex h-7 w-44 items-center justify-center rounded-full bg-warning-bg px-2 text-caption text-warning-text">Pending review</span>
                <x-slot:actions>
                    <x-runner.button :href="url('/runner')" class="w-full">Kembali ke dashboard</x-runner.button>
                </x-slot:actions>
            </x-runner.action-card>

            <div class="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_400px]">
                <section class="flex flex-col gap-6 rounded-panel border border-line bg-surface p-6">
                    <div class="flex flex-col gap-2">
                        <label for="rf-event" class="text-label font-medium">Event</label>
                        <div class="relative">
                            <select id="rf-event" x-model="eventId"
                                class="h-13 w-full cursor-pointer appearance-none rounded-control border border-line bg-surface pl-4 pr-10 text-body-sm text-ink transition-colors hover:border-line-strong focus:border-brand focus:outline-none">
                                <template x-for="r in events" :key="r.id">
                                    <option :value="r.id" x-text="r.event + ' · ' + r.category"></option>
                                </template>
                            </select>
                            <x-runner.icon name="caret-down" class="pointer-events-none absolute right-4 top-1/2 size-4 -translate-y-1/2" />
                        </div>
                    </div>

                    <div class="flex flex-col gap-2">
                        <label for="rf-reason" class="text-label font-medium">Alasan refund</label>
                        <input id="rf-reason" type="text" x-model="reason" placeholder="Saya tidak dapat mengikuti event."
                            class="h-13 w-full rounded-control border border-line bg-surface px-4 text-body-sm text-ink transition-colors placeholder:text-ink-soft hover:border-line-strong focus:border-brand focus:outline-none">
                    </div>

                    <x-runner.notice title="Kebijakan refund event">
                        Pengajuan maksimal H-14. Nilai akhir dan persetujuan ditentukan admin berdasarkan kebijakan event.
                    </x-runner.notice>

                    <x-ui.checkbox name="agree_refund" x-model="agree" label="Saya memahami kebijakan pengembalian dana." />

                    <p x-show="error" x-cloak role="alert" class="text-body-sm text-error-text" x-text="error"></p>

                    {{-- Tidak aktif (merah muda, sesuai Figma) sampai kebijakan disetujui. --}}
                    <button type="button" x-on:click="submit()" :aria-disabled="!agree"
                        :class="agree ? 'bg-error-text text-on-solid hover:opacity-90' : 'bg-error-bg text-error-text cursor-not-allowed'"
                        class="inline-flex h-12 w-full items-center justify-center rounded-control px-4 py-3 font-button text-label font-semibold transition-colors duration-220 ease-out">
                        Ajukan refund
                    </button>
                </section>

                <aside class="flex flex-col gap-6 rounded-panel border border-line bg-surface p-6">
                    <h2 class="text-section font-bold">Estimasi refund</h2>
                    <div class="flex flex-col gap-1.5">
                        <p class="text-caption text-ink-soft">Pembayaran awal</p>
                        <p class="text-label font-medium" x-text="paidText"></p>
                    </div>
                    <div class="flex flex-col gap-1.5">
                        <p class="text-caption text-ink-soft">Persentase refund</p>
                        <p class="text-label font-medium" x-text="percent + '%'"></p>
                    </div>
                    <div class="h-px bg-line"></div>
                    <p class="text-heading font-bold" x-text="estimateText"></p>
                    <p class="text-caption text-ink-soft">Estimasi, belum merupakan persetujuan refund.</p>
                </aside>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    function refundPage() {
        const D = window.RunnerData;
        return {
            events: D.registrations,
            eventId: '',
            reason: '',
            agree: false,
            error: '',
            confirming: false,
            submitted: false,
            percent: 80, // DUMMY sesuai Figma; kebijakan resmi menunggu data event.

            init() {
                const p = new URLSearchParams(window.location.search).get('event');
                const pick = this.events.find((r) => String(r.id) === p) ?? this.events[0];
                this.eventId = pick ? pick.id : '';
            },

            get reg() { return this.events.find((r) => String(r.id) === String(this.eventId)) ?? null; },
            get amount() { return this.reg ? this.reg.total_value ?? this.parse(this.reg.total) : null; },
            get paidText() { return this.reg ? D.total(this.reg) : '—'; },
            get estimateText() { return this.amount === null ? 'Belum tersedia' : D.rupiah(Math.round(this.amount * this.percent / 100)); },

            parse(t) { return t ? Number(String(t).replace(/\D/g, '')) : null; },

            // Validasi dulu, lalu tampilkan card konfirmasi "Ajukan refund?".
            submit() {
                if (!this.agree) { this.error = 'Setujui kebijakan pengembalian dana untuk melanjutkan.'; return; }
                if (!this.reason.trim()) { this.error = 'Isi alasan refund.'; return; }
                this.error = '';
                this.confirming = true;
            },
            // SIMULASI: belum ada endpoint refund. Ganti dengan axios POST saat tersedia.
            confirmSubmit() {
                this.confirming = false;
                this.submitted = true;
            },
            closeResult() {
                this.submitted = false;
                this.reason = '';
                this.agree = false;
            },
        };
    }
</script>
@endpush
