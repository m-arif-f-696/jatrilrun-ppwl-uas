@extends('layouts.admin')

@section('title', 'User Request')

@section('content')
    <div class="-m-4 sm:-m-6 lg:-m-10 flex min-h-[calc(100vh-var(--size-navbar))] bg-surface-subtle overflow-x-clip"
        x-data="adminUserRequests()"
        @page-change.window="setPage($event.detail)"
        @keydown.escape.window="confirmAction ? null : closeReview()">

        {{-- Kolom Kiri: Daftar Permintaan --}}
        <div class="min-w-0 flex-1 p-4 sm:p-6 lg:p-10 flex flex-col gap-8">
            <p class="text-caption text-ink-soft">{{ request()->is('superadmin*') ? 'Superadmin' : 'Admin' }} / User Request</p>

            <div class="flex flex-col gap-2">
                <h1 class="text-heading font-bold text-ink">User Request</h1>
                <p class="text-body text-ink-soft">Tinjau perubahan kategori dan pengajuan refund peserta.</p>
            </div>

            {{-- Tabs jenis permintaan (endpoint berbeda) --}}
            <div class="flex flex-wrap gap-2" role="tablist" aria-label="Jenis permintaan">
                <template x-for="t in tabItems" :key="t.key">
                    <button type="button" role="tab" :aria-selected="tab === t.key" @click="setTab(t.key)"
                        class="h-11 rounded-full bg-surface px-5 text-label font-medium transition-colors duration-150 ease-out hover:bg-surface-subtle cursor-pointer"
                        :class="tab === t.key ? 'text-accent font-semibold' : 'text-ink'"
                        x-text="t.label"></button>
                </template>
            </div>

            {{-- Search & filter jenis (khusus pergantian kategori) --}}
            <div class="grid gap-4 sm:gap-6" :class="tab === 'category' ? 'md:grid-cols-[1fr_260px] xl:grid-cols-[1fr_364px]' : ''">
                <x-ui.input label="Cari permintaan" name="q" placeholder="Nama peserta atau event" x-model="filters.search" />
                <div x-cloak x-show="tab === 'category'">
                    <x-ui.select label="Jenis perubahan" name="type" x-model="filters.type" :sync-query="false"
                        :options="['' => 'Semua jenis', 'UPGRADE' => 'Upgrade', 'DOWNGRADE' => 'Downgrade']" />
                </div>
            </div>

            {{-- Error --}}
            <div x-cloak x-show="error" role="alert" class="flex flex-wrap items-center justify-between gap-3 rounded-control bg-error-bg px-4 py-3 text-body-sm text-error-text">
                <span x-text="error"></span>
                <button type="button" @click="retry()" class="font-semibold underline cursor-pointer">Coba lagi</button>
            </div>

            {{-- Tabel Permintaan --}}
            <div class="w-full max-w-full overflow-x-auto rounded-2xl border border-line bg-surface shadow-xs transition-opacity duration-200"
                :class="loading ? 'opacity-60' : 'opacity-100'">
                <div class="min-w-200">
                    <div class="grid h-12 items-center px-6 text-center text-caption text-ink-soft bg-surface-subtle" :style="{ gridTemplateColumns: gridTemplate }">
                        <template x-for="(column, i) in columns" :key="column">
                            <span :class="i === 0 ? 'text-left' : ''" x-text="column"></span>
                        </template>
                        <span>Status</span>
                        <span>Aksi</span>
                    </div>

                    <template x-for="r in rows" :key="r.id">
                        <div class="grid min-h-18 items-center border-t border-line px-6 py-3 text-center text-body-sm transition-all duration-200 ease-out"
                            :style="{ gridTemplateColumns: gridTemplate }"
                            :class="activeId === r.id && drawerOpen
                                ? 'bg-[#FAECE3] border-l-4 border-l-brand'
                                : 'border-l-4 border-l-transparent hover:bg-surface-subtle/50'">

                            <template x-for="(cell, i) in r.cells" :key="i">
                                <span class="min-w-0 px-1" :class="i === 0 ? 'text-left font-medium text-ink' : 'text-ink'" x-text="cell"></span>
                            </template>

                            {{-- Badge Status --}}
                            <span class="flex justify-center">
                                <span class="inline-flex h-7 items-center justify-center rounded-full px-3.5 text-caption font-medium capitalize transition-colors"
                                    :class="statusClass(r.status)"
                                    x-text="statusLabel(r.status)"></span>
                            </span>

                            {{-- Tombol Aksi --}}
                            <span class="flex justify-center">
                                <button type="button" @click="openReview(r.item)"
                                    class="h-9 px-4 rounded-xl text-caption font-medium transition-all duration-200 cursor-pointer active:scale-95"
                                    :class="activeId === r.id && drawerOpen
                                        ? 'bg-[#FCE8DC] text-accent font-semibold border border-[#F3CEB7]'
                                        : 'border border-line bg-surface text-ink hover:bg-surface-subtle'"
                                    x-text="activeId === r.id && drawerOpen ? 'Ditinjau' : 'Tinjau'"></button>
                            </span>
                        </div>
                    </template>

                    <p x-cloak x-show="!loading && !error && !rows.length" class="p-8 text-center text-body-sm text-ink-soft"
                        x-text="hasFilters ? 'Tidak ada permintaan yang cocok.' : emptyMessage"></p>
                    <p x-cloak x-show="loading && !rows.length" class="p-8 text-center text-body-sm text-ink-soft">Memuat permintaan…</p>
                </div>
            </div>

            {{-- Komponen Pagination (klien) --}}
            <x-ui.pagination meta="meta" label="permintaan" />
        </div>

        {{-- Kolom Kanan: Sidebar Tinjau Permintaan --}}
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
                    <h2 class="text-xl font-bold text-ink" x-text="tab === 'refund' ? 'Tinjau refund' : 'Tinjau perubahan kategori'"></h2>
                    <p class="text-caption text-ink-soft" x-text="`${pendingTotal} permintaan menunggu tinjauan`"></p>
                </div>
                <button type="button" @click="closeReview()"
                    class="flex size-10 items-center justify-center rounded-xl bg-surface-subtle text-ink hover:bg-line/60 transition-colors duration-150 cursor-pointer"
                    aria-label="Tutup panel">
                    <x-ui.icon name="x" class="size-5" />
                </button>
            </div>

            {{-- Konten Detail (Scrollable Body) --}}
            <div class="p-6 flex flex-col gap-5 overflow-y-auto flex-1 transition-all duration-200">

                <template x-if="detail">
                    <div class="flex flex-col gap-5">
                        {{-- Header Peserta & Status --}}
                        <div class="flex items-center justify-between gap-3">
                            <div class="flex min-w-0 flex-col gap-0.5">
                                <div class="text-2xl font-bold text-ink truncate" x-text="detail.name"></div>
                                <div class="text-caption text-ink-soft truncate" x-text="detail.event"></div>
                            </div>
                            <span class="inline-flex h-7 items-center justify-center rounded-full px-3.5 text-caption font-medium capitalize shrink-0"
                                :class="statusClass(detail.status)"
                                x-text="statusLabel(detail.status)"></span>
                        </div>

                        <h3 class="text-xl font-bold text-ink" x-text="detail.heading"></h3>

                        {{-- Detail Permintaan (Grid 2 Kolom) --}}
                        <dl class="grid grid-cols-2 gap-y-4 gap-x-6">
                            <template x-for="row in detail.rows" :key="row.label">
                                <div :class="row.wide ? 'col-span-2' : ''">
                                    <dt class="text-caption text-ink-soft block" x-text="row.label"></dt>
                                    <dd class="text-body-sm font-semibold text-ink block mt-0.5 break-words" x-text="row.value"></dd>
                                </div>
                            </template>
                        </dl>

                        {{-- Nominal refund: terisi dengan nilai kebijakan, boleh disesuaikan admin --}}
                        <template x-if="isRefundEditable">
                            <div class="flex flex-col gap-2">
                                <label for="refund-amount" class="text-label font-medium text-ink">Nominal refund (Rp)</label>
                                <input id="refund-amount" type="text" inputmode="numeric" x-model="refundAmount" @input="amountError = ''"
                                    :aria-invalid="!!amountError" :disabled="actionLoading"
                                    class="h-13 w-full rounded-control border border-line bg-surface px-4 text-body-sm text-ink transition-colors placeholder:text-ink-soft hover:border-line-strong focus:border-brand focus:outline-none aria-invalid:border-error-text disabled:opacity-60">
                                <div class="flex flex-wrap items-center justify-between gap-2 text-caption text-ink-soft">
                                    <span>Akan dikembalikan: <span class="font-semibold text-ink" x-text="refundAmountPreview"></span></span>
                                    <button type="button" x-show="isAmountCustomized" x-cloak @click="useDefaultAmount()" class="font-semibold text-accent underline cursor-pointer">
                                        Gunakan nominal kebijakan (<span x-text="policyAmountText"></span>)
                                    </button>
                                </div>
                                <p x-cloak x-show="amountError" x-text="amountError" role="alert" class="text-caption text-error-text"></p>
                            </div>
                        </template>

                        {{-- Catat transfer refund (APPROVED → REFUNDED): bukti transfer wajib jika nominal > 0 --}}
                        <template x-if="isRefundTransferable">
                            <div class="flex flex-col gap-3">
                                <div x-show="isZeroRefund" x-cloak>
                                    <x-runner.notice title="Refund Rp 0">
                                        Nominal refund Rp 0 tidak memerlukan bukti transfer. Klik tombol di bawah untuk menyelesaikan refund.
                                    </x-runner.notice>
                                </div>
                                <div x-show="!isZeroRefund && isAccountMissing" x-cloak>
                                    <x-runner.notice title="Rekening peserta belum lengkap">
                                        Peserta perlu mengisi bank, nomor rekening, dan nama pemilik rekening dari halaman Refund Request sebelum transfer dapat dicatat.
                                    </x-runner.notice>
                                </div>
                                <div x-show="!isZeroRefund" class="flex flex-col gap-3">
                                    <h4 class="text-label font-semibold text-ink">Catat transfer refund</h4>
                                    <input type="file" accept="image/jpeg,image/png" class="sr-only" tabindex="-1" x-ref="proofInput"
                                        @change="pickProof($event.target.files[0]); $event.target.value = ''">
                                    <button type="button" @click="$refs.proofInput.click()" :disabled="recordLoading || isAccountMissing"
                                        class="flex w-full flex-col items-center gap-1 rounded-panel border border-dashed border-line bg-surface p-4 text-center transition-colors hover:bg-surface-subtle cursor-pointer disabled:cursor-not-allowed disabled:opacity-60">
                                        <span class="break-all text-label font-medium" x-text="proofFile ? proofFile.name : 'Pilih bukti transfer (JPG/PNG)'"></span>
                                        <span class="text-caption text-ink-soft">Maksimal 5 MB</span>
                                    </button>
                                </div>
                                <p x-cloak x-show="proofError" x-text="proofError" role="alert" class="text-caption text-error-text"></p>
                            </div>
                        </template>

                        <template x-if="isPending">
                            <x-runner.notice title="Periksa kebijakan event">
                                Pastikan kategori, kuota, dan kelayakan pengajuan sebelum menyetujui.
                            </x-runner.notice>
                        </template>
                    </div>
                </template>
            </div>

            {{-- Footer Tombol Aksi --}}
            <div class="p-6 border-t border-line flex flex-col gap-3 bg-surface" x-show="activeItem">
                <template x-if="isPending">
                    <div class="flex flex-col gap-3">
                        <div class="flex items-center gap-3">
                            <button type="button" @click="openConfirm('reject')" :disabled="actionLoading"
                                class="h-12 w-28 rounded-xl bg-[#F8D5D1] text-[#B52424] font-semibold text-label flex items-center justify-center hover:bg-[#F2BEB9] active:scale-[0.98] transition-all cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed">
                                Tolak
                            </button>
                            <button type="button" @click="openConfirm('approve')" :disabled="actionLoading"
                                class="h-12 flex-1 rounded-xl bg-brand text-on-solid font-semibold text-label flex items-center justify-center shadow-btn-rest hover:bg-brand-hover active:scale-[0.98] transition-all cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed">
                                Setujui
                            </button>
                        </div>
                        <p class="text-caption text-ink-soft text-center sm:text-left">Setujui untuk langsung meninjau permintaan berikutnya.</p>
                    </div>
                </template>

                <template x-if="!isPending">
                    <div class="flex flex-col gap-2">
                        <button type="button" x-show="isRefundTransferable" x-cloak @click="recordTransfer()" :disabled="recordLoading || isAccountMissing"
                            class="h-12 w-full rounded-xl bg-brand text-on-solid font-semibold text-label flex items-center justify-center shadow-btn-rest hover:bg-brand-hover active:scale-[0.98] transition-all cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed">
                            <span x-text="recordLoading ? 'Menyimpan…' : (isZeroRefund ? 'Selesaikan refund' : 'Tandai sudah ditransfer')"></span>
                        </button>
                        <button type="button" @click="closeReview()"
                            class="h-12 w-full rounded-xl border border-line bg-surface text-ink font-semibold text-label flex items-center justify-center hover:bg-surface-subtle active:scale-[0.98] transition-all cursor-pointer">
                            Tutup
                        </button>
                        <p class="text-caption text-ink-soft" x-text="isRefundTransferable ? 'Refund sudah disetujui. Catat bukti transfer untuk menyelesaikannya.' : 'Permintaan ini sudah diputuskan.'"></p>
                    </div>
                </template>
            </div>
        </aside>

        {{-- Konfirmasi sebelum menyetujui / menolak --}}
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
            cancel-label="Kembali periksa">
            <p x-cloak x-show="tab === 'refund'" class="rounded-control bg-surface-subtle px-4 py-3 text-body-sm text-ink">
                Nominal refund yang akan disetujui: <span class="font-semibold" x-text="refundAmountPreview"></span>
            </p>
        </x-ui.confirm-modal>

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
    </div>
@endsection
