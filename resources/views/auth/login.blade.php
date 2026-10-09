@extends('layouts.auth')

@section('title', 'Masuk — Jatrilrun')

@section('form')
<form x-data="loginForm" @submit.prevent="submit" novalidate class="flex flex-col gap-6">
    <x-auth.header title="Selamat datang kembali." subtitle="Masuk untuk melanjutkan perjalanan larimu." />

    <x-ui.alert message="message" />

    <x-ui.input label="Email" name="email" type="email" placeholder="nama@email.com"
        autocomplete="email" x-model="form.email" error="errors.email" />

    <x-ui.input label="Password" name="password" type="password"
        autocomplete="current-password" x-model="form.password" error="errors.password" />

    <div class="flex items-center justify-between">
        <x-ui.checkbox label="Ingat saya" name="remember" x-model="form.remember" />
        <x-ui.link-pill :href="url('/forgot-password')">Lupa password?</x-ui.link-pill>
    </div>

    <x-ui.button type="submit" class="w-full" x-bind:disabled="loading">
        <span x-show="!loading">Masuk</span>
        <span x-cloak x-show="loading">Memproses…</span>
    </x-ui.button>

    <hr class="border-line">

    <x-ui.button variant="secondary" :href="url('/api/auth/google')" class="w-full">Lanjutkan dengan Google</x-ui.button>

    <x-auth.switch text="Belum punya akun?" :href="url('/register')">Daftar sekarang</x-auth.switch>
</form>
@endsection
