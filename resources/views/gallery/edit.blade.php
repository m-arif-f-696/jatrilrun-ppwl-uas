@extends('layouts.admin')

@section('title', 'Edit foto galeri — '.$event->name)

@section('content')
<div class="mx-auto flex max-w-[760px] flex-col gap-8">
    <nav aria-label="Breadcrumb" class="flex flex-wrap items-center gap-2 text-body-sm">
        <a href="{{ route($routePrefix.'.manage', ['event' => $event->slug]) }}" class="text-accent underline underline-offset-2">Kelola galeri</a>
        <span class="text-ink-soft" aria-hidden="true">/</span>
        <span class="font-medium text-ink">Edit foto</span>
    </nav>

    <header class="flex flex-col gap-2">
        <p class="text-caption font-medium text-accent">EVENT GALLERY</p>
        <h1 class="text-heading font-bold">Edit foto galeri</h1>
        <p class="text-body text-ink-soft">{{ $event->name }}</p>
    </header>

    <form
        action="{{ route($routePrefix.'.update', ['event' => $event->slug, 'image' => $image->id]) }}"
        method="POST"
        enctype="multipart/form-data"
        class="flex flex-col gap-5 rounded-panel border border-line bg-surface p-6 sm:p-8"
    >
        @csrf
        @method('PUT')

        <figure class="flex flex-col gap-3">
            <img
                src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($image->image_path) }}"
                alt="{{ $image->caption ?: $event->name }}"
                class="aspect-[4/3] w-full rounded-control object-cover"
            >
            <figcaption class="text-caption text-ink-soft">Foto saat ini</figcaption>
        </figure>

        <div class="flex flex-col gap-2">
            <label for="image" class="text-label font-medium text-ink">Ganti foto <span class="font-normal text-ink-soft">(opsional)</span></label>
            <input
                id="image"
                name="image"
                type="file"
                accept="image/jpeg,image/png,image/webp"
                class="rounded-control border border-line bg-surface px-4 py-3 text-body-sm file:mr-4 file:rounded-sm file:border-0 file:bg-surface-subtle file:px-3 file:py-2 file:text-caption file:font-medium"
            >
            <p class="text-caption text-ink-soft">JPG, PNG, atau WebP. Ukuran maksimal 10 MB. Kosongkan jika tidak ingin mengganti foto.</p>
            @error('image')
                <p role="alert" class="text-body-sm text-error-text">{{ $message }}</p>
            @enderror
        </div>

        <div class="flex flex-col gap-2">
            <label for="caption" class="text-label font-medium text-ink">Caption <span class="font-normal text-ink-soft">(opsional)</span></label>
            <textarea
                id="caption"
                name="caption"
                rows="3"
                maxlength="255"
                class="rounded-control border border-line bg-surface px-4 py-3 text-body-sm placeholder:text-ink-soft"
                placeholder="Ceritakan momen di foto ini"
            >{{ old('caption', $image->caption) }}</textarea>
            @error('caption')
                <p role="alert" class="text-body-sm text-error-text">{{ $message }}</p>
            @enderror
        </div>

        <div class="flex flex-wrap gap-3">
            <x-ui.button type="submit">Simpan perubahan</x-ui.button>
            <x-ui.button
                variant="secondary"
                :href="route($routePrefix.'.manage', ['event' => $event->slug])"
            >Batal</x-ui.button>
        </div>
    </form>
</div>
@endsection
