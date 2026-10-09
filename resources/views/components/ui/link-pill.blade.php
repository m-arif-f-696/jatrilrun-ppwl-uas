{{-- Link / tab berbentuk pill. Tanpa href => <button> (mis. tab filter). `selected` => teks aksen. --}}
@props(['href' => null, 'selected' => false])

@php $tag = $href ? 'a' : 'button'; @endphp

<{{ $tag }}
    @if ($href) href="{{ $href }}" @else type="button" @endif
    @if ($selected) data-selected="true" @endif
    {{ $attributes->class([
        'inline-flex h-11 items-center justify-center rounded-full bg-surface px-3 text-label font-medium text-ink transition-colors duration-220 ease-out',
        'hover:bg-surface-subtle hover:text-accent active:bg-brand-soft active:text-accent data-[selected=true]:text-accent',
    ]) }}
>{{ $slot }}</{{ $tag }}>
