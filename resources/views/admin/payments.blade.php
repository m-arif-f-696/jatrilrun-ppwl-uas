@extends('layouts.admin')

@section('title', 'Payment Verify')

@section('content')
    <div class="flex flex-col gap-8" x-data="adminPayments(@js(url('/admin/payments')))">
        <p class="text-caption text-ink-soft">Admin / Payment Verify</p>

        <div class="flex flex-col gap-2">
            <h1 class="text-heading font-bold">Payment Verify</h1>
            <p class="text-body text-ink-soft">Tinjau pembayaran dan pastikan data sesuai sebelum menyetujui.</p>
        </div>

        <div class="flex flex-wrap gap-2" role="tablist" aria-label="Status pembayaran">
            <template x-for="t in tabs" :key="t.key">
                <button type="button" role="tab" :aria-selected="tab === t.key" @click="tab = t.key"
                    class="h-11 rounded-full bg-surface px-5 text-label font-medium transition-colors duration-150 ease-out hover:bg-surface-subtle"
                    :class="tab === t.key ? 'text-accent' : 'text-ink'" x-text="t.label"></button>
            </template>
        </div>

        <div class="grid gap-6 md:grid-cols-[1fr_364px]">
            <x-ui.input label="Cari pembayaran" name="q" placeholder="Nama peserta atau event" x-model="q" />
            <x-ui.select label="Metode" name="method" x-model="method" :options="['' => 'Semua metode', 'QRIS' => 'QRIS', 'Transfer' => 'Transfer']" />
        </div>

        <div class="overflow-x-auto rounded-control border border-line bg-surface">
            <div class="min-w-200">
                <div class="grid h-12 grid-cols-[1.4fr_1.6fr_1fr_1.3fr_1.3fr_1.2fr_1fr] items-center bg-surface-subtle px-4 text-center text-caption text-ink-soft">
                    <span class="text-left">Peserta</span><span>Event</span><span>Kategori</span><span>Nominal</span><span>Metode</span><span>Status</span><span>Aksi</span>
                </div>
                <template x-for="p in filtered" :key="p.id">
                    <div class="grid min-h-18 grid-cols-[1.4fr_1.6fr_1fr_1.3fr_1.3fr_1.2fr_1fr] items-center border-b border-line px-4 py-3 text-center text-body-sm last:border-b-0">
                        <span class="text-left" x-text="p.name"></span>
                        <span x-text="p.event"></span>
                        <span x-text="p.category"></span>
                        <span x-text="p.amount"></span>
                        <span x-text="p.method"></span>
                        <span class="flex justify-center"><span class="inline-flex h-7 min-w-15 items-center justify-center rounded-full bg-warning-bg px-3 text-caption text-warning-text">Pending</span></span>
                        <a :href="base + '/' + p.id" class="font-medium text-ink underline decoration-transparent underline-offset-4 transition-[text-decoration-color] duration-220 ease-out hover:decoration-current">Tinjau</a>
                    </div>
                </template>
                <p x-cloak x-show="!filtered.length" class="p-8 text-center text-body-sm text-ink-soft" x-text="tab === 'pending' ? 'Tidak ada pembayaran yang cocok.' : 'Belum ada pembayaran pada tab ini.'"></p>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    function adminPayments(base) {
        return {
            base,
            tab: 'pending',
            q: '',
            method: '',
            tabs: [
                { key: 'pending', label: 'Menunggu (18)' },
                { key: 'approved', label: 'Disetujui' },
                { key: 'rejected', label: 'Ditolak' },
            ],
            // DUMMY: ganti dengan data API pembayaran saat endpoint siap (tab Disetujui/Ditolak belum ada data).
            payments: [
                { id: 1, name: 'Ahmad', event: 'Bali Trail Run', category: '30K', amount: 'Rp450.000', method: 'QRIS', status: 'pending' },
                { id: 2, name: 'Nadia', event: 'Bali Trail Run', category: '50K', amount: 'Rp750.000', method: 'Transfer', status: 'pending' },
            ],
            get filtered() {
                const q = this.q.trim().toLowerCase();
                return this.payments.filter((p) => p.status === this.tab &&
                    (!q || p.name.toLowerCase().includes(q) || p.event.toLowerCase().includes(q)) &&
                    (!this.method || p.method === this.method));
            },
        };
    }
</script>
@endpush
