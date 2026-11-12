{{-- Form event bersama (Tambah & Edit). Props: $mode (create|edit), $event (array|null), $canDelete, $listUrl, $afterSave --}}
@php
    $isEdit = ($mode ?? 'create') === 'edit';
    $event = $event ?? null;
    $canDelete = $canDelete ?? false;
    $config = ['afterSave' => $afterSave ?? $listUrl, 'listUrl' => $listUrl, 'mode' => $mode ?? 'create', 'id' => $id ?? null, 'image' => asset('images/events/merapi-run.jpg')];
    $panel = 'flex flex-col gap-6 rounded-panel border border-line bg-surface p-6';
    $th = 'px-4 py-3 text-center text-caption text-ink-soft first:text-left';
    $cell = 'min-w-0 px-4 py-2 text-center text-body-sm first:text-left';
    $cellInput = 'h-10 w-full rounded-sm border border-transparent bg-transparent px-2 text-center text-body-sm hover:border-line focus:border-brand focus:outline-none';
@endphp

    <form class="flex flex-col gap-8" x-data="adminEventForm(@js($event), @js($config))" @submit.prevent="submit()" novalidate>
        <p class="text-caption text-ink-soft">{{ request()->is('superadmin*') ? 'Superadmin' : 'Admin' }} / Event Management</p>

        <div class="flex flex-col gap-2">
            <h1 class="text-heading font-bold">{{ $isEdit ? 'Edit Event' : 'Tambah event' }}</h1>
            <p class="text-body text-ink-soft" @if ($isEdit) x-text="form.name" @endif>{{ $isEdit ? ($event['name'] ?? '') : 'Lengkapi informasi, kategori, rute, dan kebijakan sebelum membuat event.' }}</p>
        </div>

        {{-- Informasi umum --}}
        <section class="{{ $panel }}">
            <h2 class="text-section font-bold">Informasi umum</h2>
            <div class="grid gap-6 md:grid-cols-2">
                <x-ui.input label="Nama event" name="name" placeholder="Merapi Run 2027" x-model="form.name" error="errors.name" />
                <x-ui.input label="Slug" name="slug" placeholder="merapi-run-2027" x-model="form.slug" />
                <x-ui.select label="Jenis event" name="type" x-model="form.type" :options="['run' => 'Run', 'trail' => 'Trail Run']" />
                <x-ui.input label="Penyelenggara" name="organizer" placeholder="Jatrilrun" x-model="form.organizer" />
                <x-ui.input label="Tanggal mulai" name="start_date" type="date" iconEnd="calendar-blank" x-model="form.start_date" error="errors.start_date" />
                <x-ui.input label="Tanggal selesai" name="end_date" type="date" iconEnd="calendar-blank" x-model="form.end_date" />
                <x-ui.input label="Lokasi" name="location" placeholder="Sleman" x-model="form.location" />
                <x-ui.select label="Status" name="status" x-model="form.status" :options="['draft' => 'Draft', 'published' => 'Published']" />
                <x-ui.input label="Latitude" name="latitude" placeholder="-7.5407" x-model="form.latitude" />
                <x-ui.input label="Longitude" name="longitude" placeholder="110.4461" x-model="form.longitude" />
            </div>

            <div class="flex flex-col gap-2">
                <label for="description" class="text-label font-medium">Deskripsi</label>
                <textarea id="description" name="description" rows="4" x-model="form.description" placeholder="Event lari di kawasan Merapi dengan kategori 30K dan 50K."
                    class="min-h-28 w-full resize-y rounded-control border border-line bg-surface p-4 text-body-sm placeholder:text-ink-soft hover:border-line-strong focus:border-brand focus:outline-none"></textarea>
            </div>

            <div class="flex flex-col gap-3">
                <p class="text-label font-medium">Banner event</p>
                <div class="h-55 w-full overflow-hidden rounded-sm bg-surface-subtle">
                    <img x-cloak x-show="bannerUrl" :src="bannerUrl" alt="Pratinjau banner event" class="size-full object-cover">
                    <img x-show="!bannerUrl" src="{{ asset('images/events/merapi-run.jpg') }}" alt="" class="size-full object-cover opacity-60">
                </div>
                <p class="text-caption text-ink-soft" x-text="bannerName ? bannerName + ' · Pratinjau banner' : 'Belum ada banner · Pratinjau visual konsep'"></p>
                <input type="file" id="banner" accept="image/*" class="sr-only" @change="pickBanner($event)">
                <x-runner.button variant="secondary" class="w-full sm:w-46" @click="document.getElementById('banner').click()">Ganti banner</x-runner.button>
            </div>
        </section>

        {{-- Kategori --}}
        <section class="{{ $panel }}">
            <h2 class="text-section font-bold">Kategori event</h2>
            <div class="overflow-x-auto rounded-control border border-line bg-surface">
                <div class="min-w-160">
                    <div class="grid grid-cols-[1fr_1.4fr_1fr_1fr_44px] items-center bg-surface-subtle">
                        <span class="{{ $th }}">Kategori</span><span class="{{ $th }}">Harga</span><span class="{{ $th }}">Kuota</span><span class="{{ $th }}">Level</span><span></span>
                    </div>
                    <template x-for="(c, i) in categories" :key="c.key">
                        <div class="grid grid-cols-[1fr_1.4fr_1fr_1fr_44px] items-center border-t border-line">
                            <div class="{{ $cell }}"><input type="text" x-model="c.name" aria-label="Nama kategori" placeholder="30K" class="{{ $cellInput }} text-left"></div>
                            <div class="{{ $cell }}"><input type="text" inputmode="numeric" x-model="c.price" aria-label="Harga" placeholder="Rp450.000" class="{{ $cellInput }}"></div>
                            <div class="{{ $cell }}"><input type="text" inputmode="numeric" x-model="c.quota" aria-label="Kuota" placeholder="300" class="{{ $cellInput }}"></div>
                            <div class="{{ $cell }}"><input type="text" inputmode="numeric" x-model="c.level" aria-label="Level" placeholder="2" class="{{ $cellInput }}"></div>
                            <button type="button" class="flex size-10 items-center justify-center rounded-sm text-ink-soft hover:text-error-text" :aria-label="'Hapus kategori ' + (c.name || (i + 1))" @click="removeCategory(i)"><x-runner.icon name="x" class="size-4" /></button>
                        </div>
                    </template>
                </div>
            </div>
            <x-runner.button variant="secondary" class="w-full sm:w-52" @click="addCategory()">Tambah kategori</x-runner.button>
        </section>

        {{-- Rute & checkpoint --}}
        <section class="{{ $panel }}">
            <h2 class="text-section font-bold">Rute &amp; checkpoint</h2>

            <div class="flex flex-wrap gap-2" role="tablist" aria-label="Kategori rute">
                <template x-for="c in categories" :key="c.key">
                    <button type="button" role="tab" :aria-selected="activeKey === c.key" @click="activeKey = c.key"
                        class="h-11 min-w-28 rounded-full px-3 text-label font-medium transition-colors hover:bg-surface-subtle"
                        :class="activeKey === c.key ? 'text-accent' : 'text-ink'" x-text="c.name || 'Kategori'"></button>
                </template>
            </div>

            <template x-if="active">
                <div class="flex flex-col gap-6">
                    <div class="grid gap-6 md:grid-cols-3">
                        <x-ui.input label="Jarak" name="distance" placeholder="30 km" x-model="active.distance" />
                        <x-ui.input label="Elevation gain" name="gain" placeholder="1.450 m" x-model="active.gain" />
                        <x-ui.input label="Elevation loss" name="loss" placeholder="1.280 m" x-model="active.loss" />
                    </div>
                    <div class="grid gap-6 md:grid-cols-[1fr_2fr]">
                        <x-ui.input label="Titik tertinggi" name="peak" placeholder="2.100 m" x-model="active.peak" />
                        <div class="flex flex-col gap-2">
                            <label for="gpx" class="text-label font-medium">File GPX</label>
                            <input id="gpx" type="file" accept=".gpx" @change="active.gpx = $event.target.files[0]?.name ?? ''"
                                class="h-13 w-full cursor-pointer rounded-control border border-line bg-surface px-4 py-3.5 text-body-sm file:mr-3 file:cursor-pointer file:border-0 file:bg-transparent file:font-medium file:text-accent hover:border-line-strong focus:border-brand focus:outline-none">
                        </div>
                    </div>

                    <div class="overflow-x-auto rounded-control border border-line bg-surface">
                        <div class="min-w-160">
                            <div class="grid grid-cols-[1.6fr_1fr_1fr_1fr_44px] items-center bg-surface-subtle">
                                <span class="{{ $th }}">Nama titik</span><span class="{{ $th }}">Jarak</span><span class="{{ $th }}">Elevasi</span><span class="{{ $th }}">Cut-off</span><span></span>
                            </div>
                            <template x-for="(p, i) in active.points" :key="p.key">
                                <div class="grid grid-cols-[1.6fr_1fr_1fr_1fr_44px] items-center border-t border-line">
                                    <div class="{{ $cell }}"><input type="text" x-model="p.name" aria-label="Nama titik" placeholder="Aid station 1" class="{{ $cellInput }} text-left"></div>
                                    <div class="{{ $cell }}"><input type="text" x-model="p.km" aria-label="Jarak titik" placeholder="KM 10" class="{{ $cellInput }}"></div>
                                    <div class="{{ $cell }}"><input type="text" x-model="p.elevation" aria-label="Elevasi titik" placeholder="850 m" class="{{ $cellInput }}"></div>
                                    <div class="{{ $cell }}"><input type="text" x-model="p.cutoff" aria-label="Cut-off" placeholder="—" class="{{ $cellInput }}"></div>
                                    <button type="button" class="flex size-10 items-center justify-center rounded-sm text-ink-soft hover:text-error-text" :aria-label="'Hapus titik ' + (p.name || (i + 1))" @click="active.points.splice(i, 1)"><x-runner.icon name="x" class="size-4" /></button>
                                </div>
                            </template>
                        </div>
                    </div>
                    <x-runner.button variant="secondary" class="w-full sm:w-58" @click="addPoint()">Tambah checkpoint</x-runner.button>
                </div>
            </template>
            <p x-cloak x-show="!active" class="text-body-sm text-ink-soft">Tambahkan kategori terlebih dahulu untuk mengisi rute.</p>
        </section>

        {{-- Kebijakan refund --}}
        <section class="{{ $panel }}">
            <h2 class="text-section font-bold">Kebijakan refund</h2>
            <div class="grid gap-6 md:grid-cols-2">
                <x-ui.input label="Batas pengajuan" name="refund_deadline" placeholder="H-14" x-model="form.refund_deadline" />
                <x-ui.input label="Persentase refund" name="refund_percent" placeholder="80%" x-model="form.refund_percent" />
            </div>
        </section>

        <div class="flex flex-wrap gap-4">
            <x-runner.button type="submit" class="w-full sm:w-56">{{ $isEdit ? 'Simpan perubahan' : 'Buat event' }}</x-runner.button>
            <x-runner.button :href="$listUrl" variant="secondary" class="w-full sm:w-30">Batal</x-runner.button>
            @if ($isEdit && $canDelete)
                <button type="button" aria-label="Hapus event" title="Hapus event" @click="confirmDelete = true"
                    class="flex size-12 items-center justify-center rounded-control bg-error-bg text-error-text transition-colors duration-220 ease-out hover:bg-error-text hover:text-on-solid active:bg-error-text active:text-on-solid">
                    <x-runner.icon name="trash" class="size-6" />
                </button>
            @endif
        </div>

        @if ($isEdit && $canDelete)
            {{-- Konfirmasi hapus (wajib sebelum menghapus) --}}
            <div x-cloak x-show="confirmDelete" class="fixed inset-0 z-60 flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="delete-title" @keydown.escape.window="confirmDelete = false">
                <div class="absolute inset-0 bg-inverse/50" @click="confirmDelete = false"></div>
                <div class="relative flex w-full max-w-md flex-col gap-4 rounded-panel border border-line bg-surface p-6">
                    <h2 id="delete-title" class="text-title font-bold">Hapus event?</h2>
                    <p class="text-body-sm text-ink-soft">Event <span class="font-medium text-ink" x-text="form.name">{{ $event['name'] ?? '' }}</span> akan dihapus dan tidak bisa dikembalikan.</p>
                    <div class="flex flex-wrap gap-3">
                        <x-runner.button variant="danger" class="flex-1" @click="remove()">Hapus event</x-runner.button>
                        <x-runner.button variant="secondary" class="flex-1" @click="confirmDelete = false">Batal</x-runner.button>
                    </div>
                </div>
            </div>
        @endif
    </form>

