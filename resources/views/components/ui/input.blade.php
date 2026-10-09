{{-- `error` diisi nama state Alpine, mis. error="errors.email" --}}
@props(['label', 'name', 'type' => 'text', 'error' => null, 'hint' => null, 'toggle' => true])

@php
    $id = $attributes->get('id', $name);
    $hasToggle = $type === 'password' && $toggle;
@endphp

<div class="flex flex-col gap-2" @if ($hasToggle) x-data="{ show: false }" @endif>
    <label for="{{ $id }}" class="text-label font-medium text-ink">{{ $label }}</label>

    <div class="relative">
        <input
            id="{{ $id }}"
            name="{{ $name }}"
            type="{{ $type }}"
            @if ($hasToggle) x-bind:type="show ? 'text' : 'password'" @endif
            @if ($error)
                :aria-invalid="!!{{ $error }}"
                aria-describedby="{{ $id }}-error"
            @endif
            {{ $attributes->except('id')->class([
                'h-13 w-full rounded-control border border-line bg-surface px-4 text-body-sm text-ink transition-colors placeholder:text-ink-soft hover:border-line-strong focus:border-brand focus:outline-none aria-invalid:border-error-text' ,
                'pr-12' => $hasToggle,
            ]) }}
        >

        @if ($hasToggle)
            <button type="button" @click="show = !show"
                :aria-label="show ? 'Sembunyikan password' : 'Tampilkan password'"
                :aria-pressed="show"
                class="absolute right-1.5 top-1/2 flex size-10 -translate-y-1/2 items-center justify-center rounded-full text-ink-soft transition-colors hover:text-brand active:text-brand">
                <x-ui.icon name="eye" x-show="!show" class="size-5" />
                <x-ui.icon name="eye-slash" x-cloak x-show="show" class="size-5" />
            </button>
        @endif
    </div>

    @if ($hint)
        <p class="text-caption text-ink-soft">{{ $hint }}</p>
    @endif

    @if ($error)
        <p id="{{ $id }}-error" x-cloak x-show="{{ $error }}" x-text="{{ $error }}" class="text-caption text-error-text"></p>
    @endif
</div>
