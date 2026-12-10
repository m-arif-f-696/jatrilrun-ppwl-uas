@extends('layouts.admin')

@section('title', 'Kelola galeri — '.$event->name)

@section('content')
<div class="mx-auto flex max-w-[1100px] flex-col gap-8">
    <nav aria-label="Breadcrumb" class="flex flex-wrap items-center gap-2 text-body-sm">
        <a href="{{ url('/'.request()->segment(1).'/events') }}" class="text-accent underline underline-offset-2">Event</a>
        <span class="text-ink-soft" aria-hidden="true">/</span>
        <span class="text-ink-soft">{{ $event->name }}</span>
        <span class="text-ink-soft" aria-hidden="true">/</span>
        <span class="font-medium text-ink">Galeri</span>
    </nav>

    <header class="flex flex-col gap-2">
        <p class="text-caption font-medium text-accent">EVENT GALLERY</p>
        <h1 class="text-heading font-bold">Kelola galeri</h1>
        <p class="text-body text-ink-soft">{{ $event->name }}</p>
    </header>

    @if (session('status'))
        <p role="status" class="rounded-control border border-success-bg/25 bg-success-bg/10 px-4 py-3 text-body-sm text-success-bg">{{ session('status') }}</p>
    @endif

    @if (session('warning'))
        <p role="status" class="rounded-control border border-error-text/25 bg-error-bg px-4 py-3 text-body-sm text-error-text">{{ session('warning') }}</p>
    @endif

    @if ($errors->has('event'))
        <p role="alert" class="rounded-control border border-error-text/25 bg-error-bg px-4 py-3 text-body-sm text-error-text">{{ $errors->first('event') }}</p>
    @endif

    @if ($event->status === 'completed')
        <form action="{{ route($storeRoute, ['event' => $event->slug]) }}" method="POST" enctype="multipart/form-data" class="flex flex-col gap-5 rounded-panel border border-line bg-surface p-6 sm:p-8">
            @csrf
            <div class="flex flex-col gap-2">
                <label for="image" class="text-label font-medium text-ink">Foto event</label>
                <input
                    id="image"
                    name="image"
                    type="file"
                    accept="image/jpeg,image/png,image/webp"
                    required
                    class="rounded-control border border-line bg-surface px-4 py-3 text-body-sm file:mr-4 file:rounded-sm file:border-0 file:bg-surface-subtle file:px-3 file:py-2 file:text-caption file:font-medium"
                >
                <p class="text-caption text-ink-soft">JPG, PNG, atau WebP. Ukuran maksimal 10 MB.</p>
                @error('image')
                    <p role="alert" class="text-body-sm text-error-text">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex flex-col gap-2">
                <label for="caption" class="text-label font-medium text-ink">Caption <span class="font-normal text-ink-soft">(opsional)</span></label>
                <textarea id="caption" name="caption" rows="3" maxlength="255" class="rounded-control border border-line bg-surface px-4 py-3 text-body-sm placeholder:text-ink-soft" placeholder="Ceritakan momen di foto ini">{{ old('caption') }}</textarea>
                @error('caption')
                    <p role="alert" class="text-body-sm text-error-text">{{ $message }}</p>
                @enderror
            </div>

            <x-ui.button type="submit" class="self-start">Tambah foto</x-ui.button>
        </form>
    @else
        <div class="rounded-panel border border-line bg-surface-subtle p-6">
            <h2 class="text-title font-bold">Galeri dibuka setelah event selesai.</h2>
            <p class="mt-2 text-body-sm text-ink-soft">Unggah race result terlebih dahulu untuk menandai event sebagai selesai.</p>
        </div>
    @endif

    <section class="flex flex-col gap-5">
        <h2 class="text-title font-bold">Foto tersimpan <span class="font-normal text-ink-soft">({{ $images->count() }})</span></h2>
        @if ($images->isNotEmpty())
            <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($images as $image)
                    <figure class="flex flex-col gap-3 overflow-hidden rounded-panel border border-line bg-surface">
                        <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($image->image_path) }}" alt="{{ $image->caption ?: $event->name }}" class="aspect-[4/3] w-full object-cover">
                        <figcaption class="px-4 text-body-sm text-ink-soft">{{ $image->caption ?: 'Tanpa caption' }}</figcaption>
                        <div class="flex gap-3 px-4 pb-4">
                            <x-ui.button
                                variant="secondary"
                                size="sm"
                                :href="route($routePrefix.'.edit', ['event' => $event->slug, 'image' => $image->id])"
                            >Edit</x-ui.button>
                            <form
                                action="{{ route($routePrefix.'.destroy', ['event' => $event->slug, 'image' => $image->id]) }}"
                                method="POST"
                                onsubmit="return confirm('Hapus foto ini? Tindakan ini tidak dapat dibatalkan.')"
                            >
                                @csrf
                                @method('DELETE')
                                <x-ui.button variant="danger" size="sm" type="submit">Hapus</x-ui.button>
                            </form>
                        </div>
                    </figure>
                @endforeach
            </div>
        @else
            <p class="rounded-panel border border-line bg-surface p-6 text-body-sm text-ink-soft">Belum ada foto yang ditambahkan.</p>
        @endif
    </section>

    @if ($event->status === 'completed')
        <x-ui.button variant="secondary" size="cta" :href="route('gallery.show', ['event' => $event->slug])" class="self-start">Lihat galeri publik</x-ui.button>
    @endif
</div>
@endsection
