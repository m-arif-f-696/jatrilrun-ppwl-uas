@props(['title', 'icon' => 'shield-check'])

<div {{ $attributes->class(['flex items-center gap-4 rounded-sm border border-line bg-notice-info px-5 py-4']) }}>
    <span class="w-[3px] shrink-0 self-stretch rounded-[1.5px] bg-brand"></span>
    <x-ui.icon :name="$icon" class="size-5 shrink-0 text-brand" />

    <div class="flex flex-col gap-1 text-body-sm">
        <p class="font-medium text-ink">{{ $title }}</p>
        <p class="text-ink-soft">{{ $slot }}</p>
    </div>
</div>
