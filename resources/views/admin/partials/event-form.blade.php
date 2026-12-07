{{-- Form event bersama (Tambah & Edit). Props: $mode (create|edit), $event (array|null), $canDelete, $listUrl, $afterSave --}}
@php
    $isEdit = ($mode ?? 'create') === 'edit';
    $event = $event ?? null;
    $canDelete = $canDelete ?? false;
    $config = ['afterSave' => $afterSave ?? $listUrl, 'listUrl' => $listUrl, 'mode' => $mode ?? 'create', 'id' => $id ?? null, 'slug' => $slug ?? null, 'image' => asset('images/events/merapi-run.jpg')];
    $panel = 'flex flex-col gap-6 rounded-panel border border-line bg-surface p-6';
    $th = 'px-4 py-3 text-center text-caption text-ink-soft first:text-left';
    $cell = 'min-w-0 px-4 py-2 text-center text-body-sm first:text-left';
    $action = 'flex size-10 items-center justify-center rounded-sm text-ink-soft transition-colors';
@endphp

    <form class="flex flex-col gap-8" x-data="adminEventForm(@js($event), @js($config))" @submit.prevent="submit()" novalidate>
        <p class="text-caption text-ink-soft">{{ request()->is('superadmin*') ? 'Superadmin' : 'Admin' }} / Event Management</p>

        <div class="flex flex-col gap-2">
            <h1 class="text-heading font-bold">{{ $isEdit ? 'Edit Event' : 'Tambah event' }}</h1>
            <p class="text-body text-ink-soft" @if ($isEdit) x-text="form.name + permissionCaption" @endif>{{ $isEdit ? ($event['name'] ?? '') : 'Lengkapi informasi, kategori, rute, dan kebijakan sebelum membuat event.' }}</p>
        </div>

        <p x-cloak x-show="loading" class="text-body-sm text-ink-soft" role="status">Memuat data event…</p>

        @if ($isEdit)
            <p x-cloak x-show="!loading && permission === 'VIEW'" role="status" class="rounded-control bg-surface-subtle px-4 py-3 text-body-sm text-ink-soft">
                Anda hanya memiliki akses <span class="font-semibold text-ink">View</span> pada event ini, jadi perubahan tidak dapat disimpan.
            </p>
        @endif

        {{-- Informasi umum --}}
        <section class="{{ $panel }}">
            <h2 class="text-section font-bold">Informasi umum</h2>
            <div class="grid gap-6 md:grid-cols-2">
                <div class="md:col-span-2">
                    <x-ui.input label="Nama event" name="name" placeholder="Merapi Run 2027" x-model="form.name" error="errors.name" />
                </div>
                <x-ui.select label="Jenis event" name="type" x-model="form.type" :options="['run' => 'Run', 'trail_run' => 'Trail Run']" />
                <div x-data="organizerOptions()">
                    <x-ui.select label="Penyelenggara" name="organizer_id" placeholder="Pilih penyelenggara" x-model="form.organizer_id" :sync-query="false" options-from="organizerSelectOptions(selectOptions)" error="errors.organizer_id" x-bind:disabled="isEdit && !isLeader" />
                </div>
                <x-ui.input label="Tanggal mulai" name="start_date" type="date" iconEnd="calendar-blank" x-model="form.start_date" error="errors.start_date" />
                <x-ui.input label="Tanggal selesai" name="end_date" type="date" iconEnd="calendar-blank" x-model="form.end_date" />
                <x-ui.input label="Mulai Registrasi" name="registration_start" type="date" iconEnd="calendar-blank" x-model="form.registration_start" />
                <x-ui.input label="Akhir Registrasi" name="registration_end" type="date" iconEnd="calendar-blank" x-model="form.registration_end" />
                <div class="md:col-span-2">
                    <x-ui.input label="Lokasi" name="location" placeholder="Sleman" x-model="form.location" />
                </div>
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
                <x-runner.button variant="secondary" class="w-full sm:w-46" @click="openModal('banner')" x-text="bannerUrl ? 'Ganti banner' : 'Tambah banner'">Ganti banner</x-runner.button>
            </div>
        </section>

        {{-- Kategori --}}
        <section class="{{ $panel }}">
            <h2 class="text-section font-bold">Kategori event</h2>
            <div class="overflow-x-auto rounded-control border border-line bg-surface">
                <div class="min-w-160">
                    <div class="grid {{ $isEdit ? 'grid-cols-[1fr_1.2fr_0.9fr_0.9fr_96px]' : 'grid-cols-[1fr_1.4fr_1fr_96px]' }} items-center bg-surface-subtle">
                        <span class="{{ $th }}">Kategori</span><span class="{{ $th }}">Harga</span><span class="{{ $th }}">Max kuota</span>@if ($isEdit)<span class="{{ $th }}">Sisa kuota</span>@endif<span></span>
                    </div>
                    <template x-for="(c, i) in categories" :key="c.key">
                        <div class="grid {{ $isEdit ? 'grid-cols-[1fr_1.2fr_0.9fr_0.9fr_96px]' : 'grid-cols-[1fr_1.4fr_1fr_96px]' }} items-center border-t border-line">
                            <div class="{{ $cell }} truncate font-medium" x-text="c.name || '—'"></div>
                            <div class="{{ $cell }}" x-text="c.price || '—'"></div>
                            <div class="{{ $cell }}" x-text="c.max_participant !== '' && c.max_participant !== null && c.max_participant !== undefined ? c.max_participant : '—'"></div>
                            @if ($isEdit)
                                <div class="{{ $cell }}" x-text="c.quota !== '' && c.quota !== null && c.quota !== undefined ? c.quota : '—'"></div>
                            @endif
                            <div class="flex items-center justify-end gap-1 pr-2">
                                <button type="button" class="{{ $action }} hover:text-accent" :aria-label="'Edit kategori ' + (c.name || (i + 1))" @click="openModal('category', i)"><x-ui.icon name="pencil-simple" class="size-5" /></button>
                                <button type="button" class="{{ $action }} hover:text-error-text" :aria-label="'Hapus kategori ' + (c.name || (i + 1))" @click="removeCategory(i)" x-bind:disabled="isSaving"><x-ui.icon name="trash" class="size-5" /></button>
                            </div>
                        </div>
                    </template>
                    <p x-cloak x-show="categories.length === 0" class="border-t border-line px-4 py-8 text-center text-body-sm text-ink-soft">Belum ada kategori</p>
                </div>
            </div>
            <x-runner.button variant="secondary" class="w-full sm:w-52" @click="openModal('category')">Tambah kategori</x-runner.button>
            <p x-cloak x-show="errors.categories" x-text="errors.categories" class="text-caption text-error-text"></p>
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

            {{-- Pratinjau rute dari GPX kategori aktif --}}
            <div x-cloak x-show="active" x-data="routePreview(() => active)" class="relative isolate h-80 w-full overflow-hidden rounded-control border border-line bg-surface-subtle">
                <div x-ref="map" class="size-full"></div>
                <p x-show="!hasRoute" class="absolute inset-0 z-[1000] flex items-center justify-center bg-surface-subtle/90 px-4 text-center text-body-sm text-ink-soft">Belum ada pratinjau rute. Unggah file GPX di kategori ini.</p>
            </div>

            <template x-if="active">
                <div class="flex flex-col gap-6">
                    <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                        <x-ui.input label="Jarak" name="distance" placeholder="30 km" x-model="active.distance" />
                        <x-ui.input label="Elevation gain" name="gain" placeholder="1.450 m" x-model="active.gain" />
                        <x-ui.input label="Elevation loss" name="loss" placeholder="1.280 m" x-model="active.loss" />
                        <x-ui.input label="Titik tertinggi" name="peak" placeholder="2.100 m" x-model="active.peak" />
                    </div>

                    <div class="overflow-x-auto rounded-control border border-line bg-surface">
                        <div class="min-w-160">
                            <div class="grid grid-cols-[1.6fr_1fr_1.2fr_1fr_1fr_96px] items-center bg-surface-subtle">
                                <span class="{{ $th }}">Nama titik</span><span class="{{ $th }}">Jarak</span><span class="{{ $th }}">Tipe</span><span class="{{ $th }}">Elevasi</span><span class="{{ $th }}">Cut-off</span><span></span>
                            </div>
                            <template x-for="(p, i) in active.points" :key="p.key">
                                <div class="grid grid-cols-[1.6fr_1fr_1.2fr_1fr_1fr_96px] items-center border-t border-line">
                                    <div class="{{ $cell }} truncate font-medium" x-text="p.name || '—'"></div>
                                    <div class="{{ $cell }}" x-text="p.km || '—'"></div>
                                    <div class="{{ $cell }}" x-text="pointTypes.find((t) => t.value === p.type)?.label ?? '—'"></div>
                                    <div class="{{ $cell }}" x-text="p.elevation || '—'"></div>
                                    <div class="{{ $cell }}" x-text="p.cutoff || '—'"></div>
                                    <div class="flex items-center justify-end gap-1 pr-2">
                                        <button type="button" class="{{ $action }} hover:text-accent" :aria-label="'Edit titik ' + (p.name || (i + 1))" @click="openModal('checkpoint', i)"><x-ui.icon name="pencil-simple" class="size-5" /></button>
                                        <button type="button" class="{{ $action }} hover:text-error-text" :aria-label="'Hapus titik ' + (p.name || (i + 1))" @click="removePoint(i)" x-bind:disabled="isSaving"><x-ui.icon name="trash" class="size-5" /></button>
                                    </div>
                                </div>
                            </template>
                            <p x-cloak x-show="active.points.length === 0" class="border-t border-line px-4 py-8 text-center text-body-sm text-ink-soft">Belum ada rute</p>
                        </div>
                    </div>
                    <x-runner.button variant="secondary" class="w-full sm:w-58" @click="openModal('checkpoint')">Tambah checkpoint</x-runner.button>
                </div>
            </template>
            <p x-cloak x-show="!active" class="text-body-sm text-ink-soft">Belum ada kategori. Tambahkan kategori terlebih dahulu untuk mengisi rute.</p>
        </section>

        {{-- Kebijakan refund --}}
        <section class="{{ $panel }}">
            <h2 class="text-section font-bold">Kebijakan refund</h2>
            <div class="grid gap-6 md:grid-cols-2">
                <x-ui.input label="Batas pengajuan" name="refund_deadline" type="date" iconEnd="calendar-blank" x-model="form.refund_deadline" error="errors.refund_terms" />
                <x-ui.input label="Persentase refund" name="refund_percent" placeholder="80%" x-model="form.refund_percent" />
            </div>
        </section>

        <p x-cloak x-show="errors.form" x-text="errors.form" role="alert" class="rounded-control bg-error-bg px-4 py-3 text-body-sm text-error-text"></p>

        <div class="flex flex-wrap gap-4">
            <x-runner.button type="submit" class="w-full sm:w-56" x-cloak x-show="canEdit" x-bind:disabled="isSubmitting">{{ $isEdit ? 'Simpan perubahan' : 'Buat event' }}</x-runner.button>
            @if ($isEdit && $canDelete)
                <x-runner.button class="w-full sm:w-56" x-cloak x-show="!loading && isLeader && form.status === 'draft'" x-bind:disabled="isChangingStatus" @click="confirmPublish = true">Publish event</x-runner.button>
            @endif
            <x-runner.button :href="$listUrl" variant="secondary" class="w-full sm:w-30">Batal</x-runner.button>
            @if ($isEdit && $canDelete)
                {{-- Draft: bisa dihapus. Sudah publish: tidak bisa dihapus, hanya dibatalkan (lihat di bawah). --}}
                <button type="button" aria-label="Hapus event" title="Hapus event" @click="confirmDelete = true" x-cloak x-show="isLeader && form.status === 'draft'"
                    class="flex size-12 items-center justify-center rounded-control bg-error-bg text-error-text transition-colors duration-220 ease-out hover:bg-error-text hover:text-on-solid active:bg-error-text active:text-on-solid">
                    <x-runner.icon name="trash" class="size-6" />
                </button>
                <x-runner.button variant="danger" class="w-full sm:w-auto" x-cloak x-show="isLeader && form.status === 'published'" @click="confirmCancel = true">Batalkan event</x-runner.button>
            @endif
        </div>

        @if ($isEdit && $canDelete)
            <p x-cloak x-show="!loading && isLeader && form.status === 'draft'" class="text-caption text-ink-soft">Event berstatus draft belum tampil ke pelari. Publish setelah data lengkap.</p>

            {{-- Konfirmasi publish event --}}
            <x-ui.confirm-modal show="confirmPublish" title="Publish event?" description="Event akan tampil ke pelari." icon="check-circle"
                on-confirm="publish()" loading="isChangingStatus" confirm-label="Publish event" cancel-label="Kembali" />

            {{-- Konfirmasi batalkan event --}}
            <x-ui.confirm-modal show="confirmCancel" title="Batalkan event?" icon="trash" variant="danger"
                on-confirm="cancelEvent()" loading="isChangingStatus" confirm-label="Batalkan event" cancel-label="Kembali">
                <p class="text-body-sm text-ink-soft">Event <span class="font-medium text-ink" x-text="form.name"></span> akan dibatalkan dan tidak bisa dipublish kembali.</p>
                <ul class="mt-3 list-disc space-y-1 pl-5 text-body-sm text-ink-soft">
                    <li>Pendaftaran ditutup dan seluruh check-in diblokir.</li>
                    <li>Semua peserta berbayar otomatis mendapat refund 100% dari saldo pembayaran bersih.</li>
                    <li>Refund diproses di menu User Requests tab Refund: peserta melengkapi rekening, lalu admin mencatat bukti transfer.</li>
                </ul>
            </x-ui.confirm-modal>

            {{-- Konfirmasi hapus (wajib sebelum menghapus) --}}
            <x-ui.confirm-modal show="confirmDelete" title="Hapus event?" icon="trash" variant="danger"
                on-confirm="remove()" loading="isDeleting" confirm-label="Hapus event" cancel-label="Batal">
                <p class="text-body-sm text-ink-soft">Event <span class="font-medium text-ink" x-text="form.name">{{ $event['name'] ?? '' }}</span> akan dihapus dan tidak bisa dikembalikan.</p>
            </x-ui.confirm-modal>
        @endif

        {{-- Modal: tambah kategori / tambah checkpoint / ganti banner --}}
        <div x-cloak x-show="toast.show" x-transition role="status" aria-live="polite"
            class="fixed bottom-6 right-6 z-70 max-w-sm rounded-control px-4 py-3 text-body-sm shadow-lg"
            :class="toast.type === 'error' ? 'bg-error-bg text-error-text' : 'bg-inverse text-on-solid'" x-text="toast.message"></div>
        <div x-cloak x-show="modal" class="fixed inset-0 z-60 flex items-center justify-center overflow-y-auto p-4" role="dialog" aria-modal="true" :aria-labelledby="'modal-title-' + modal"
            @keydown.escape.window="closeModal()" @keydown.enter="if ($event.target.tagName === 'INPUT') $event.preventDefault()">
            <div class="fixed inset-0 bg-inverse/50" @click="closeModal()"></div>

            {{-- Tambah kategori (+ buat tipe kategori) --}}
            <div class="contents" x-data="categoryTypeOptions()" @category-type-created.window="types.push($event.detail)">
            <div x-show="modal === 'category'" class="relative my-auto flex w-full max-w-140 flex-col gap-6 rounded-panel border border-line bg-surface p-6 sm:p-8">
                <x-runner.icon name="ticket" class="size-8" />
                <div class="flex flex-col gap-2">
                    <h2 id="modal-title-category" class="text-title font-bold" x-text="editIndex === null ? 'Tambah kategori' : 'Edit kategori'">Tambah kategori</h2>
                    <p class="text-body-sm text-ink-soft">Tentukan nama, biaya, dan kuota kategori.</p>
                </div>
                <x-ui.select label="Nama kategori" name="modal_category_type" placeholder="Pilih kategori" x-model="draftCategory.category_type_id" :sync-query="false" options-from="selectOptions" error="modalErrors.name"
                    x-on:change="pickCategoryType(findType($event.detail.value))">
                    <x-slot:footer>
                        <button type="button" class="flex w-full cursor-pointer items-center gap-2 px-4 py-3 text-left text-body-sm font-medium text-accent transition-colors hover:bg-surface-subtle" @click="open = false; openTypeModal()">
                            <x-ui.icon name="plus" class="size-4" /> Buat tipe kategori
                        </button>
                    </x-slot:footer>
                </x-ui.select>
                <x-ui.input label="Harga (Rp)" name="modal_category_price" placeholder="750000" x-model="draftCategory.price" />
                <div class="flex flex-col gap-1.5">
                    <x-ui.input label="Max kuota" name="modal_category_max_participant" placeholder="200" x-model="draftCategory.max_participant" error="modalErrors.max_participant" />
                    <p x-cloak x-show="isEdit && editIndex !== null && draftCategory.quota !== '' && draftCategory.quota !== null && draftCategory.quota !== undefined" class="text-caption text-ink-soft">
                        Sisa kuota saat ini: <span class="font-medium text-ink" x-text="draftCategory.quota"></span>
                    </p>
                </div>
                <div class="flex flex-col gap-2">
                    <input type="file" id="modal-gpx" accept=".gpx,.xml" class="sr-only" @change="uploadGpx($event.target.files[0]); $event.target.value = ''">
                    <x-runner.button variant="secondary" class="w-full" @click="document.getElementById('modal-gpx').click()" x-bind:disabled="uploading">
                        <span x-text="uploading ? 'Mengunggah…' : (draftCategory.gpx || 'GPX')">GPX</span>
                    </x-runner.button>
                    <p x-cloak x-show="modalErrors.gpx" x-text="modalErrors.gpx" class="text-caption text-error-text"></p>
                </div>
                <div class="flex flex-col gap-3">
                    <p class="text-label font-medium">Perlengkapan wajib</p>
                    <div class="flex flex-col gap-2 sm:flex-row sm:items-end">
                        <div class="min-w-0 flex-1">
                            <x-ui.input label="Nama perlengkapan" name="modal_gear_name" placeholder="Contoh: Headlamp" x-model="gearName" error="modalErrors.gear"
                                x-on:keydown.enter.prevent="addGear()" />
                        </div>
                        <x-runner.button variant="secondary" class="w-full sm:w-auto" @click="addGear()">Tambah</x-runner.button>
                    </div>
                    <label class="flex items-center gap-2 text-body-sm">
                        <input type="checkbox" x-model="gearRequired" class="size-4 accent-brand"> Wajib dibawa
                    </label>
                    <ul x-cloak x-show="draftCategory.mandatory_gears.length" class="flex flex-col gap-2">
                        <template x-for="(gear, i) in draftCategory.mandatory_gears" :key="i">
                            <li class="flex items-center justify-between gap-3 rounded-control border border-line px-4 py-2 text-body-sm">
                                <span class="min-w-0 truncate" x-text="gear.gear_name"></span>
                                <span class="flex items-center gap-2">
                                    <span class="text-caption text-ink-soft" x-text="gear.is_required ? 'Wajib' : 'Opsional'"></span>
                                    <button type="button" class="flex size-8 items-center justify-center rounded-sm text-ink-soft hover:text-error-text" :aria-label="'Hapus ' + gear.gear_name" @click="draftCategory.mandatory_gears.splice(i, 1)"><x-ui.icon name="trash" class="size-4" /></button>
                                </span>
                            </li>
                        </template>
                    </ul>
                </div>
                <div class="flex flex-col gap-2">
                    <x-runner.button class="w-full" @click="saveCategory()" x-bind:disabled="uploading || isSaving"><span x-text="isSaving ? 'Menyimpan…' : 'Simpan kategori'">Simpan kategori</span></x-runner.button>
                    <x-runner.button variant="ghost" class="w-full !justify-start" @click="closeModal()">Batal</x-runner.button>
                </div>
            </div>

            {{-- Buat tipe kategori --}}
            <div x-show="modal === 'categoryType'" class="relative my-auto flex w-full max-w-140 flex-col gap-6 rounded-panel border border-line bg-surface p-6 sm:p-8">
                <x-runner.icon name="ticket" class="size-8" />
                <div class="flex flex-col gap-2">
                    <h2 id="modal-title-categoryType" class="text-title font-bold">Buat tipe kategori</h2>
                    <p class="text-body-sm text-ink-soft">Tentukan nama dan jarak tipe kategori baru.</p>
                </div>
                <x-ui.input label="Nama tipe kategori" name="modal_type_name" placeholder="10K" x-model="draftType.name" error="typeErrors.name" />
                <x-ui.input label="Jarak (km)" name="modal_type_distance" placeholder="10" x-model="draftType.distance_km" error="typeErrors.distance_km" />
                <div class="flex flex-col gap-2">
                    <x-runner.button class="w-full" @click="saveType()" x-bind:disabled="isSaving"><span x-text="isSaving ? 'Menyimpan…' : 'Simpan tipe kategori'">Simpan tipe kategori</span></x-runner.button>
                    <x-runner.button variant="ghost" class="w-full !justify-start" @click="closeTypeModal()">Batal</x-runner.button>
                </div>
            </div>
            </div>

            {{-- Tambah checkpoint --}}
            <div x-show="modal === 'checkpoint'" class="relative my-auto flex w-full max-w-140 flex-col gap-6 rounded-panel border border-line bg-surface p-6 sm:p-8">
                <x-runner.icon name="flag-checkered" class="size-8" />
                <div class="flex flex-col gap-2">
                    <h2 id="modal-title-checkpoint" class="text-title font-bold" x-text="editIndex === null ? 'Tambah checkpoint' : 'Edit checkpoint'">Tambah checkpoint</h2>
                    <p class="text-body-sm text-ink-soft">Gunakan data rute resmi untuk lokasi dan batas waktu.</p>
                </div>
                <x-ui.input label="Nama titik" name="modal_point_name" placeholder="Checkpoint 2" x-model="draftPoint.name" error="modalErrors.name" />
                <div class="flex flex-col gap-2">
                    <p class="text-label font-medium">Tipe</p>
                    <div class="flex flex-wrap gap-3" role="radiogroup" aria-label="Tipe titik">
                        <template x-for="t in pointTypes" :key="t.value">
                            <button type="button" role="radio" :aria-checked="draftPoint.type === t.value" @click="draftPoint.type = t.value"
                                class="h-11 min-w-24 rounded-control border px-3 text-label font-medium transition-colors"
                                :class="draftPoint.type === t.value ? 'border-transparent bg-brand-soft text-accent' : 'border-line bg-surface text-ink hover:border-line-strong'" x-text="t.label"></button>
                        </template>
                    </div>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-ui.input label="Jarak (km)" name="modal_point_km" placeholder="22" x-model="draftPoint.km" />
                    <x-ui.input label="Elevasi (m)" name="modal_point_elevation" placeholder="1200" x-model="draftPoint.elevation" />
                </div>
                <x-ui.input label="Cut-off time" name="modal_point_cutoff" placeholder="HH:MM dari start" x-model="draftPoint.cutoff" inputmode="numeric" pattern="[0-9]{1,3}:[0-5][0-9]" maxlength="6" error="modalErrors.cutoff" @input="modalErrors.cutoff = null" />
                <div class="flex flex-col gap-2">
                    <x-runner.button class="w-full" @click="savePoint()" x-bind:disabled="isSaving"><span x-text="isSaving ? 'Menyimpan…' : 'Simpan checkpoint'">Simpan checkpoint</span></x-runner.button>
                    <x-runner.button variant="ghost" class="w-full !justify-start" @click="closeModal()">Batal</x-runner.button>
                </div>
            </div>

            {{-- Tambah / ganti banner --}}
            <div x-show="modal === 'banner'" class="relative my-auto flex w-full max-w-140 flex-col gap-6 rounded-panel border border-line bg-surface p-6 sm:p-8">
                <x-runner.icon name="upload-simple" class="size-8" />
                <div class="flex flex-col gap-2">
                    <h2 id="modal-title-banner" class="text-title font-bold" x-text="bannerUrl ? 'Ganti banner event' : 'Tambah banner event'">Ganti banner event</h2>
                    <p class="text-body-sm text-ink-soft">Pilih foto resmi event. Hindari teks penting di area yang berpotensi terpotong.</p>
                </div>
                <input type="file" id="modal-banner" accept="image/jpeg,image/png" class="sr-only" @change="draftBanner($event.target.files[0])">
                <label for="modal-banner" class="flex cursor-pointer flex-col items-center gap-3 rounded-panel border border-dashed bg-surface p-6 text-center transition-colors hover:border-line-strong"
                    :class="dragging ? 'border-brand bg-brand-soft' : 'border-line'"
                    @dragover.prevent="dragging = true" @dragleave.prevent="dragging = false" @drop.prevent="dragging = false; draftBanner($event.dataTransfer.files[0])">
                    <template x-if="pendingBanner.url">
                        <img :src="pendingBanner.url" alt="Pratinjau banner baru" class="h-40 w-full rounded-sm object-cover">
                    </template>
                    <x-runner.icon name="upload-simple" class="size-7 text-accent" />
                    <span class="text-label font-medium" x-text="pendingBanner.name || 'Pilih file atau tarik ke sini'">Pilih file atau tarik ke sini</span>
                    <span class="text-caption" :class="modalErrors.banner ? 'text-error-text' : 'text-ink-soft'" x-text="uploading ? 'Mengunggah…' : (modalErrors.banner || 'JPG atau PNG · Maksimal 5 MB')">JPG atau PNG · Maksimal 5 MB</span>
                </label>
                <div class="flex flex-col gap-2">
                    <x-runner.button class="w-full" @click="applyBanner()" x-bind:disabled="uploading">Gunakan banner</x-runner.button>
                    <x-runner.button variant="ghost" class="w-full !justify-start" @click="closeModal()">Batal</x-runner.button>
                </div>
            </div>
        </div>
    </form>

