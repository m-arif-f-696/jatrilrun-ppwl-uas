@extends('layouts.runner')

@section('title', 'Ajukan Refund')

@section('content')
    <div x-data="runnerRefund">
        <div class="flex flex-col gap-8">
            <p class="text-caption text-ink-soft">Runner / <a href="{{ route('runner.refund') }}" class="hover:text-accent">Refund Request</a> / Ajukan</p>

            <div class="flex flex-col gap-2">
                <h1 class="text-heading font-bold">Ajukan Refund</h1>
                <p class="text-body text-ink-soft">Periksa kebijakan event dan estimasi pengembalian dana.</p>
            </div>

            {{-- Card konfirmasi (Figma 2026:9895) --}}
            <x-runner.action-card open="confirming" icon="receipt" title="Ajukan refund?">
                <p class="text-body-sm text-ink-soft"
                    x-text="(reg ? reg.name + ' · ' + reg.distance + '. ' : '') + 'Estimasi refund ' + estimateText + '. Permintaan akan ditinjau berdasarkan ketentuan event.'"></p>
                <x-runner.notice title="Tinjau sebelum mengirim" class="w-full">
                    Pastikan alasan dan data yang kamu masukkan sudah benar.
                </x-runner.notice>
                <x-slot:actions>
                    <x-runner.button variant="danger" x-on:click="confirmSubmit()" x-bind:disabled="submitting" class="w-full disabled:cursor-not-allowed disabled:opacity-60">
                        <span x-text="submitting ? 'Mengirim…' : 'Ya, ajukan refund'">Ya, ajukan refund</span>
                    </x-runner.button>
                    <x-runner.button variant="secondary" x-on:click="confirming = false" class="w-full">Kembali periksa data</x-runner.button>
                </x-slot:actions>
            </x-runner.action-card>

            {{-- Card hasil (Figma 2026:9886) --}}
            <x-runner.action-card open="submitted" close="closeResult()" icon="check-circle" title="Permintaan terkirim"
                description="Permintaan menunggu tinjauan admin. Status registrasi belum berubah sampai ada persetujuan.">
                <span class="inline-flex h-7 w-44 items-center justify-center rounded-full bg-warning-bg px-2 text-caption text-warning-text">Pending review</span>
                <x-slot:actions>
                    <x-runner.button :href="route('runner.refund')" class="w-full">Lihat daftar refund</x-runner.button>
                </x-slot:actions>
            </x-runner.action-card>

            <p x-show="loading" class="text-body text-ink-soft">Memuat registrasi…</p>

            {{-- Kosong: belum ada registrasi Verified (belum ada di Figma) --}}
            <div x-cloak x-show="!loading && !events.length" class="flex flex-col items-start gap-6 w-full">
                <div class="flex flex-col items-center gap-4 rounded-panel border border-line bg-surface p-10 text-center w-full">
                    <x-runner.icon name="magnifying-glass" class="size-9!" />
                    <p class="text-title font-bold">Belum bisa ajukan refund</p>
                    <p class="max-w-150 text-body-sm text-ink-soft">Pengajuan refund hanya bisa dilakukan untuk registrasi yang sudah terverifikasi dan dibayar.</p>
                    <x-runner.button :href="route('runner.events')" class="w-full sm:w-70">Cari event lain</x-runner.button>
                </div>
                >
            </div>

            <div x-cloak x-show="events.length" class="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_400px]">
                <section class="flex flex-col gap-6 rounded-panel border border-line bg-surface p-6">
                    <x-ui.select label="Event" name="rf-event" placeholder="Pilih event"
                        :syncQuery="false"
                        optionsFrom="events.map(r => ({ value: r.id, label: r.name + ' · ' + r.distance }))"
                        x-model="regId" x-on:change="onEventChange()" />

                    {{-- Tujuan pengembalian dana: wajib di backend (provider dan no_rekening). Belum ada di Figma. --}}
                    <div class="grid gap-6 md:grid-cols-2">
                        <div class="flex flex-col gap-2">
                            <label for="rf-provider" class="text-label font-medium">Bank / e-wallet</label>
                            <input id="rf-provider" type="text" x-model="provider" maxlength="100" placeholder="Contoh: BCA"
                                class="h-13 w-full rounded-control border border-line bg-surface px-4 text-body-sm text-ink transition-colors placeholder:text-ink-soft hover:border-line-strong focus:border-brand focus:outline-none">
                        </div>
                        <div class="flex flex-col gap-2">
                            <label for="rf-account" class="text-label font-medium">Nomor rekening</label>
                            <input id="rf-account" type="text" inputmode="numeric" x-model="account" maxlength="100" placeholder="Nomor rekening atau e-wallet"
                                class="h-13 w-full rounded-control border border-line bg-surface px-4 text-body-sm text-ink transition-colors placeholder:text-ink-soft hover:border-line-strong focus:border-brand focus:outline-none">
                        </div>
                    </div>

                    <div class="flex flex-col gap-2">
                        <label for="rf-holder" class="text-label font-medium">Nama pemilik rekening</label>
                        <input id="rf-holder" type="text" x-model="accountHolder" maxlength="150" placeholder="Sesuai nama di rekening atau e-wallet"
                            class="h-13 w-full rounded-control border border-line bg-surface px-4 text-body-sm text-ink transition-colors placeholder:text-ink-soft hover:border-line-strong focus:border-brand focus:outline-none">
                    </div>

                    <div class="flex flex-col gap-2">
                        <label for="rf-reason" class="text-label font-medium">Alasan refund</label>
                        <input id="rf-reason" type="text" x-model="reason" placeholder="Saya tidak dapat mengikuti event."
                            class="h-13 w-full rounded-control border border-line bg-surface px-4 text-body-sm text-ink transition-colors placeholder:text-ink-soft hover:border-line-strong focus:border-brand focus:outline-none">
                    </div>

                    <x-runner.notice title="Kebijakan refund event">
                        <span x-text="policyText"></span>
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
                        <p class="text-label font-medium" x-text="percentText"></p>
                    </div>
                    <div class="h-px bg-line"></div>
                    <p class="text-heading font-bold" x-text="estimateText"></p>
                    <p class="text-caption text-ink-soft">Estimasi, belum merupakan persetujuan refund.</p>
                </aside>
            </div>
        </div>
    </div>
@endsection
