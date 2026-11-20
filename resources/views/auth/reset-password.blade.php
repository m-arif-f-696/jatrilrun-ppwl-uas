@extends('layouts.auth')

@section('title', 'Reset password — Jatrilrun')

@section('form')
<div x-data="resetPassword" class="flex flex-col gap-6">
    <x-auth.header title="Buat password baru." subtitle="Masukkan password baru untuk akunmu." />

    {{-- Berhasil --}}
    <div x-cloak x-show="done" class="flex flex-col gap-6">
        <p role="status" class="rounded-control bg-success-bg px-4 py-3 text-body-sm text-on-solid">
            Password berhasil diubah. Silakan masuk dengan password barumu.
        </p>
        <x-ui.button :href="url('/login')" class="w-full">Masuk</x-ui.button>
    </div>

    {{-- Form --}}
    <form x-show="!done" @submit.prevent="submit" novalidate class="flex flex-col gap-6">
        <x-ui.alert message="message" />

        <p x-cloak x-show="email" x-text="'Akun: ' + email" class="text-body-sm text-ink-soft"></p>

        <x-ui.input label="Password baru" name="password" type="password"
            autocomplete="new-password" x-model="form.password" error="errors.password" />

        <x-ui.input label="Konfirmasi password baru" name="password_confirmation" type="password"
            autocomplete="new-password" x-model="form.password_confirmation" error="errors.password_confirmation" />

        <x-ui.button type="submit" class="w-full" x-bind:disabled="loading">
            <span x-show="!loading">Simpan password baru</span>
            <span x-cloak x-show="loading">Memproses…</span>
        </x-ui.button>

        <x-auth.switch text="Ingat password kamu?" :href="url('/login')">Masuk</x-auth.switch>
    </form>
</div>
@endsection
