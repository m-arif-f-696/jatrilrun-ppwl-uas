@extends('layouts.public')

@section('title', 'Kategori — Jatrilrun')

@section('content')
<div x-data="categoryDetail({ slug: @js($slug), categoryId: @js($categoryId), role: @js(auth()->user()?->role) })"
    data-surface="light" class="bg-surface px-6 pb-24 pt-32 lg:px-40">

    {{-- Memuat / gagal / tidak ditemukan --}}
    <div x-cloak x-show="loading || notFound || error" class="mx-auto flex max-w-[1120px] flex-col items-start gap-6">
        <p x-show="loading" class="text-body text-ink-soft">Memuat kategori…</p>

        <div x-cloak x-show="notFound" class="flex flex-col items-start gap-6">
            <h1 class="text-heading font-bold">Kategori tidak ditemukan.</h1>
            <p class="text-body text-ink-soft">Kategori ini belum tersedia atau tautannya salah.</p>
            <x-ui.button variant="secondary" size="cta" :href="url('/events')" class="min-w-44">Kembali ke daftar event</x-ui.button>
        </div>

        <p x-cloak x-show="error" x-text="error" class="text-body-sm text-error-text"></p>
    </div>

    <template x-if="category">
        <div class="mx-auto flex max-w-[1120px] flex-col gap-12">

            <nav aria-label="Breadcrumb" class="flex flex-wrap items-start gap-2">
                <x-ui.link-pill :href="url('/events')" class="w-20">Event</x-ui.link-pill>
                <span class="text-body-sm text-ink-soft" aria-hidden="true">/</span>
                <x-ui.link-pill href="#" x-bind:href="category.eventUrl" class="w-auto" x-text="category.eventName"></x-ui.link-pill>
                <span class="text-body-sm text-ink-soft" aria-hidden="true">/</span>
                <x-ui.link-pill :href="url()->current()" aria-current="page" class="w-auto" x-text="category.distance"></x-ui.link-pill>
            </nav>

            <p class="text-label font-medium text-accent" x-text="category.eyebrow"></p>

            <header class="flex flex-col gap-2">
                <h1 class="text-4xl/tight font-bold lg:text-headline-sm" x-text="category.headline"></h1>
                <p class="text-body text-ink-soft" x-text="category.summary"></p>
            </header>

            {{-- Statistik rute --}}
            <dl class="grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                <template x-for="stat in category.stats" :key="stat.label">
                    <div class="flex flex-col gap-3 rounded-panel bg-surface-subtle p-6">
                        <dt class="text-body-sm text-ink-soft" x-text="stat.label"></dt>
                        <dd class="text-heading font-bold text-ink" x-text="stat.value"></dd>
                        <dd class="text-caption text-ink-soft" x-text="stat.note"></dd>
                    </div>
                </template>
            </dl>

            {{-- Rute dan checkpoint --}}
            <section class="flex flex-col gap-8">
                <div class="flex flex-col gap-2">
                    <h2 class="text-section font-bold">Rute &amp; elevasi</h2>
                    <p class="text-body-sm text-ink-soft">Kenali lintasan sebelum race day.</p>
                </div>

                {{-- Peta rute (Leaflet) dari GeoJSON; checkpoint ikut tampil sebagai penanda. --}}
                <div x-show="category.route.geojsonUrl" x-cloak class="flex flex-col gap-4">
                    <div x-ref="map" class="z-0 h-[420px] w-full overflow-hidden rounded-panel border border-line bg-surface-subtle" role="img" aria-label="Peta rute"></div>
                    <p x-cloak x-show="mapMessage" x-text="mapMessage" class="text-caption text-ink-soft"></p>
                </div>

                <div x-show="!category.route.geojsonUrl" class="flex flex-col items-center gap-4 rounded-panel bg-surface-subtle p-8 text-center">
                    <x-ui.icon name="map-pin" class="size-12 text-ink" />
                    <h3 class="text-title font-bold">Rute akan tampil di sini</h3>
                    <p class="max-w-160 text-body-sm text-ink-soft">Peta rute muncul setelah penyelenggara mengunggah GPX resmi.</p>
                </div>

                {{-- Unduh: GPX hasil konversi GeoJSON (checkpoint terbaru) dan GPX asli unggahan penyelenggara. --}}
                <div x-show="category.route.gpxUrl" x-cloak class="flex flex-col gap-3">
                    <div class="flex flex-wrap gap-3">
                        <x-ui.button variant="primary" size="cta" class="min-w-46" href="#" x-bind:href="category.route.gpxUrl" download>Unduh GPX</x-ui.button>
                        <x-ui.button variant="secondary" size="cta" class="min-w-46" href="#" x-bind:href="category.route.originalGpxUrl" x-show="category.route.originalGpxUrl" download>Unduh GPX asli</x-ui.button>
                    </div>
                    <p class="text-caption text-ink-soft">GPX memuat rute dan checkpoint terbaru dari penyelenggara. Jika ada rute yang terasa berbeda, unduh GPX asli.</p>
                </div>

                <div class="flex flex-col gap-2">
                    <h2 class="text-section font-bold">Checkpoint &amp; aid station</h2>
                    <p class="text-body-sm text-ink-soft">Rencanakan ritme lari dan kebutuhan logistikmu.</p>
                </div>

                <div class="overflow-hidden rounded-control border border-line bg-surface">
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[640px] table-fixed text-left">
                            <thead class="bg-surface-subtle text-caption text-ink-soft">
                                <tr>
                                    <th scope="col" class="w-2/5 p-4 font-normal">Titik</th>
                                    <th scope="col" class="w-1/5 p-4 font-normal">Jarak</th>
                                    <th scope="col" class="w-2/5 p-4 font-normal">Batas waktu</th>
                                </tr>
                            </thead>
                            <tbody class="text-body-sm text-ink">
                                <template x-for="(point, i) in category.checkpoints" :key="i">
                                    <tr class="border-t border-line">
                                        <th scope="row" class="p-4 font-normal" x-text="point.name"></th>
                                        <td class="p-4" x-text="point.km"></td>
                                        <td class="p-4" x-text="point.limit"></td>
                                    </tr>
                                </template>
                                <tr x-show="!category.checkpoints.length" class="border-t border-line">
                                    <td colspan="3" class="p-4 text-ink-soft">Checkpoint belum tersedia.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>

            {{-- Perlengkapan dan aturan --}}
            <div class="flex flex-col gap-10">
                <section class="flex flex-col gap-6 rounded-panel bg-surface-subtle p-8">
                    <h2 class="text-section font-bold">Perlengkapan wajib</h2>

                    <ul class="flex flex-col gap-6">
                        <template x-for="item in category.gear" :key="item">
                            <li class="flex items-start gap-3 text-body text-ink">
                                <x-ui.icon name="check-circle" class="mt-[3px] size-5 shrink-0" />
                                <span x-text="item"></span>
                            </li>
                        </template>
                    </ul>

                    <p x-show="!category.gear.length" class="text-body-sm text-ink-soft">Perlengkapan wajib belum diumumkan.</p>
                    <p class="text-caption text-ink-soft">Periksa pembaruan teknis dari penyelenggara sebelum race day.</p>
                </section>

                <section class="flex flex-col gap-6 rounded-panel bg-surface-subtle p-8">
                    <h2 class="text-section font-bold">Aturan &amp; fasilitas</h2>

                    <template x-for="rule in category.rules" :key="rule">
                        <p class="text-body-sm text-ink-soft" x-text="rule"></p>
                    </template>

                    <x-ui.button variant="link" size="cta" class="min-w-40 self-start" :href="url('/faq')">Lihat FAQ</x-ui.button>
                </section>
            </div>

            {{-- Registrasi --}}
            <section class="flex flex-col gap-6 rounded-panel bg-inverse p-10 text-inverse-ink">
                <span class="inline-flex h-7 min-w-36 items-center justify-center self-start whitespace-nowrap rounded-full px-2 text-caption"
                    :class="{
                        'bg-category-trail text-on-solid': category.badge.tone === 'trail',
                        'bg-category-run text-on-solid': category.badge.tone === 'run',
                        'bg-surface-subtle text-ink-soft': category.badge.tone === 'neutral',
                    }"
                    x-text="category.badge.label"></span>

                <p class="text-4xl/tight font-bold lg:text-headline-sm" x-text="category.price"></p>
                <p class="text-body-sm text-on-dark-secondary">Biaya pendaftaran per peserta</p>

                <hr class="border-line-strong">

                <dl class="grid gap-6 md:grid-cols-3 md:gap-8">
                    <template x-for="fact in category.facts" :key="fact.term">
                        <div class="flex flex-col gap-1.5">
                            <dt class="text-caption text-on-dark-secondary" x-text="fact.term"></dt>
                            <dd class="text-label font-medium text-inverse-ink" x-text="fact.value"></dd>
                        </div>
                    </template>
                </dl>

                <x-ui.button size="xl" class="min-w-66 self-start" href="#" x-bind:href="cta.href" x-show="cta.href" x-text="cta.label"></x-ui.button>
                <x-ui.button variant="secondary" size="xl" class="min-w-66 self-start" :href="null" :disabled="true" x-show="!cta.href" x-text="cta.label"></x-ui.button>

                <p class="text-body-sm text-on-dark-secondary">Lengkapi profil runner sebelum mengonfirmasi registrasi.</p>

                <x-ui.link-pill theme="dark" href="#" x-bind:href="category.eventUrl" class="w-55 self-start border border-line-strong">Kembali ke event</x-ui.link-pill>
            </section>
        </div>
    </template>
</div>
@endsection
