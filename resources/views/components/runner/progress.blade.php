@props(['reached' => 1, 'expr' => null, 'failed' => null])
@php
    $steps = ['Registrasi', 'Pembayaran', 'Verifikasi', 'Tiket siap'];
    if ($failed === 'cancelled') { $steps[1] = 'Dibatalkan'; }
    if ($failed === 'rejected') { $steps[3] = 'Ditolak'; }
    if ($failed === 'expired') { $steps[2] = 'Kedaluwarsa'; }
    $failedStep = ['cancelled' => 2, 'rejected' => 4, 'expired' => 3][$failed] ?? null;
@endphp

{{-- Progres 4 langkah. Pakai :reached="n" (statis) atau expr="ekspresi Alpine" (dinamis). --}}
<ol class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4 lg:gap-4" aria-label="Progres registrasi">
    @foreach ($steps as $i => $label)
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