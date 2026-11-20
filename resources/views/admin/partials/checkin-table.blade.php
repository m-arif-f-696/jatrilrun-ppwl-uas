{{-- Tabel check-in dinamis. Memakai state Alpine dari parent: rows, loading, listError. --}}
<div class="overflow-x-auto rounded-control border border-line bg-surface">
    <div class="min-w-160">
        <div class="grid h-12 grid-cols-[1.4fr_1fr_1.6fr_1.2fr_1.4fr] items-center bg-surface-subtle px-4 text-center text-caption text-ink-soft">
            <span class="text-left">Waktu</span><span>BIB</span><span>Peserta</span><span>Kategori</span><span>Petugas</span>
        </div>
        <template x-for="r in rows" :key="r.key">
            <div class="grid min-h-14 grid-cols-[1.4fr_1fr_1.6fr_1.2fr_1.4fr] items-center border-b border-line px-4 py-3 text-center text-body-sm last:border-b-0">
                <span class="text-left" x-text="r.time"></span><span x-text="r.bib"></span><span x-text="r.name"></span><span x-text="r.category"></span><span x-text="r.staff"></span>
            </div>
        </template>
        <p x-cloak x-show="loading && !rows.length" class="p-8 text-center text-body-sm text-ink-soft">Memuat data check-in…</p>
        <p x-cloak x-show="!loading && listError" x-text="listError" class="p-8 text-center text-body-sm text-error-text"></p>
        <p x-cloak x-show="!loading && !listError && !rows.length" class="p-8 text-center text-body-sm text-ink-soft">Belum ada check-in.</p>
    </div>
</div>
