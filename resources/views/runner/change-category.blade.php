@extends('layouts.runner')

@section('title', 'Change Category')

@section('content')
    <div x-data="changeCategoryPage()">
        <div class="flex flex-col gap-8">
            <p class="text-caption text-ink-soft">Runner / Change Category</p>

            <div class="flex flex-col gap-2">
                <h1 class="text-heading font-bold">Change Category</h1>
                <p class="text-body text-ink-soft">Tinjau kategori tujuan dan selisih biaya sebelum mengirim permintaan.</p>
            </div>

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
                        <label for="cc-event" class="text-label font-medium">Event</label>
                        <div class="relative">
                            <select id="cc-event" x-model="eventId" x-on:change="target = ''"
                                class="h-13 w-full cursor-pointer appearance-none rounded-control border border-line bg-surface pl-4 pr-10 text-body-sm text-ink transition-colors hover:border-line-strong focus:border-brand focus:outline-none">
                                <template x-for="r in events" :key="r.id">
                                    <option :value="r.id" x-text="r.event"></option>
                                </template>
                            </select>
                            <x-runner.icon name="caret-down" class="pointer-events-none absolute right-4 top-1/2 size-4 -translate-y-1/2" />
                        </div>
                    </div>

                    <div class="flex flex-col gap-2">
                        <label for="cc-current" class="text-label font-medium">Kategori saat ini</label>
                        <input id="cc-current" type="text" disabled :value="current ? current.code : ''"
                            class="h-13 w-full rounded-control border border-line bg-surface-subtle px-4 text-body-sm text-ink opacity-50">
                    </div>

                    <div class="flex flex-col gap-2">
                        <label for="cc-target" class="text-label font-medium">Kategori tujuan</label>
                        <div class="relative">
                            <select id="cc-target" x-model="target" :disabled="!options.length"
                                class="h-13 w-full cursor-pointer appearance-none rounded-control border border-line bg-surface pl-4 pr-10 text-body-sm text-ink transition-colors hover:border-line-strong focus:border-brand focus:outline-none disabled:cursor-not-allowed disabled:bg-surface-subtle disabled:opacity-50">
                                <option value="">Pilih kategori tujuan</option>
                                <template x-for="o in options" :key="o.code">
                                    <option :value="o.code" x-text="o.code + ' · ' + (o.price > current.price ? 'Upgrade' : 'Downgrade')"></option>
                                </template>
                            </select>
                            <x-runner.icon name="caret-down" class="pointer-events-none absolute right-4 top-1/2 size-4 -translate-y-1/2" />
                        </div>
                        <p x-show="!options.length" x-cloak class="text-caption text-ink-soft">Kategori lain untuk event ini belum tersedia.</p>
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

                    <x-runner.button x-on:click="submit()" class="w-full">Kirim permintaan</x-runner.button>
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
                    <p class="text-body-sm text-ink-soft">Tambahan biaya</p>
                    <p class="text-heading font-bold" x-text="diffText"></p>
                    <p class="text-caption text-ink-soft">Instruksi pembayaran selisih mengikuti keputusan admin.</p>
                </aside>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    function changeCategoryPage() {
        const D = window.RunnerData;
        return {
            events: D.registrations.filter((r) => D.categories(r).length),
            eventId: '',
            target: '',
            reason: '',
            error: '',
            submitted: false,

            init() {
                // Event dipilih dari ?event= (jika valid), selain itu event pertama yang punya kategori.
                const p = new URLSearchParams(window.location.search).get('event');
                const pick = this.events.find((r) => String(r.id) === p) ?? this.events[0];
                this.eventId = pick ? pick.id : '';
            },

            get reg() { return this.events.find((r) => String(r.id) === String(this.eventId)) ?? null; },
            get cats() { return this.reg ? D.categories(this.reg) : []; },
            get current() { return this.cats.find((c) => c.code === this.reg?.category) ?? null; },
            get options() { return this.cats.filter((c) => c.code !== this.reg?.category); },
            get chosen() { return this.options.find((c) => c.code === this.target) ?? null; },

            get fromText() { return this.current ? this.current.code + ' · ' + D.rupiah(this.current.price) : '—'; },
            get toText() { return this.chosen ? this.chosen.code + ' · ' + D.rupiah(this.chosen.price) : '—'; },
            get diffText() {
                if (!this.chosen || !this.current) return '—';
                const diff = this.chosen.price - this.current.price;
                return (diff < 0 ? '−' : '') + D.rupiah(Math.abs(diff));
            },
            get summaryText() {
                return this.reg ? this.reg.event + ' · ' + this.fromText + ' → ' + this.toText + '. Admin akan meninjau permintaanmu.' : '';
            },

            // SIMULASI: belum ada endpoint. Ganti dengan axios POST saat tersedia.
            submit() {
                if (!this.chosen) { this.error = 'Pilih kategori tujuan terlebih dahulu.'; return; }
                if (!this.reason.trim()) { this.error = 'Isi alasan perubahan kategori.'; return; }
                this.error = '';
                this.submitted = true;
            },
            closeResult() {
                this.submitted = false;
                this.target = '';
                this.reason = '';
            },
        };
    }
</script>
@endpush
