{{-- Popup hasil scan / pencarian check-in. State Alpine dari qrScanner: modal, participant, modalMessage, processing, eventName. --}}
<div x-cloak x-show="modal" class="fixed inset-0 z-60 flex items-center justify-center overflow-y-auto p-4" role="dialog" aria-modal="true"
    :aria-labelledby="'checkin-title-' + modal" @keydown.escape.window="modal && closeModal()">
    <div class="fixed inset-0 bg-inverse/50" @click="closeModal()"></div>

    {{-- Peserta ditemukan (cari manual) --}}
    <div x-show="modal === 'found'" class="relative my-auto flex w-full max-w-140 flex-col gap-6 rounded-panel border border-line bg-surface p-6 sm:p-8">
        <x-runner.icon name="magnifying-glass" class="size-8" />
        <div class="flex flex-col gap-2">
            <h2 id="checkin-title-found" class="text-title font-bold">Peserta ditemukan</h2>
            <p class="text-body-sm text-ink-soft">Cocokkan peserta dan nomor BIB sebelum mencatat check-in.</p>
        </div>
        <span class="inline-flex h-7 w-fit items-center rounded-full bg-success-bg px-3 text-caption text-on-solid">Verified · Paid</span>
        <p class="text-title font-bold" x-text="participant?.name"></p>
        <div class="flex flex-col gap-1.5">
            <span class="text-caption text-ink-soft">Nomor BIB</span>
            <span class="text-body-sm font-medium" x-text="participant?.bib"></span>
        </div>
        <div class="flex flex-col gap-1.5">
            <span class="text-caption text-ink-soft">Event / kategori</span>
            <span class="text-body-sm font-medium" x-text="eventName + ' · ' + (participant?.category || '-')"></span>
        </div>
        <div class="flex flex-col gap-2">
            <x-runner.button class="w-full" @click="confirmCheckIn()" x-bind:disabled="processing"><span x-text="processing ? 'Memproses…' : 'Konfirmasi check-in'">Konfirmasi check-in</span></x-runner.button>
            <x-runner.button variant="secondary" class="w-full" @click="closeModal()">Batal</x-runner.button>
        </div>
    </div>

    {{-- Check-in berhasil --}}
    <div x-show="modal === 'success'" class="relative my-auto flex w-full max-w-140 flex-col gap-6 rounded-panel border border-line bg-surface p-6 sm:p-8">
        <x-runner.icon name="check-circle" class="size-8" />
        <h2 id="checkin-title-success" class="text-title font-bold">Check-in berhasil</h2>
        <p class="text-body-sm text-ink-soft"><span x-text="participant?.name"></span> · BIB <span x-text="participant?.bib"></span> telah dicatat sebagai peserta check-in.</p>
        <span class="inline-flex h-7 w-fit items-center rounded-full bg-success-bg px-3 text-caption text-on-solid">Checked in</span>
        <x-runner.button class="w-full" @click="closeModal()">Scan peserta berikutnya</x-runner.button>
    </div>

    {{-- Gagal --}}
    <div x-show="modal === 'error'" class="relative my-auto flex w-full max-w-140 flex-col gap-6 rounded-panel border border-line bg-surface p-6 sm:p-8">
        <x-runner.icon name="x" class="size-8" />
        <h2 id="checkin-title-error" class="text-title font-bold">Check-in gagal</h2>
        <p class="text-body-sm text-error-text" role="alert" x-text="modalMessage"></p>
        <x-runner.button class="w-full" @click="closeModal()">Tutup</x-runner.button>
    </div>
</div>
