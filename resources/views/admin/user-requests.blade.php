@extends('layouts.admin')

@section('title', 'User Request')

@section('content')
    <div class="flex flex-col gap-8" x-data="adminUserRequests({ category: @js(url('/admin/requests')) })">
        <p class="text-caption text-ink-soft">Admin / User Request</p>

        <div class="flex flex-col gap-2">
            <h1 class="text-heading font-bold">User Request</h1>
            <p class="text-body text-ink-soft">Tinjau perubahan kategori dan pengajuan refund peserta.</p>
        </div>

        <div class="flex flex-wrap gap-2" role="tablist" aria-label="Jenis permintaan">
            <template x-for="t in tabs" :key="t.key">
                <button type="button" role="tab" :aria-selected="tab === t.key" @click="tab = t.key"
                    class="h-11 rounded-full bg-surface px-5 text-label font-medium transition-colors duration-150 ease-out hover:bg-surface-subtle"
                    :class="tab === t.key ? 'text-accent' : 'text-ink'" x-text="t.label"></button>
            </template>
        </div>

        <x-ui.input label="Cari permintaan" name="q" placeholder="Nama peserta atau event" x-model="q" />

        <div class="overflow-x-auto rounded-control border border-line bg-surface">
            <div class="min-w-180">
                <div class="grid h-12 grid-cols-[1.2fr_1fr_1.3fr_1.4fr_1.2fr_1fr] items-center bg-surface-subtle px-4 text-center text-caption text-ink-soft">
                    <span class="text-left">Peserta</span><span>Jenis</span><span>Perubahan</span><span>Nominal</span><span>Status</span><span>Aksi</span>
                </div>
                <template x-for="r in filtered" :key="r.id">
                    <div class="grid min-h-18 grid-cols-[1.2fr_1fr_1.3fr_1.4fr_1.2fr_1fr] items-center border-b border-line px-4 py-3 text-center text-body-sm last:border-b-0">
                        <span class="text-left" x-text="r.name"></span>
                        <span x-text="r.label"></span>
                        <span x-text="r.change"></span>
                        <span x-text="r.amount"></span>
                        <span class="flex justify-center"><span class="inline-flex h-7 min-w-15 items-center justify-center rounded-full bg-warning-bg px-3 text-caption text-warning-text">Pending</span></span>
                        <a :href="reviewUrl(r)" class="font-medium text-ink underline decoration-transparent underline-offset-4 transition-[text-decoration-color] duration-220 ease-out hover:decoration-current">Tinjau</a>
                    </div>
                </template>
                <p x-cloak x-show="!filtered.length" class="p-8 text-center text-body-sm text-ink-soft">Tidak ada permintaan yang cocok.</p>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    function adminUserRequests(urls) {
        return {
            tab: 'all',
            q: '',
            tabs: [
                { key: 'all', label: 'Semua (5)' },
                { key: 'upgrade', label: 'Upgrade' },
                { key: 'downgrade', label: 'Downgrade' },
                { key: 'refund', label: 'Refund' },
            ],
            // DUMMY: ganti dengan data API permintaan peserta saat endpoint siap.
            requests: [
                { id: 1, name: 'Ahmad', type: 'upgrade', label: 'Upgrade', change: '30K → 50K', amount: '+Rp300.000', event: 'Bali Trail Run 2026' },
                { id: 2, name: 'Nadia', type: 'refund', label: 'Refund', change: '50K', amount: 'Rp600.000', event: 'Bali Trail Run 2026' },
            ],
            reviewUrl(r) { return urls.category + '/' + r.id + (r.type === 'refund' ? '/refund' : '/category'); },
            get filtered() {
                const q = this.q.trim().toLowerCase();
                return this.requests.filter((r) => (this.tab === 'all' || r.type === this.tab) &&
                    (!q || r.name.toLowerCase().includes(q) || r.event.toLowerCase().includes(q)));
            },
        };
    }
</script>
@endpush
