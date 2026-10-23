@props(['label', 'hint'])

<div {{ $attributes->only('class')->merge(['class' => 'flex flex-col gap-3 rounded-control border border-line bg-surface p-6']) }}>
    <p class="text-body-sm text-ink-soft">{{ $label }}</p>
    <p class="text-heading font-bold" x-text="{{ $attributes->get('x-text-value') }}"></p>
    <p class="text-caption text-ink-soft">{{ $hint }}</p>
</div>