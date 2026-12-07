@extends('layouts.runner')

@section('title', 'Pembayaran')

@section('content')
    @php
        $urls = [
            'myEvents' => route('runner.events'),
            'show' => route('runner.events.show', ['id' => '__ID__']),
            'waiting' => route('runner.events.waiting', ['id' => '__ID__']),
            'rejected' => route('runner.events.rejected', ['id' => '__ID__']),
            'expired' => route('runner.events.expired', ['id' => '__ID__']),
        ];
    @endphp
    <div x-data="runnerPayment(@js(request()->route('id')), @js($urls))">
        <p x-show="loading" class="text-body text-ink-soft">Memuat pembayaran…</p>

        {{-- Gagal memuat / transaksi tidak bisa dibayar (ditolak, kedaluwarsa, dibatalkan) --}}
        <div x-cloak x-show="!loading && !registration && error" class="flex flex-col items-start gap-6">
            <p role="alert" class="text-body text-error-text" x-text="error"></p>
            <x-runner.button :href="route('runner.events')" variant="secondary">Kembali ke My Events</x-runner.button>
        </div>

        <template x-if="registration">
            <div class="flex flex-col gap-8">
                <p class="text-caption text-ink-soft">Runner / My Events</p>

                <div class="flex flex-col gap-2">
                    <h1 class="text-heading font-bold" x-text="title">Pembayaran registrasi</h1>
                    <p class="text-body text-ink-soft" x-text="subtitle">Selesaikan pembayaran, lalu unggah bukti untuk ditinjau admin.</p>
                </div>

                <x-runner.progress :reached="2" />

                {{-- Figma: notice batas bayar hanya ada di tab QRIS (payment-50), tidak di bank-50. --}}
                <x-runner.notice x-show="method === 'qris'" title="Batas pembayaran: 1×24 jam">
                    Setelah mengirim bukti, status berubah menjadi menunggu verifikasi. Tiket tersedia setelah disetujui admin.
                </x-runner.notice>

                {{-- ====== Form pembayaran ====== --}}
                <div class="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_400px]">
                    <section class="flex flex-col gap-6 rounded-panel border border-line bg-surface p-6">
                        <h2 class="text-section font-bold">Metode pembayaran</h2>

                        <div class="flex flex-wrap gap-2" role="tablist" aria-label="Metode pembayaran">
                            <button type="button" role="tab" x-on:click="method = 'qris'" :aria-selected="method === 'qris'"
                                :class="method === 'qris' ? 'text-accent' : 'text-ink'"
                                class="h-11 min-w-28 rounded-full bg-surface px-4 text-label font-medium transition-colors duration-150 ease-out hover:bg-surface-subtle hover:text-accent active:bg-brand-soft active:duration-100">QRIS</button>
                            <button type="button" role="tab" x-on:click="method = 'bank'" :aria-selected="method === 'bank'"
                                :class="method === 'bank' ? 'text-accent' : 'text-ink'"
                                class="h-11 min-w-34 rounded-full bg-surface px-4 text-label font-medium transition-colors duration-150 ease-out hover:bg-surface-subtle hover:text-accent active:bg-brand-soft active:duration-100">Bank transfer</button>
                        </div>

                        {{-- Tab QRIS --}}
                        <div x-show="method === 'qris'" class="flex flex-col gap-6 sm:flex-row">
                            <div class="flex w-full shrink-0 flex-col gap-2 rounded-control border border-line bg-surface p-5 sm:w-50">
                                <x-runner.icon name="qr-code" class="size-40!" />
                                <p class="text-caption text-ink-soft">QRIS · pratinjau</p>
                            </div>
                            <div class="flex min-w-0 flex-1 flex-col gap-4">
                                <h3 class="text-title font-bold">Bayar sesuai total registrasi</h3>
                                <ol class="list-decimal pl-5 text-body-sm text-ink-soft">
                                    <li>Buka aplikasi pembayaran.</li>
                                    <li>Scan QRIS resmi yang diterbitkan.</li>
                                    <li>Periksa nominal dan nama penerima.</li>
                                    <li>Simpan bukti pembayaran.</li>
                                </ol>
                                <p class="text-caption text-ink-soft">QR pada desain adalah ilustrasi, bukan instruksi pembayaran aktif.</p>
                            </div>
                        </div>

                        {{-- Tab Bank transfer --}}
                        <div x-show="method === 'bank'" x-cloak class="flex flex-col gap-6">
                            <x-runner.icon name="credit-card" class="size-9!" />
                            <h3 class="text-section font-bold">Rekening resmi penyelenggara</h3>
                            {{-- Sesuai Figma: detail rekening belum tersedia. JANGAN diisi data karangan. --}}
                            <x-runner.notice title="Menunggu detail rekening">
                                Nama bank, nomor rekening, dan nama penerima harus diisi dari data resmi penyelenggara sebelum implementasi.
                            </x-runner.notice>
                            <p class="text-title font-bold" x-text="'Total pembayaran: ' + totalText"></p>
                            <p class="text-body-sm text-ink-soft">Transfer sesuai nominal dan simpan bukti pembayaran untuk proses verifikasi.</p>
                        </div>

                        <div x-show="method === 'qris'" class="h-px bg-line"></div>

                        {{-- Upload bukti: POST /api/media/upload, lalu POST /api/transactions/{id}/pay --}}
                        <h3 x-show="method === 'qris'" class="text-title font-bold">Bukti pembayaran</h3>

                        <input type="file" accept="image/jpeg,image/png" class="sr-only" tabindex="-1" x-ref="file"
                            x-on:change="pick($event.target.files[0]); $event.target.value = ''">

                        <button type="button"
                            x-on:click="$refs.file.click()"
                            x-on:dragover.prevent="dragging = true"
                            x-on:dragleave="dragging = false"
                            x-on:drop.prevent="dragging = false; pick($event.dataTransfer.files[0])"
                            :class="dragging ? 'border-brand bg-brand-soft' : 'border-line bg-surface'"
                            class="flex w-full flex-col items-center gap-3 rounded-panel border border-dashed p-6 text-center transition-colors duration-150 ease-out hover:bg-surface-subtle">
                            <x-runner.icon name="upload-simple" class="size-7 text-accent" />
                            <span class="break-all text-label font-medium"
                                x-text="file ? file.name : 'Pilih file atau tarik ke sini'">Pilih file atau tarik ke sini</span>
                            <span class="text-caption text-ink-soft"
                                x-text="file ? formatSize(file.size) + ' · klik untuk mengganti' : 'JPG atau PNG · Maksimal 5 MB'">JPG atau PNG · Maksimal 5 MB</span>
                        </button>

                        <p x-show="error" x-cloak role="alert" class="text-body-sm text-error-text" x-text="error"></p>

                        <x-runner.button x-on:click="submit()" x-bind:disabled="submitting" class="w-full disabled:cursor-not-allowed disabled:opacity-60">
                            <span x-text="submitting ? 'Mengirim…' : 'Kirim bukti pembayaran'">Kirim bukti pembayaran</span>
                        </x-runner.button>

                        {{-- Batalkan mandiri: hanya selama belum ada bukti pembayaran (WAITING_PAYMENT). --}}
                        <button type="button" x-on:click="confirmCancel = true" x-bind:disabled="cancelling || submitting"
                            class="inline-flex h-12 w-full items-center justify-center rounded-control border border-line px-4 py-3 font-button text-label font-semibold text-error-text transition-colors hover:bg-error-bg disabled:cursor-not-allowed disabled:opacity-60">
                            <span x-text="cancelling ? 'Membatalkan…' : 'Batalkan registrasi'">Batalkan registrasi</span>
                        </button>
                    </section>

                    {{-- Ringkasan --}}
                    <aside class="flex flex-col gap-6 rounded-panel border border-line bg-surface p-6">
                        <span x-show="method === 'qris'" class="inline-flex h-7 min-w-56 items-center justify-center self-start rounded-full bg-warning-bg px-2 text-caption text-warning-text">Menunggu pembayaran</span>
                        <h2 class="text-title font-bold" x-text="registration.event"></h2>

                        <div class="flex flex-col gap-1.5">
                            <p class="text-caption text-ink-soft">Peserta</p>
                            <p class="text-label font-medium" x-text="registration.participant"></p>
                        </div>
                        <div class="flex flex-col gap-1.5">
                            <p class="text-caption text-ink-soft">Kategori</p>
                            <p class="text-label font-medium" x-text="registration.category"></p>
                        </div>

                        {{-- QRIS: total besar (Figma 90:6703/6784). Bank: baris Total biasa (Figma 90:7314). --}}
                        <div x-show="method === 'qris'" class="flex flex-col gap-6">
                            <div class="h-px bg-line"></div>
                            <p class="text-body-sm text-ink-soft">Total pembayaran</p>
                            <p class="text-heading font-bold" x-text="totalText"></p>
                        </div>
                        <div x-show="method === 'bank'" x-cloak class="flex flex-col gap-1.5">
                            <p class="text-caption text-ink-soft">Total</p>
                            <p class="text-label font-medium" x-text="totalText"></p>
                        </div>

                        {{-- Figma: link ini hanya ada di tab QRIS (payment-50), tidak di bank-50. --}}
                        <x-runner.link x-show="method === 'qris'" href="#" x-bind:href="urls.myEvents">Kembali ke My Events</x-runner.link>
                    </aside>
                </div>

            </div>
        </template>

        <x-ui.confirm-modal
            show="confirmCancel"
            on-confirm="cancelRegistration()"
            loading="cancelling"
            variant="danger"
            icon="x-circle"
            title="Batalkan registrasi?"
            description="Slot akan dilepas dan tidak ada pengembalian dana."
            confirm-label="Ya, batalkan"
            cancel-label="Kembali" />
    </div>
@endsection