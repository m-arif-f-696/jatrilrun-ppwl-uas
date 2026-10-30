{{-- Tabel log check-in. Prop: $rows (array of [waktu, bib, peserta, kategori, petugas]) --}}
<div class="overflow-x-auto rounded-control border border-line bg-surface">
    <div class="min-w-160">
        <div class="grid h-12 grid-cols-[1fr_1fr_1.6fr_1.4fr_1.4fr] items-center bg-surface-subtle px-4 text-center text-caption text-ink-soft">
            <span class="text-left">Waktu</span><span>BIB</span><span>Peserta</span><span>Kategori</span><span>Petugas</span>
        </div>
        @forelse ($rows as [$time, $bib, $name, $category, $staff])
            <div class="grid min-h-14 grid-cols-[1fr_1fr_1.6fr_1.4fr_1.4fr] items-center border-b border-line px-4 py-3 text-center text-body-sm last:border-b-0">
                <span class="text-left">{{ $time }}</span><span>{{ $bib }}</span><span>{{ $name }}</span><span>{{ $category }}</span><span>{{ $staff }}</span>
            </div>
        @empty
            <p class="p-8 text-center text-body-sm text-ink-soft">Belum ada check-in.</p>
        @endforelse
    </div>
</div>
