<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', request()->is('superadmin*') ? 'Superadmin Space' : 'Admin Space') — Jatrilrun</title>
    <meta name="theme-color" content="#111827">
    <link rel="manifest" href="{{ asset('site.webmanifest') }}">
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('favicon-16x16.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:opsz,wght@9..40,600&family=Plus+Jakarta+Sans:wght@400;500;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    {{-- <script>
        document.addEventListener('alpine:init', () => {
            Alpine.store('user', {
                name: '',
                get firstName() { return this.name.split(' ')[0] || ''; },
                get initials() {
                    return this.name.split(' ').filter(Boolean).slice(0, 2).map(w => w[0].toUpperCase()).join('');
                },
                async load() {
                    try {
                        const { data } = await window.axios.get('/api/auth/session');
                        console.log('Session data:', data); // Debugging: log the session data
                        const u = data.user ?? data.data?.user ?? data.data ?? data;
                        this.name = u.name ?? u.full_name ?? '';
                    } catch (e) {
                        if (e.response?.status === 401) return void (window.location.href = '/login');
                        // Sesi tidak bisa dibaca (bukan 401): pakai nama dummy agar avatar tidak kosong.
                        this.name = window.RunnerData?.profile?.name ?? '';
                    }
                },
            });
            Alpine.store('user').load();
        });
    </script> --}}
</head>
<body class="min-h-screen bg-surface-subtle text-ink overflow-x-hidden" x-data="{ sidebar: false }" @keydown.escape.window="sidebar = false">
    <x-admin.navbar />

    <div class="flex">
        <div x-show="sidebar" x-cloak @click="sidebar = false" class="fixed inset-0 z-40 bg-inverse/50 lg:hidden"></div>
        <x-admin.sidebar />

        <main class="min-w-0 flex-1 p-4 sm:p-6 lg:p-10">
            @yield('content')
        </main>
    </div>

    @include('admin.partials.store')
    @stack('scripts')
</body>
</html>