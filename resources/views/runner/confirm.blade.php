@extends('layouts.runner')

@section('title', 'Konfirmasi registrasi')

@section('content')
    @php
        $urls = [
            'myEvents' => route('runner.events'),
            'payment' => route('runner.events.payment', ['id' => '__ID__']),
            'show' => route('runner.events.show', ['id' => '__ID__']),
        ];
    @endphp
    <div x-data="runnerConfirm(@js(request()->route('slug')), @js(request('category')), @js($urls))">
        <p x-show="loading" class="text-body text-ink-soft">Memuat data registrasi…</p>

        {{-- Gagal memuat (event/kategori tidak ditemukan, dll) --}}
        <div x-cloak x-show="!loading && !registration" class="flex flex-col items-start gap-6">
            <p x-show="error" role="alert" class="text-body text-error-text" x-text="error"></p>
            <x-runner.button :href="url('/events')" variant="secondary">Kembali ke daftar event</x-runner.button>
        </div>

        <template x-if="registration">
            <div class="flex flex-col gap-8">
                <p class="text-caption text-ink-soft">Runner / My Events</p>

                <div class="flex flex-col gap-2">
                    <h1 class="text-heading font-bold">Konfirmasi registrasi</h1>
                    <p class="text-body text-ink-soft">Periksa data peserta dan kategori sebelum melanjutkan.</p>
                </div>

                <x-runner.progress :reached="1" free-expr="registration.isFree" />

                <div class="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_400px]">
                    {{-- Data peserta + persetujuan --}}
                    <section class="flex flex-col gap-6 rounded-panel border border-line bg-surface p-6">
                        <h2 class="text-section font-bold">Data peserta</h2>

                        <dl class="grid gap-6 sm:grid-cols-2">
                            <template x-for="f in fields" :key="f.label">
                                <div class="flex flex-col gap-1.5">
                                    <dt class="text-caption text-ink-soft" x-text="f.label"></dt>
                                    <dd class="text-label font-medium" x-text="f.value"></dd>
                                </div>
                            </template>
                        </dl>

                        <x-runner.button :href="url('/runner/profile')" variant="ghost" class="w-full sm:w-40">Edit profil</x-runner.button>

                        <div class="h-px bg-line"></div>

                        <h2 class="text-title font-bold">Persetujuan peserta</h2>

                        <div class="flex flex-col">
                            <x-ui.checkbox name="agree_rules" x-model="agreeRules" label="Saya telah membaca ketentuan dan aturan event." />
                            <x-ui.checkbox name="agree_data" x-model="agreeData" label="Data yang saya isi sudah benar." />
                        </div>
                    </section>

                    {{-- Ringkasan order --}}
                    <aside class="flex flex-col gap-6 rounded-panel border border-line bg-surface p-6">
                        <span class="inline-flex h-7 min-w-40 items-center justify-center self-start rounded-full bg-category-trail px-2 text-caption text-on-solid"
                            x-text="'Trail Run · ' + registration.category"></span>
                        <h2 class="text-title font-bold" x-text="registration.event"></h2>

                        <div class="flex flex-col gap-1.5">
                            <p class="text-caption text-ink-soft">Tanggal</p>
                            <p class="text-label font-medium" x-text="registration.date"></p>
                        </div>
                        <div class="flex flex-col gap-1.5">
                            <p class="text-caption text-ink-soft">Biaya registrasi</p>
                            <p class="text-label font-medium" x-text="totalText"></p>
                        </div>

                        <div class="h-px bg-line"></div>

                        <p class="text-section font-bold" x-text="'Total ' + totalText"></p>

                        <x-runner.button x-on:click="submit()" x-bind:disabled="submitting" class="w-full disabled:cursor-not-allowed disabled:opacity-60">
                            <span x-text="submitting ? 'Memproses…' : 'Konfirmasi registrasi'">Konfirmasi registrasi</span>
                        </x-runner.button>

                        <p class="text-caption text-ink-soft">Selesaikan pembayaran dalam 1×24 jam setelah registrasi.</p>
                    </aside>
                </div>

                {{-- Card "Ketentuan peserta" (Figma 2026:10077) --}}
                <x-runner.action-card open="terms" icon="shield-check" title="Ketentuan peserta"
                    description="Baca dan setujui syarat event sebelum registrasi. Dokumen syarat serta kebijakan privasi resmi perlu disediakan penyelenggara.">
                    <x-slot:actions>
                        <x-runner.button x-on:click="agreeRules = true; terms = false" class="w-full">Saya mengerti</x-runner.button>
                    </x-slot:actions>
                </x-runner.action-card>
            </div>
        </template>

        <x-ui.confirm-modal
            show="Boolean(error)"
            close="error = ''"
            on-confirm="error = ''"
            variant="danger"
            icon="x-circle"
            title="Registrasi tidak dapat dilanjutkan"
            confirm-label="Mengerti"
            :cancel-label="null"
        >
            <p class="text-body-sm text-ink-soft" x-text="error"></p>
        </x-ui.confirm-modal>
    </div>
@endsection