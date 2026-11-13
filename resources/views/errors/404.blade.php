@extends('layouts.public')

@section('title', '404 Halaman Tidak Ditemukan — Jatrilrun')

@section('content')
    <div data-surface="light"
        class="flex min-h-screen w-full flex-col items-center justify-center bg-surface-subtle px-6 pb-20 pt-38 text-center lg:px-20">
        <div class="mx-auto flex w-full max-w-2xl flex-col items-center gap-4">
            <p class="text-8xl font-bold leading-none text-accent sm:text-8xl">
                404
            </p>

            <h1 class="text-3xl font-bold leading-tight text-ink sm:text-5xl">
                Halaman tidak ditemukan
            </h1>

            <p class="text-body text-ink-soft">
                Tautannya mungkin sudah berubah atau halaman ini sudah tidak tersedia.
            </p>
        </div>
    </div>
@endsection
