{{-- `error` diisi nama state Alpine, mis. error="errors.email". iconStart/iconEnd = nama ikon Phosphor. --}}
@props(['label', 'name', 'type' => 'text', 'error' => null, 'hint' => null, 'toggle' => true, 'iconStart' => null, 'iconEnd' => null])

@php
    $id = $attributes->get('id', $name);
    $hasToggle = $type === 'password' && $toggle;
    $isDate = $type === 'date';
    $resolvedIconEnd = $iconEnd ?? ($isDate ? 'calendar-blank' : null);
@endphp

<div class="flex flex-col gap-2" @if ($hasToggle) x-data="{ show: false }" @endif>
    <label for="{{ $id }}" class="text-label font-medium text-ink">{{ $label }}</label>

    <div class="relative">
        @if ($iconStart)
            <x-ui.icon :name="$iconStart" class="pointer-events-none absolute left-4 top-1/2 size-5 -translate-y-1/2 text-ink-soft" />
        @endif

        <input
            id="{{ $id }}"
            name="{{ $name }}"
            type="{{ $isDate ? 'text' : $type }}"
            @if ($isDate)
                x-datepicker
                autocomplete="off"
                @if (! $attributes->has('placeholder')) placeholder="Pilih tanggal" @endif
            @endif
            @if ($hasToggle) x-bind:type="show ? 'text' : 'password'" @endif
            @if ($error)
                :aria-invalid="!!{{ $error }}"
                aria-describedby="{{ $id }}-error"
            @endif
            {{ $attributes->except('id')->class([
                'h-13 w-full rounded-control border border-line bg-surface px-4 text-body-sm text-ink transition-colors placeholder:text-ink-soft hover:border-line-strong focus:border-brand focus:outline-none aria-invalid:border-error-text',
                'pr-12' => $hasToggle || $resolvedIconEnd,
                'pl-12' => $iconStart,
                'cursor-pointer' => $isDate,
            ]) }}
        >

        @if ($resolvedIconEnd)
            <x-ui.icon :name="$resolvedIconEnd" class="pointer-events-none absolute right-4 top-1/2 size-5 -translate-y-1/2 text-ink-soft" />
        @endif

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
