@props(['items'])

<nav aria-label="Breadcrumb" {{ $attributes->class('flex flex-wrap items-start gap-2') }}>
    @foreach ($items as [$label, $href, $width])
        @if (! $loop->first)
            <span class="text-body-sm text-ink-soft" aria-hidden="true">/</span>
        @endif

        <x-ui.link-pill :href="$href ?? url()->current()" :aria-current="$loop->last ? 'page' : null" class="{{ $width }}">{{ $label }}</x-ui.link-pill>
    @endforeach
</nav>