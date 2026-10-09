@props(['text', 'href'])

<p class="flex items-center justify-center gap-2 text-body-sm text-ink-soft">
    {{ $text }}
    <x-ui.link-pill :href="$href">{{ $slot }}</x-ui.link-pill>
</p>
