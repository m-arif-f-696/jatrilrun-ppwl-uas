@props(['label', 'href' => null, 'active' => false, 'items' => []])

@php $tag = $href ? 'a' : 'button'; @endphp

<div class="relative" @if ($items) x-data="{ open: false }" @click.outside="open = false" @keydown.escape="open = false" @endif>
    <{{ $tag }}
        @if ($href) href="{{ $href }}" @else type="button" @endif
        @if ($items) @click="open = !open" :aria-expanded="open" aria-haspopup="true" @endif
        {{ $attributes->class(['group relative flex h-11 items-center justify-center gap-2 px-3 text-label font-medium']) }}
    >
        {{ $label }}

        @if ($items)
            <x-ui.icon name="caret-down" class="size-3.5" />
        @endif

        <span @class([
            'absolute bottom-0.5 left-3 h-0.5 w-6 bg-brand transition-opacity',
            'opacity-0 group-hover:opacity-100' => ! $active,
            'opacity-100' => $active,
        ])></span>
    </{{ $tag }}>

    @if ($items)
        <ul x-show="open" x-cloak x-transition.opacity class="absolute left-1/2 top-full z-50 mt-3.5 w-60 -translate-x-1/2 rounded-control border border-line bg-surface p-1.5 shadow-md">
            @foreach ($items as [$text, $url])
                <li>
                    <a href="{{ $url }}" class="group flex h-11 items-center rounded-sm px-3.5 font-button text-label font-semibold text-accent">
                        <span class="underline decoration-from-font decoration-transparent [text-underline-position:from-font] transition-[text-decoration-color] duration-220 ease-out group-hover:decoration-current group-active:decoration-current motion-reduce:transition-none">{{ $text }}</span>
                    </a>
                </li>
            @endforeach
        </ul>
    @endif
</div>