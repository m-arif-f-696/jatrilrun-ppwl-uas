@props(['label', 'name', 'error' => null])

@php $id = $attributes->get('id', $name); @endphp

<div class="flex flex-col">
    <label for="{{ $id }}" class="flex h-11 cursor-pointer items-center gap-2 text-body-sm text-ink">
        <span class="relative flex size-5 shrink-0 items-center justify-center">
            <input
                id="{{ $id }}"
                name="{{ $name }}"
                type="checkbox"
                {{ $attributes->except('id')->class([
                    'peer size-5 cursor-pointer appearance-none rounded-checkbox border border-solid border-line-strong bg-surface transition-colors',
                    'hover:bg-surface-subtle active:bg-brand-soft',
                    'checked:border-brand checked:bg-brand checked:hover:bg-brand-hover checked:active:bg-brand-pressed',
                ]) }}
            >
            <x-ui.icon name="check" class="pointer-events-none absolute size-3.5 text-on-solid opacity-0 peer-checked:opacity-100" />
        </span>
        {{ $label }}
    </label>

    @if ($error)
        <p x-cloak x-show="{{ $error }}" x-text="{{ $error }}" class="text-caption text-error-text"></p>
    @endif
</div>
