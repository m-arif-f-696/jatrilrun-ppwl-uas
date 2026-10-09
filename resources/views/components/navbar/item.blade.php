@props(['label', 'href' => null, 'active' => false, 'dropdown' => false])

@php $tag = $href ? 'a' : 'button'; @endphp

<{{ $tag }}
    @if ($href) href="{{ $href }}" @else type="button" @endif
    {{ $attributes->class(['group relative flex h-11 items-center justify-center gap-2 px-3 text-label font-medium']) }}
>
    {{ $label }}

    @if ($dropdown)
        <x-ui.icon name="caret-down" class="size-3.5" />
    @endif

    <span @class([
        'absolute bottom-0.5 left-3 h-0.5 w-6 bg-brand transition-opacity',
        'opacity-0 group-hover:opacity-100' => ! $active,
        'opacity-100' => $active,
    ])></span>
</{{ $tag }}>
