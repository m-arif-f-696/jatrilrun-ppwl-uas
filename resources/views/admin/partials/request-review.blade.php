{{-- Tinjau permintaan peserta (perubahan kategori / refund). Props: $pageTitle, $subtitle, $heading, $details (label => nilai), $listUrl --}}
<div class="flex flex-col gap-8" x-data="requestReview(@js($listUrl))">
    <p class="text-caption text-ink-soft">{{ request()->is('superadmin*') ? 'Superadmin' : 'Admin' }} / User Request</p>

    <div class="flex flex-col gap-2">
        <h1 class="text-heading font-bold">{{ $pageTitle }}</h1>
        <p class="text-body text-ink-soft">{{ $subtitle }}</p>
    </div>

    <div class="grid items-start gap-6 lg:grid-cols-[2fr_1fr]">
        <section class="flex flex-col gap-4 rounded-panel border border-line bg-surface p-6">
            <span class="inline-flex h-7 w-full max-w-44 items-center justify-center rounded-full bg-warning-bg px-3 text-caption text-warning-text">Pending review</span>
            <h2 class="text-section font-bold">{{ $heading }}</h2>
            <dl class="flex flex-col gap-4">
                @foreach ($details as $label => $value)
                    <div class="flex flex-col gap-1"><dt class="text-caption text-ink-soft">{{ $label }}</dt><dd class="text-body-sm">{{ $value }}</dd></div>
                @endforeach
            </dl>
        </section>

        <section class="flex flex-col gap-4 rounded-panel border border-line bg-surface p-6">
            <h2 class="text-section font-bold">Keputusan admin</h2>

            <x-runner.notice title="Periksa kebijakan event">
                Pastikan kategori, kuota, dan kelayakan pengajuan sebelum menyetujui.
            </x-runner.notice>

            <div class="flex flex-col gap-2">
                <label for="note" class="text-label font-medium">Catatan admin</label>
                <textarea id="note" rows="4" x-model="note" placeholder="Tuliskan hasil pemeriksaan"
                    class="min-h-28 w-full resize-y rounded-control border border-line bg-surface p-4 text-body-sm placeholder:text-ink-soft hover:border-line-strong focus:border-brand focus:outline-none"></textarea>
            </div>

            <x-runner.button class="w-full" @click="decide('approve')">Setujui permintaan</x-runner.button>
            <x-runner.button variant="danger" class="w-full" @click="decide('reject')">Tolak permintaan</x-runner.button>
        </section>
    </div>
</div>

@push('scripts')
<script>
    function requestReview(listUrl) {
        return {
            note: '',
            decide(action) {
                // TODO: kirim keputusan (approve/reject + catatan) ke API permintaan peserta; sementara kembali ke daftar.
                window.location.href = listUrl;
            },
        };
    }
</script>
@endpush