@push('scripts')
<script>
    function adminEventForm(init, cfg) {
        // Event yang dibuat lewat form disimpan di browser (sementara); pakai datanya saat edit.
        const stored = cfg.mode === 'edit' ? window.adminStore.findEvent(cfg.id) : null;
        const legacy = !!stored && !stored.detail; // dibuat sebelum detail disimpan: tanggal mulai tidak diketahui
        if (stored) {
            // Event lama (dibuat sebelum detail disimpan) tidak punya detail: isi dari ringkasan, jangan pakai data dummy Bali.
            init = stored.detail ?? {
                name: stored.name,
                form: { name: stored.name, slug: stored.name.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, ''), location: stored.location, status: stored.status },
                categories: (stored.categories ?? []).map((name) => ({ name })),
            };
        }
        let seq = 0;
        const point = (p = {}) => ({ key: ++seq, name: p.name ?? '', km: p.km ?? '', elevation: p.elevation ?? '', cutoff: p.cutoff ?? '' });
        const category = (c = {}) => ({
            key: ++seq, name: c.name ?? '', price: c.price ?? '', quota: c.quota ?? '', level: c.level ?? '',
            distance: c.distance ?? '', gain: c.gain ?? '', loss: c.loss ?? '', peak: c.peak ?? '', gpx: c.gpx ?? '',
            points: (c.points?.length ? c.points : [{}]).map(point),
        });
        const categories = (init?.categories?.length ? init.categories : [{}]).map(category);
        return {
            form: Object.assign({ name: '', slug: '', type: 'run', organizer: '', start_date: '', end_date: '', location: '', status: 'draft', latitude: '', longitude: '', description: '', refund_deadline: '', refund_percent: '' }, init?.form ?? {}),
            categories,
            activeKey: categories[0].key,
            errors: {},
            confirmDelete: false,
            bannerUrl: init?.banner?.url ?? '',
            bannerName: init?.banner?.name ?? '',
            get active() { return this.categories.find((c) => c.key === this.activeKey) ?? null; },
            addCategory() { const c = category(); this.categories.push(c); this.activeKey = c.key; },
            removeCategory(i) {
                this.categories.splice(i, 1);
                if (!this.active) this.activeKey = this.categories[0]?.key ?? null;
            },
            addPoint() { this.active?.points.push(point()); },
            pickBanner(e) {
                const f = e.target.files[0];
                if (!f) return;
                this.bannerName = f.name;
                this.bannerUrl = URL.createObjectURL(f);
            },
            submit() {
                this.errors = {};
                if (!this.form.name.trim()) this.errors.name = 'Nama event wajib diisi.';
                if (!this.form.start_date && !legacy) this.errors.start_date = 'Tanggal mulai wajib diisi.';
                if (Object.keys(this.errors).length) return;
                // TODO: kirim ke API event admin (belum diintegrasikan). Sementara event baru disimpan di browser agar tampil di daftar.
                const f = this.form;
                const summary = {
                    name: f.name.trim(),
                    date: f.start_date ? window.adminStore.dateRange(f.start_date, f.end_date) : (stored?.date ?? ''),
                    location: f.location.trim(),
                    categories: this.categories.map((c) => c.name.trim()).filter(Boolean),
                    status: f.status,
                };
                const detail = { name: f.name.trim(), form: { ...f }, categories: JSON.parse(JSON.stringify(this.categories)) };
                if (cfg.mode === 'create') window.adminStore.addEvent({ ...summary, image: cfg.image, detail });
                else if (stored) window.adminStore.updateEvent(cfg.id, { ...summary, detail });
                window.location.href = cfg.afterSave;
            },
            remove() {
                // TODO: panggil API hapus event (belum diintegrasikan); sementara kembali ke daftar.
                if (stored) window.adminStore.removeEvent(cfg.id);
                window.location.href = cfg.listUrl;
            },
        };
    }
</script>
@endpush