@push('scripts')
<script>
    function adminEventForm(init, cfg) {
        let seq = 0;
        // Draft form tambah event disimpan di sessionStorage agar tidak hilang saat halaman di-refresh.
        const draftKey = 'admin-event-draft:create';
        const readDraft = () => {
            if (cfg.mode !== 'create') return null;
            try { return JSON.parse(sessionStorage.getItem(draftKey) ?? 'null'); } catch (e) { return null; }
        };
        const draft = readDraft();
        if (draft) init = { form: draft.form, categories: draft.categories, banner: draft.banner };
        const point = (p = {}) => ({ key: ++seq, name: p.name ?? '', km: p.km ?? '', elevation: p.elevation ?? '', cutoff: p.cutoff ?? '', type: p.type ?? 'checkpoint', lat: p.lat ?? null, lon: p.lon ?? null });
        const gears = (list) => (list ?? []).map((g) => ({ gear_name: g.gear_name, is_required: g.is_required ?? true }));
        const category = (c = {}) => ({
            key: ++seq, id: c.id ?? null, name: c.name ?? '', category_type_id: c.category_type_id ?? '', type_distance: c.type_distance ?? null, price: c.price ?? '',
            max_participant: c.max_participant ?? c.quota ?? '', quota: c.quota ?? '',
            distance: c.distance ?? '', gain: c.gain ?? '', loss: c.loss ?? '', peak: c.peak ?? '', gpx: c.gpx ?? '', gpx_path: c.gpx_path ?? '', geo: c.geo ?? null, mandatory_gears: gears(c.mandatory_gears),
            points: (c.points ?? []).map(point),
        });
        const categories = (init?.categories ?? []).map(category);
        return {
            form: Object.assign({ name: '', slug: '', type: 'run', organizer_id: '', start_date: '', end_date: '', registration_start: '', registration_end: '', location: '', status: 'draft', latitude: '', longitude: '', description: '', refund_deadline: '', refund_percent: '' }, init?.form ?? {}),
            categories,
            activeKey: categories[draft?.activeIndex ?? 0]?.key ?? categories[0]?.key ?? null,
            init() {
                if (cfg.mode === 'edit') {
                    this.loadEvent();
                    return;
                }
                if (cfg.mode !== 'create') return;
                // Simpan ulang setiap ada perubahan isian.
                this.$watch(() => JSON.stringify(this.draftSnapshot()), (value) => {
                    try { sessionStorage.setItem(draftKey, value); } catch (e) { /* storage penuh/dinonaktifkan: abaikan */ }
                });
            },
            draftSnapshot() {
                return {
                    form: this.form,
                    categories: this.categories,
                    activeIndex: Math.max(this.categories.findIndex((c) => c.key === this.activeKey), 0),
                    banner: { url: this.bannerUrl, name: this.bannerName, path: this.bannerPath },
                };
            },
            errors: {},
            confirmDelete: false,
            confirmCancel: false,
            confirmPublish: false,
            isDeleting: false,
            isChangingStatus: false,
            loading: cfg.mode === 'edit',
            eventId: null,
            selectedOrganizer: null,
            isEdit: cfg.mode === 'edit',
            // Hak akses admin pada event ini (edit): LEADER | EDIT | VIEW | SUPERADMIN.
            permission: '',
            get canEdit() { return cfg.mode === 'create' || ['SUPERADMIN', 'LEADER', 'EDIT'].includes(this.permission); },
            get isLeader() { return ['SUPERADMIN', 'LEADER'].includes(this.permission); },
            get permissionCaption() {
                const labels = { SUPERADMIN: 'Superadmin', LEADER: 'Leader', EDIT: 'Edit', VIEW: 'View' };

                return this.permission ? ' - (' + (labels[this.permission] ?? this.permission) + ')' : '';
            },
            isSaving: false,
            toast: { show: false, message: '', type: 'success' },
            toastTimer: null,
            bannerUrl: init?.banner?.url ?? '',
            bannerName: init?.banner?.name ?? '',
            bannerPath: init?.banner?.path ?? '',
            get active() { return this.categories.find((c) => c.key === this.activeKey) ?? null; },
            organizerSelectOptions(options) {
                const list = [...(options ?? [])];
                if (this.selectedOrganizer?.id && !list.some((opt) => String(opt.value) === String(this.selectedOrganizer.id))) {
                    list.unshift({
                        value: this.selectedOrganizer.id,
                        label: this.selectedOrganizer.name,
                        description: this.selectedOrganizer.email ?? null,
                    });
                }

                return list;
            },
            modal: null,
            modalErrors: {},
            dragging: false,
            draftCategory: { name: '', category_type_id: '', type_distance: null, price: '', max_participant: '', quota: '', gpx: '', gpx_path: '', mandatory_gears: [], route: null },
            gearName: '',
            gearRequired: true,
            isSubmitting: false,
            draftPoint: { name: '', type: 'checkpoint', km: '', elevation: '', cutoff: '' },
            pendingBanner: { file: null, url: '', name: '', path: '' },
            uploading: false,
            pointTypes: [
                { value: 'start', label: 'Start' },
                { value: 'checkpoint', label: 'Checkpoint' },
                { value: 'aid_station', label: 'Aid Station' },
                { value: 'finish', label: 'Finish' },
            ],
            editIndex: null,
            openModal(name, index = null) {
                this.modalErrors = {};
                this.editIndex = index;
                if (name === 'category') {
                    const c = index === null ? {} : this.categories[index];
                    this.draftCategory = { name: c.name ?? '', category_type_id: c.category_type_id ?? '', type_distance: c.type_distance ?? null, price: c.price ?? '', max_participant: c.max_participant ?? c.quota ?? '', quota: c.quota ?? '', gpx: c.gpx ?? '', gpx_path: c.gpx_path ?? '', mandatory_gears: gears(c.mandatory_gears), route: null };
                    this.gearName = '';
                    this.gearRequired = true;
                }
                if (name === 'checkpoint') {
                    const p = index === null ? {} : this.active.points[index];
                    this.draftPoint = { name: p.name ?? '', type: p.type ?? 'checkpoint', km: p.km ?? '', elevation: p.elevation ?? '', cutoff: p.cutoff ?? '' };
                }
                if (name === 'banner') this.pendingBanner = { file: null, url: '', name: '', path: '' };
                this.modal = name;
            },
            closeModal() { this.modal = null; this.editIndex = null; },
            draftType: { name: '', distance_km: '' },
            typeErrors: {},
            // Buat tipe kategori dari dropdown kategori; draft kategori tetap tersimpan.
            openTypeModal() {
                this.draftType = { name: '', distance_km: '' };
                this.typeErrors = {};
                this.modal = 'categoryType';
            },
            closeTypeModal() { this.modal = 'category'; },
            async saveType() {
                const name = String(this.draftType.name).trim();
                const distance = String(this.draftType.distance_km).trim();
                this.typeErrors = {};
                if (!name) this.typeErrors.name = 'Nama tipe kategori wajib diisi.';
                if (distance === '' || !Number.isInteger(Number(distance)) || Number(distance) < 0) this.typeErrors.distance_km = 'Jarak harus berupa angka bulat (km).';
                if (Object.keys(this.typeErrors).length) return;

                this.isSaving = true;
                try {
                    const { data: response } = await window.axios.post('/api/categories-type', { name, distance_km: Number(distance) });
                    const type = response.data;
                    window.dispatchEvent(new CustomEvent('category-type-created', { detail: type }));
                    this.draftCategory.category_type_id = type.id;
                    this.pickCategoryType(type);
                    this.notify('Tipe kategori berhasil dibuat');
                    this.modal = 'category';
                } catch (error) {
                    const { errors, message } = window.parseHttpError(error);
                    this.typeErrors = { name: errors?.name?.[0] ?? errors?.name, distance_km: errors?.distance_km?.[0] ?? errors?.distance_km };
                    if (!this.typeErrors.name && !this.typeErrors.distance_km) this.notify(message || 'Gagal membuat tipe kategori.', 'error');
                } finally {
                    this.isSaving = false;
                }
            },
            addGear() {
                const name = this.gearName.trim();
                if (!name) { this.modalErrors = { ...this.modalErrors, gear: 'Nama perlengkapan wajib diisi.' }; return; }
                this.modalErrors = { ...this.modalErrors, gear: undefined };
                this.draftCategory.mandatory_gears.push({ gear_name: name, is_required: this.gearRequired });
                this.gearName = '';
            },
            // Nama kategori & jarak mengikuti tipe kategori yang dipilih.
            pickCategoryType(type) {
                this.draftCategory.name = type?.name ?? '';
                this.draftCategory.type_distance = type ? Number(type.distance_km) : null;
            },
            // Kategori diurutkan berdasarkan distance_km dari tipe kategorinya (terdekat dulu).
            sortCategories() {
                const distance = (c) => (c.type_distance === null || c.type_distance === undefined ? Infinity : Number(c.type_distance));
                this.categories.sort((a, b) => distance(a) - distance(b));
            },
            async saveCategory() {
                // Perlengkapan yang sudah diketik tapi belum ditambahkan ikut disimpan.
                if (this.gearName.trim()) this.addGear();
                if (!this.draftCategory.name.trim()) { this.modalErrors = { name: 'Pilih kategori terlebih dahulu.' }; return; }
                const { route, ...fields } = this.draftCategory;
                const data = { ...fields, name: fields.name.trim() };
                let target;

                if (this.isEdit) {
                    // Edit event: simpan langsung ke API saat aksi dikonfirmasi (POST kategori baru / PUT kategori lama).
                    const isNew = this.editIndex === null;
                    const saved = await this.mutate(async () => {
                        if (isNew) {
                            const { data: response } = await window.axios.post('/api/categories', { event_id: this.eventId, ...window.buildCategoryPayload(data) });
                            target = category({
                                ...data,
                                id: response.data.id,
                                max_participant: response.data.max_participant ?? data.max_participant,
                                quota: response.data.quota ?? response.data.max_participant ?? data.max_participant,
                            });
                            this.categories.push(target);
                        } else {
                            target = this.categories[this.editIndex];
                            const { data: response } = await window.axios.put('/api/categories/' + target.id, window.buildCategoryPayload(data));
                            Object.assign(target, data, {
                                max_participant: response.data?.max_participant ?? data.max_participant,
                                quota: response.data?.quota ?? target.quota,
                            });
                        }
                        // GPX yang baru dipilih di modal kategori baru: simpan rute-nya setelah kategori punya id.
                        if (route) {
                            this.applyRoute(target, route);
                            await this.saveRoute(target);
                        }
                    }, isNew ? 'Kategori berhasil ditambahkan' : 'Kategori berhasil diperbarui');
                    if (!saved) return;
                } else if (this.editIndex === null) {
                    target = category(data);
                    this.categories.push(target);
                    if (route) this.applyRoute(target, route);
                } else {
                    target = this.categories[this.editIndex];
                    Object.assign(target, data);
                    if (route) this.applyRoute(target, route);
                }

                this.activeKey = target.key;
                this.sortCategories();
                this.closeModal();
            },
            // Jalankan aksi API dengan indikator loading + toast hasil.
            async mutate(action, successMessage) {
                this.isSaving = true;
                try {
                    await action();
                    this.notify(successMessage);
                    return true;
                } catch (error) {
                    const { errors, message } = window.parseHttpError(error);
                    this.notify(message || Object.values(errors).join(' ') || 'Gagal menyimpan perubahan.', 'error');
                    return false;
                } finally {
                    this.isSaving = false;
                }
            },
            notify(message, type = 'success') {
                clearTimeout(this.toastTimer);
                this.toast = { show: true, message, type };
                this.toastTimer = setTimeout(() => { this.toast.show = false; }, 3500);
            },
            // PUT /api/categories/{id}/route: statistik + seluruh checkpoint kategori.
            async saveRoute(c) {
                await window.axios.put('/api/categories/' + c.id + '/route', window.buildRouteUpdatePayload(c));
                // File GPX sudah dipindah backend ke folder permanen; jangan kirim path temp lagi.
                c.gpx_path = '';
            },
            async savePoint() {
                if (!this.active) { this.modalErrors = { name: 'Tambahkan kategori terlebih dahulu.' }; return; }
                if (!this.draftPoint.name.trim()) { this.modalErrors = { name: 'Nama titik wajib diisi.' }; return; }
                const cutoff = String(this.draftPoint.cutoff ?? '').trim();
                if (cutoff && !/^\d{1,3}:[0-5]\d$/.test(cutoff)) {
                    this.modalErrors = { cutoff: 'Cut-off time harus berformat HH:MM, contoh 02:30.' };
                    return;
                }
                const data = { ...this.draftPoint, name: this.draftPoint.name.trim() };
                const target = this.active;
                const snapshot = JSON.parse(JSON.stringify(target.points));

                if (this.editIndex !== null) {
                    Object.assign(target.points[this.editIndex], data);
                } else {
                    // Ganti baris kosong bawaan bila belum diisi.
                    const blank = target.points.length === 1 && !target.points[0].name && !target.points[0].km;
                    if (blank) target.points.splice(0, 1);
                    target.points.push(point(data));
                }

                if (this.isEdit) {
                    const saved = await this.mutate(() => this.saveRoute(target), 'Checkpoint tersimpan');
                    if (!saved) {
                        target.points = snapshot.map(point);
                        return;
                    }
                }
                this.closeModal();
            },
            async removePoint(i) {
                const target = this.active;
                const snapshot = JSON.parse(JSON.stringify(target.points));
                target.points.splice(i, 1);

                if (this.isEdit) {
                    const saved = await this.mutate(() => this.saveRoute(target), 'Checkpoint dihapus');
                    if (!saved) target.points = snapshot.map(point);
                }
            },
            async draftBanner(file) {
                if (!file) return;
                if (!['image/jpeg', 'image/png'].includes(file.type)) { this.modalErrors = { banner: 'Format harus JPG atau PNG.' }; return; }
                if (file.size > 5 * 1024 * 1024) { this.modalErrors = { banner: 'Ukuran file maksimal 5 MB.' }; return; }
                this.modalErrors = {};
                this.pendingBanner = { file, url: URL.createObjectURL(file), name: file.name, path: '' };
                this.uploading = true;
                try {
                    const uploaded = await window.uploadMedia(file, 'banner');
                    this.pendingBanner.path = uploaded.relative_path;
                    this.pendingBanner.url = uploaded.url;
                } catch (error) {
                    this.pendingBanner = { file: null, url: '', name: '', path: '' };
                    this.modalErrors = { banner: error.message };
                } finally {
                    this.uploading = false;
                }
            },
            applyBanner() {
                if (!this.pendingBanner.path) { this.modalErrors = { banner: 'Pilih file banner terlebih dahulu.' }; return; }
                this.bannerName = this.pendingBanner.name;
                this.bannerUrl = this.pendingBanner.url;
                this.bannerPath = this.pendingBanner.path;
                this.closeModal();
            },
            async uploadGpx(file) {
                if (!file) return;
                this.modalErrors = {};
                this.uploading = true;
                try {
                    // Hitung profil rute dari GPX dulu (sekaligus validasi), lalu unggah.
                    const route = window.parseGpx(await file.text());
                    const uploaded = await window.uploadMedia(file, 'gpx');

                    if (this.isEdit && this.editIndex !== null) {
                        // Edit kategori yang sudah ada: rute langsung disimpan ke API saat GPX diunggah.
                        const target = this.categories[this.editIndex];
                        const previous = { distance: target.distance, gain: target.gain, loss: target.loss, peak: target.peak, gpx: target.gpx, points: JSON.parse(JSON.stringify(target.points)), geo: target.geo };
                        target.gpx = file.name;
                        target.gpx_path = uploaded.relative_path;
                        this.applyRoute(target, route);
                        const saved = await this.mutate(() => this.saveRoute(target), 'Rute GPX tersimpan');
                        if (!saved) {
                            Object.assign(target, previous, { gpx_path: '' });
                            target.points = previous.points.map(point);
                            return;
                        }
                        this.draftCategory.gpx = file.name;
                        this.draftCategory.gpx_path = '';
                        return;
                    }

                    this.draftCategory.gpx = file.name;
                    this.draftCategory.gpx_path = uploaded.relative_path;
                    this.draftCategory.route = route;
                } catch (error) {
                    this.modalErrors = { gpx: error.message };
                } finally {
                    this.uploading = false;
                }
            },
            // Isi profil rute & checkpoint kategori dari hasil baca GPX.
            applyRoute(c, route) {
                c.distance = route.distance;
                c.gain = route.gain;
                c.loss = route.loss;
                c.peak = route.peak;
                if (route.waypoints.length) c.points = route.waypoints.map(point);
                c.geo = { coordinates: route.coordinates };
            },
            async removeCategory(i) {
                const c = this.categories[i];

                if (this.isEdit && c.id) {
                    // Edit event: hapus langsung lewat DELETE /api/categories/{id} setelah konfirmasi.
                    if (!window.confirm('Hapus kategori ' + (c.name || (i + 1)) + '? Tindakan ini tidak bisa dibatalkan.')) return;
                    const deleted = await this.mutate(() => window.axios.delete('/api/categories/' + c.id), 'Kategori berhasil dihapus');
                    if (!deleted) return;
                }

                this.categories.splice(i, 1);
                if (!this.active) this.activeKey = this.categories[0]?.key ?? null;
            },
            addPoint() { this.active?.points.push(point()); },
            async submit() {
                this.errors = {};
                if (!this.form.name.trim()) this.errors.name = 'Nama event wajib diisi.';
                if (!this.form.start_date) this.errors.start_date = 'Tanggal mulai wajib diisi.';
                if ((cfg.mode === 'create' || this.isLeader) && !this.form.organizer_id) this.errors.organizer_id = 'Pilih penyelenggara.';
                if (cfg.mode === 'create') {
                    if (!this.categories.length) this.errors.categories = 'Tambahkan minimal satu kategori.';
                }
                if (Object.keys(this.errors).length) return;

                this.isSubmitting = true;
                try {
                    if (cfg.mode === 'create') {
                        // Kirim ke POST /api/events (event + kategori + rute dalam satu payload).
                        await window.axios.post('/api/events', window.buildEventPayload(this.form, this.categories, this.bannerPath));
                        sessionStorage.removeItem(draftKey);
                    } else {
                        // Edit: hanya 1 request untuk data utama (informasi umum & kebijakan refund).
                        // Kategori, rute & checkpoint sudah tersimpan langsung saat aksinya dilakukan.
                        const { categories, ...payload } = window.buildEventPayload(this.form, this.categories, this.bannerPath);
                        // PUT /api/events/{id} memakai nama field name, type, banner_image; organizer_id hanya dikirim oleh leader/superadmin.
                        const { name_event, event_type, banner_image_path, ...rest } = payload;
                        const base = { ...rest, name: name_event, type: event_type, ...(banner_image_path ? { banner_image: banner_image_path } : {}) };
                        if (!this.isLeader) delete base.organizer_id;
                        await window.axios.put('/api/events/' + this.eventId, base);
                    }
                    window.location.href = cfg.afterSave;
                } catch (error) {
                    const { errors, message } = window.parseHttpError(error);
                    this.errors = { ...errors, form: message || 'Periksa kembali isian: ' + Object.values(errors).join(' ') };
                } finally {
                    this.isSubmitting = false;
                }
            },
            // Ubah status event: PATCH /api/events/{id}/publish atau /cancel.
            async changeStatus(action, status, message) {
                this.isChangingStatus = true;
                try {
                    const { data } = await window.axios.patch('/api/events/' + this.eventId + '/' + action);
                    this.form.status = data.data?.status ?? status;
                    this.notify(message);
                    return true;
                } catch (error) {
                    const { errors, message: serverMessage } = window.parseHttpError(error);
                    this.notify(serverMessage || Object.values(errors).join(' ') || 'Status event gagal diubah.', 'error');
                    return false;
                } finally {
                    this.isChangingStatus = false;
                }
            },
            async publish() {
                if (await this.changeStatus('publish', 'published', 'Event berhasil dipublish')) this.confirmPublish = false;
            },
            async cancelEvent() {
                if (await this.changeStatus('cancel', 'cancelled', 'Event berhasil dibatalkan')) this.confirmCancel = false;
            },
            async remove() {
                this.isDeleting = true;
                try {
                    await window.axios.delete('/api/events/' + this.eventId);
                    window.location.href = cfg.listUrl;
                } catch (error) {
                    this.isDeleting = false;
                    this.confirmDelete = false;
                    this.errors = { form: window.parseHttpError(error).message || 'Event gagal dihapus.' };
                }
            },
            // Edit: ambil rute & checkpoint tiap kategori dari GET /api/categories/{id}/route.
            async loadRoutes() {
                await Promise.all(this.categories.map(async (c) => {
                    if (!c.id) return;
                    try {
                        const { data } = await window.axios.get('/api/categories/' + c.id + '/route');
                        const route = data.data?.[0];
                        if (!route) return;
                        const unit = (value, suffix) => (value === null || value === undefined ? '' : value + ' ' + suffix);
                        c.distance = unit(route.distance_km !== null ? Number(route.distance_km) : null, 'km');
                        c.gain = unit(route.elevation_gain_m, 'm');
                        c.loss = unit(route.elevation_loss_m, 'm');
                        c.peak = unit(route.highest_point_m, 'm');
                        c.gpx = route.gpx_file ? route.gpx_file.split('/').pop() : '';
                        c.points = (route.checkpoints ?? []).map((p) => point({
                            name: p.name ?? '', type: window.formCheckpointType(p.type),
                            km: p.km_location !== null ? String(Number(p.km_location)) : '',
                            elevation: p.elevation_m ?? '', cutoff: window.formatDuration(p.cut_off_time),
                            lat: p.lat !== null ? Number(p.lat) : null, lon: p.long !== null ? Number(p.long) : null,
                        }));
                        // Pratinjau peta dari file GPX yang tersimpan (opsional).
                        if (route.gpx_file) {
                            try {
                                const response = await fetch('/api/categories/' + c.id + '/gpx?source=original');
                                if (response.ok) c.geo = { coordinates: window.parseGpx(await response.text()).coordinates };
                            } catch (e) { /* tanpa pratinjau peta */ }
                        }
                    } catch (e) { /* rute belum ada: biarkan kosong */ }
                }));
            },
            // Edit: isi form dari GET /api/events/{slug}.
            async loadEvent() {
                this.loading = true;
                try {
                    const { data } = await window.axios.get('/api/events/' + encodeURIComponent(cfg.slug));
                    const e = data.data;
                    const day = (value) => (value ? String(value).slice(0, 10) : '');
                    this.eventId = e.id;
                    this.selectedOrganizer = e.organizer ?? null;
                    this.permission = e.permission ?? '';
                    this.form = Object.assign({}, this.form, {
                        name: e.name ?? '', slug: e.slug ?? '', type: e.type ?? 'run', organizer_id: e.organizer_id ?? e.organizer?.id ?? '',
                        start_date: day(e.start_date), end_date: day(e.end_date),
                        registration_start: day(e.registration_open_at), registration_end: day(e.registration_close_at),
                        location: e.start_location ?? '', status: e.status ?? 'draft',
                        latitude: e.latitude ?? '', longitude: e.longitude ?? '', description: e.description ?? '',
                        refund_deadline: day(e.refund_terms), refund_percent: e.refund_percentage ?? '',
                    });
                    this.bannerUrl = e.banner_image ?? '';
                    this.bannerName = e.banner_image ? e.banner_image.split('/').pop() : '';
                    this.categories = (e.categories ?? []).map((c) => category({
                        id: c.id, name: c.category_type?.name ?? c.name ?? '', category_type_id: c.category_type_id, type_distance: c.category_type?.distance_km ?? null,
                        price: c.price !== null && c.price !== undefined ? String(Number(c.price)) : '',
                        max_participant: c.max_participant ?? c.quota ?? '',
                        quota: c.quota ?? '',
                        mandatory_gears: c.mandatory_gears ?? [],
                    }));
                    this.sortCategories();
                    this.activeKey = this.categories[0]?.key ?? null;
                    await this.loadRoutes();
                } catch (error) {
                    this.errors = { form: error.response?.status === 404 ? 'Event tidak ditemukan.' : window.parseHttpError(error).message };
                } finally {
                    this.loading = false;
                }
            },
        };
    }
</script>
@endpush
