@php
    $iconBtn = 'flex size-11 items-center justify-center rounded-control text-inverse-ink transition-colors duration-200 ease-out hover:bg-inverse-soft active:bg-ink-soft active:duration-100';
@endphp

<header class="sticky top-0 z-30 flex h-(--size-navbar) bg-inverse">
    <a href="{{ url('/') }}" class="hidden w-64 shrink-0 items-center justify-center lg:flex">
        <img src="{{ asset('images/logo/logo-light.svg') }}" alt="Jatrilrun" class="h-[49px] w-[104px]">
    </a>

    <div class="flex min-w-0 flex-1 items-center gap-3 border-b border-inverse-soft px-4 sm:gap-6 lg:px-10">
        <button type="button" class="{{ $iconBtn }} lg:hidden" @click="sidebar = true" aria-label="Buka menu">
            <x-runner.icon name="list" class="size-6" />
        </button>
        <a href="{{ url('/') }}" class="lg:hidden">
            <img src="{{ asset('images/logo/logo-light.svg') }}" alt="Jatrilrun" class="h-9 w-auto">
        </a>

        <label class="hidden h-11 w-full max-w-100 items-center gap-3 rounded-control border border-ink-soft bg-inverse-soft px-4 transition-colors duration-200 ease-out hover:border-line-strong focus-within:border-brand md:flex">
            <x-runner.icon name="magnifying-glass" class="text-inverse-ink" />
            <input type="text" name="q" aria-label="Cari" placeholder="Search events, runners..."
                class="w-full bg-transparent text-body-sm text-inverse-ink placeholder:text-on-dark-secondary focus:outline-none">
        </label>

        <div class="flex-1"></div>

        <div class="relative flex items-center gap-2" x-data="{ panel: null }" @click.outside="panel = null" @keydown.escape.window="panel = null">
            <button type="button" class="{{ $iconBtn }} relative" aria-label="Notifikasi" aria-haspopup="dialog"
                x-init="$store.notifications.load()"
                @click="panel = panel === 'notif' ? null : 'notif'; if (panel === 'notif') $store.notifications.load()"
                :aria-expanded="panel === 'notif'">
                <x-runner.icon name="bell" class="size-[22px]" />
                <span x-cloak x-show="$store.notifications.unread > 0" class="absolute right-2.5 top-2.5 size-2.5 rounded-full bg-error-text" aria-hidden="true"></span>
            </button>
            <a href="{{ route('runner.profile') }}" class="{{ $iconBtn }} hidden sm:flex" aria-label="Pengaturan"
                @if (request()->is('runner/profile*')) aria-current="page" @endif>
                <x-runner.icon name="gear-six" class="size-[22px]" />
            </a>

            <button type="button" aria-label="Buka menu akun" aria-haspopup="menu"
                @click="panel = panel === 'account' ? null : 'account'" :aria-expanded="panel === 'account'"
                class="flex h-11 items-center gap-2 rounded-control px-3 text-inverse-ink transition-colors duration-200 ease-out hover:bg-inverse-soft active:bg-ink-soft active:duration-100">
                <span class="flex size-8 items-center justify-center rounded-full border border-ink-soft bg-inverse-soft text-caption" x-text="$store.user.initials"></span>
                <span class="hidden text-label font-medium sm:inline" x-text="$store.user.name"></span>
                <x-runner.icon name="caret-down" class="size-4" />
            </button>

            {{-- Card notifikasi --}}
            <div x-cloak x-show="panel === 'notif'" x-transition.opacity.duration.150ms
                @click.self="panel = null"
                class="fixed inset-0 z-60 flex items-center justify-center overflow-y-auto bg-inverse/50 p-4">
            <div role="dialog" aria-modal="true" aria-label="Notifikasi"
                class="flex w-full max-w-[560px] flex-col items-start gap-4 overflow-hidden rounded-[20px] border border-line bg-surface p-8 text-ink">
                <div class="flex w-full items-center justify-between">
                    <p class="text-section font-bold">Notifikasi</p>
                    <p x-cloak x-show="$store.notifications.unread > 0" class="text-label font-medium text-accent"><span x-text="$store.notifications.unread"></span> baru</p>
                </div>
                <div class="h-px w-full bg-line"></div>

                <p x-cloak x-show="$store.notifications.loading && !$store.notifications.items.length" class="text-body-sm text-ink-soft">Memuat notifikasiâ€¦</p>
                <p x-cloak x-show="$store.notifications.error" role="alert" class="text-body-sm text-error-text" x-text="$store.notifications.error"></p>
                <p x-cloak x-show="!$store.notifications.loading && !$store.notifications.error && !$store.notifications.items.length" class="text-body-sm text-ink-soft">Belum ada notifikasi baru.</p>

                <div x-cloak x-show="$store.notifications.items.length" class="flex max-h-80 w-full flex-col gap-4 overflow-y-auto">
                    <template x-for="n in $store.notifications.items" :key="n.id">
                        <button type="button" class="flex w-full flex-col items-start gap-2 rounded-xl border border-line bg-surface-subtle p-4 text-left"
                            @click="$store.notifications.markRead(n)">
                            <span class="flex w-full items-start gap-2">
                                <span class="flex-1 text-label font-medium" x-text="n.title"></span>
                                <span x-show="!n.read_at" class="mt-1.5 size-2 shrink-0 rounded-full bg-error-text" aria-label="Belum dibaca"></span>
                            </span>
                            <span class="text-body-sm text-ink-soft" x-text="n.message"></span>
                            <span class="text-caption text-accent" x-text="$store.notifications.timeText(n.created_at)"></span>
                        </button>
                    </template>
                </div>

                <button type="button" x-cloak x-show="$store.notifications.hasMore" :disabled="$store.notifications.loading"
                    class="h-11 w-full rounded-xl font-button text-label font-semibold text-accent hover:bg-surface-subtle disabled:opacity-50"
                    @click="$store.notifications.loadMore()">
                    <span x-text="$store.notifications.loading ? 'Memuatâ€¦' : 'Lihat lebih banyak'"></span>
                </button>

                <button type="button" class="h-12 w-full rounded-xl font-button text-label font-semibold text-accent hover:bg-surface-subtle" @click="panel = null">Tutup</button>
            </div>
            </div>

            {{-- Card akun --}}
            <div x-show="panel === 'account'" x-cloak x-transition.opacity.duration.150ms
                class="absolute right-0 top-full z-40 mt-2 flex w-70 flex-col items-start gap-3 rounded-control border border-line bg-surface p-6 text-ink">
                <p class="text-title font-bold" x-text="$store.user.name"></p>
                <p class="text-caption text-ink-soft">Runner</p>
                <a href="{{ url('/runner') }}" class="group flex h-11 w-full items-center font-button text-label font-semibold text-accent"><span class="underline decoration-from-font decoration-transparent [text-underline-position:from-font] transition-[text-decoration-color] duration-220 ease-out group-hover:decoration-current group-active:decoration-current motion-reduce:transition-none">Dashboard</span></a>
                <a href="{{ route('runner.profile') }}" class="group flex h-11 w-full items-center font-button text-label font-semibold text-accent"><span class="underline decoration-from-font decoration-transparent [text-underline-position:from-font] transition-[text-decoration-color] duration-220 ease-out group-hover:decoration-current group-active:decoration-current motion-reduce:transition-none">Profil</span></a>
                <button type="button" class="group flex h-11 w-full items-center font-button text-label font-semibold text-accent"
                    @click="window.axios.post('/api/auth/signout').finally(() => window.location.href = '/login')"><span class="underline decoration-from-font decoration-transparent [text-underline-position:from-font] transition-[text-decoration-color] duration-220 ease-out group-hover:decoration-current group-active:decoration-current motion-reduce:transition-none">Keluar</span></button>
            </div>
        </div>
    </div>
</header>