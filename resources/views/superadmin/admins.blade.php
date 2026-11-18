@extends('layouts.admin')

@section('title', 'Admin Management')

@section('content')
    <div class="flex flex-col gap-8" x-data="adminList()" @page-change.window="load($event.detail)"
        @input.debounce.500ms="applyFilters()">
        <p class="text-caption text-ink-soft">Superadmin / Admin Management</p>

        <div class="flex flex-col gap-2">
            <h1 class="text-heading font-bold">Admin Management</h1>
            <p class="text-body text-ink-soft">Kelola akun operasional, event yang ditugaskan, serta hak akses.</p>
        </div>

        <div class="flex flex-col gap-6 md:flex-row md:items-end">
            <div class="min-w-0 flex-1">
                <x-ui.input label="Cari admin" name="search" placeholder="Nama atau email" x-model="filters.search" />
            </div>
            <x-runner.button :href="url('/superadmin/admins/create')" class="w-full md:w-70">Tambah admin</x-runner.button>
        </div>

        <div class="w-full max-w-full overflow-x-auto rounded-2xl border border-line bg-surface shadow-xs transition-opacity duration-200"
            :class="loading ? 'opacity-60' : 'opacity-100'">
            <div class="min-w-160">
                <div class="grid h-12 grid-cols-[1.5fr_2fr_1fr] items-center px-6 text-center text-caption text-ink-soft bg-surface-subtle">
                    <span class="text-left">Nama</span>
                    <span>Email</span>
                    <span>Aksi</span>
                </div>

                <template x-for="a in admins" :key="a.id">
                    <div class="grid min-h-18 grid-cols-[1.5fr_2fr_1fr] items-center border-t border-line px-6 py-3 text-center text-body-sm hover:bg-surface-subtle/50">
                        <span class="text-left font-medium text-ink" x-text="a.name"></span>
                        <span class="text-ink" x-text="a.email"></span>
                        <span class="flex justify-center">
                            <a :href="'{{ url('/superadmin/admins') }}/' + a.id + '/detail'"
                                class="inline-flex h-9 items-center rounded-xl border border-line bg-surface px-4 text-caption font-medium text-ink transition-all duration-200 hover:bg-surface-subtle active:scale-95">Tinjau</a>
                        </span>
                    </div>
                </template>

                <p x-cloak x-show="error" class="p-8 text-center text-body-sm text-error-text" x-text="error"></p>
                <p x-cloak x-show="!loading && !error && !admins.length" class="p-8 text-center text-body-sm text-ink-soft"
                    x-text="filters.search ? 'Admin tidak ditemukan.' : 'Belum ada admin.'"></p>
            </div>
        </div>

        <x-ui.pagination meta="meta" label="admin" />
    </div>
@endsection
