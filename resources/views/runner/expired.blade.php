@extends('layouts.runner')

@section('title', 'Registrasi kedaluwarsa')

@section('content')
    @php
        $urls = [
            'myEvents' => route('runner.events'),
            'show' => route('runner.events.show', ['id' => '__ID__']),
            'payment' => route('runner.events.payment', ['id' => '__ID__']),
            'waiting' => route('runner.events.waiting', ['id' => '__ID__']),
            'rejected' => route('runner.events.rejected', ['id' => '__ID__']),
            'expired' => route('runner.events.expired', ['id' => '__ID__']),
        ];
    @endphp
    <div x-data="runnerClosed(@js(request()->route('id')), @js($urls), @js('expired'))">
        <p x-show="loading" class="text-body text-ink-soft">Memuat status registrasi…</p>

        <div x-cloak x-show="!loading && !registration && error" class="flex flex-col items-start gap-6">
            <p role="alert" class="text-body text-error-text" x-text="error"></p>
            <x-runner.button :href="route('runner.events')" variant="secondary">Kembali ke My Events</x-runner.button>
        </div>

        <template x-if="registration">
            <div class="flex flex-col gap-8">
                <p class="text-caption text-ink-soft">Runner / My Events</p>

                <div class="flex flex-col gap-2">
                    <h1 class="text-heading font-bold">Registrasi kedaluwarsa</h1>
                    <p class="text-body text-ink-soft">Batas waktu pembayaran telah berakhir.</p>
                </div>

                <x-runner.progress :reached="3" failed="expired" />

                <section class="flex flex-col items-center gap-6 rounded-panel border border-line bg-surface p-6 text-center sm:p-10">
                    <x-runner.icon name="clock" class="size-14!" />
                    <span class="inline-flex h-7 min-w-60 items-center justify-center rounded-full bg-surface-subtle px-2 text-caption text-ink">Expired</span>
                    <h2 class="text-heading font-bold">Waktu pembayaran habis.</h2>
                    <p class="max-w-200 text-body text-ink-soft">Pembayaran tidak diterima sebelum batas waktu, sehingga registrasi ini otomatis dibatalkan. Silakan registrasi ulang.</p>
                    <x-runner.button :href="route('runner.events')" class="w-full sm:w-70">Kembali ke My Events</x-runner.button>
                    <p class="text-body-sm text-ink-soft" x-text="registration.name + ' · ' + registration.distance + ' · ' + registration.total"></p>
                </section>
            </div>
        </template>
    </div>
@endsection