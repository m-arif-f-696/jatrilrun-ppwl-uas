@props([
    'label',
    'name',
    'options' => [],
    'value' => '',
    'error' => null,
    'compact' => false,
    'hideLabel' => false,
    'placeholder' => 'Pilih opsi...',
    'syncQuery' => true,
    'queryKey' => null,
    'optionsFrom' => null,
])

@php
    $id = $attributes->get('id', $name);

    $formattedOptions = collect($options)->map(function ($item, $key) {
        if (is_array($item)) {
            return [
                'value' => (string) ($item['value'] ?? $key),
                'label' => (string) ($item['label'] ?? ''),
                'description' => isset($item['description']) ? (string) $item['description'] : null,
            ];
        }
        return [
            'value' => (string) $key,
            'label' => (string) $item,
            'description' => null,
        ];
    })->values()->all();
@endphp

<div
    x-data="{
        open: false,
        selected: @js($value),
        options: {{ Js::from($formattedOptions) }},
        init() {
            if (@js($syncQuery)) {
                this.syncFromQuery();
                window.addEventListener('popstate', () => {
                    this.syncFromQuery();
                    this.$nextTick(() => this.$dispatch('change', { value: this.selected, name: '{{ $name }}' }));
                });
            }
        },
        syncFromQuery() {
            const queryValue = new URLSearchParams(window.location.search).get(@js($queryKey ?: $name));
            if (queryValue !== null) {
                this.selected = queryValue;
            }
        },
        get selectedOption() {
            return this.options.find(opt => String(opt.value) === String(this.selected));
        },
        select(val) {
            this.selected = val;
            this.open = false;
            if (@js($syncQuery)) {
                const url = new URL(window.location.href);
                const queryKey = @js($queryKey ?: $name);

                if (val === '' || val === null || val === undefined) {
                    url.searchParams.delete(queryKey);
                } else {
                    url.searchParams.set(queryKey, val);
                }

                url.searchParams.delete('page');
                window.history.pushState({}, '', url);
            }

            this.$nextTick(() => this.$dispatch('change', { value: val, name: '{{ $name }}' }));
        }
    }"
    x-modelable="selected"
    @if ($optionsFrom) x-effect="options = {{ $optionsFrom }}" @endif
    x-on:click.outside="open = false"
    x-on:keydown.escape.window="open = false"
    {{ $attributes->whereStartsWith('x-model') }}
    {{ $attributes->whereStartsWith('x-on:') }}
    class="relative flex flex-col gap-2"
>
    <input type="hidden" name="{{ $name }}" :value="selected">

    <label for="{{ $id }}" @class(['text-label font-medium text-ink', 'sr-only' => $hideLabel])>
        {{ $label }}
    </label>

    <button
        type="button"
        id="{{ $id }}"
        x-on:click="open = !open"
        x-on:keydown.enter.prevent="open = !open"
        x-on:keydown.space.prevent="open = !open"
        x-on:keydown.arrow-down.prevent="open = true"
        :aria-expanded="open"
        aria-haspopup="listbox"
        @if ($error)
            :aria-invalid="!!{{ $error }}"
            aria-describedby="{{ $id }}-error"
        @endif
        {{ $attributes->except(['id', 'x-model'])->whereDoesntStartWith('x-on:')->class([
            'flex w-full cursor-pointer items-center justify-between rounded-control border border-line bg-surface px-4 text-left text-body-sm text-ink transition-colors hover:border-line-strong focus:border-brand focus:outline-none aria-invalid:border-error-text disabled:cursor-not-allowed disabled:bg-surface-subtle disabled:text-ink-soft disabled:hover:border-line',
            'h-13' => ! $compact,
            'h-11' => $compact,
        ]) }}
    >
        <span
            class="truncate"
            :class="selectedOption ? 'text-ink' : 'text-ink-soft'"
            x-text="selectedOption ? selectedOption.label : '{{ $placeholder }}'"
        ></span>

        <x-ui.icon
            name="caret-down"
            class="pointer-events-none size-4 shrink-0 text-ink-soft transition-transform duration-200"
            ::class="{ 'rotate-180 text-brand': open }"
        />
    </button>

    <div
        x-show="open"
        x-cloak
        role="listbox"
        :aria-labelledby="'{{ $id }}'"
        x-transition:enter="transition ease-out duration-100"
        x-transition:enter-start="scale-95 opacity-0"
        x-transition:enter-end="scale-100 opacity-100"
        x-transition:leave="transition ease-in duration-75"
        x-transition:leave-start="scale-100 opacity-100"
        x-transition:leave-end="scale-95 opacity-0"
        class="absolute left-0 top-full z-50 mt-2 max-h-60 w-full overflow-y-auto rounded-control border border-line bg-surface {{ isset($footer) ? 'pt-1' : 'py-1' }} shadow-lg"
    >
        <template x-for="option in options" :key="option.value">
            <button
                type="button"
                role="option"
                x-on:click="select(option.value)"
                :class="{
                    'bg-brand-soft text-accent': String(selected) === String(option.value),
                    'text-ink hover:bg-surface-subtle': String(selected) !== String(option.value)
                }"
                :aria-selected="String(selected) === String(option.value)"
                class="flex w-full cursor-pointer flex-col gap-1 overflow-hidden px-4 py-3 text-left transition-colors"
            >
                <span x-text="option.label" class="text-body-sm font-medium"></span>

                <template x-if="option.description">
                    <span x-text="option.description" class="text-caption text-ink-soft"></span>
                </template>
            </button>
        </template>

        <p x-show="!options.length" class="px-4 py-3 text-body-sm text-ink-soft">Tidak ada opsi tersedia.</p>

        @isset($footer)
            <div {{ $footer->attributes->class(['sticky bottom-0 mt-1 border-t border-line bg-surface']) }}>
                {{ $footer }}
            </div>
        @endisset
    </div>

    @if ($error)
        <p id="{{ $id }}-error" x-cloak x-show="{{ $error }}" x-text="{{ $error }}" class="text-caption text-error-text"></p>
    @endif
</div>