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
        <x-ui.link-pill @click="$dispatch('open-forgot-password', { email: form.email })" aria-haspopup="dialog">Lupa password?</x-ui.link-pill>
    </div>

    <x-ui.button type="submit" class="w-full" x-bind:disabled="loading">
        <span x-show="!loading">Masuk</span>
        <span x-cloak x-show="loading">Memproses…</span>
    </x-ui.button>

    <hr class="border-line">

    @session('error')
        <p role="alert" class="rounded-control bg-error-bg px-4 py-3 text-body-sm text-error-text">{{ $value }}</p>
    @endsession

    <x-ui.button variant="secondary" :href="url('/api/auth/google')" class="w-full">Lanjutkan dengan Google</x-ui.button>

    <x-auth.switch text="Belum punya akun?" :href="url('/register')">Daftar sekarang</x-auth.switch>
</form>

{{-- Modal Lupa password (Figma 90:10971). Dibuka lewat event `open-forgot-password` dari tautan di atas. --}}
<div x-data="forgotPassword" x-cloak x-show="open"
    @open-forgot-password.window="show($event.detail?.email)"
    @keydown.escape.window="close()"
    class="fixed inset-0 z-50 flex items-center justify-center bg-inverse/50 p-4">
    <div x-show="open" @click.outside="close()" role="dialog" aria-modal="true" aria-labelledby="forgot-title"
        class="flex max-h-full w-full max-w-[560px] flex-col gap-6 overflow-y-auto rounded-panel border border-line bg-surface p-8">
        <x-ui.icon name="envelope-simple" class="size-8 text-ink" />

        <div class="flex flex-col gap-4">
            <h2 id="forgot-title" class="text-section font-bold text-ink">Lupa password?</h2>
            <p class="text-body-sm text-ink-soft">Masukkan email akunmu. Kami akan mengirim tautan untuk membuat password baru.</p>
        </div>

        <form @submit.prevent="submit" novalidate class="flex flex-col gap-6">
            <x-ui.alert message="message" />
            <p x-cloak x-show="sent" x-text="sent" role="status"
                class="rounded-control bg-success-bg px-4 py-3 text-body-sm text-on-solid"></p>

            <x-ui.input label="Email" name="forgot_email" type="email" placeholder="nama@email.com"
                autocomplete="email" x-ref="email" x-model="email" error="error" />

            <x-ui.button type="submit" class="w-full" x-bind:disabled="loading">
                <span x-show="!loading">Kirim tautan reset</span>
                <span x-cloak x-show="loading">Mengirim…</span>
            </x-ui.button>
        </form>

        <x-ui.button variant="link" size="sm" class="self-start px-0!" @click="close()">Batal</x-ui.button>
    </div>
</div>

@if (session('verification_modal'))
    @php $verificationModal = session('verification_modal'); @endphp
    <div x-data="{ open: true }">
        <x-ui.confirm-modal
            show="open"
            :title="$verificationModal['title']"
            :description="$verificationModal['message']"
            :variant="$verificationModal['variant'] ?? 'primary'"
            :icon="($verificationModal['variant'] ?? 'primary') === 'danger' ? 'x-circle' : 'check-circle'"
            confirm-label="Mengerti"
            cancel-label=""
            on-confirm="open = false"
        />
    </div>
@endif
@endsection
