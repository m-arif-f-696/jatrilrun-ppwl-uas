{{--
    Modal konfirmasi yang bisa dipakai ulang (Alpine).

    show          Ekspresi Alpine untuk state buka/tutup, mis. "confirmAction === 'reject'". Modal menutup dengan mengisinya `false`
                  (atau `null` jika `close` diisi).
    close         Ekspresi Alpine yang dijalankan saat modal ditutup (default: "{show} = false").
    onConfirm     Ekspresi Alpine yang dijalankan saat tombol konfirmasi ditekan, mis. "approveCurrent()".
    loading       Ekspresi Alpine yang bernilai truthy selama proses berjalan (tombol dinonaktifkan + "Memproses…").
    variant       primary | danger (warna tombol konfirmasi).
    icon          Nama ikon x-ui.icon.
    requireCheck  Label checkbox persetujuan; jika diisi, konfirmasi baru aktif setelah dicentang.
    field         Label isian teks (mis. alasan); isi `fieldModel` dengan properti Alpine tujuan.
    fieldRequired Jika true, konfirmasi baru aktif setelah isian terisi.
    Slot default  Konten tambahan di bawah deskripsi.
--}}
@props([
    'show',
    'title',
    'description' => null,
    'onConfirm',
    'close' => null,
    'loading' => 'false',
    'variant' => 'primary',
    'icon' => 'check-circle',
    'confirmLabel' => 'Ya, lanjutkan',
    'cancelLabel' => 'Batal',
    'requireCheck' => null,
    'field' => null,
    'fieldModel' => null,
    'fieldPlaceholder' => '',
    'fieldRequired' => false,
])

@php
    $closeExpression = $close ?? "{$show} = false";
    $uid = 'confirm-'.\Illuminate\Support\Str::random(6);
    $iconClass = 'size-8 '.($variant === 'danger' ? 'text-error-text' : 'text-accent');
    $disabledExpression = "({$loading})"
        .($requireCheck ? ' || !checked' : '')
        .($field && $fieldRequired && $fieldModel ? " || !String({$fieldModel} ?? '').trim()" : '');
@endphp

<div x-cloak x-show="{{ $show }}" x-data="{ checked: false }"
    x-effect="if (!({{ $show }})) checked = false"
    class="fixed inset-0 z-60 flex items-center justify-center overflow-y-auto p-4"
    role="dialog" aria-modal="true" aria-labelledby="{{ $uid }}-title"
    @keydown.escape.window="if ({{ $show }}) { {{ $closeExpression }} }">
    <div class="fixed inset-0 bg-inverse/50" @click="{{ $closeExpression }}"></div>

    <div class="relative my-auto flex w-full max-w-140 flex-col gap-6 rounded-panel border border-line bg-surface p-6 sm:p-8"
        x-transition:enter="transition ease-out duration-150" x-transition:enter-start="scale-95 opacity-0" x-transition:enter-end="scale-100 opacity-100">
        <x-ui.icon :name="$icon" :class="$iconClass" />

        <div class="flex flex-col gap-2">
            <h2 id="{{ $uid }}-title" class="text-title font-bold text-ink">{{ $title }}</h2>
            @if ($description)
                <p class="text-body-sm text-ink-soft">{{ $description }}</p>
            @endif
        </div>

        {{ $slot }}

        @if ($field && $fieldModel)
            <div class="flex flex-col gap-2">
                <label for="{{ $uid }}-field" class="text-label font-medium text-ink">{{ $field }}</label>
                <input id="{{ $uid }}-field" type="text" x-model="{{ $fieldModel }}" placeholder="{{ $fieldPlaceholder }}"
                    class="h-13 w-full rounded-control border border-line bg-surface px-4 text-body-sm text-ink transition-colors placeholder:text-ink-soft hover:border-line-strong focus:border-brand focus:outline-none">
            </div>
        @endif

        @if ($requireCheck)
            <x-ui.checkbox :label="$requireCheck" :name="$uid.'-check'" x-model="checked" />
        @endif

        <div class="flex flex-col gap-2">
            <button type="button" @click="{{ $onConfirm }}" x-bind:disabled="{{ $disabledExpression }}"
                @class([
                    'flex h-12 w-full cursor-pointer items-center justify-center rounded-control px-4 py-3 font-button text-label font-semibold transition-colors disabled:cursor-not-allowed disabled:opacity-50',
                    'bg-error-bg text-error-text hover:bg-error-text hover:text-on-solid' => $variant === 'danger',
                    'bg-brand text-on-solid shadow-btn-rest hover:bg-brand-hover active:bg-brand-pressed' => $variant !== 'danger',
                ])>
                <span x-text="({{ $loading }}) ? 'Memproses…' : @js($confirmLabel)">{{ $confirmLabel }}</span>
            </button>
            @if ($cancelLabel)
                <button type="button" @click="{{ $closeExpression }}" x-bind:disabled="({{ $loading }})"
                    class="flex h-12 w-full cursor-pointer items-center justify-center rounded-control border border-line bg-surface px-4 py-3 font-button text-label font-semibold text-ink transition-colors hover:border-inverse hover:bg-inverse hover:text-on-solid disabled:cursor-not-allowed disabled:opacity-50">
                    {{ $cancelLabel }}
                </button>
            @endif
        </div>
    </div>
</div>
