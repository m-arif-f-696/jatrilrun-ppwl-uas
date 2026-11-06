@extends('layouts.admin')

@section('title', 'Organizer Management')

@section('content')
    {{-- DUMMY: ganti dengan data API penyelenggara saat endpoint siap. --}}
    @php
        $orgs = [
            ['id' => 1, 'name' => 'Jatrilrun', 'email' => 'info@jatrilrun.com', 'phone' => '0812 **** ****', 'admins' => 3, 'events' => 4],
            ['id' => 2, 'name' => 'Bali Trail Org', 'email' => 'contact@bto.id', 'phone' => '0813 **** ****', 'admins' => 2, 'events' => 2],
        ];
    @endphp

    <div class="flex flex-col gap-8" x-data="{ q: '', orgs: @js($orgs), get filtered() { const k = this.q.trim().toLowerCase(); return this.orgs.filter(o => !k || o.name.toLowerCase().includes(k) || o.email.toLowerCase().includes(k)); } }">
        <p class="text-caption text-ink-soft">Superadmin / Organizer</p>

        <div class="flex flex-col gap-2">
            <h1 class="text-heading font-bold">Organizer Management</h1>
            <p class="text-body text-ink-soft">Lihat penyelenggara, admin, dan event yang mereka kelola.</p>
        </div>

        <x-ui.input label="Cari organizer" name="q" placeholder="Nama penyelenggara atau email" x-model="q" />

        <div class="overflow-x-auto rounded-control border border-line bg-surface">
            <div class="min-w-240">
                <div class="grid grid-cols-[220px_264px_220px_100px_100px_1fr] bg-surface-subtle text-caption text-ink-soft">
                    <p class="px-4 py-3.5">Penyelenggara</p>
                    <p class="px-4 py-3.5 text-center">Email</p>
                    <p class="px-4 py-3.5 text-center">Telepon</p>
                    <p class="px-4 py-3.5 text-center">Admin</p>
                    <p class="px-4 py-3.5 text-center">Event</p>
                    <p class="px-4 py-3.5 text-center">Aksi</p>
                </div>
                <template x-for="o in filtered" :key="o.id">
                    <div class="grid min-h-18 grid-cols-[220px_264px_220px_100px_100px_1fr] items-center border-t border-line text-body-sm first:border-t-0">
                        <p class="px-4 py-3" x-text="o.name"></p>
                        <p class="px-4 py-3 text-center" x-text="o.email"></p>
                        <p class="px-4 py-3 text-center" x-text="o.phone"></p>
                        <p class="px-4 py-3 text-center" x-text="o.admins"></p>
                        <p class="px-4 py-3 text-center" x-text="o.events"></p>
                        <div class="flex justify-center px-4 py-3">
                            <x-admin.row-link href="#" x-bind:href="'{{ url('/superadmin/organizers') }}/' + o.id">Detail</x-admin.row-link>
                        </div>
                    </div>
                </template>
                <p x-show="!filtered.length" x-cloak class="px-4 py-6 text-center text-body-sm text-ink-soft">Organizer tidak ditemukan.</p>
            </div>
        </div>
    </div>
@endsection
