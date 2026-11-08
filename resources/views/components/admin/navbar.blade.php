@php
    $iconBtn = 'flex size-11 items-center justify-center rounded-control text-inverse-ink transition-colors duration-200 ease-out hover:bg-inverse-soft active:bg-ink-soft active:duration-100';
@endphp

<header class="sticky top-0 z-30 flex h-(--size-navbar) bg-inverse">
    <a href="{{ url('/') }}" class="hidden w-64 shrink-0 items-center justify-center lg:flex">
        <img src="{{ asset('images/logo/logo-light.svg') }}" alt="Jatrilrun" class="h-[49px] w-[104px]">
    </a>

    <div class="flex min-w-0 flex-1 items-center gap-3 border-b border-inverse-soft px-4 sm:gap-6 lg:px-10">
        <button type="button" class="{{ $iconBtn }} lg:hidden" @click="sidebar = true" aria-label="Buka menu">
            <x-ui.icon name="list" class="size-6" />
        </button>
        <a href="{{ url('/') }}" class="lg:hidden">
            <img src="{{ asset('images/logo/logo-light.svg') }}" alt="Jatrilrun" class="h-9 w-auto">
        </a>

        <form action="{{ url('/admin/events') }}" method="GET" role="search" class="hidden h-11 w-full max-w-100 items-center gap-3 rounded-control border border-ink-soft bg-inverse-soft px-4 transition-colors duration-200 ease-out hover:border-line-strong focus-within:border-brand md:flex">
            <x-ui.icon name="magnifying-glass" class="size-5 shrink-0 text-inverse-ink" width="20" height="20" />
            <input type="search" name="q" value="{{ request('q') }}" aria-label="Cari" placeholder="Search events, runners..."
                class="w-full bg-transparent text-body-sm text-inverse-ink placeholder:text-on-dark-secondary focus:outline-none">
        </form>

        <div class="flex-1"></div>

        <div class="relative flex items-center gap-2" x-data="{ panel: null }" @click.outside="panel = null" @keydown.escape.window="panel = null">
            <button type="button" class="{{ $iconBtn }}" aria-label="Notifikasi" aria-haspopup="dialog"
                @click="panel = panel === 'notif' ? null : 'notif'" :aria-expanded="panel === 'notif'">
                <x-ui.icon name="bell" class="size-[22px]" />
            </button>
            <button type="button" disabled class="{{ $iconBtn }} hidden opacity-40 cursor-not-allowed sm:flex" aria-label="Pengaturan (Segera hadir)" title="Pengaturan (Segera hadir)">
                <x-ui.icon name="gear-six" class="size-[22px]" />
            </button>

            <button type="button" aria-label="Buka menu akun" aria-haspopup="menu"
                @click="panel = panel === 'account' ? null : 'account'" :aria-expanded="panel === 'account'"
                class="flex h-11 items-center gap-2 rounded-control px-3 text-inverse-ink transition-colors duration-200 ease-out hover:bg-inverse-soft active:bg-ink-soft active:duration-100">
                <span class="flex size-8 items-center justify-center rounded-full border border-ink-soft bg-inverse-soft text-caption" x-text="$store.user.initials"></span>
                <span class="hidden text-label font-medium sm:inline" x-text="$store.user.name"></span>
                <x-ui.icon name="caret-down" class="size-4" />
            </button>

            {{-- Modal notifikasi --}}
            <div x-show="panel === 'notif'" x-cloak x-transition.opacity.duration.150ms
                @keydown.escape.window="panel = null"
                @click.self="panel = null"
                class="fixed inset-0 z-60 flex items-center justify-center overflow-y-auto bg-inverse/50 p-4">
                <div role="dialog" aria-modal="true" aria-label="Notifikasi Admin"
                    class="flex w-full max-w-[560px] flex-col items-start gap-6 rounded-panel border border-line bg-surface p-8 text-ink">
                    <x-ui.icon name="bell" class="size-8" />
                    <p class="text-section font-bold">Belum ada notifikasi baru</p>
                    <p class="text-body-sm text-ink-soft">Pembaruan registrasi event, verifikasi pembayaran, dan pengajuan perubahan kategori akan tampil di sini.</p>
                    <div class="flex w-full flex-col gap-6">
                        <x-ui.button variant="secondary" class="w-full" @click="panel = null">Tutup</x-ui.button>
                    </div>
                </div>
            </div>

            {{-- Card akun --}}
            <div x-show="panel === 'account'" x-cloak x-transition.opacity.duration.150ms
                class="absolute right-0 top-full z-40 mt-2 flex w-70 flex-col items-start gap-3 rounded-control border border-line bg-surface p-6 text-ink">
                <p class="text-title font-bold" x-text="$store.user.name"></p>
                <p class="text-caption text-ink-soft" x-text="$store.user.role === 'superadmin' ? 'Super Admin' : 'Admin'"></p>
                <a href="{{ route('admin.overview') }}" class="group flex h-11 w-full items-center font-button text-label font-semibold text-accent"><span class="underline decoration-from-font decoration-transparent [text-underline-position:from-font] transition-[text-decoration-color] duration-220 ease-out group-hover:decoration-current group-active:decoration-current motion-reduce:transition-none">Dashboard</span></a>
                <button type="button" class="group flex h-11 w-full items-center font-button text-label font-semibold text-accent"
                    @click="window.axios.post('/api/auth/signout').finally(() => window.location.href = '{{ route('login') }}')"><span class="underline decoration-from-font decoration-transparent [text-underline-position:from-font] transition-[text-decoration-color] duration-220 ease-out group-hover:decoration-current group-active:decoration-current motion-reduce:transition-none">Keluar</span></button>
            </div>
        </div>
    </div>
</header>