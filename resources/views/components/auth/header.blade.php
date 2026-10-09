@props(['title', 'subtitle'])

<header class="flex flex-col gap-2">
    <h1 class="text-heading font-bold">{{ $title }}</h1>
    <p class="text-body text-ink-soft">{{ $subtitle }}</p>
</header>
