@extends('layouts.admin')

@section('title', 'Runners')

@section('content')
    @php $eventId = $id ?? 1; @endphp

        <div class="flex flex-col gap-8" x-data="adminRunners(@js(url('/admin/events/'.$eventId.'/runners')), @js(request('q', '')))">
        <p class="text-caption text-ink-soft">Admin / Event Management</p>

        <div class="flex flex-col gap-2">
            <h1 class="text-heading font-bold">Runners</h1>
            <p class="text-body text-ink-soft">Bali Trail Run 2026 · Kelola data dan status peserta.</p>
        </div>

        <div class="grid gap-6 md:grid-cols-[1fr_252px_252px]">
            <x-ui.input label="Cari peserta" name="q" placeholder="Nama, email, atau nomor BIB" x-model="q" />
            <x-ui.select label="Kategori" name="category" x-model="category" :options="['' => 'Semua kategori', '30K' => '30K', '50K' => '50K']" />
            <x-ui.select label="Status" name="status" x-model="status" :options="['' => 'Semua status', 'verified' => 'Verified', 'pending' => 'Pending']" />
        </div>

        <div class="overflow-x-auto rounded-control border border-line bg-surface">
            <div class="min-w-180">
                <div class="grid h-12 grid-cols-[1fr_1.6fr_1fr_1.4fr_1.6fr_1fr] items-center bg-surface-subtle px-4 text-center text-caption text-ink-soft">
                    <span class="text-left">BIB</span><span>Peserta</span><span>Kategori</span><span>Pembayaran</span><span>Check-in</span><span>Aksi</span>
                </div>
                <template x-for="r in filtered" :key="r.id">
                    <div class="grid min-h-18 grid-cols-[1fr_1.6fr_1fr_1.4fr_1.6fr_1fr] items-center border-b border-line px-4 py-3 text-center text-body-sm last:border-b-0">
                        <span class="text-left" x-text="r.bib"></span>
                        <span x-text="r.name"></span>
                        <span x-text="r.category"></span>
                        <span class="flex justify-center">
                            <span class="inline-flex h-7 min-w-15 items-center justify-center rounded-full px-3 text-caption"
                                :class="r.payment === 'verified' ? 'bg-success-bg text-on-solid' : 'bg-warning-bg text-warning-text'"
                                x-text="r.payment === 'verified' ? 'Verified' : 'Pending'"></span>
                        </span>
                        <span x-text="r.checkedIn ? 'Checked in' : 'Belum'"></span>
                        <a :href="base + '/' + r.id" class="font-medium text-ink underline decoration-transparent underline-offset-4 transition-[text-decoration-color] duration-220 ease-out hover:decoration-current">Detail</a>
                    </div>
                </template>
                <p x-cloak x-show="!filtered.length" class="p-8 text-center text-body-sm text-ink-soft">Tidak ada peserta yang cocok.</p>
            </div>
        </div>

        <p class="text-caption text-ink-soft" x-text="'Menampilkan ' + filtered.length + ' dari 245 registrasi'"></p>
    </div>
@endsection

@push('scripts')
<script>
    function adminRunners(base, initialQuery ='') {
        return {
            base,
            q: initialQuery,
            category: '',
            status: '',
            // DUMMY: ganti dengan data API peserta per event saat endpoint siap.
            runners: [
                { id: 1, bib: 'A1023', name: 'Ahmad Ahsin', category: '30K', payment: 'verified', checkedIn: false },
                { id: 2, bib: 'A1024', name: 'Nadia', category: '50K', payment: 'verified', checkedIn: true },
                { id: 3, bib: 'A1025', name: 'Raka', category: '30K', payment: 'pending', checkedIn: false },
            ],
            get filtered() {
                const q = this.q.trim().toLowerCase();
                return this.runners.filter((r) =>
                    (!q || r.name.toLowerCase().includes(q) || r.bib.toLowerCase().includes(q)) &&
                    (!this.category || r.category === this.category) &&
                    (!this.status || r.payment === this.status));
            },
        };
    }
</script>
@endpush
