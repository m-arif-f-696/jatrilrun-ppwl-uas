@extends('layouts.public')

@section('title', 'Galeri — Jatrilrun')

@section('content')
<section data-surface="light" class="bg-surface px-6 pb-20 pt-38 lg:px-20">
    <div class="mx-auto flex max-w-[1280px] flex-col gap-10">
        <p class="text-label font-medium text-accent">RACE DAY STORIES</p>

        <header class="flex flex-col gap-2">
            <h1 class="text-heading font-bold">Momen yang terus berlari.</h1>
            <p class="text-body text-ink-soft">Cerita, suasana, dan garis finis dari event Jatrilrun yang telah selesai.</p>
        </header>

        <form action="{{ route('gallery.index') }}" method="GET" class="flex flex-col gap-4 sm:flex-row sm:items-end">
            <x-ui.input
                label="Cari galeri event"
                name="search"
                placeholder="Nama event"
                :value="$search"
                iconStart="magnifying-glass"
                class="flex-1"
            />
            <x-ui.button type="submit" class="sm:min-w-36">Cari galeri</x-ui.button>
            @if ($search !== '')
                <x-ui.button variant="secondary" :href="route('gallery.index')" class="sm:min-w-36">Reset</x-ui.button>
            @endif
        </form>

        @if ($galleries->isNotEmpty())
            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($galleries as $gallery)
                    @php($image = $gallery->images->first())
                    <a href="{{ route('gallery.show', ['event' => $gallery->event->slug]) }}" class="group flex flex-col gap-4 overflow-hidden rounded-panel border border-line bg-surface">
                        <img
                            src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($image->image_path) }}"
                            alt="{{ $image->caption ?: $gallery->event->name }}"
                            class="aspect-[4/3] w-full object-cover transition-transform duration-300 group-hover:scale-[1.02]"
                        >
                        <div class="flex flex-col gap-1 px-5 pb-5">
                            <h2 class="text-title font-bold">{{ $gallery->event->name }}</h2>
                            <p class="text-body-sm text-ink-soft">{{ $gallery->images_count }} foto dalam galeri</p>
                        </div>
                    </a>
                @endforeach
            </div>

            <div x-data="{ meta: @js($meta) }" @page-change.window="window.location.reload()">
                <x-ui.pagination meta="meta" label="galeri" />
            </div>
        @else
            <div class="rounded-panel border border-line bg-surface px-6 py-16 text-center">
                <h2 class="text-title font-bold">{{ $search !== '' ? 'Galeri tidak ditemukan.' : 'Galeri segera hadir.' }}</h2>
                <p class="mt-2 text-body text-ink-soft">
                    {{ $search !== '' ? 'Coba kata kunci nama event yang lain.' : 'Foto akan muncul setelah penyelenggara membagikan momen event yang telah selesai.' }}
                </p>
            </div>
        @endif

        <x-ui.button variant="secondary" size="cta" :href="route('events')" class="self-start">Jelajahi event</x-ui.button>
    </div>
</section>
@endsection
