@extends('layouts.runner')

@section('title', 'Pembayaran sedang ditinjau')

@section('content')
    @php
        $urls = [
            'myEvents' => route('runner.events'),
            'show' => route('runner.events.show', ['id' => '__ID__']),
            'payment' => route('runner.events.payment', ['id' => '__ID__']),
            'rejected' => route('runner.events.rejected', ['id' => '__ID__']),
            'expired' => route('runner.events.expired', ['id' => '__ID__']),
        ];
    @endphp
    <div x-data="runnerWaiting(@js(request()->route('id')), @js($urls))">
        <p x-show="loading" class="text-body text-ink-soft">Memuat status pembayaran…</p>

        <div x-cloak x-show="!loading && !registration && error" class="flex flex-col items-start gap-6">
            <p role="alert" class="text-body text-error-text" x-text="error"></p>
            <x-runner.button :href="route('runner.events')" variant="secondary">Kembali ke My Events</x-runner.button>
        </div>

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
                </section>
            </div>
        </template>
    </div>
@endsection