@props(['overlay' => false])

<header
    @if ($overlay)
        x-data="publicNavbar" x-init="update()" @scroll.window.passive="update()"
        :data-tone="tone" :data-bg="bg"
        data-tone="dark" data-bg="none"
        class="group/nav fixed inset-x-0 top-0 z-50 text-inverse-ink transition-colors duration-200 data-[tone=light]:text-ink data-[bg=light]:bg-surface data-[bg=inverse]:bg-inverse"
    @else
        x-data="{ scrolled: false }" @scroll.window="scrolled = window.scrollY > 8"
        :class="scrolled && 'shadow-sm'"
        data-tone="light"
        class="group/nav sticky top-0 z-50 bg-surface text-ink transition-shadow duration-200"
    @endif
>
    <nav class="mx-auto flex h-(--size-navbar) items-center gap-4 px-6 lg:px-20" aria-label="Navigasi utama">
        <a href="{{ url('/') }}" class="flex h-11 items-center md:w-64">
            <img src="{{ asset('images/logo/logo-dark.svg') }}" alt="Jatrilrun" class="h-11 w-auto group-data-[tone=dark]/nav:hidden">
            <img src="{{ asset('images/logo/logo-light.svg') }}" alt="" class="hidden h-11 w-auto group-data-[tone=dark]/nav:block">
        </a>

        <div class="hidden flex-1 items-center justify-center gap-4 md:flex">
            <x-navbar.item label="Home" :href="url('/')" :active="request()->is('/')" />
            <x-navbar.item label="Result" :href="url('/results')" :active="request()->is('results*')" />
            <x-navbar.item label="Gallery" :href="url('/gallery')" :active="request()->is('gallery*')" />
            <x-navbar.item label="Information" :items="[['Jadwal event', url('/schedule')], ['FAQ', url('/faq')]]" :active="request()->is('faq', 'schedule')" />
            <x-navbar.item label="Event" :href="url('/events')" :active="request()->is('events*')" />
            <x-navbar.item label="Contact" :href="route('contact.create')" :active="request()->is('contact')" />
        </div>

        <div class="ml-auto flex items-center justify-end gap-4 md:w-64">
            @guest
            <x-navbar.item label="Sign in" :href="url('/login')" />
            <x-ui.button variant="nav" size="sm" icon="arrow-right" :href="url('/register')">Sign up</x-ui.button>
            @endguest
            @auth
            @if (auth()->user()->role === \App\Enums\UserRole::SuperAdmin->value)
                <x-ui.button variant="nav" size="sm" icon="arrow-right" :href="url('/superadmin')">{{ auth()->user()->name }}</x-ui.button>
            @elseif (auth()->user()->role === \App\Enums\UserRole::Admin->value)
                <x-ui.button variant="nav" size="sm" icon="arrow-right" :href="url('/admin')">{{ auth()->user()->name }}</x-ui.button>
            @else
                <x-ui.button variant="nav" size="sm" icon="arrow-right" :href="url('/runner')">{{ auth()->user()->name }}</x-ui.button>
            @endif
            @endauth
        </div>
    </nav>
</header>
