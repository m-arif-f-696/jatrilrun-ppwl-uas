@extends('layouts.admin')

@section('title', 'Event Management')

@section('content')
    {{-- $access: lead (tambah/edit/hapus) | view (hanya lihat) | view_edit (lihat + edit, tanpa tambah/hapus) --}}
    @php
        $access = $access ?? 'lead';
        $isLead = $access === 'lead';
        $canEdit = in_array($access, ['lead', 'view_edit'], true);
        $subtitles = [
            'lead' => 'Akses Lead · Kelola, tambah, dan hapus event.',
            'view' => 'Akses View · Hanya melihat data event dan peserta.',
            'view_edit' => 'Akses View + Edit · Melihat dan mengedit event yang ditugaskan.',
        ];
        $subtitle = $subtitles[$access] ?? $subtitles['lead'];
        $emptySubtitle = $isLead ? 'Akses Lead · Mulai membuat event pertamamu.' : $subtitle;
        $editBase = $isLead ? url('/'.request()->segment(1).'/events') : url('/'.request()->segment(1).'/events/access/view-edit');
    @endphp

    <div class="flex flex-col gap-8" x-data="adminEvents({ empty: @js(request('state') === 'empty'), withStored: @js($isLead), editBase: @js($editBase), runnersBase: @js(url('/'.request()->segment(1).'/events')) })">
        <p class="text-caption text-ink-soft">{{ request()->is('superadmin*') ? 'Superadmin' : 'Admin' }} / Event Management</p>

        <div class="flex flex-col gap-2">
            <h1 class="text-heading font-bold">Event Management</h1>
            <p class="text-body text-ink-soft" x-text="events.length ? @js($subtitle) : @js($emptySubtitle)"></p>
        </div>

        {{-- Kosong --}}
        <section x-cloak x-show="!events.length" class="flex min-h-80 flex-col items-center justify-center gap-4 rounded-panel border border-line bg-surface p-8 text-center">
            <h2 class="text-heading font-bold">Belum ada event</h2>
            <p class="text-body text-ink-soft">{{ $isLead ? 'Event yang kamu buat akan muncul di sini.' : 'Event yang ditugaskan kepadamu akan muncul di sini.' }}</p>
            @if ($isLead)
                <x-runner.button :href="url('/'.request()->segment(1).'/events/create')" class="w-full sm:w-56"><x-runner.icon name="plus" class="size-5" />Tambah event</x-runner.button>
            @endif
        </section>

        {{-- Daftar --}}
        <template x-if="events.length">
            <div class="flex flex-col gap-8">
                <div class="grid gap-6 md:grid-cols-[1fr_364px]">
                    <x-ui.input label="Cari event" name="q" placeholder="Nama event" x-model="q" />
                    <x-ui.select label="Status" name="status" x-model="status" :options="['' => 'Semua status', 'published' => 'Published', 'draft' => 'Draft']" />
                </div>

                <div class="flex flex-col gap-6">
                    <template x-for="e in filtered" :key="e.id">
                        <article class="flex flex-col gap-6 rounded-panel border border-line bg-surface p-6 md:flex-row md:items-start">
                            <img :src="e.image" alt="" class="h-38 w-full rounded-sm object-cover md:w-60 md:shrink-0">
                            <div class="flex flex-1 flex-col items-start gap-3">
                                <span class="inline-flex h-7 min-w-30 items-center justify-center rounded-full px-2 text-caption"
                                    :class="e.status === 'published' ? 'bg-success-bg text-on-solid' : 'bg-surface-subtle text-ink-soft'"
                                    x-text="e.status === 'published' ? 'Published' : 'Draft'"></span>
                                <h3 class="text-title font-bold" x-text="e.name"></h3>
                                <p class="text-body-sm text-ink-soft" x-text="e.date + ' · ' + e.location"></p>
                                <p class="text-label font-medium text-accent" x-text="e.categories.join(' · ')"></p>
                            </div>
                            <div class="flex w-full flex-col gap-3 md:w-56">
                                <x-ui.button href="#" x-bind:href="runnersUrl(e)" class="w-full">Lihat pelari</x-ui.button>
                                @if ($canEdit)
                                    <x-ui.button href="#" x-bind:href="editBase + '/' + e.id + '/edit'" variant="secondary" class="w-full">Edit event</x-ui.button>
                                @endif
                            </div>
                        </article>
                    </template>

                    <p x-cloak x-show="!filtered.length" class="rounded-panel border border-line bg-surface p-8 text-center text-body text-ink-soft">Tidak ada event yang cocok dengan pencarianmu.</p>
                </div>

                @if ($isLead)
                    <x-runner.button :href="url('/'.request()->segment(1).'/events/create')" class="w-full"><x-runner.icon name="plus" class="size-5" />Tambah event</x-runner.button>
                @endif
            </div>
        </template>
    </div>
@endsection

@push('scripts')
<script>
        function adminEvents(cfg) {
        const events = [
            // DUMMY: ganti dengan data API saat endpoint event admin siap digunakan.
            { id: 1, name: 'Bali Trail Run 2026', date: '12–15 Oktober 2026', location: 'Bali', categories: ['30K', '50K', '100K'], status: 'published', image: @json(asset('images/events/bali-trail-run.jpg')),
              runners: [{ name: 'Ahmad Ahsin', bib: 'A1023' }, { name: 'Nadia', bib: 'A1024' }, { name: 'Raka', bib: 'A1025' }] },
            { id: 2, name: 'Merapi Run 2026', date: '24–25 November 2026', location: 'Sleman', categories: ['10K', '25K', '50K'], status: 'published', image: @json(asset('images/events/merapi-run.jpg')), runners: [] },
        ];
        // Setelah "Buat event": event baru tampil sebagai Draft (frame "Event berhasil dibuat").
        if (cfg.created) events.push({ id: 3, name: 'Merapi Run 2027', date: '24–25 November 2027', location: 'Sleman', categories: ['30K', '50K'], status: 'draft', image: @json(asset('images/events/merapi-run.jpg')), runners: [] });
        return {
            q: '',
            status: '',
            editBase: cfg.editBase,
            runnersBase: cfg.runnersBase,
            events: cfg.empty ? [] : events,
            matchesName(e) { const q = this.q.trim().toLowerCase(); return !!q && e.name.toLowerCase().includes(q); },
            matchesRunner(e) {
                const q = this.q.trim().toLowerCase();
                return !!q && e.runners.some((r) => r.name.toLowerCase().includes(q) || r.bib.toLowerCase().includes(q));
            },
            // Kalau event cocok karena ada runner-nya, bawa kata kunci ke halaman Runners.
            runnersUrl(e) {
                const base = this.runnersBase + '/' + e.id + '/runners';
                return this.matchesRunner(e) && !this.matchesName(e) ? base + '?q=' + encodeURIComponent(this.q.trim()) : base;
            },
            get filtered() {
                const empty = !this.q.trim();
                return this.events.filter((e) => (empty || this.matchesName(e) || this.matchesRunner(e)) && (!this.status || e.status === this.status));
            },
        };
    }
</script>
@endpush
