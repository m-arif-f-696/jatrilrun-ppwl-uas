@props(['href'])

<a href="{{ $href }}" {{ $attributes->merge(['class' => 'flex h-11 items-center justify-center rounded-full bg-surface px-3 text-center text-label font-medium text-ink transition-colors duration-150 ease-out hover:bg-surface-subtle hover:text-accent active:bg-brand-soft active:text-ink active:duration-100']) }}>{{ $slot }}</a>