{{-- Link aksi di baris tabel (Detail / Edit / Tinjau): pill rounded saat hover & pressed. --}}
@props(['href' => '#'])

<a href="{{ $href }}" {{ $attributes->class(['inline-flex h-11 items-center justify-center rounded-full px-3 text-label font-medium text-ink transition-colors duration-150 ease-out hover:bg-surface-subtle hover:text-accent active:bg-brand-soft active:text-ink active:duration-100']) }}>{{ $slot }}</a>
