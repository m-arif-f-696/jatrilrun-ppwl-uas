@extends('layouts.guest')

@section('content')
    <div class="flex min-h-[calc(100svh-var(--size-navbar))] flex-col lg:flex-row">

        {{-- Brand story (desktop saja, tetap menempel saat form di-scroll) --}}
        <section
            class="relative hidden flex-col justify-end overflow-hidden bg-inverse p-16 text-inverse-ink lg:sticky lg:top-(--size-navbar) lg:flex lg:h-[calc(100svh-var(--size-navbar))] lg:w-5/12 lg:self-start">
            <img src="{{ asset('images/auth-bg.jpg') }}" alt="" class="absolute inset-0 size-full object-cover">
            <div class="absolute inset-0 bg-black/50"></div>

            <div class="relative flex max-w-[472px] flex-col gap-6">
                <p class="text-label font-medium">YOUR NEXT STARTING LINE</p>
                <p class="text-display font-bold">Satu akun.<br>Banyak cerita lari.</p>
                <p class="text-body">Kelola registrasi, pantau status, dan siapkan tiketmu dari satu tempat.</p>
            </div>
        </section>

        {{-- Form --}}
        <section class="flex flex-1 justify-center bg-surface p-6 lg:p-16">
            <div class="w-full max-w-[520px]">
                @yield('form')
            </div>
        </section>
    </div>
@endsection
