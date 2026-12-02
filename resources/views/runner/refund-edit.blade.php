@extends('layouts.runner')

@section('title', 'Rekening Refund')

@section('content')
    @php
        $urls = [
            'index' => route('runner.refund'),
        ];
        $inputClass = 'h-13 w-full rounded-control border border-line bg-surface px-4 text-body-sm text-ink transition-colors placeholder:text-ink-soft hover:border-line-strong focus:border-brand focus:outline-none';
    @endphp
    <div x-data="runnerRefundEdit(@js(request()->route('id')), @js($urls))">
        <div class="flex flex-col gap-8">
            <p class="text-caption text-ink-soft">Runner / <a href="{{ route('runner.refund') }}" class="hover:text-accent">Refund Request</a> / Rekening</p>

            <div class="flex flex-col gap-2">
                <h1 class="text-heading font-bold">Rekening tujuan refund</h1>
                <p class="text-body text-ink-soft">Lengkapi atau ubah rekening agar admin dapat mentransfer pengembalian dana.</p>
            </div>

            <p x-show="loading" class="text-body text-ink-soft">Memuat refund request…</p>

            {{-- Gagal memuat / status tidak bisa diubah --}}
            <div x-cloak x-show="!loading && !refund && error" class="flex flex-col items-start gap-6">
                <p role="alert" class="text-body text-error-text" x-text="error"></p>
                <x-runner.button :href="route('runner.refund')" variant="secondary">Kembali ke daftar refund</x-runner.button>
            </div>

            {{-- Card hasil --}}
            <x-runner.action-card open="saved" close="saved = false" icon="check-circle" title="Rekening tersimpan"
                description="Admin akan mentransfer refund ke rekening ini dan mencatat bukti transfer.">
                <x-slot:actions>
                    <x-runner.button :href="route('runner.refund')" class="w-full">Kembali ke daftar refund</x-runner.button>
                </x-slot:actions>
            </x-runner.action-card>

            <template x-if="refund">
                <div class="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_400px]">
                    <section class="flex flex-col gap-6 rounded-panel border border-line bg-surface p-6">

                        <div class="grid gap-6 md:grid-cols-2">
                            <div class="flex flex-col gap-2">
                                <label for="re-provider" class="text-label font-medium">Bank / e-wallet</label>
                                <input id="re-provider" type="text" x-model="provider" maxlength="100" placeholder="Contoh: BCA" class="{{ $inputClass }}">
                            </div>
                            <div class="flex flex-col gap-2">
                                <label for="re-account" class="text-label font-medium">Nomor rekening</label>
                                <input id="re-account" type="text" inputmode="numeric" x-model="account" maxlength="100" placeholder="Nomor rekening atau e-wallet" class="{{ $inputClass }}">
                            </div>
                        </div>

                        <div class="flex flex-col gap-2">
                            <label for="re-holder" class="text-label font-medium">Nama pemilik rekening</label>
                            <input id="re-holder" type="text" x-model="holder" maxlength="150" placeholder="Sesuai nama di rekening atau e-wallet" class="{{ $inputClass }}">
                        </div>

                        <p x-show="error" x-cloak role="alert" class="text-body-sm text-error-text" x-text="error"></p>

                        <div class="flex flex-col gap-3 sm:flex-row">
                            <x-runner.button x-on:click="save()" x-bind:disabled="saving" class="w-full sm:w-56 disabled:cursor-not-allowed disabled:opacity-60">
                                <span x-text="saving ? 'Menyimpan…' : 'Simpan rekening'">Simpan rekening</span>
                            </x-runner.button>
                            <x-runner.button :href="route('runner.refund')" variant="secondary" class="w-full sm:w-40">Batal</x-runner.button>
                        </div>
                    </section>

                    <aside class="flex flex-col gap-6 rounded-panel border border-line bg-surface p-6">
                        <h2 class="text-section font-bold">Pratinjau refund</h2>
                        <div class="flex flex-col gap-1.5">
                            <p class="text-caption text-ink-soft">Nominal refund</p>
                            <p class="text-heading font-bold" x-text="summary"></p>
                        </div>
                        <div class="h-px bg-line"></div>
                        <div class="flex flex-col gap-4">
                            <div class="flex flex-col gap-1.5">
                                <p class="text-caption text-ink-soft">Bank / e-wallet</p>
                                <p class="break-words text-label font-medium" x-text="provider || 'Belum diisi'"></p>
                            </div>
                            <div class="flex flex-col gap-1.5">
                                <p class="text-caption text-ink-soft">Nomor rekening</p>
                                <p class="break-words text-label font-medium" x-text="account || 'Belum diisi'"></p>
                            </div>
                            <div class="flex flex-col gap-1.5">
                                <p class="text-caption text-ink-soft">Nama pemilik rekening</p>
                                <p class="break-words text-label font-medium" x-text="holder || 'Belum diisi'"></p>
                            </div>
                        </div>
                    </aside>
                </div>
            </template>
        </div>
    </div>
@endsection