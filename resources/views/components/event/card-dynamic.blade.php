{{-- Kartu event untuk data dari API (render lewat Alpine).
     Struktur dan tampilannya identik dengan x-event.card.
     `items` = nama variabel/ekspresi Alpine berisi daftar event (default: 'filtered').
     `cta` = teks tombol (default: 'Lihat event'). --}}
@props(['items' => 'filtered', 'cta' => 'Lihat event'])

<template x-for="event in {{ $items }}" :key="event.id">
    <article class="group/card flex flex-col overflow-hidden rounded-control border border-line bg-surface transition-colors duration-220 ease-out hover:border-brand active:border-brand-pressed">
        <div class="relative h-60 overflow-hidden">
            <img x-bind:src="event.image" alt="" class="absolute inset-0 size-full object-cover transition-transform duration-220 ease-out group-hover/card:scale-[1.06] group-active/card:scale-[1.035] motion-reduce:transition-none motion-reduce:group-hover/card:scale-100 motion-reduce:group-active/card:scale-100">
        </div>

        <div class="flex flex-col gap-3 p-6">
            <h3 class="text-section font-bold text-ink" x-text="event.title"></h3>

            <p class="flex items-center gap-2 text-body-sm text-ink-soft">
                <x-ui.icon name="calendar-blank" class="size-4.5 shrink-0" />
                <span x-text="event.date"></span>
            </p>

            <div class="flex h-7 items-center gap-3">
                <span class="inline-flex h-7 min-w-25 items-center justify-center whitespace-nowrap rounded-full px-2 text-caption"
                    :class="{
                        'bg-category-trail text-on-solid': event.tone === 'trail',
                        'bg-category-run text-on-solid': event.tone === 'run',
                        'bg-surface-subtle text-ink-soft': event.tone === 'neutral',
                        'border border-success-bg bg-success-bg text-on-solid': event.tone === 'success',
                    }"
                    x-text="event.typeLabel"></span>

                <div class="flex gap-3">
                    <template x-for="c in event.categories" :key="c.id">
                        <a x-bind:href="event.href + '/' + c.id"
                            class="flex h-7 w-12 items-center justify-center rounded-full p-1 text-label font-medium text-accent transition-colors hover:bg-surface-subtle active:bg-brand-soft"
                            x-text="c.name"></a>
                    </template>
                </div>
            </div>

            <div class="pt-4">
                <x-ui.button variant="inverse" size="cta" href="#" x-bind:href="event.href" class="w-full" x-bind:aria-label="'{{ $cta }} ' + event.title">
                    {{ $cta }}
                    <span class="flex size-6 items-center justify-center">
                        <x-ui.icon name="arrow-right" class="size-5 transition-transform duration-220 ease-out group-hover/card:translate-x-1 motion-reduce:transform-none" />
                    </span>
                </x-ui.button>
            </div>
        </div>
    </article>
</template>