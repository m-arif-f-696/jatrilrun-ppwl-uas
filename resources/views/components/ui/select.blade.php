{{-- `options` = [nilai => label]. `error` = nama state Alpine. `compact` = tinggi 44px. `hideLabel` = label hanya untuk pembaca layar. --}}
@props(['label', 'name', 'options' => [], 'error' => null, 'compact' => false, 'hideLabel' => false])

@php $id = $attributes->get('id', $name); @endphp

<div class="flex flex-col gap-2">
    <label for="{{ $id }}" @class(['text-label font-medium text-ink', 'sr-only' => $hideLabel])>{{ $label }}</label>

    <div class="relative">
        <select
            id="{{ $id }}"
            name="{{ $name }}"
            @if ($error)
                :aria-invalid="!!{{ $error }}"
                aria-describedby="{{ $id }}-error"
            @endif
            {{ $attributes->except('id')->class([
                'w-full cursor-pointer appearance-none rounded-control border border-line bg-surface pl-4 pr-10 text-body-sm text-ink transition-colors hover:border-line-strong focus:border-brand focus:outline-none aria-invalid:border-error-text',
                'h-13' => ! $compact,
                'h-11' => $compact,
            ]) }}
        >
            @foreach ($options as $value => $text)
                <option value="{{ $value }}">{{ $text }}</option>
            @endforeach
        </select>

        <x-ui.icon name="caret-down" class="pointer-events-none absolute right-4 top-1/2 size-4 -translate-y-1/2 text-ink" />
    </div>

    @if ($error)
        <p id="{{ $id }}-error" x-cloak x-show="{{ $error }}" x-text="{{ $error }}" class="text-caption text-error-text"></p>
    @endif
</div>
