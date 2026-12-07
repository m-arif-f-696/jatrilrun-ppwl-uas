@extends('layouts.admin')

@section('title', 'Payment Verify')

@section('content')
    <div class="-m-4 sm:-m-6 lg:-m-10 flex min-h-[calc(100vh-var(--size-navbar))] bg-surface-subtle overflow-x-clip"
        x-data="adminPayments()"
        @page-change.window="load($event.detail)"
        @change.window="applyFilters()"
        @input.debounce.500ms="applyFilters()"
        @keydown.escape.window="confirmAction ? null : closeReview()">
        
        {{-- Kolom Kiri: Konten Utama Payments --}}
        <div class="min-w-0 flex-1 p-4 sm:p-6 lg:p-10 flex flex-col gap-8">
            <p class="text-caption text-ink-soft">{{ request()->is('superadmin*') ? 'Superadmin' : 'Admin' }} / Payment Verify</p>

            <div class="flex flex-col gap-2">
                <h1 class="text-heading font-bold text-ink">Payment Verify</h1>
                <p class="text-body text-ink-soft">Tinjau pembayaran dan pastikan data sesuai sebelum menyetujui.</p>
            </div>

            {{-- Tabs Status --}}
            <div class="flex flex-wrap gap-2" role="tablist" aria-label="Status pembayaran">
                <template x-for="t in tabs" :key="t.key">
                    <button type="button" role="tab" :aria-selected="filters.payment_status === t.key" @click="setTab(t.key)"
                        class="h-11 rounded-full bg-surface px-5 text-label font-medium transition-colors duration-150 ease-out hover:bg-surface-subtle cursor-pointer"
                        :class="filters.payment_status === t.key ? 'text-accent font-semibold' : 'text-ink'"
                        x-text="t.label"></button>
                </template>
            </div>

            {{-- Search & Filter --}}
            <div class="grid gap-4 sm:gap-6 md:grid-cols-[1fr_260px] xl:grid-cols-[1fr_364px]">
                <x-ui.input label="Cari pembayaran" name="search" placeholder="Nama peserta atau event" x-model="filters.search" />
                <x-ui.select label="Metode" name="payment_method" x-model="filters.payment_method" :options="['' => 'Semua metode', 'QRIS' => 'QRIS', 'TRANSFER_BANK' => 'Transfer']" />
            </div>

            {{-- Tabel Pembayaran --}}
            <div class="w-full max-w-full overflow-x-auto rounded-2xl border border-line bg-surface shadow-xs transition-opacity duration-200"
                :class="loading ? 'opacity-60' : 'opacity-100'">
                <div class="min-w-200">
                    <div class="grid h-12 grid-cols-[1.2fr_1.5fr_0.9fr_1.3fr_0.9fr_1.1fr_1.2fr_1fr] items-center  px-6 text-center text-caption text-ink-soft bg-surface-subtle">
                        <span class="text-left">Peserta</span>
                        <span>Event</span>
                        <span>Kategori</span>
                        <span>Nominal</span>
                        <span>Tipe</span>
                        <span>Metode</span>
                        <span>Status</span>
                        <span>Aksi</span>
                    </div>

                    <template x-for="p in transactions" :key="p.id">
                        <div class="grid min-h-18 grid-cols-[1.2fr_1.5fr_0.9fr_1.3fr_0.9fr_1.1fr_1.2fr_1fr] items-center border-t border-line px-6 py-3 text-center text-body-sm transition-all duration-200 ease-out"
                            :class="activeTransactionId === p.id && drawerOpen 
                                ? 'bg-[#FAECE3] border-l-4 border-l-brand' 
                                : 'border-l-4 border-l-transparent hover:bg-surface-subtle/50'">
                            
                            <span class="text-left font-medium text-ink" x-text="p.runner_name || '—'"></span>
                            <span class="text-ink" x-text="p.event_name || '—'"></span>
                            <span class="text-ink" x-text="p.category_name || '—'"></span>
                            <span class="text-ink" x-text="formatRupiah(p.amount)"></span>
                            <span class="text-ink" x-text="p.direction"></span>
                            <span class="text-ink" x-text="formatMethod(p.payment_method)"></span>
                            
                            {{-- Badge Status --}}
                            <span class="flex justify-center">
                                <span class="inline-flex h-7 items-center justify-center rounded-full px-3.5 text-caption font-medium transition-colors"
                                    :class="statusClass(p.payment_status, p.registration_status)"
                                    x-text="statusLabel(p.payment_status, p.registration_status)"></span>
                            </span>

                            {{-- Tombol Aksi --}}
                            <span class="flex justify-center">
                                <button type="button" @click="openReview(p)"
                                    class="h-9 px-4 rounded-xl text-caption font-medium transition-all duration-200 cursor-pointer active:scale-95"
                                    :class="activeTransactionId === p.id && drawerOpen
                                        ? 'bg-[#FCE8DC] text-accent font-semibold border border-[#F3CEB7]'
                                        : 'border border-line bg-surface text-ink hover:bg-surface-subtle'"
                                    x-text="activeTransactionId === p.id && drawerOpen ? 'Ditinjau' : 'Tinjau'">
                                </button>
                            </span>
                        </div>
                    </template>
                    <p x-cloak x-show="!loading && !transactions.length" class="p-8 text-center text-body-sm text-ink-soft" x-text="filters.payment_status === 'PENDING' ? 'Tidak ada antrean pembayaran yang cocok.' : 'Belum ada pembayaran pada tab ini.'"></p>
                </div>
            </div>

            {{-- Komponen Pagination --}}
            <x-ui.pagination meta="meta" label="transaksi" />
        </div>

        {{-- Kolom Kanan: Sidebar Tinjau Pembayaran (Sesuai Desain & Sticky Full Height) --}}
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
                    <h2 class="text-xl font-bold text-ink">Tinjau pembayaran</h2>
                    <p class="text-caption text-ink-soft" x-text="`${counts.pending ?? 0} pembayaran menunggu tinjauan`"></p>
                </div>
                <button type="button" @click="closeReview()"
                    class="flex size-10 items-center justify-center rounded-xl bg-surface-subtle text-ink hover:bg-line/60 transition-colors duration-150 cursor-pointer"
                    aria-label="Tutup panel">
                    <x-ui.icon name="x" class="size-5" />
                </button>
            </div>

            {{-- Konten Detail Pembayaran (Scrollable Body) --}}
            <div class="p-6 flex flex-col gap-5 overflow-y-auto flex-1 transition-all duration-200"
                :class="detailLoading ? 'opacity-50 pointer-events-none' : 'opacity-100'">
                
                <template x-if="selectedPayment">
                    <div class="flex flex-col gap-5">
                        {{-- Header Peserta & Status --}}
                        <div class="flex items-center justify-between gap-3">
                            <div class="text-2xl font-bold text-ink truncate" x-text="selectedPayment.name"></div>
                            <span class="inline-flex h-7 items-center justify-center rounded-full px-3.5 text-caption font-medium shrink-0"
                                :class="statusClass(selectedPayment.status, selectedPayment.registrationStatusRaw)"
                                x-text="statusLabel(selectedPayment.status, selectedPayment.registrationStatusRaw)"></span>
                        </div>

                        {{-- Detail Transaksi (Grid 2 Kolom) --}}
                        <div class="grid grid-cols-2 gap-y-4 gap-x-6">
                            <div>
                                <span class="text-caption text-ink-soft block">Event</span>
                                <span class="text-body-sm font-semibold text-ink block mt-0.5" x-text="selectedPayment.event"></span>
                            </div>
                            <div>
                                <span class="text-caption text-ink-soft block">Kategori</span>
                                <span class="text-body-sm font-semibold text-ink block mt-0.5" x-text="selectedPayment.category"></span>
                            </div>
                            <div>
                                <span class="text-caption text-ink-soft block">Nominal</span>
                                <span class="text-body-sm font-semibold text-ink block mt-0.5" x-text="selectedPayment.amount"></span>
                            </div>
                            <div>
                                <span class="text-caption text-ink-soft block">Metode</span>
                                <span class="text-body-sm font-semibold text-ink block mt-0.5" x-text="selectedPayment.method"></span>
                            </div>
                            <div>
                                <span class="text-caption text-ink-soft block">Jenis transaksi</span>
                                <span class="text-body-sm font-semibold text-ink block mt-0.5" x-text="selectedPayment.type"></span>
                            </div>
                            <div>
                                <span class="text-caption text-ink-soft block">Arah dana</span>
                                <span class="text-body-sm font-semibold text-ink block mt-0.5" x-text="selectedPayment.direction"></span>
                            </div>
                            <div>
                                <span class="text-caption text-ink-soft block">Status pendaftaran</span>
                                <span class="text-body-sm font-semibold text-ink block mt-0.5" x-text="selectedPayment.registrationStatus"></span>
                            </div>
                            <div>
                                <span class="text-caption text-ink-soft block">Nomor BIB</span>
                                <span class="text-body-sm font-semibold text-ink block mt-0.5" x-text="selectedPayment.bib"></span>
                            </div>
                            <div class="col-span-2">
                                <span class="text-caption text-ink-soft block">Dikirim</span>
                                <span class="text-body-sm font-semibold text-ink block mt-0.5" x-text="selectedPayment.sent"></span>
                            </div>
                            <div class="col-span-2" x-show="selectedPayment.status === 'PENDING'">
                                <span class="text-caption text-ink-soft block">Batas pembayaran</span>
                                <span class="text-body-sm font-semibold block mt-0.5" :class="selectedPayment.isOverdue ? 'text-error-text' : 'text-ink'">
                                    <span x-text="selectedPayment.expiredAt"></span>
                                    <span x-show="selectedPayment.isOverdue" x-cloak> · Sudah lewat</span>
                                </span>
                            </div>
                            <div class="col-span-2" x-show="selectedPayment.verifiedAt" x-cloak>
                                <span class="text-caption text-ink-soft block" x-text="selectedPayment.status === 'REJECTED' ? 'Ditolak pada' : 'Diverifikasi pada'"></span>
                                <span class="text-body-sm font-semibold text-ink block mt-0.5" x-text="selectedPayment.verifiedAt"></span>
                            </div>
                            <div class="col-span-2 flex flex-wrap gap-x-6 gap-y-1 border-t border-line pt-3 text-caption text-ink-soft">
                                <span>ID transaksi: <span class="font-mono text-ink" x-text="selectedPayment.reference"></span></span>
                                <span>ID pendaftaran: <span class="font-mono text-ink" x-text="selectedPayment.registrationRef"></span></span>
                                <span x-show="selectedPayment.refundRef" x-cloak>ID refund: <span class="font-mono text-ink" x-text="selectedPayment.refundRef"></span></span>
                                <span x-show="selectedPayment.categoryChangeRef" x-cloak>ID pindah kategori: <span class="font-mono text-ink" x-text="selectedPayment.categoryChangeRef"></span></span>
                            </div>
                        </div>

                        {{-- Bukti Pembayaran --}}
                        <div class="flex flex-col gap-2.5">
                            <h3 class="text-xl font-bold text-ink">Bukti pembayaran</h3>
                            
                            <template x-if="selectedPayment.proof">
                                <div class="overflow-hidden rounded-2xl border border-line bg-surface-subtle group relative">
                                    <img :src="selectedPayment.proof" :alt="'Bukti transfer ' + selectedPayment.name" class="h-44 w-full object-cover">
                                    <a :href="selectedPayment.proof" target="_blank" rel="noopener noreferrer"
                                        class="absolute inset-0 bg-black/40 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center text-white text-caption font-medium">
                                        Lihat gambar penuh ↗
                                    </a>
                                </div>
                            </template>
                            
                            <template x-if="!selectedPayment.proof">
                                <div class="rounded-2xl bg-surface-subtle/70 p-7 flex flex-col items-center justify-center gap-2 text-center border border-line/40">
                                    <div class="flex size-10 items-center justify-center text-ink">
                                        <svg class="size-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M4 2v20l2-1 2 1 2-1 2 1 2-1 2 1 2-1 2 1V2l-2 1-2-1-2 1-2-1-2 1-2-1-2 1Z"/>
                                            <path d="M14 8H8"/>
                                            <path d="M16 12H8"/>
                                            <path d="M13 16H8"/>
                                        </svg>
                                    </div>
                                    <p class="text-body-sm font-bold text-ink">Pratinjau bukti pembayaran</p>
                                    <p class="text-caption text-ink-soft">Bukti asli belum dilampirkan.</p>
                                </div>
                            </template>
                        </div>

                        {{-- Catatan Admin --}}
                        <div class="flex flex-col gap-2">
                            <label for="admin-note" class="text-body-sm font-bold text-ink">Catatan admin</label>
                            <textarea id="admin-note" rows="3" x-model="adminNote"
                                :disabled="actionLoading || (selectedPayment.status || '').toUpperCase() !== 'PENDING'"
                                placeholder="Tambahkan catatan pemeriksaan"
                                class="h-24 w-full resize-none rounded-2xl border border-line bg-surface p-4 text-body-sm text-ink placeholder:text-ink-soft transition-colors focus:border-brand focus:outline-none disabled:opacity-75 disabled:cursor-not-allowed"></textarea>
                        </div>
                    </div>
                </template>
            </div>

            {{-- Footer Tombol Aksi --}}
            <div class="p-6 border-t border-line flex flex-col gap-3 bg-surface" x-show="selectedPayment">
                <template x-if="(selectedPayment?.status || '').toUpperCase() === 'PENDING'">
                    <div class="flex flex-col gap-3">
                        <div class="flex items-center gap-3">
                            <button type="button" @click="openConfirm('reject')" :disabled="actionLoading"
                                class="h-12 w-28 rounded-xl bg-[#F8D5D1] text-[#B52424] font-semibold text-label flex items-center justify-center hover:bg-[#F2BEB9] active:scale-[0.98] transition-all cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed">
                                <span x-text="actionLoading === 'reject' ? 'Menolak...' : 'Tolak'"></span>
                            </button>
                            <button type="button" @click="openConfirm('approve')" :disabled="actionLoading"
                                class="h-12 flex-1 rounded-xl bg-brand text-on-solid font-semibold text-label flex items-center justify-center shadow-btn-rest hover:bg-brand-hover active:scale-[0.98] transition-all cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed">
                                <span x-text="actionLoading === 'approve' ? 'Menyetujui...' : 'Setujui'"></span>
                            </button>
                        </div>
                        <p class="text-caption text-ink-soft text-center sm:text-left">Setujui untuk langsung meninjau runner berikutnya.</p>
                    </div>
                </template>

                <template x-if="(selectedPayment?.status || '').toUpperCase() !== 'PENDING'">
                    <div class="flex flex-col gap-2">
                        <button type="button" @click="closeReview()"
                            class="h-12 w-full rounded-xl border border-line bg-surface text-ink font-semibold text-label flex items-center justify-center hover:bg-surface-subtle active:scale-[0.98] transition-all cursor-pointer">
                            Tutup
                        </button>
                        <p class="text-caption text-ink-soft" x-text="selectedPayment?.status?.toUpperCase() === 'APPROVED' ? 'Pembayaran ini telah disetujui.' : 'Pembayaran ini telah ditolak.'"></p>
                    </div>
                </template>
            </div>
        </aside>

        {{-- Konfirmasi sebelum menyetujui / menolak pembayaran --}}
        <x-ui.confirm-modal
            show="confirmAction === 'approve'"
            close="confirmAction = null"
            on-confirm="approveCurrent()"
            loading="actionLoading === 'approve'"
            icon="check-circle"
            title="Setujui pengajuan ini?"
            description="Pastikan identitas, nominal, bukti, dan kebijakan event telah diperiksa."
            require-check="Saya telah memeriksa seluruh informasi."
            confirm-label="Ya, setujui"
            cancel-label="Kembali periksa" />

        <x-ui.confirm-modal
            show="confirmAction === 'reject'"
            close="confirmAction = null"
            on-confirm="rejectCurrent()"
            loading="actionLoading === 'reject'"
            variant="danger"
            icon="x-circle"
            title="Tolak pengajuan ini?"
            description="Berikan alasan yang jelas agar peserta memahami tindakan berikutnya."
            field="Alasan penolakan"
            field-model="rejectReason"
            field-placeholder="Bukti atau informasi belum sesuai."
            :field-required="true"
            confirm-label="Konfirmasi penolakan"
            cancel-label="Batal" />

        <x-ui.confirm-modal
            show="Boolean(actionError)"
            close="actionError = ''"
            on-confirm="actionError = ''"
            variant="danger"
            icon="x-circle"
            title="Gagal memproses pembayaran"
            confirm-label="Tutup"
            cancel-label="">
            <p class="text-body-sm text-ink-soft" x-text="actionError"></p>
        </x-ui.confirm-modal>
    </div>
@endsection
