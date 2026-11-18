@extends('layouts.admin')

@section('title', 'Tambah Admin')

@section('content')
    <div class="flex flex-col gap-8">
        <p class="text-caption text-ink-soft">Superadmin / Admin Management</p>
        <div class="flex flex-col gap-2">
            <h1 class="text-heading font-bold">Tambah Admin</h1>
            <p class="text-body text-ink-soft">Buat akun admin. Event dan organizer bisa ditambahkan di halaman detail setelah akun dibuat.</p>
        </div>

        <form class="flex w-full flex-col gap-6 rounded-panel border border-line bg-surface p-6 lg:w-170"
            x-data="adminCreate(@js(url('/superadmin/admins')))" @submit.prevent="submit()" novalidate>
            <x-ui.input label="Nama lengkap" name="name" placeholder="Nama admin" x-model="form.name" error="errors.name" />
            <x-ui.input label="Email" name="email" type="email" placeholder="nama@jatrilrun.com" x-model="form.email" error="errors.email" />
            <x-ui.input label="Password" name="password" type="password" placeholder="Minimal 8 karakter" x-model="form.password" error="errors.password" />

            <p x-cloak x-show="errors.form" x-text="errors.form" role="alert" class="rounded-control bg-error-bg px-4 py-3 text-body-sm text-error-text"></p>

            <div class="flex flex-wrap gap-4">
                <x-runner.button type="submit" class="w-full sm:w-58" x-bind:disabled="isSubmitting">
                    <span x-text="isSubmitting ? 'Menyimpan…' : 'Simpan admin'">Simpan admin</span>
                </x-runner.button>
                <x-runner.button :href="url('/superadmin/admins')" variant="secondary" class="w-full sm:w-40">Batal</x-runner.button>
            </div>
        </form>
    </div>
@endsection
