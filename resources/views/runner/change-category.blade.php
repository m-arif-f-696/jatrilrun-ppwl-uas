@extends('layouts.runner')

@section('title', 'Change Category')

@section('content')
    <div class="flex flex-col gap-8" x-data="runnerChangeCategories"
        @page-change.window="load($event.detail)"
        @input.debounce.500ms="apply()">
        <p class="text-caption text-ink-soft">Runner / Change Category</p>

        <div class="flex flex-wrap items-end justify-between gap-4">
            <div class="flex flex-col gap-2">
                <h1 class="text-heading font-bold">Change Category</h1>
                <p class="text-body text-ink-soft">Lihat status dan riwayat permintaan perubahan kategori.</p>
            </div>
            <x-runner.button :href="route('runner.change-category.create')" class="w-full sm:w-56">Ajukan perubahan</x-runner.button>
        </div>

        <div class="flex flex-wrap gap-2" role="tablist" aria-label="Status permintaan perubahan kategori">
            <template x-for="tab in tabs" :key="tab.key">
                <button type="button" role="tab" @click="setStatus(tab.key)"
                    :aria-selected="filters.status === tab.key"
                    :class="filters.status === tab.key ? 'text-accent' : 'text-ink'"
                    class="h-11 rounded-full bg-surface px-4 text-label font-medium transition-colors duration-150 ease-out hover:bg-surface-subtle hover:text-accent active:bg-brand-soft active:duration-100"
                    x-text="tab.label"></button>
            </template>
        </div>

        <x-ui.input label="Cari permintaan" name="search" placeholder="Nama event" x-model="filters.search" />

        <p x-show="loading" class="text-body text-ink-soft">Memuat permintaan perubahan kategori…</p>
        <p x-cloak x-show="error" role="alert" class="text-body-sm text-error-text" x-text="error"></p>

        <div x-cloak x-show="items.length" class="flex flex-col gap-6">
            <div class="w-full max-w-full overflow-x-auto rounded-2xl border border-line bg-surface shadow-xs transition-opacity duration-200"
                :class="loading ? 'opacity-60' : 'opacity-100'">
                <div class="min-w-180">
                    <div class="grid h-12 grid-cols-[1.4fr_0.8fr_1.5fr_1fr_1fr_0.9fr] items-center bg-surface-subtle px-6 text-center text-caption text-ink-soft">
                        <span class="text-left">Event</span>
                        <span>Jenis</span>
                        <span>Kategori</span>
                        <span>Selisih biaya</span>
                        <span>Diajukan</span>
                        <span>Status</span>
                    </div>

                    <template x-for="request in items" :key="request.id">
                        <div class="grid min-h-18 grid-cols-[1.4fr_0.8fr_1.5fr_1fr_1fr_0.9fr] items-center border-t border-line px-6 py-3 text-center text-body-sm transition-colors duration-200 hover:bg-surface-subtle/50">
                            <span class="min-w-0 truncate px-1 text-left font-medium text-ink"
                                :title="request.event_name"
                                x-text="request.event_name || '—'"></span>
                            <span class="px-1 text-ink" x-text="typeLabel(request)"></span>
                            <span class="min-w-0 truncate px-1 text-ink"
                                :title="categories(request)"
                                x-text="categories(request)"></span>
                            <span class="px-1 tabular-nums text-ink" x-text="amount(request)"></span>
                            <span class="px-1 text-ink" x-text="requestedAt(request)"></span>
                            <span class="flex justify-center">
                                <span class="inline-flex h-7 items-center justify-center whitespace-nowrap rounded-full px-3 text-caption font-medium"
                                    :class="badge(request).cls"
                                    x-text="badge(request).label"></span>
                            </span>
                        </div>
                    </template>
                </div>
            </div>

            <x-ui.pagination meta="meta" label="permintaan" />
        </div>

        <template x-if="isEmptyAll">
            <div class="flex flex-col items-center gap-4 rounded-panel border border-line bg-surface p-10 text-center">
                <x-runner.icon name="magnifying-glass" class="size-9!" />
                <p class="text-title font-bold">Belum ada permintaan perubahan kategori</p>
                <p class="max-w-150 text-body-sm text-ink-soft">Permintaan yang kamu ajukan akan muncul di sini.</p>
                <x-runner.button :href="route('runner.change-category.create')" class="w-full sm:w-70">Ajukan perubahan kategori</x-runner.button>
            </div>
        </template>

        <template x-if="isEmptyFiltered">
            <div class="flex flex-col items-center gap-4 rounded-panel border border-line bg-surface p-10 text-center">
                <x-runner.icon name="magnifying-glass" class="size-9!" />
                <p class="text-title font-bold">Permintaan tidak ditemukan</p>
                <p class="max-w-150 text-body-sm text-ink-soft">Ubah kata kunci atau pilih status lain.</p>
            </div>
        </template>
    </div>
@endsection
