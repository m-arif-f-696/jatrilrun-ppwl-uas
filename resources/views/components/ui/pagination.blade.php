@props([
    'meta' => 'meta',        // nama variabel Alpine di parent
    'label' => 'data',
    'onEachSide' => 1,
    'syncQuery' => true,
    'queryKey' => 'page',
])

<nav
    x-show="{{ $meta }} && {{ $meta }}.total > 0"
    x-cloak
    x-data="{
        init() {
            if (@js($syncQuery)) {
                window.addEventListener('popstate', () => {
                    const page = Number(new URLSearchParams(window.location.search).get(@js($queryKey))) || 1;
                    $dispatch('page-change', page);
                });
            }
        },
        get pages() {
            const m = {{ $meta }};
            if (!m) return [];
            const side = {{ (int) $onEachSide }};
            const set = new Set([1, m.last_page]);
            for (let i = m.current_page - side; i <= m.current_page + side; i++) {
                if (i >= 1 && i <= m.last_page) set.add(i);
            }
            const sorted = [...set].sort((a, b) => a - b);
            const out = [];
            let prev = 0;
            for (const p of sorted) {
                if (p - prev === 2) out.push(prev + 1);   // gap 1 halaman: isi langsung
                else if (p - prev > 2) out.push('...');
                out.push(p);
                prev = p;
            }
            return out;
        },
        go(page) {
            if (page < 1 || page > {{ $meta }}.last_page || page === {{ $meta }}.current_page) return;

            if (@js($syncQuery)) {
                const url = new URL(window.location.href);
                url.searchParams.set(@js($queryKey), page);
                window.history.pushState({}, '', url);
            }

            $dispatch('page-change', page);
        },
    }"
    {{ $attributes->merge(['class' => 'flex w-full flex-wrap items-center justify-between gap-3']) }}
    aria-label="Pagination"
>
    <p class="text-sm leading-5 text-ink-soft">
        Halaman <span x-text="{{ $meta }}.current_page"></span>
        dari <span x-text="{{ $meta }}.last_page"></span>
        · <span x-text="{{ $meta }}.total"></span> {{ $label }}
    </p>

    <div class="flex items-center gap-2" x-show="{{ $meta }}.last_page > 1">
        {{-- Sebelumnya --}}
        <button
            type="button"
            @click="go({{ $meta }}.current_page - 1)"
            :disabled="{{ $meta }}.current_page <= 1"
            class="inline-flex h-11 items-center rounded-control border border-line bg-surface px-4 font-button text-label font-semibold text-ink transition duration-220 ease-out hover:border-inverse hover:bg-inverse hover:text-on-solid disabled:cursor-not-allowed disabled:border-transparent disabled:bg-surface-subtle disabled:text-ink-soft disabled:opacity-60 disabled:hover:bg-surface-subtle disabled:hover:text-ink-soft"
        >
            Sebelumnya
        </button>

        {{-- Nomor halaman --}}
        <div class="hidden items-center gap-2 sm:flex">
            <template x-for="(p, i) in pages" :key="i">
                <span>
                    <template x-if="p === '...'">
                        <span class="inline-flex size-11 items-center justify-center font-button text-label font-semibold text-ink-soft" aria-hidden="true">…</span>
                    </template>

                    <template x-if="p !== '...'">
                        <button
                            type="button"
                            @click="go(p)"
                            x-text="p"
                            :aria-current="p === {{ $meta }}.current_page ? 'page' : null"
                            :aria-label="'Ke halaman ' + p"
                            :class="p === {{ $meta }}.current_page
                                ? 'bg-brand text-on-solid'
                                : 'border border-line bg-surface text-ink hover:border-inverse hover:bg-inverse hover:text-on-solid'"
                            class="inline-flex size-11 items-center justify-center rounded-control font-button text-label font-semibold transition duration-220 ease-out"
                        ></button>
                    </template>
                </span>
            </template>
        </div>

        {{-- Berikutnya --}}
        <button
            type="button"
            @click="go({{ $meta }}.current_page + 1)"
            :disabled="{{ $meta }}.current_page >= {{ $meta }}.last_page"
            class="inline-flex h-11 items-center rounded-control border border-line bg-surface px-4 font-button text-label font-semibold text-ink transition duration-220 ease-out hover:border-inverse hover:bg-inverse hover:text-on-solid disabled:cursor-not-allowed disabled:border-transparent disabled:bg-surface-subtle disabled:text-ink-soft disabled:opacity-60 disabled:hover:bg-surface-subtle disabled:hover:text-ink-soft"
        >
            Berikutnya
        </button>
    </div>
</nav>