@props([
    'title',
    'date',
    'image',
    'typeLabel',
    'type' => 'trail',
    'distances' => [],
    'href' => null,
    'cta' => 'Lihat event',
    'slug' => null,
    'base' => 'events',
    'distanceBase' => null,
])

@php
    $targetSlug = $slug ?? (is_string($href) && preg_match('#/(?:events|results)/([^/]+)#', $href, $matches) ? $matches[1] : null);
    $cardHref = $href ?? ($targetSlug ? url('/'.$base.'/'.$targetSlug) : '#');
    $distBase = $distanceBase ?? ($targetSlug ? url('/'.$base.'/'.$targetSlug) : rtrim($cardHref, '/'));
@endphp

<article class="group/card flex flex-col overflow-hidden rounded-control border border-line bg-surface transition-colors duration-220 ease-out hover:border-brand active:border-brand-pressed">
    <div class="relative h-60 overflow-hidden">
        <img src="{{ asset($image) }}" alt="" class="absolute inset-0 size-full object-cover transition-transform duration-220 ease-out group-hover/card:scale-[1.06] group-active/card:scale-[1.035] motion-reduce:transition-none motion-reduce:group-hover/card:scale-100 motion-reduce:group-active/card:scale-100">
    </div>

    <div class="flex flex-col gap-3 p-6">
        <h3 class="text-section font-bold text-ink">{{ $title }}</h3>

        <p class="flex items-center gap-2 text-body-sm text-ink-soft">
            <x-ui.icon name="calendar-blank" class="size-4.5 shrink-0" />
            {{ $date }}
        </p>

        <div class="flex h-7 items-center gap-3">
            <x-ui.badge :tone="$type">{{ $typeLabel }}</x-ui.badge>

            <div class="flex gap-3">
                @foreach ($distances as $distance)
                    <a href="{{ $distBase ? rtrim($distBase, '/').'/'.strtolower($distance) : $cardHref }}" class="flex h-7 w-12 items-center justify-center rounded-full p-1 text-label font-medium text-accent transition-colors hover:bg-surface-subtle active:bg-brand-soft">{{ $distance }}</a>
                @endforeach
            </div>
        </div>

        <div class="pt-4">
            <x-ui.button variant="inverse" size="cta" :href="$cardHref" class="w-full" aria-label="{{ $cta }} {{ $title }}">
                {{ $cta }}
                <span class="flex size-6 items-center justify-center">
                    <x-ui.icon name="arrow-right" class="size-5 transition-transform duration-220 ease-out group-hover/card:translate-x-1 motion-reduce:transform-none" />
                </span>
            </x-ui.button>
        </div>
    </div>
</article>
