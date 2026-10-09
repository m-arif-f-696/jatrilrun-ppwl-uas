@props(['distance', 'price', 'info', 'href' => '#'])

<article class="group/card flex flex-col gap-4 rounded-card border border-line bg-surface p-6 transition-colors duration-220 ease-out hover:border-brand active:border-brand-pressed">
    <div class="flex items-start gap-3">
        <x-ui.icon name="mountains" class="size-7 shrink-0 text-brand" />
        <h3 class="text-section font-bold text-ink">{{ $distance }}</h3>
    </div>

    <p class="text-title font-bold text-ink">{{ $price }}</p>
    <p class="text-body-sm text-ink-soft">{{ $info }}</p>

    <x-ui.button variant="inverse" size="cta" :href="$href" class="w-full" aria-label="Lihat kategori {{ $distance }}">
        Lihat kategori
        <span class="flex size-6 items-center justify-center">
            <x-ui.icon name="arrow-right" class="size-5 transition-transform duration-220 ease-out group-hover/card:translate-x-1 motion-reduce:transform-none" />
        </span>
    </x-ui.button>
</article>
