@extends('layouts.admin')

@section('title', 'Admin Management')

@section('content')
    <div class="flex flex-col gap-8" x-data="{ q: '', admins: window.adminStore.admins(), roles: window.adminStore.roles, get filtered() { const k = this.q.trim().toLowerCase(); return this.admins.filter(a => !k || a.name.toLowerCase().includes(k) || a.email.toLowerCase().includes(k)); } }">
        <p class="text-caption text-ink-soft">Superadmin / Admin Management</p>

        <div class="flex flex-col gap-2">
            <h1 class="text-heading font-bold">Admin Management</h1>
            <p class="text-body text-ink-soft">Kelola akun operasional, event yang ditugaskan, serta hak akses.</p>
        </div>

        <div class="flex flex-col gap-6 md:flex-row md:items-end">
            <div class="min-w-0 flex-1">
                <x-ui.input label="Cari admin" name="q" placeholder="Nama atau email" x-model="q" />
            </div>
            <x-runner.button :href="url('/superadmin/admins/create')" class="w-full md:w-70">Tambah admin</x-runner.button>
        </div>

        <div class="overflow-x-auto rounded-control border border-line bg-surface">
            <div class="min-w-240">
                <div class="grid grid-cols-[120px_264px_244px_180px_160px_1fr] bg-surface-subtle text-caption text-ink-soft">
                    <p class="px-4 py-3.5">Admin</p>
                    <p class="px-4 py-3.5 text-center">Email</p>
                    <p class="px-4 py-3.5 text-center">Event ditugaskan</p>
                    <p class="px-4 py-3.5 text-center">Hak akses</p>
                    <p class="px-4 py-3.5 text-center">Status</p>
                    <p class="px-4 py-3.5 text-center">Aksi</p>
                </div>
                <template x-for="a in filtered" :key="a.id">
                    <div class="grid min-h-18 grid-cols-[120px_264px_244px_180px_160px_1fr] items-center border-t border-line text-body-sm first:border-t-0">
                        <p class="px-4 py-3" x-text="a.name"></p>
                        <p class="px-4 py-3 text-center" x-text="a.email"></p>
                        <div class="px-4 py-3 text-center"><template x-for="e in a.events" :key="e"><p x-text="e"></p></template></div>
                        <p class="px-4 py-3 text-center" x-text="roles[a.role]"></p>
                        <div class="flex justify-center px-4 py-3">
                            <span class="inline-flex h-7 items-center rounded-full px-2 text-caption"
                                :class="a.active ? 'border border-success-bg bg-success-bg text-on-solid' : 'bg-surface-subtle text-ink-soft'" x-text="a.active ? 'Active' : 'Inactive'"></span>
                        </div>
                        <div class="flex justify-center px-4 py-3">
                            <x-admin.row-link href="#" x-bind:href="'{{ url('/superadmin/admins') }}/' + a.id + '/edit'">Edit</x-admin.row-link>
                        </div>
                    </div>
                </template>
                <p x-show="!filtered.length" x-cloak class="px-4 py-6 text-center text-body-sm text-ink-soft" x-text="q.trim() ? 'Admin tidak ditemukan.' : 'Belum ada admin.'"></p>
            </div>
        </div>

        <x-runner.notice title="Berikan akses sesuai tugas">
            View: melihat. View + Edit: melihat dan mengedit. Lead: tambah dan hapus event.
        </x-runner.notice>
    </div>
@endsection
