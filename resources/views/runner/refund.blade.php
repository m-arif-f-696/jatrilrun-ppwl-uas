@extends('layouts.runner')

@section('title', 'Refund Request')

@section('content')
    <div x-data="runnerRefund">
        <div class="flex flex-col gap-8">
            <p class="text-caption text-ink-soft">Runner / Refund Request</p>

            <div class="flex flex-col gap-2">
                <h1 class="text-heading font-bold">Refund Request</h1>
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
                    <x-runner.button :href="url('/runner')" class="w-full">Kembali ke dashboard</x-runner.button>
                </x-slot:actions>
            </x-runner.action-card>

            <p x-show="loading" class="text-body text-ink-soft">Memuat registrasi…</p>

            {{-- Refund otomatis karena event dibatalkan: peserta cukup melengkapi rekening tujuan --}}
            <section x-cloak x-show="cancelRefunds.length" class="flex flex-col gap-4">
                <h2 class="text-section font-bold">Refund event dibatalkan</h2>
                <template x-for="refund in cancelRefunds" :key="refund.id">
                    <div class="flex flex-col gap-4 rounded-panel border border-line bg-surface p-6">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <p class="text-label font-semibold" x-text="refund.event"></p>
                            <p class="text-label font-medium" x-text="'Refund 100%: ' + refund.amount"></p>
                        </div>
                        <p x-show="refund.hasAccount && !refund.editing" class="text-body-sm text-ink-soft"
                            x-text="'Rekening tercatat: ' + refund.provider + ' · ' + refund.account + ' · ' + refund.holder + '. Admin akan mentransfer dan mencatat bukti transfer.'"></p>
                        <p x-show="!refund.hasAccount" class="text-body-sm text-warning-text">Lengkapi rekening tujuan agar admin dapat mentransfer refund.</p>

                        <div x-show="refund.editing" class="grid gap-4 md:grid-cols-3">
                            <input type="text" x-model="refund.provider" maxlength="100" placeholder="Bank / e-wallet" aria-label="Bank atau e-wallet"
                                class="h-13 w-full rounded-control border border-line bg-surface px-4 text-body-sm text-ink placeholder:text-ink-soft focus:border-brand focus:outline-none">
                            <input type="text" x-model="refund.account" inputmode="numeric" maxlength="100" placeholder="Nomor rekening" aria-label="Nomor rekening"
                                class="h-13 w-full rounded-control border border-line bg-surface px-4 text-body-sm text-ink placeholder:text-ink-soft focus:border-brand focus:outline-none">
                            <input type="text" x-model="refund.holder" maxlength="150" placeholder="Nama pemilik rekening" aria-label="Nama pemilik rekening"
                                class="h-13 w-full rounded-control border border-line bg-surface px-4 text-body-sm text-ink placeholder:text-ink-soft focus:border-brand focus:outline-none">
                        </div>
                        <p x-show="refund.error" x-cloak role="alert" class="text-body-sm text-error-text" x-text="refund.error"></p>
                        <div class="flex gap-3">
                            <x-runner.button x-show="refund.editing" x-on:click="saveCancelAccount(refund)" x-bind:disabled="refund.saving" class="w-full sm:w-56 disabled:cursor-not-allowed disabled:opacity-60">
                                <span x-text="refund.saving ? 'Menyimpan…' : 'Simpan rekening'">Simpan rekening</span>
                            </x-runner.button>
                            <x-runner.button x-show="refund.hasAccount && !refund.editing" variant="secondary" x-on:click="refund.editing = true" class="w-full sm:w-56">Ubah rekening</x-runner.button>
                        </div>
                    </div>
                </template>
            </section>

            {{-- Kosong: belum ada registrasi Verified (belum ada di Figma) --}}
            <div x-cloak x-show="!loading && !events.length" class="flex flex-col items-start gap-6">
                <p class="text-body text-ink-soft">Refund hanya bisa diajukan untuk registrasi yang sudah terverifikasi dan dibayar.</p>
                <x-runner.button :href="route('runner.events')" variant="secondary" class="w-full sm:w-56">Buka My Events</x-runner.button>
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
