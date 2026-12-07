@props(['reached' => 1, 'expr' => null, 'failed' => null, 'free' => false, 'freeExpr' => null])
@php
    $paidSteps = ['Registrasi', 'Pembayaran', 'Verifikasi', 'Tiket siap'];
    if ($failed === 'cancelled') { $paidSteps[1] = 'Dibatalkan'; }
    if ($failed === 'rejected') { $paidSteps[3] = 'Ditolak'; }
    if ($failed === 'expired') { $paidSteps[2] = 'Kedaluwarsa'; }
    $failedStep = ['cancelled' => 2, 'rejected' => 4, 'expired' => 3][$failed] ?? null;

    $freeSteps = ['Registrasi', 'Tiket siap'];
    $variants = $freeExpr
        ? [
            ['steps' => $paidSteps, 'cols' => 'lg:grid-cols-4', 'attrs' => 'x-show="!(' . $freeExpr . ')"'],
            ['steps' => $freeSteps, 'cols' => 'lg:grid-cols-2', 'attrs' => 'x-cloak x-show="' . $freeExpr . '"'],
        ]
        : [
            ['steps' => $free ? $freeSteps : $paidSteps, 'cols' => $free ? 'lg:grid-cols-2' : 'lg:grid-cols-4', 'attrs' => ''],
        ];
@endphp

{{-- Progres 4 langkah (berbayar) atau 2 langkah (gratis: Registrasi & Tiket siap). Pakai :reached="n" (statis), expr (dinamis), :free="true", atau free-expr (dinamis). --}}
@foreach ($variants as $variant)
    <ol class="grid gap-3 sm:grid-cols-2 {{ $variant['cols'] }} lg:gap-4" aria-label="Progres registrasi" {!! $variant['attrs'] !!}>
        @foreach ($variant['steps'] as $i => $label)
            @php $n = $i + 1; @endphp
            <li class="flex items-center gap-2">
                @if ($expr)
                    <span class="flex size-7 shrink-0 items-center justify-center rounded-full text-caption"
                        :class="{{ $n }} <= ({{ $expr }}) ? 'bg-brand text-on-solid' : 'bg-surface-subtle text-ink'">{{ $n }}</span>
                    <span class="text-label font-medium"
                        :class="{{ $n }} <= ({{ $expr }}) ? 'text-ink' : 'text-ink-soft'">{{ $label }}</span>
                @else
                    <span class="flex size-7 shrink-0 items-center justify-center rounded-full text-caption {{ $n === $failedStep ? 'bg-error-bg text-error-text' : ($n <= $reached ? 'bg-brand text-on-solid' : 'bg-surface-subtle text-ink') }}">{{ $n }}</span>
                    <span class="text-label font-medium {{ $n === $failedStep ? 'text-error-text' : ($n <= $reached ? 'text-ink' : 'text-ink-soft') }}">{{ $label }}</span>
                @endif
            </li>
        @endforeach
    </ol>
@endforeach