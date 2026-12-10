@extends('layouts.admin')

@section('title', 'Event Management')

@section('content')
    {{-- $access: lead (tambah/edit/hapus) | view (hanya lihat) | view_edit (lihat + edit, tanpa tambah/hapus) --}}
    @php
        $access = $access ?? 'lead';
        $isLead = $access === 'lead';
        $canEdit = in_array($access, ['lead', 'view_edit'], true);
        $subtitles = [
            'lead' => 'Informasi mengenai event dan peserta yang mendaftar.',
            'view' => 'Informasi mengenai event dan peserta yang mendaftar.',
            'view_edit' => 'Informasi mengenai event dan peserta yang mendaftar.',
        ];
        $subtitle = $subtitles[$access] ?? $subtitles['lead'];
        $emptySubtitle = $isLead ? 'Akses Lead · Mulai membuat event pertamamu.' : $subtitle;
        $editBase = $isLead ? url('/'.request()->segment(1).'/events') : url('/'.request()->segment(1).'/events/access/view-edit');
    @endphp

    <div
        class="flex flex-col gap-8"
        x-data="adminEvents({
            editBase: @js($editBase),
            runnersBase: @js(url('/'.request()->segment(1).'/events')),
            galleryBase: @js(url('/'.request()->segment(1).'/events')),
            fallbackImage: @js(asset('images/events/bali-trail-run.jpg')),
        })"
        @page-change.window="load($event.detail)"
        @change.window="applyFilters()"
        @input.debounce.500ms="applyFilters()"
    >
        <p class="text-caption text-ink-soft">{{ request()->is('superadmin*') ? 'Superadmin' : 'Admin' }} / Event Management</p>

        <div class="flex flex-col gap-2">
            <h1 class="text-heading font-bold">Event Management</h1>
            <p class="text-body text-ink-soft" x-text="events.length ? @js($subtitle) : @js($emptySubtitle)"></p>
        </div>

        <div class="grid gap-6 md:grid-cols-[1fr_364px]">
            <x-ui.input label="Cari event" name="search" placeholder="Nama event" x-model="filters.search" />
            <x-ui.select
                label="Status"
                name="status"
                x-model="filters.status"
                :options="['' => 'Semua status', 'published' => 'Published', 'draft' => 'Draft', 'cancelled' => 'Cancelled', 'completed' => 'Selesai']"
            />
        </div>

        <template x-if="events.length">
            <div class="flex flex-col gap-8">

                

                <div
                    class="flex flex-col gap-6 transition-opacity duration-200 ease-out"
                    :class="loading ? 'opacity-50' : 'opacity-100'"
                    :aria-busy="loading"
                >
                    <template x-for="e in events" :key="e.id">
                        <article class="flex flex-col gap-6 rounded-panel border border-line bg-surface p-6 md:flex-row md:items-start">
                            <img :src="e.image" alt="" class="h-38 w-full rounded-sm object-cover md:w-60 md:shrink-0">
                            <div class="flex flex-1 flex-col items-start gap-3">
                                <span class="inline-flex h-7 min-w-30 items-center justify-center rounded-full px-2 text-caption"
                                    :class="statusClass(e.status)"
                                    x-text="statusLabel(e.status)"></span>
                                <h3 class="text-title font-bold" x-text="e.name"></h3>
                                <p class="text-body-sm text-ink-soft" x-text="e.date + ' · ' + e.location"></p>
                                <p class="text-label font-medium text-accent" x-text="e.categories.join(' · ')"></p>
                                <p x-cloak x-show="e.permissionLabel" class="text-caption text-ink-soft">Akses: <span class="font-medium text-ink" x-text="e.permissionLabel"></span></p>
                            </div>
                            <div class="flex w-full flex-col gap-3 md:w-56">
                                <x-ui.button href="#" x-bind:href="runnersUrl(e)" class="w-full">Lihat pelari</x-ui.button>
                                @if ($canEdit)
                                    <x-ui.button href="#" x-bind:href="galleryUrl(e)" x-show="e.status === 'completed' && e.canEdit" variant="secondary" class="w-full">Kelola galeri</x-ui.button>
                                    <x-ui.button href="#" x-bind:href="editBase + '/' + e.slug + '/edit'" x-show="e.canEdit" variant="secondary" class="w-full">Edit event</x-ui.button>
                                    <x-ui.button
                                        type="button"
                                        x-show="canManageRaceResult(e)"
                                        x-bind:disabled="!isRaceResultEnabled(e)"
                                        x-bind:title="isRaceResultEnabled(e) ? '' : 'Race result baru tersedia setelah event selesai'"
                                        @click="openRaceResult(e)"
                                        variant="secondary"
                                        class="w-full"
                                    >
                                        <span x-text="e.status === 'completed' ? 'Perbarui race result' : 'Race result'"></span>
                                    </x-ui.button>
                                @endif
                            </div>
                        </article>
                    </template>

                    <p x-cloak x-show="!events.length" class="rounded-panel border border-line bg-surface p-8 text-center text-body text-ink-soft">Tidak ada event yang cocok dengan pencarianmu.</p>
                    <x-ui.button
                        x-show="$store.user?.isOrganizer || $store.user?.role === 'superadmin'"
                        :href="url('/'.request()->segment(1).'/events/create')"
                        class="w-full"
                    >
                        <x-ui.icon name="plus" class="size-5" />Tambah event
                    </x-ui.button>
                </div>

                <x-ui.pagination meta="meta" label="event" />
            </div>
        </template>

        <div
            x-cloak
            x-show="!loading && !events.length && !error && !hasActiveFilters"
            class="flex min-h-96 flex-col items-center justify-center gap-4 rounded-panel border border-line bg-surface px-12 py-16 text-center"
        >
            <h2 class="max-w-150 text-heading font-bold">Belum ada event</h2>
            <p class="max-w-150 text-body text-ink-soft">{{ $isLead ? 'Event yang kamu buat akan muncul di sini.' : 'Event yang ditugaskan kepadamu akan muncul di sini.' }}</p>
            <x-ui.button
                x-show="$store.user?.isOrganizer || $store.user?.role === 'superadmin'"
                :href="url('/'.request()->segment(1).'/events/create')"
                class="w-full sm:w-56"
            >
                <x-ui.icon name="plus" class="size-5" />Tambah event
            </x-ui.button>
        </div>

        <div x-cloak x-show="!loading && !events.length && !error && hasActiveFilters" class="flex flex-col items-center gap-3 py-12 text-center">
            <h2 class="text-heading font-bold">Event tidak ditemukan</h2>
            <p class="text-body text-ink-soft">Tidak ada event yang sesuai dengan pencarian atau filter yang dipilih.</p>
            <button
                type="button"
                class="font-medium text-accent underline underline-offset-4 transition-colors hover:text-brand-hover"
                @click="resetFilters()"
            >
                Reset filter
            </button>
        </div>

        <div x-cloak x-show="error" class="flex flex-col items-center gap-3 rounded-panel border border-line bg-surface p-8 text-center">
            <p class="text-body-sm text-error-text" x-text="error"></p>
            <button type="button" class="font-medium text-accent underline underline-offset-4" @click="retry()">Coba lagi</button>
        </div>

        @if ($canEdit)
            {{-- Modal upload / perbarui race result: pilih file, preview, lalu simpan + tandai event selesai. --}}
            <div x-cloak x-show="raceResult.open && !raceResult.done"
                class="fixed inset-0 z-60 flex items-center justify-center overflow-y-auto p-4"
                role="dialog" aria-modal="true" aria-labelledby="race-result-title"
                @keydown.escape.window="closeRaceResult()">
                <div class="fixed inset-0 bg-inverse/50" @click="closeRaceResult()"></div>

                <div class="relative my-auto flex w-full max-w-140 flex-col gap-4 rounded-panel border border-line bg-surface p-6 sm:p-8"
                    x-transition:enter="transition ease-out duration-150" x-transition:enter-start="scale-95 opacity-0" x-transition:enter-end="scale-100 opacity-100">
                    <h2 id="race-result-title" class="text-title font-bold text-ink" x-text="raceResultIsUpdate ? 'Perbarui Race Result' : 'Upload Race Result'"></h2>
                    <p class="text-body-sm text-ink-soft"
                        x-text="raceResultIsUpdate
                            ? 'Unggah ulang file untuk menimpa race result yang sudah tersimpan. Peringkat dihitung ulang otomatis.'
                            : 'Unggah hasil lomba sebelum menandai event sebagai selesai.'"></p>

                    <div class="flex flex-col gap-3 rounded-xl border border-line bg-surface-subtle p-4">
                        <p class="text-label font-medium text-ink">File Race Result</p>
                        <p class="text-caption text-ink-soft">
                            Format Excel (.xlsx) atau CSV. Isi kolom status dan finish_time (HH:MM:SS) pada template.
                            <a :href="raceResultTemplateUrl" download class="font-medium text-accent underline underline-offset-2">Unduh template</a>
                        </p>
                        <input type="file" x-ref="raceResultInput" accept=".xlsx,.csv" class="hidden" @change.stop="chooseRaceResultFile($event)" @input.stop>
                        <x-ui.button type="button" variant="secondary" size="cta" class="w-full" @click="$refs.raceResultInput.click()" x-bind:disabled="raceResult.previewing || raceResult.submitting">
                            <span class="truncate" x-text="raceResult.file ? raceResult.file.name + ' · Ganti file' : 'Pilih file race result'"></span>
                        </x-ui.button>

                        <p x-cloak x-show="raceResult.previewing" class="text-caption text-ink-soft" role="status">Memeriksa file…</p>
                        <p x-cloak x-show="raceResult.error" x-text="raceResult.error" role="alert" class="rounded-control bg-error-bg px-3 py-2 text-caption text-error-text"></p>

                        {{-- Hasil pemeriksaan: valid --}}
                        <div x-cloak x-show="raceResult.preview?.valid" class="flex flex-col gap-2 text-caption text-ink">
                            <p class="font-medium">
                                <span x-text="raceResult.preview?.summary.valid"></span> peserta siap disimpan:
                                <span x-text="raceResult.preview?.summary.finished"></span> finisher,
                                <span x-text="raceResult.preview?.summary.dnf"></span> DNF,
                                <span x-text="raceResult.preview?.summary.dns"></span> DNS,
                                <span x-text="raceResult.preview?.summary.dsq"></span> DSQ.
                            </p>
                            <p x-cloak x-show="raceResult.preview?.summary.skipped > 0" class="text-ink-soft">
                                <span x-text="raceResult.preview?.summary.skipped"></span> baris belum diisi dan dilewati.
                            </p>
                            <ul class="flex max-h-40 flex-col gap-1 overflow-y-auto text-ink-soft">
                                <template x-for="p in raceResult.preview?.preview ?? []" :key="p.row">
                                    <li x-text="`${p.bib ?? '-'} · ${p.name ?? '-'} · ${p.category ?? '-'} · ${p.status}${p.finish_time ? ' · ' + p.finish_time : ''}`"></li>
                                </template>
                            </ul>
                        </div>

                        {{-- Hasil pemeriksaan: ada kesalahan --}}
                        <div x-cloak x-show="raceResult.preview && !raceResult.preview.valid" class="flex flex-col gap-2" role="alert">
                            <p class="text-caption font-medium text-error-text">
                                Ditemukan <span x-text="raceResult.preview?.error_count"></span> kesalahan. Perbaiki file lalu pilih ulang.
                            </p>
                            <ul class="flex max-h-48 flex-col gap-1 overflow-y-auto text-caption text-error-text">
                                <template x-for="(err, i) in raceResult.preview?.errors ?? []" :key="i">
                                    <li x-text="`Baris ${err.row} (${err.column}): ${err.message}`"></li>
                                </template>
                            </ul>
                        </div>
                    </div>

                    <div class="flex items-start gap-3">
                        <x-ui.button type="button" variant="link" size="cta" class="flex-1" @click="closeRaceResult()" x-bind:disabled="raceResult.submitting">Batal</x-ui.button>
                        <x-ui.button type="button" variant="tonal" size="cta" class="flex-1" x-show="!canSubmitRaceResult" disabled>
                            <span x-text="raceResultIsUpdate ? 'Simpan Perubahan' : 'Finish Event'"></span>
                        </x-ui.button>
                        <x-ui.button type="button" variant="primary" size="cta" class="flex-1" x-cloak x-show="canSubmitRaceResult" @click="submitRaceResult()">
                            <span x-text="raceResultIsUpdate ? 'Simpan Perubahan' : 'Finish Event'"></span>
                        </x-ui.button>
                    </div>
                </div>
            </div>

            {{-- Modal sukses --}}
            <div x-cloak x-show="raceResult.open && raceResult.done"
                class="fixed inset-0 z-60 flex items-center justify-center overflow-y-auto p-4"
                role="dialog" aria-modal="true" aria-labelledby="race-result-done-title"
                @keydown.escape.window="raceResult.open = false">
                <div class="fixed inset-0 bg-inverse/50" @click="raceResult.open = false"></div>

                <div class="relative my-auto flex w-full max-w-140 flex-col gap-4 rounded-panel border border-line bg-surface p-6 sm:p-8">
                    <h2 id="race-result-done-title" class="text-title font-bold text-ink" x-text="raceResultIsUpdate ? 'Race result diperbarui' : 'Event selesai'"></h2>
                    <p class="text-body-sm text-ink-soft"
                        x-text="raceResultIsUpdate
                            ? 'Race result terbaru tersimpan dan peringkat dihitung ulang.'
                            : 'Race result tersimpan dan status event diperbarui menjadi Selesai.'"></p>
                    <x-ui.button type="button" variant="primary" size="cta" class="w-full" @click="raceResult.open = false">Tutup</x-ui.button>
                </div>
            </div>
        @endif
    </div>
@endsection
