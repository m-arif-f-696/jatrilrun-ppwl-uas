@props(['icon' => null, 'title', 'description' => null, 'open' => null, 'close' => null])

{{--
    Card untuk action (Figma: "05 / FEEDBACK & CONFIRMATION - Prototype overlays").
    Susunan: ikon 32px → judul → deskripsi → konten tambahan (slot) → tombol aksi (slot "actions", tersusun vertikal).
    Mode modal: isi open="ekspresiAlpine" (dan close="statement penutup" jika bukan "<open> = false").
    Tanpa open, card tampil biasa di halaman.
--}}
@if ($open)
    <div x-show="{{ $open }}" x-cloak x-transition.opacity.duration.150ms
        @keydown.escape.window="{{ $close ?? $open.' = false' }}"
        @click.self="{{ $close ?? $open.' = false' }}"
        class="fixed inset-0 z-60 flex items-center justify-center overflow-y-auto bg-inverse/50 p-4">
@endif

<div @if ($open) role="dialog" aria-modal="true" aria-label="{{ $title }}" @endif
    {{ $attributes->merge(['class' => 'flex w-full max-w-[560px] flex-col items-start gap-6 rounded-panel border border-line bg-surface p-8 text-ink']) }}>
    @if ($icon)
        <x-runner.icon :name="$icon" class="size-8" />
    @endif

    <p class="text-section font-bold">{{ $title }}</p>

    @if ($description)
        <p class="text-body-sm text-ink-soft">{{ $description }}</p>
    @endif

    {{ $slot }}

    @isset($actions)
        <div class="flex w-full flex-col gap-6">{{ $actions }}</div>
    @endisset
</div>

@if ($open)
    </div>
@endif
