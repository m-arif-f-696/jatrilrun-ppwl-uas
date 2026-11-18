@extends('layouts.admin')

@section('title', 'Organizer Management')

@section('content')
    <div class="flex flex-col gap-8" x-data="organizerList()" @page-change.window="load($event.detail)"
        @input.debounce.500ms="applyFilters()">
        <p class="text-caption text-ink-soft">Superadmin / Organizer</p>

        <div class="flex flex-col gap-2">
            <h1 class="text-heading font-bold">Organizer Management</h1>
            <p class="text-body text-ink-soft">Lihat penyelenggara, admin, dan event yang mereka kelola.</p>
        </div>

        <div class="flex flex-col gap-6 md:flex-row md:items-end">
            <div class="min-w-0 flex-1">
                <x-ui.input label="Cari organizer" name="search" placeholder="Nama penyelenggara atau email" x-model="filters.search" />
            </div>
            <x-runner.button :href="url('/superadmin/organizers/create')" class="w-full md:w-70">Tambah organizer</x-runner.button>
        </div>

        <div class="w-full max-w-full overflow-x-auto rounded-2xl border border-line bg-surface shadow-xs transition-opacity duration-200"
            :class="loading ? 'opacity-60' : 'opacity-100'">
            <div class="min-w-240">
                <div class="grid h-12 grid-cols-[1.4fr_1.6fr_1.2fr_0.6fr_0.6fr_0.8fr] items-center px-6 text-center text-caption text-ink-soft">
                    <span class="text-left">Penyelenggara</span>
                    <span>Email</span>
                    <span>Telepon</span>
                    <span>Admin</span>
                    <span>Event</span>
                    <span>Aksi</span>
                </div>
                <template x-for="o in organizers" :key="o.id">
                    <div class="grid min-h-18 grid-cols-[1.4fr_1.6fr_1.2fr_0.6fr_0.6fr_0.8fr] items-center border-t border-line px-6 py-3 text-center text-body-sm hover:bg-surface-subtle/50">
                        <span class="text-left font-medium text-ink" x-text="o.name"></span>
                        <span class="text-ink" x-text="o.email || '—'"></span>
                        <span class="text-ink" x-text="o.phone_number || '—'"></span>
                        <span class="text-ink" x-text="o.admins_count ?? 0"></span>
                        <span class="text-ink" x-text="o.events_count ?? 0"></span>
                        <span class="flex justify-center">
                            <a :href="'{{ url('/superadmin/organizers') }}/' + o.id"
                                class="inline-flex h-9 items-center rounded-xl border border-line bg-surface px-4 text-caption font-medium text-ink transition-all duration-200 hover:bg-surface-subtle active:scale-95">Detail</a>
                        </span>
                    </div>
                </template>
                <p x-cloak x-show="error" class="p-8 text-center text-body-sm text-error-text" x-text="error"></p>
                <p x-cloak x-show="!loading && !error && !organizers.length" class="p-8 text-center text-body-sm text-ink-soft"
                    x-text="filters.search ? 'Organizer tidak ditemukan.' : 'Belum ada organizer.'"></p>
            </div>
        </div>

        <x-ui.pagination meta="meta" label="organizer" />
    </div>
@endsection
