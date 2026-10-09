<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Jatrilrun')</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-screen flex flex-col overflow-hidden font-sans text-text bg-surface antialiased">

    <x-navbar.main />

    <div class="flex-1 flex overflow-hidden">

        <div class="hidden lg:block lg:w-2/5 relative">
            <img src="{{ asset('images/auth-bg.jpg') }}" alt="Jatrilrun Running Event"
                class="absolute inset-0 w-full h-full object-cover object-top">
            <div class="absolute inset-0 bg-black/50"></div>

            <div class="relative z-10 h-full flex flex-col justify-end p-12 lg:p-16 gap-6 text-white">
                <p class="text-label font-medium text-brand-light tracking-wider uppercase">YOUR NEXT STARTING LINE</p>
                <h2 class="text-display font-bold leading-tight">Satu akun.<br>Banyak cerita lari.</h2>
                <p class="text-body text-white/80">Kelola registrasi, pantau status, dan siapkan tiketmu dari satu tempat.</p>
            </div>
        </div>

        <div class="w-full lg:w-3/5 overflow-y-auto flex items-start justify-center p-8 lg:p-16 bg-surface">
            <div class="w-full max-w-[520px]">
                @yield('content')
            </div>
        </div>

    </div>

</body>
</html>