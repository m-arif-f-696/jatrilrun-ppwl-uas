@extends('layouts.public')

@section('title', 'Galeri '.$event->name.' — Jatrilrun')

@section('content')
<section data-surface="light" class="bg-surface px-6 pb-20 pt-38 lg:px-20">
    <div class="mx-auto flex max-w-[1280px] flex-col gap-10">
        <nav aria-label="Breadcrumb" class="flex items-center gap-2">
            <a href="{{ route('gallery.index') }}" class="text-body-sm text-accent underline underline-offset-2">Galeri</a>
            <span class="text-body-sm text-ink-soft" aria-hidden="true">/</span>
            <span class="text-body-sm text-ink-soft">{{ $event->name }}</span>
        </nav>

        <header class="flex flex-col gap-2">
            <p class="text-label font-medium text-accent">RACE DAY GALLERY</p>
            <h1 class="text-heading font-bold">{{ $event->name }}</h1>
            <p class="text-body text-ink-soft">{{ $images->count() }} foto dari event yang telah selesai.</p>
        </header>

        @if ($images->isNotEmpty())
            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($images as $image)
                    <figure class="flex flex-col gap-3 overflow-hidden rounded-panel border border-line bg-surface">
                        <img
                            src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($image->image_path) }}"
                            alt="{{ $image->caption ?: $event->name }}"
                            class="aspect-[4/3] w-full object-cover"
                        >
                        @if ($image->caption)
                            <figcaption class="px-5 pb-5 text-body-sm text-ink-soft">{{ $image->caption }}</figcaption>
                        @endif
                    </figure>
                @endforeach
            </div>
        @else
            <div class="rounded-panel border border-line bg-surface px-6 py-16 text-center">
                <h2 class="text-title font-bold">Belum ada foto untuk event ini.</h2>
                <p class="mt-2 text-body text-ink-soft">Penyelenggara akan menambahkan foto setelah event selesai.</p>
            </div>
        @endif

        <x-ui.button variant="secondary" size="cta" :href="route('gallery.index')" class="self-start">Kembali ke galeri</x-ui.button>
    </div>
</section>
@endsection
