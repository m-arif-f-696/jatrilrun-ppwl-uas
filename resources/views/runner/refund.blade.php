@extends('layouts.runner')

@section('title', 'Refund Request')

@section('content')
    @php
        $urls = [
            'edit' => route('runner.refund.edit', ['id' => '__ID__']),
        ];
    @endphp
    <div class="flex flex-col gap-8" x-data="runnerRefunds(@js($urls))"
        @page-change.window="load($event.detail)"
        @input.debounce.500ms="apply()">
        <p class="text-caption text-ink-soft">Runner / Refund Request</p>

        <div class="flex flex-wrap items-end justify-between gap-4">
            <div class="flex flex-col gap-2">
                <h1 class="text-heading font-bold">Refund Request</h1>
                <p class="text-body text-ink-soft">Pantau pengajuan refund dan lengkapi rekening tujuan pengembalian dana.</p>
            </div>
            <x-runner.button :href="route('runner.refund.create')" class="w-full sm:w-56">Ajukan refund</x-runner.button>
        </div>

        {{-- Tab status --}}
        <div class="flex flex-wrap gap-2" role="tablist" aria-label="Status refund">
            <template x-for="t in tabs" :key="t.key">
                <button type="button" role="tab" @click="setStatus(t.key)"
                    :aria-selected="filters.status === t.key"
                    :class="filters.status === t.key ? 'text-accent' : 'text-ink'"
                    class="h-11 rounded-full bg-surface px-4 text-label font-medium transition-colors duration-150 ease-out hover:bg-surface-subtle hover:text-accent active:bg-brand-soft active:duration-100"
                    x-text="t.label"></button>
            </template>
        </div>

        <x-ui.input label="Cari refund" name="search" placeholder="Nama event" x-model="filters.search" />

        <p x-show="loading" class="text-body text-ink-soft">Memuat refund request…</p>
        <p x-cloak x-show="error" role="alert" class="text-body-sm text-error-text" x-text="error"></p>

        {{-- Tabel refund (informasi ringkas) --}}
        <div x-cloak x-show="items.length" class="flex flex-col gap-6">
            <div class="w-full max-w-full overflow-x-auto rounded-2xl border border-line bg-surface shadow-xs transition-opacity duration-200"
                :class="loading ? 'opacity-60' : 'opacity-100'">
                <div class="min-w-180">
                    <div class="grid h-12 grid-cols-[1.6fr_0.9fr_1.1fr_1fr_1fr_1.2fr] items-center px-6 text-center text-caption text-ink-soft bg-surface-subtle">
                        <span class="text-left">Event</span>
                        <span>Kategori</span>
                        <span>Estimasi refund</span>
                        <span>Diajukan</span>
                        <span>Status</span>
                        <span>Rekening</span>
                    </div>

                    <template x-for="r in items" :key="r.id">
                        <div class="grid min-h-18 grid-cols-[1.6fr_0.9fr_1.1fr_1fr_1fr_1.2fr] items-center border-t border-l-4 border-l-transparent border-t-line px-6 py-3 text-center text-body-sm transition-all duration-200 ease-out hover:bg-surface-subtle/50">
                            <span class="min-w-0 truncate px-1 text-left font-medium text-ink"
                                :title="r.event_name"
                                x-text="r.event_name || '—'"></span>

                            <span class="min-w-0 truncate px-1 text-ink"
                                :title="r.category_name"
                                x-text="r.category_name || '—'"></span>

                            <span class="px-1 tabular-nums text-ink"
                                x-text="amount(r)"></span>

                            <span class="px-1 tabular-nums text-ink"
                                x-text="requestedAt(r)"></span>

                            <span class="flex justify-center">
                                <span class="inline-flex h-7 items-center justify-center whitespace-nowrap rounded-full px-3 text-caption font-medium"
                                    :class="badge(r).cls"
                                    x-text="badge(r).label"></span>
                            </span>

                            <span class="flex justify-center">
                                <a x-show="canEditAccount(r)" :href="editUrl(r)"
                                    class="inline-flex h-9 items-center justify-center whitespace-nowrap rounded-xl border border-line bg-surface px-4 text-caption font-medium text-ink transition-all duration-200 hover:bg-surface-subtle active:scale-95"
                                    x-text="accountLabel(r)"></a>
                                <span x-show="!canEditAccount(r)" class="text-ink-soft">—</span>
                            </span>
                        </div>
                    </template>
                </div>
            </div>

            <x-ui.pagination meta="meta" label="refund" />
        </div>

        {{-- Kosong: belum pernah mengajukan refund (pola sama dengan My Events) --}}
        <template x-if="isEmptyAll">
            <div class="flex flex-col gap-8">
                <div class="flex flex-col items-center gap-4 rounded-panel border border-line bg-surface p-10 text-center">
                    <x-runner.icon name="magnifying-glass" class="size-9!" />
                    <p class="text-title font-bold">Belum ada refund request</p>
                    <p class="max-w-150 text-body-sm text-ink-soft">Pengajuan refund kamu akan muncul di sini.</p>
                </div>
            </div>
        </template>

        {{-- Kosong: tidak ada yang cocok dengan pencarian/filter --}}
        <template x-if="isEmptyFiltered">
            <div class="flex flex-col items-center gap-4 rounded-panel border border-line bg-surface p-10 text-center">
                <x-runner.icon name="magnifying-glass" class="size-9!" />
                <p class="text-title font-bold">Refund tidak ditemukan</p>
                <p class="max-w-150 text-body-sm text-ink-soft">Ubah kata kunci atau pilih status lain.</p>
            </div>
        </template>
    </div>
@endsection