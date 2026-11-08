@php
    $items = [
        ['label' => 'Overview',        'icon' => 'house',             'href' => url('/runner'),                  'active' => request()->is('runner')],
        ['label' => 'My Events',       'icon' => 'flag-checkered',    'href' => url('/runner/events'),           'active' => request()->is('runner/events*')],
        ['label' => 'QR Ticket',       'icon' => 'qr-code',           'href' => url('/runner/tickets'),          'active' => request()->is('runner/tickets*')],
        ['label' => 'Change Category', 'icon' => 'arrows-left-right', 'href' => url('/runner/change-category'), 'active' => request()->is('runner/change-category*')],
        ['label' => 'Refund Request',  'icon' => 'receipt',           'href' => url('/runner/refund'),           'active' => request()->is('runner/refund*')],
        ['label' => 'Profile',         'icon' => 'user-circle',       'href' => url('/runner/profile'),          'active' => request()->is('runner/profile*')],
    ];
@endphp

<aside
    :class="sidebar ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
    class="fixed inset-y-0 left-0 z-50 flex w-64 shrink-0 flex-col gap-6 overflow-y-auto border border-line bg-surface p-4 transition-transform duration-200 lg:sticky lg:top-(--size-navbar) lg:z-auto lg:h-[calc(100vh-var(--size-navbar))]">

    <div class="flex flex-col gap-2 p-3">
        <p class="text-caption text-ink-soft">JATRILRUN</p>
        <p class="text-title font-bold">Runner Space</p>
    </div>

    <nav class="flex flex-col gap-2" aria-label="Runner">
        @foreach ($items as $item)
            <x-runner.sidebar-item :href="$item['href']" :icon="$item['icon']" :active="$item['active']">{{ $item['label'] }}</x-runner.sidebar-item>
        @endforeach
    </nav>

    <div class="h-px bg-line"></div>

    <a href="{{ url('/') }}" class="flex h-11 items-center justify-center rounded-full bg-surface p-3 text-label font-medium text-ink transition-colors duration-150 ease-out hover:bg-surface-subtle hover:text-accent active:bg-brand-soft active:text-ink active:duration-100">
    Kembali ke website
</a>

    <div class="flex flex-col gap-2 rounded-control bg-surface-subtle p-3">
        <p class="text-label font-medium">Butuh bantuan?</p>
        <p class="text-caption text-ink-soft">Temukan panduan di FAQ.</p>
        <x-runner.button :href="url('/faq')" variant="secondary" class="w-full">Buka FAQ</x-runner.button>
    </div>
</aside>
