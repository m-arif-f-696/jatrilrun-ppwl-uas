@extends('layouts.public')

@section('title', '403 Dilarang — Jatrilrun')

@section('content')
    <div data-surface="light"
        class="flex min-h-screen w-full flex-col items-center justify-center bg-surface-subtle px-6 pb-20 pt-38 text-center lg:px-20">
        <div class="mx-auto flex w-full max-w-2xl flex-col items-center gap-4">
            <p class="text-8xl font-bold leading-none text-accent sm:text-8xl">
                403
            </p>

            <h1 class="text-3xl font-bold leading-tight text-ink sm:text-5xl">
                Akses ditolak
            </h1>

            <p class="text-body text-ink-soft">
                Kamu tidak punya izin untuk membuka halaman ini.
            </p>
        </div>
    </div>
@endsection
