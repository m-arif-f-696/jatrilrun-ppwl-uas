@props(['href' => '#', 'icon', 'active' => false])

<a href="{{ $href }}" @if ($active) aria-current="page" @endif
    {{ $attributes->class([
        'flex h-12 items-center gap-2 rounded-control p-3 text-label font-medium transition-colors duration-150 ease-out active:duration-100',
        'bg-brand-soft text-accent hover:bg-surface-subtle hover:text-ink active:bg-brand-soft active:text-ink' => $active,
        'bg-surface text-ink hover:bg-surface-subtle active:bg-brand-soft' => ! $active,
    ]) }}>
    <x-ui.icon :name="$icon" class="size-5 shrink-0" />
    <span>{{ $slot }}</span>
</a>
