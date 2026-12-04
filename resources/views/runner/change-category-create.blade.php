@extends('layouts.runner')

@section('title', 'Ajukan Perubahan Kategori')

@section('content')
    <div x-data="runnerChangeCategory">
        <div class="flex flex-col gap-8">
            <p class="text-caption text-ink-soft">Runner / <a href="{{ route('runner.change-category') }}" class="hover:text-accent">Change Category</a> / Ajukan</p>

            <div class="flex flex-col gap-2">
                <h1 class="text-heading font-bold">Ajukan perubahan kategori</h1>
                <p class="text-body text-ink-soft">Tinjau kategori tujuan dan selisih biaya sebelum mengirim permintaan.</p>
            </div>

            <p x-show="loading" class="text-body text-ink-soft">Memuat registrasi…</p>

            {{-- Kosong: belum ada registrasi Verified (belum ada di Figma) --}}
            {{-- Kosong: belum ada registrasi Verified (belum ada di Figma) --}}
            <div x-cloak x-show="!loading && !events.length" class="flex flex-col items-start gap-6 w-full">
                <div class="flex flex-col items-center gap-4 rounded-panel border border-line bg-surface p-10 text-center w-full">
                    <x-runner.icon name="magnifying-glass" class="size-9!" />
                    <p class="text-title font-bold">Belum bisa ajukan perubahan kategori</p>
                    <p class="max-w-150 text-body-sm text-ink-soft">Perubahan kategori hanya bisa dilakukan untuk registrasi yang sudah terverifikasi dan dibayar.</p>
                    <x-runner.button :href="route('runner.events')" class="w-full sm:w-70">Cari event lain</x-runner.button>
                </div>
            </div>

            {{-- Card hasil (Figma 2026:9886) --}}
            <x-runner.action-card open="submitted" close="closeResult()" icon="check-circle" title="Permintaan terkirim"
                description="Permintaan menunggu tinjauan admin. Status registrasi belum berubah sampai ada persetujuan.">
                <span class="inline-flex h-7 w-44 items-center justify-center rounded-full bg-warning-bg px-2 text-caption text-warning-text">Pending review</span>
                <x-slot:actions>
                    <x-runner.button :href="route('runner.change-category')" class="w-full">Lihat daftar permintaan</x-runner.button>
                </x-slot:actions>
            </x-runner.action-card>

            <div x-cloak x-show="events.length" class="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_400px]">
                <section class="flex flex-col gap-6 rounded-panel border border-line bg-surface p-6">
                    <x-ui.select label="Event" name="cc-event" placeholder="Pilih event"
                        :syncQuery="false"
                        optionsFrom="events.map(r => ({ value: r.id, label: r.name }))"
                        x-model="regId" x-on:change="onEventChange()" />

                    <div class="flex flex-col gap-2">
                        <label for="cc-current" class="text-label font-medium">Kategori saat ini</label>
                        <input id="cc-current" type="text" disabled :value="reg ? reg.distance : ''"
                            class="h-13 w-full rounded-control border border-line bg-surface-subtle px-4 text-body-sm text-ink opacity-50">
                    </div>

                    <div class="flex flex-col gap-2">
                        <x-ui.select label="Kategori tujuan" name="cc-target" placeholder="Pilih kategori tujuan"
                            :syncQuery="false"
                            optionsFrom="targetItems"
                            x-model="target" ::disabled="!targetItems.length || loadingCats"
                            class="disabled:cursor-not-allowed disabled:bg-surface-subtle disabled:opacity-50" />
                        <p x-show="!loadingCats && !categoryOptions.length" x-cloak class="text-caption text-ink-soft">Kategori lain untuk event ini belum tersedia.</p>
                    </div>

                    <div class="flex flex-col gap-2">
                        <label for="cc-reason" class="text-label font-medium">Alasan perubahan</label>
                        <input id="cc-reason" type="text" x-model="reason" placeholder="Saya ingin mengikuti jarak yang lebih panjang."
                            class="h-13 w-full rounded-control border border-line bg-surface px-4 text-body-sm text-ink transition-colors placeholder:text-ink-soft hover:border-line-strong focus:border-brand focus:outline-none">
                    </div>

                    <div class="flex items-center gap-4 rounded-sm border border-line bg-notice-info px-5 py-4" role="status">
                        <span class="w-[3px] self-stretch rounded-[1.5px] bg-brand"></span>
                        <x-runner.icon name="shield-check" />
                        <div class="flex min-w-0 flex-1 flex-col gap-1">
                            <p class="text-label font-medium">Permintaan ditinjau admin</p>
                            <p class="text-body-sm text-ink-soft">Kategori belum berubah sampai permintaan disetujui.</p>
                        </div>
                    </div>

                    <p x-show="error" x-cloak role="alert" class="text-body-sm text-error-text" x-text="error"></p>

                    <x-runner.button x-on:click="submit()" x-bind:disabled="submitting" class="w-full disabled:cursor-not-allowed disabled:opacity-60">
                        <span x-text="submitting ? 'Mengirim…' : 'Kirim permintaan'">Kirim permintaan</span>
                    </x-runner.button>
                </section>

                <aside class="flex flex-col gap-6 rounded-panel border border-line bg-surface p-6">
                    <h2 class="text-section font-bold">Ringkasan perubahan</h2>
                    <div class="flex flex-col gap-1.5">
                        <p class="text-caption text-ink-soft">Dari</p>
                        <p class="text-label font-medium" x-text="fromText"></p>
                    </div>
                    <div class="flex flex-col gap-1.5">
                        <p class="text-caption text-ink-soft">Ke</p>
                        <p class="text-label font-medium" x-text="toText"></p>
                    </div>
                    <div class="h-px bg-line"></div>
                    <p class="text-body-sm text-ink-soft">Selisih biaya</p>
                    <p class="text-heading font-bold" x-text="diffText"></p>
                    <p class="text-caption text-ink-soft">Upgrade yang disetujui akan menunggu pembayaran. Refund downgrade yang disetujui muncul di halaman Refund Request.</p>
                </aside>
            </div>
        </div>
    </div>
@endsection
