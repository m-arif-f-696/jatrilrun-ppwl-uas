{{-- Penanda langkah, mis. "01 / 03". Isi lewat slot (bisa x-text Alpine). --}}
<span {{ $attributes->class(['inline-flex h-7 min-w-22 items-center justify-center rounded-full bg-brand-soft px-3 text-caption font-medium text-accent']) }}>{{ $slot }}</span>
