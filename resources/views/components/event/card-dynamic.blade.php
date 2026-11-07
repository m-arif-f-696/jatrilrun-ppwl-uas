{{-- Kartu kategori untuk data dari API (render lewat Alpine). Tampilannya sama dengan x-event.category-card.
     `items` = ekspresi Alpine berisi daftar kategori (lihat lib/events.js mapEventDetail). --}}
@props(['items' => 'event.categories'])

<template x-for="category in {{ $items }}" :key="category.id">
    <article class="group/card flex flex-col gap-4 rounded-card border border-line bg-surface p-6 transition-colors duration-220 ease-out hover:border-brand active:bg-brand-soft">
        <div class="flex items-start gap-3">
            <x-ui.icon name="mountains" class="size-7 shrink-0 text-brand" />
            <h3 class="text-section font-bold text-ink" x-text="category.distance"></h3>
        </div>

        <p class="text-title font-bold text-ink" x-text="category.price"></p>
        <p class="text-body-sm text-ink-soft" x-text="category.info"></p>

        <x-ui.button variant="inverse" size="cta" href="#" x-bind:href="category.href" class="w-full" x-bind:aria-label="'Lihat kategori ' + category.distance">
            Lihat kategori
            <span class="flex size-6 items-center justify-center">
                <x-ui.icon name="arrow-right" class="size-5 transition-transform duration-220 ease-out group-hover/card:translate-x-1 motion-reduce:transform-none" />
            </span>
        </x-ui.button>
    </article>
</template>
