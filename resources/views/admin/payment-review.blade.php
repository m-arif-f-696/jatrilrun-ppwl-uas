@extends('layouts.admin')

@section('title', 'Tinjau pembayaran')

@section('content')
    {{-- DUMMY: ganti dengan data API detail pembayaran (by id) saat endpoint siap. --}}
    @php
        $payments = [
            1 => ['name' => 'Ahmad Ahsin', 'event' => 'Bali Trail Run 2026', 'category' => '30K', 'amount' => 'Rp450.000', 'method' => 'QRIS', 'sent' => '12 Oktober 2026 · 18.42'],
            2 => ['name' => 'Nadia', 'event' => 'Bali Trail Run 2026', 'category' => '50K', 'amount' => 'Rp750.000', 'method' => 'Transfer', 'sent' => '—'],
        ];
        $p = $payments[(int) ($id ?? 1)] ?? $payments[1];
        $details = ['Event' => $p['event'], 'Kategori' => $p['category'], 'Nominal' => $p['amount'], 'Metode' => $p['method'], 'Dikirim' => $p['sent']];
    @endphp

    <div class="flex flex-col gap-8" x-data="paymentReview(@js(url('/admin/payments')))">
        <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-caption text-ink-soft">
            <a href="{{ route('admin.payments') }}" class="transition-colors hover:text-ink underline decoration-transparent hover:decoration-current">Payment Verify</a>
            <span>/</span>
            <span class="text-ink font-medium">Tinjau Pembayaran</span>
        </nav>

        <div class="flex flex-col gap-2">
            <h1 class="text-heading font-bold">Tinjau pembayaran</h1>
            <p class="text-body text-ink-soft">Cocokkan bukti, nominal, metode, dan identitas peserta.</p>
        </div>

        <div class="grid items-start gap-6 lg:grid-cols-[3fr_2fr]">
            <section class="flex flex-col gap-6 rounded-panel border border-line bg-surface p-6">
                <h2 class="text-section font-bold">Bukti pembayaran</h2>
                <div class="flex h-90 flex-col items-center justify-center gap-3 bg-surface-subtle p-6 text-center">
                    <x-ui.icon name="receipt" class="size-12 text-ink-soft" />
                    <p class="text-title font-bold">Pratinjau bukti pembayaran</p>
                    <p class="text-body-sm text-ink-soft">Aset bukti asli belum dilampirkan.</p>
                </div>
                <p class="text-caption text-ink-soft">bukti-pembayaran.jpg</p>
            </section>

            <section class="flex flex-col gap-4 rounded-panel border border-line bg-surface p-6">
                <span class="inline-flex h-7 w-full max-w-60 items-center justify-center rounded-full bg-warning-bg px-3 text-caption text-warning-text">Waiting confirmation</span>
                <h2 class="text-section font-bold">{{ $p['name'] }}</h2>
                <dl class="flex flex-col gap-4">
                    @foreach ($details as $label => $value)
                        <div class="flex flex-col gap-1"><dt class="text-caption text-ink-soft">{{ $label }}</dt><dd class="text-body-sm">{{ $value }}</dd></div>
                    @endforeach
                </dl>

                <div class="flex flex-col gap-2">
                    <label for="note" class="text-label font-medium">Catatan admin</label>
                    <textarea id="note" rows="4" x-model="note" placeholder="Tambahkan catatan pemeriksaan"
                        class="min-h-28 w-full resize-y rounded-control border border-line bg-surface p-4 text-body-sm placeholder:text-ink-soft hover:border-line-strong focus:border-brand focus:outline-none"></textarea>
                </div>

                <div class="flex flex-col gap-3">
                    <div class="flex gap-4">
                        <x-ui.button variant="danger" class="flex-1" @click="decide('reject')">Tolak</x-ui.button>
                        <x-ui.button class="flex-[1.6]" @click="decide('approve')">Setujui</x-ui.button>
                    </div>
                    <x-ui.button :href="url('/admin/payments')" variant="secondary" class="w-full">Kembali ke daftar pembayaran</x-ui.button>
                </div>
            </section>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    function paymentReview(listUrl) {
        return {
            note: '',
            decide(action) {
                // TODO: kirim keputusan (approve/reject + catatan) ke API pembayaran; sementara kembali ke daftar.
                window.location.href = listUrl;
            },
        };
    }
</script>
@endpush
