@extends('layouts.auth')

@section('title', 'Daftar — Jatrilrun')

@section('form')
<form x-data="registerForm" @submit.prevent="submit" novalidate class="flex flex-col gap-6">
    <x-auth.header title="Mulai cerita larimu." subtitle="Buat akun runner, lalu lengkapi profil untuk mendaftar event." />

    <x-ui.alert message="message" />

    <x-ui.input label="Nama lengkap" name="name" placeholder="Nama sesuai identitas"
        autocomplete="name" x-model="form.name" error="errors.name" />

    <x-ui.input label="Email" name="email" type="email" placeholder="nama@email.com"
        autocomplete="email" x-model="form.email" error="errors.email" />

    <x-ui.input label="Password" name="password" type="password" placeholder="Buat password"
        hint="Gunakan minimal 8 karakter."
        autocomplete="new-password" x-model="form.password" error="errors.password" />

    <x-ui.input label="Konfirmasi password" name="password_confirmation" type="password" placeholder="Ulangi password"
        autocomplete="new-password" x-model="form.password_confirmation" error="errors.password_confirmation" />

    <x-ui.checkbox label="Saya menyetujui syarat dan kebijakan privasi." name="terms"
        x-model="form.terms" error="errors.terms" />

    <x-ui.button type="submit" class="w-full" x-bind:disabled="loading">
        <span x-show="!loading">Buat akun</span>
        <span x-cloak x-show="loading">Memproses…</span>
    </x-ui.button>

    <x-auth.switch text="Sudah punya akun?" :href="url('/login')">Masuk</x-auth.switch>
</form>
@endsection
