@extends('layouts.admin')

@section('title', 'Runners')

@section('content')
    {{-- $slug dari route (/events/{slug}/runners). Data: GET /api/registrations?event_id= (daftar) dan GET /api/registrations/{id} (detail sidebar). --}}
    <div class="-m-4 sm:-m-6 lg:-m-10 flex min-h-[calc(100vh-var(--size-navbar))] bg-surface-subtle overflow-x-clip"
        x-data="adminRunners({ slug: @js($slug), search: @js(request('q', '')) })"
        @page-change.window="setPage($event.detail)"
        @keydown.escape.window="closeDetail()">

        {{-- Kolom Kiri: Daftar Peserta --}}
        <div class="min-w-0 flex-1 p-4 sm:p-6 lg:p-10 flex flex-col gap-8">
            <p class="text-caption text-ink-soft">{{ request()->is('superadmin*') ? 'Superadmin' : 'Admin' }} / Event Management</p>

            <div class="flex flex-col gap-2">
                <h1 class="text-heading font-bold text-ink">Runners</h1>
                <p class="text-body text-ink-soft"><span x-text="event?.name ?? 'Memuat event…'"></span> · Kelola data dan status peserta.</p>
            </div>

            <div class="grid gap-6 md:grid-cols-[1fr_252px_252px_auto]">
                <x-ui.input label="Cari peserta" name="q" placeholder="Nama, email, atau nomor BIB" x-model="filters.search" />
                <x-ui.select label="Kategori" name="category" x-model="filters.category_id" :sync-query="false" options-from="categoryOptions" placeholder="Semua kategori" />
                <x-ui.select label="Status" name="status" x-model="filters.status" :sync-query="false" options-from="statusOptions" placeholder="Semua status" />
                {{-- Export data peserta (.xlsx): GET /api/events/{id}/participants/export (auth via session cookie), mengikuti filter aktif. --}}
                <div class="flex items-end">
                    <x-ui.button variant="primary" href="#" download x-bind:href="exportUrl" x-bind:aria-disabled="!event"
                        x-bind:class="!event && 'pointer-events-none opacity-55'" class="w-full">Export Excel</x-ui.button>
                </div>
            </div>

            {{-- Error --}}
            <div x-cloak x-show="error" role="alert" class="flex flex-wrap items-center justify-between gap-3 rounded-control bg-error-bg px-4 py-3 text-body-sm text-error-text">
                <span x-text="error"></span>
                <button type="button" @click="retry()" class="font-semibold underline cursor-pointer">Coba lagi</button>
            </div>

            {{-- Tabel Peserta --}}
            <div class="w-full max-w-full overflow-x-auto rounded-2xl border border-line bg-surface shadow-xs transition-opacity duration-200"
                :class="loading ? 'opacity-60' : 'opacity-100'">
                <div class="min-w-180">
                    <div class="grid h-12 grid-cols-[1fr_1.6fr_1fr_1.4fr_1.2fr_1fr] items-center px-6 text-center text-caption text-ink-soft">
                        <span class="text-left">BIB</span><span>Peserta</span><span>Kategori</span><span>Pembayaran</span><span>Check-in</span><span>Aksi</span>
                    </div>

                    <template x-for="r in rows" :key="r.id">
                        <div class="grid min-h-18 grid-cols-[1fr_1.6fr_1fr_1.4fr_1.2fr_1fr] items-center border-t border-line px-6 py-3 text-center text-body-sm transition-all duration-200 ease-out"
                            :class="activeId === r.id && drawerOpen
                                ? 'bg-[#FAECE3] border-l-4 border-l-brand'
                                : 'border-l-4 border-l-transparent hover:bg-surface-subtle/50'">
                            <span class="text-left text-ink" x-text="r.bib"></span>
                            <span class="min-w-0 truncate px-1 font-medium text-ink" x-text="r.name"></span>
                            <span class="text-ink" x-text="r.category"></span>
                            <span class="flex justify-center">
                                <span class="inline-flex h-7 items-center justify-center rounded-full px-3 text-caption font-medium"
                                    :class="statusClass(r.status)" x-text="statusLabel(r.status)"></span>
                            </span>
                            <span class="text-ink" x-text="r.checkedIn ? 'Checked in' : 'Belum'"></span>
                            <span class="flex justify-center">
                                <button type="button" @click="openDetail(r.item)"
                                    class="h-9 px-4 rounded-xl text-caption font-medium transition-all duration-200 cursor-pointer active:scale-95"
                                    :class="activeId === r.id && drawerOpen
                                        ? 'bg-[#FCE8DC] text-accent font-semibold border border-[#F3CEB7]'
                                        : 'border border-line bg-surface text-ink hover:bg-surface-subtle'"
                                    x-text="activeId === r.id && drawerOpen ? 'Dilihat' : 'Detail'"></button>
                            </span>
                        </div>
                    </template>

                    <p x-cloak x-show="!loading && !error && !rows.length" class="p-8 text-center text-body-sm text-ink-soft"
                        x-text="hasFilters ? 'Tidak ada peserta yang cocok.' : 'Belum ada peserta terdaftar.'"></p>
                    <p x-cloak x-show="loading && !rows.length" class="p-8 text-center text-body-sm text-ink-soft">Memuat peserta…</p>
                </div>
            </div>

            <p x-cloak x-show="totalText" class="text-caption text-ink-soft" x-text="totalText"></p>

            {{-- Pagination (server) --}}
            <x-ui.pagination meta="meta" label="registrasi" />
        </div>

        {{-- Kolom Kanan: Sidebar Detail Peserta --}}
        <aside x-show="drawerOpen" x-cloak
            x-transition:enter="transition-all duration-300 ease-out"
            x-transition:enter-start="opacity-0 max-w-0"
            x-transition:enter-end="opacity-100 max-w-[420px]"
            x-transition:leave="transition-all duration-200 ease-in"
            x-transition:leave-start="opacity-100 max-w-[420px]"
            x-transition:leave-end="opacity-0 max-w-0"
            class="w-[380px] xl:w-[420px] shrink-0 border-l border-line bg-surface flex flex-col sticky top-(--size-navbar) h-[calc(100vh-var(--size-navbar))] overflow-hidden shadow-sm">

            {{-- Header Sidebar --}}
            <div class="flex items-center justify-between gap-3 border-b border-line px-6 py-5 bg-surface">
                <div class="flex flex-col gap-0.5">
                    <h2 class="text-xl font-bold text-ink">Detail runner</h2>
                    <p class="text-caption text-ink-soft">Data sensitif ditampilkan sebagian.</p>
                </div>
                <button type="button" @click="closeDetail()"
                    class="flex size-10 items-center justify-center rounded-xl bg-surface-subtle text-ink hover:bg-line/60 transition-colors duration-150 cursor-pointer"
                    aria-label="Tutup panel">
                    <x-ui.icon name="x" class="size-5" />
                </button>
            </div>

            {{-- Konten Detail (Scrollable Body) --}}
            <div class="p-6 flex flex-col gap-6 overflow-y-auto flex-1 transition-opacity duration-200" :class="detailLoading ? 'opacity-50' : 'opacity-100'">
                <p x-cloak x-show="detailLoading && !detail" class="text-body-sm text-ink-soft" role="status">Memuat detail peserta…</p>
                <p x-cloak x-show="detailError" x-text="detailError" role="alert" class="rounded-control bg-error-bg px-4 py-3 text-body-sm text-error-text"></p>

                <template x-if="detail">
                    <div class="flex flex-col gap-6">
                        {{-- Header peserta --}}
                        <div class="flex flex-col gap-1">
                            <div class="text-2xl font-bold text-ink break-words" x-text="detail.name"></div>
                            <div class="text-caption text-ink-soft" x-text="detail.event + ' · BIB ' + detail.bib"></div>
                        </div>

                        {{-- Badge status --}}
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="inline-flex h-7 items-center justify-center rounded-full px-3.5 text-caption font-medium"
                                :class="statusClass(detail.status)" x-text="statusLabel(detail.status)"></span>
                            <span class="inline-flex h-7 items-center justify-center rounded-full px-3.5 text-caption font-medium"
                                :class="detail.paid ? 'bg-success-bg text-on-solid' : 'bg-warning-bg text-warning-text'"
                                x-text="detail.paid ? 'Paid' : 'Unpaid'"></span>
                        </div>
                        <p class="text-caption text-ink-soft" x-text="detail.checkedIn ? 'Sudah check-in · ' + detail.checkedInAt : 'Belum check-in'"></p>

                        {{-- Data pribadi --}}
                        <div class="flex flex-col gap-4">
                            <h3 class="text-xl font-bold text-ink">Data pribadi</h3>
                            <dl class="grid grid-cols-2 gap-y-4 gap-x-6">
                                <template x-for="row in detail.personal" :key="row.label">
                                    <div :class="row.wide ? 'col-span-2' : ''">
                                        <dt class="text-caption text-ink-soft block" x-text="row.label"></dt>
                                        <dd class="text-body-sm font-semibold text-ink block mt-0.5 break-words" x-text="row.value"></dd>
                                    </div>
                                </template>
                            </dl>
                        </div>

                        <div class="h-px bg-line"></div>

                        {{-- Kontak darurat --}}
                        <div class="flex flex-col gap-4">
                            <h3 class="text-xl font-bold text-ink">Kontak darurat</h3>
                            <template x-for="(contact, i) in detail.emergency" :key="i">
                                <dl class="grid grid-cols-2 gap-y-4 gap-x-6">
                                    <div class="col-span-2">
                                        <dt class="text-caption text-ink-soft block">Nama / hubungan</dt>
                                        <dd class="text-body-sm font-semibold text-ink block mt-0.5 break-words" x-text="contact.name"></dd>
                                    </div>
                                    <div class="col-span-2">
                                        <dt class="text-caption text-ink-soft block">Nomor telepon</dt>
                                        <dd class="text-body-sm font-semibold text-ink block mt-0.5" x-text="contact.phone"></dd>
                                    </div>
                                </dl>
                            </template>
                        </div>

                        <p class="text-caption text-ink-soft" x-text="'Terdaftar pada ' + detail.registeredAt"></p>
                    </div>
                </template>
            </div>

            <div class="p-6 border-t border-line bg-surface">
                <button type="button" @click="closeDetail()"
                    class="h-12 w-full rounded-xl border border-line bg-surface text-ink font-semibold text-label flex items-center justify-center hover:bg-surface-subtle active:scale-[0.98] transition-all cursor-pointer">
                    Tutup
                </button>
            </div>
        </aside>
    </div>
@endsection
