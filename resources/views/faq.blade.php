@extends('layouts.public')

@section('title', 'FAQ — Jatrilrun')

@php
    // TODO: ganti dengan jawaban resmi dari penyelenggara / backend.
    $faqs = [
        ['q' => 'Bagaimana cara mendaftar event?', 'a' => 'Pilih event dan kategori, lengkapi profil runner, lalu selesaikan pembayaran.'],
        ['q' => 'Kapan QR ticket bisa diakses?', 'a' => 'QR ticket tersedia setelah pembayaranmu terverifikasi.'],
        ['q' => 'Apakah saya bisa mengajukan refund?', 'a' => 'Ketentuan refund mengikuti pengumuman resmi penyelenggara.'],
        ['q' => 'Bagaimana cara mengganti kategori?', 'a' => 'Perubahan kategori mengikuti ketentuan dan jadwal dari penyelenggara.'],
        ['q' => 'Apa yang harus dibawa saat check-in?', 'a' => 'Bawa identitas peserta dan QR ticket dengan status terverifikasi.'],
    ];
@endphp

@section('content')
<div data-surface="light" class="bg-surface px-6 pb-20 pt-38 lg:px-20">
    <div class="mx-auto flex max-w-[1280px] flex-col gap-8">

        <p class="text-label font-medium text-accent">HERE TO HELP</p>

        <x-ui.page-header title="Jawaban sebelum garis start." subtitle="Informasi praktis untuk registrasi, pembayaran, tiket, dan perubahan kategori." />

        <div class="flex flex-col gap-4">
            @foreach ($faqs as $faq)
                <div x-data="{ open: false }" class="rounded-panel border border-line transition-colors duration-200 hover:bg-surface-subtle active:bg-brand-soft">
                    <button type="button" @click="open = !open" :aria-expanded="open" class="flex w-full items-center justify-between gap-4 px-6 py-6 text-left text-body-sm text-ink">
                        {{ $faq['q'] }}
                        <span :class="open && 'rotate-45'" class="shrink-0 text-ink-soft transition-transform duration-200">
                            <x-ui.icon name="plus" class="size-5" />
                        </span>
                    </button>

                    <p x-show="open" x-cloak class="px-6 pb-6 text-body-sm text-ink-soft">{{ $faq['a'] }}</p>
                </div>
            @endforeach
        </div>

        <section class="flex flex-col items-start gap-5 rounded-panel border border-line p-8">
            <h2 class="text-section font-bold">Sudah siap melanjutkan?</h2>
            <p class="text-body text-ink-soft">Periksa event yang tersedia atau lihat status registrasimu di dashboard.</p>

            <div class="flex flex-wrap gap-4">
                <x-ui.button size="cta" class="w-46" :href="url('/events')">Jelajahi event</x-ui.button>
                @php
                    $dashboard = auth()->check()
                        ? url(match (auth()->user()->role) { 'superadmin' => '/superadmin', 'admin' => '/admin', default => '/runner' })
                        : url('/login');
                @endphp
                <x-ui.button variant="secondary" size="cta" class="w-56" :href="$dashboard">Dashboard runner</x-ui.button>
            </div>
        </section>
    </div>
</div>
@endsection