@extends('layouts.admin')

@section('title', 'Detail Admin')

@section('content')
    <div class="flex flex-col gap-8" x-data="adminDetail(@js($id))" @keydown.escape.window="closeModals()">
        <p class="text-caption text-ink-soft">Superadmin / Admin Management / Detail</p>

        <div class="flex flex-col gap-2">
            <h1 class="text-heading font-bold" x-text="user?.name ?? 'Detail Admin'"></h1>
            <p class="text-body text-ink-soft" x-text="user?.email ?? 'Tinjau event dan organizer yang dikelola admin ini.'"></p>
        </div>

        <p x-cloak x-show="error" class="text-body-sm text-error-text" x-text="error"></p>

        {{-- Data admin --}}
        <form class="flex flex-col gap-6 rounded-panel border border-line bg-surface p-6" @submit.prevent="saveProfile()" novalidate>
            <h2 class="text-xl font-bold text-ink">Data admin</h2>
            <div class="grid gap-6 md:grid-cols-2">
                <x-ui.input label="Nama lengkap" name="name" placeholder="Nama admin" x-model="profileForm.name" error="profileErrors.name" />
                <x-ui.input label="Email" name="email" type="email" placeholder="nama@jatrilrun.com" x-model="profileForm.email" error="profileErrors.email" />
                <x-ui.input label="Password baru" name="password" type="password" placeholder="Kosongkan jika tidak diganti" x-model="profileForm.password" error="profileErrors.password" />
            </div>
            <p x-cloak x-show="profileErrors.form" x-text="profileErrors.form" role="alert" class="rounded-control bg-error-bg px-4 py-3 text-body-sm text-error-text"></p>
            <p x-cloak x-show="profileSaved" role="status" class="text-body-sm text-success-bg">Data admin berhasil disimpan.</p>
            <div>
                <x-runner.button type="submit" class="w-full sm:w-58" x-bind:disabled="profileSaving || !profileLoaded">
                    <span x-text="profileSaving ? 'Menyimpan…' : 'Simpan perubahan'">Simpan perubahan</span>
                </x-runner.button>
            </div>
        </form>

        {{-- Event yang dikelola --}}
        <div class="flex flex-col gap-3">
            <h2 class="text-xl font-bold text-ink">Event yang dikelola</h2>
            <div class="w-full max-w-full overflow-x-auto rounded-2xl border border-line bg-surface shadow-xs transition-opacity duration-200"
                :class="loading ? 'opacity-60' : 'opacity-100'">
                <div class="min-w-160">
                    <div class="grid h-12 grid-cols-[2fr_1fr_1fr_1fr] items-center px-6 text-center text-caption text-ink-soft">
                        <span class="text-left">Event</span>
                        <span>Status</span>
                        <span>Permission</span>
                        <span>Aksi</span>
                    </div>
                    <template x-for="e in events" :key="e.id">
                        <div class="grid min-h-14 grid-cols-[2fr_1fr_1fr_1fr] items-center border-t border-line px-6 py-3 text-center text-body-sm">
                            <span class="text-left font-medium text-ink" x-text="e.name ?? '—'"></span>
                            <span class="text-ink" x-text="e.status ?? '—'"></span>
                            <span class="flex justify-center">
                                <span class="inline-flex h-7 items-center rounded-full bg-surface-subtle px-3.5 text-caption font-medium text-ink"
                                    x-text="permissionLabel(e.permission)"></span>
                            </span>
                            <span class="flex justify-center gap-2">
                                <button type="button" @click="openEdit(e)" aria-label="Edit permission"
                                    class="flex size-9 cursor-pointer items-center justify-center rounded-xl border border-line bg-surface text-ink transition-all duration-200 hover:bg-surface-subtle active:scale-95">
                                    <x-ui.icon name="pencil-simple" class="size-4" />
                                </button>
                                <button type="button" @click="confirmDelete(e)" aria-label="Hapus dari event"
                                    class="flex size-9 cursor-pointer items-center justify-center rounded-xl border border-line bg-surface text-error-text transition-all duration-200 hover:bg-error-bg active:scale-95">
                                    <x-ui.icon name="trash" class="size-4" />
                                </button>
                            </span>
                        </div>
                    </template>
                    <p x-cloak x-show="!loading && !events.length" class="p-8 text-center text-body-sm text-ink-soft">Admin ini belum mengelola event.</p>
                </div>
            </div>
            <div>
                <button type="button" @click="openAdd()"
                    class="inline-flex h-11 cursor-pointer items-center gap-2 rounded-xl border border-line bg-surface px-4 text-label font-semibold text-ink transition-colors hover:border-inverse hover:bg-inverse hover:text-on-solid">
                    <x-ui.icon name="plus" class="size-4" />
                    Tambah event
                </button>
            </div>
        </div>

        {{-- Organizer yang diikuti --}}
        <div class="flex flex-col gap-3">
            <h2 class="text-xl font-bold text-ink">Organizer</h2>
            <div class="w-full max-w-full overflow-x-auto rounded-2xl border border-line bg-surface shadow-xs transition-opacity duration-200"
                :class="loading ? 'opacity-60' : 'opacity-100'">
                <div class="min-w-160">
                    <div class="grid h-12 grid-cols-[2fr_1fr_1fr] items-center px-6 text-center text-caption text-ink-soft">
                        <span class="text-left">Organizer</span>
                        <span>Jabatan</span>
                        <span>Aksi</span>
                    </div>
                    <template x-for="o in organizers" :key="o.id">
                        <div class="grid min-h-14 grid-cols-[2fr_1fr_1fr] items-center border-t border-line px-6 py-3 text-center text-body-sm">
                            <span class="text-left font-medium text-ink" x-text="o.name ?? '—'"></span>
                            <span class="text-ink capitalize" x-text="o.position ?? '—'"></span>
                            <span class="flex justify-center gap-2">
                                <button type="button" @click="openEditOrganizer(o)" aria-label="Edit jabatan"
                                    class="flex size-9 cursor-pointer items-center justify-center rounded-xl border border-line bg-surface text-ink transition-all duration-200 hover:bg-surface-subtle active:scale-95">
                                    <x-ui.icon name="pencil-simple" class="size-4" />
                                </button>
                                <button type="button" @click="confirmDeleteOrganizer(o)" aria-label="Keluarkan dari organizer"
                                    class="flex size-9 cursor-pointer items-center justify-center rounded-xl border border-line bg-surface text-error-text transition-all duration-200 hover:bg-error-bg active:scale-95">
                                    <x-ui.icon name="trash" class="size-4" />
                                </button>
                            </span>
                        </div>
                    </template>
                    <p x-cloak x-show="!loading && !organizers.length" class="p-8 text-center text-body-sm text-ink-soft">Admin ini belum tergabung di organizer mana pun.</p>
                </div>
            </div>
            <div>
                <button type="button" @click="openAddOrganizer()"
                    class="inline-flex h-11 cursor-pointer items-center gap-2 rounded-xl border border-line bg-surface px-4 text-label font-semibold text-ink transition-colors hover:border-inverse hover:bg-inverse hover:text-on-solid">
                    <x-ui.icon name="plus" class="size-4" />
                    Tambahkan ke organizer
                </button>
            </div>
        </div>

        <div>
            <x-runner.button :href="url('/superadmin/admins')" class="w-full md:w-70">Kembali</x-runner.button>
        </div>

        {{-- Modal tambah / edit organizer admin --}}
        <div x-cloak x-show="organizerModalOpen" class="fixed inset-0 z-60 flex items-center justify-center overflow-y-auto p-4"
            role="dialog" aria-modal="true">
            <div class="fixed inset-0 bg-inverse/50" @click="closeOrganizerModal()"></div>

            <form @submit.prevent="saveOrganizer()"
                class="relative my-auto flex w-full max-w-140 flex-col gap-6 rounded-3xl border border-line bg-surface p-6 sm:p-8"
                x-transition:enter="transition ease-out duration-150" x-transition:enter-start="scale-95 opacity-0" x-transition:enter-end="scale-100 opacity-100">
                <x-ui.icon name="list" class="size-8 text-ink" />

                <div class="flex flex-col gap-2">
                    <h2 class="text-2xl font-bold text-ink" x-text="organizerModalMode === 'add' ? 'Tambahkan ke organizer' : 'Edit jabatan'"></h2>
                    <p class="text-sm text-ink-soft" x-text="organizerModalMode === 'add'
                        ? 'Pilih organizer dan tentukan jabatan admin ini.'
                        : 'Ubah jabatan admin pada organizer ini.'"></p>
                </div>

                <template x-if="organizerModalMode === 'add'">
                    <div class="relative flex flex-col gap-2" @click.outside="organizerDropdownOpen = false">
                        <label for="organizer-search" class="text-label font-medium text-ink">Organizer</label>
                        <div class="relative">
                            <x-ui.icon name="magnifying-glass" class="pointer-events-none absolute left-4 top-1/2 size-5 -translate-y-1/2 text-ink-soft" />
                            <input id="organizer-search" type="text" autocomplete="off" placeholder="Cari organizer..."
                                :value="organizerDropdownOpen ? organizerSearch : organizerForm.organizer_name"
                                @focus="organizerDropdownOpen = true; organizerSearch = ''; loadOrganizerOptions()"
                                @input="organizerSearch = $event.target.value; organizerDropdownOpen = true; searchOrganizers()"
                                class="h-13 w-full rounded-control border border-line bg-surface pl-12 pr-4 text-body-sm text-ink transition-colors placeholder:text-ink-soft hover:border-line-strong focus:border-brand focus:outline-none">
                        </div>
                        <div x-show="organizerDropdownOpen" x-cloak
                            class="absolute left-0 top-full z-50 mt-2 max-h-60 w-full overflow-y-auto rounded-control border border-line bg-surface py-1 shadow-lg">
                            <template x-for="opt in organizerOptions" :key="opt.id">
                                <button type="button" @click="selectOrganizer(opt)"
                                    :class="organizerForm.organizer_id === opt.id ? 'bg-brand-soft text-accent' : 'text-ink hover:bg-surface-subtle'"
                                    class="flex w-full cursor-pointer px-4 py-3 text-left text-body-sm font-medium transition-colors"
                                    x-text="opt.name"></button>
                            </template>
                            <p x-show="organizerLoading" class="px-4 py-3 text-body-sm text-ink-soft">Memuat…</p>
                            <p x-show="!organizerLoading && !organizerOptions.length" class="px-4 py-3 text-body-sm text-ink-soft">Organizer tidak ditemukan.</p>
                        </div>
                    </div>
                </template>

                <template x-if="organizerModalMode === 'edit'">
                    <div class="flex flex-col gap-2">
                        <span class="text-label font-medium text-ink">Organizer</span>
                        <p class="flex h-13 items-center rounded-control border border-line bg-surface-subtle px-4 text-body-sm text-ink" x-text="organizerForm.organizer_name"></p>
                    </div>
                </template>

                <div class="flex flex-col gap-2">
                    <label for="organizer-position" class="text-label font-medium text-ink">Jabatan</label>
                    <input id="organizer-position" type="text" list="organizer-position-options" maxlength="100"
                        x-model="organizerForm.position" placeholder="Contoh: staff"
                        class="h-13 w-full rounded-control border border-line bg-surface px-4 text-body-sm text-ink transition-colors placeholder:text-ink-soft hover:border-line-strong focus:border-brand focus:outline-none">
                    <datalist id="organizer-position-options">
                        <option value="owner"></option>
                        <option value="staff"></option>
                    </datalist>
                </div>

                <p x-cloak x-show="organizerFormError" class="text-caption text-error-text" x-text="organizerFormError"></p>

                <div class="flex flex-col gap-2">
                    <button type="submit" :disabled="organizerSaving"
                        class="flex h-12 w-full cursor-pointer items-center justify-center rounded-xl bg-brand px-4 py-3 font-button text-label font-semibold text-on-solid shadow-btn-rest transition-colors hover:bg-brand-hover disabled:cursor-not-allowed disabled:opacity-50">
                        <span x-text="organizerSaving ? 'Menyimpan…' : (organizerModalMode === 'add' ? 'Simpan organizer' : 'Simpan perubahan')"></span>
                    </button>
                    <button type="button" @click="closeOrganizerModal()" :disabled="organizerSaving"
                        class="flex h-12 w-full cursor-pointer items-center justify-center rounded-xl px-4 py-3 font-button text-label font-semibold text-accent transition-colors hover:bg-surface-subtle disabled:opacity-50">
                        Batal
                    </button>
                </div>
            </form>
        </div>

        <x-ui.confirm-modal
            show="!!deleteOrganizerTarget"
            close="deleteOrganizerTarget = null"
            on-confirm="deleteCurrentOrganizer()"
            loading="deletingOrganizer"
            variant="danger"
            icon="trash"
            title="Keluarkan admin dari organizer ini?"
            description="Admin hanya kehilangan keanggotaan di organizer ini. Akun admin dan akses event-nya tidak terpengaruh."
            confirm-label="Ya, keluarkan"
            cancel-label="Batal" />

        {{-- Modal tambah / edit event admin --}}
        <div x-cloak x-show="modalOpen" class="fixed inset-0 z-60 flex items-center justify-center overflow-y-auto p-4"
            role="dialog" aria-modal="true">
            <div class="fixed inset-0 bg-inverse/50" @click="closeModal()"></div>

            <form @submit.prevent="save()"
                class="relative my-auto flex w-full max-w-140 flex-col gap-6 rounded-3xl border border-line bg-surface p-6 sm:p-8"
                x-transition:enter="transition ease-out duration-150" x-transition:enter-start="scale-95 opacity-0" x-transition:enter-end="scale-100 opacity-100">
                <x-ui.icon name="list" class="size-8 text-ink" />

                <div class="flex flex-col gap-2">
                    <h2 class="text-2xl font-bold text-ink" x-text="modalMode === 'add' ? 'Tambah event' : 'Edit permission'"></h2>
                    <p class="text-sm text-ink-soft" x-text="modalMode === 'add'
                        ? 'Pilih event dan permission untuk admin ini.'
                        : 'Ubah permission admin pada event ini.'"></p>
                </div>

                <template x-if="modalMode === 'add'">
                    <div class="relative flex flex-col gap-2" @click.outside="eventDropdownOpen = false">
                        <label for="event-search" class="text-label font-medium text-ink">Event</label>
                        <div class="relative">
                            <x-ui.icon name="magnifying-glass" class="pointer-events-none absolute left-4 top-1/2 size-5 -translate-y-1/2 text-ink-soft" />
                            <input id="event-search" type="text" autocomplete="off" placeholder="Cari event..."
                                :value="eventDropdownOpen ? eventSearch : form.event_name"
                                @focus="eventDropdownOpen = true; eventSearch = ''; loadEventOptions()"
                                @input="eventSearch = $event.target.value; eventDropdownOpen = true; searchEvents()"
                                class="h-13 w-full rounded-control border border-line bg-surface pl-12 pr-4 text-body-sm text-ink transition-colors placeholder:text-ink-soft hover:border-line-strong focus:border-brand focus:outline-none">
                        </div>
                        <div x-show="eventDropdownOpen" x-cloak
                            class="absolute left-0 top-full z-50 mt-2 max-h-60 w-full overflow-y-auto rounded-control border border-line bg-surface py-1 shadow-lg">
                            <template x-for="opt in eventOptions" :key="opt.id">
                                <button type="button" @click="selectEvent(opt)"
                                    :class="form.event_id === opt.id ? 'bg-brand-soft text-accent' : 'text-ink hover:bg-surface-subtle'"
                                    class="flex w-full cursor-pointer px-4 py-3 text-left text-body-sm font-medium transition-colors"
                                    x-text="opt.name"></button>
                            </template>
                            <p x-show="eventLoading" class="px-4 py-3 text-body-sm text-ink-soft">Memuat…</p>
                            <p x-show="!eventLoading && !eventOptions.length" class="px-4 py-3 text-body-sm text-ink-soft">Event tidak ditemukan.</p>
                        </div>
                    </div>
                </template>


                <template x-if="modalMode === 'edit'">
                    <div class="flex flex-col gap-2">
                        <span class="text-label font-medium text-ink">Event</span>
                        <p class="flex h-13 items-center rounded-control border border-line bg-surface-subtle px-4 text-body-sm text-ink" x-text="form.event_name"></p>
                    </div>
                </template>

                <x-ui.select label="Permission" name="permission" :sync-query="false" placeholder="Pilih permission"
                    x-model="form.permission" optionsFrom="Object.entries(permissionOptions).map(([value, label]) => ({ value, label }))" />

                <p x-cloak x-show="formError" class="text-caption text-error-text" x-text="formError"></p>

                <div class="flex flex-col gap-2">
                    <button type="submit" :disabled="saving"
                        class="flex h-12 w-full cursor-pointer items-center justify-center rounded-xl bg-brand px-4 py-3 font-button text-label font-semibold text-on-solid shadow-btn-rest transition-colors hover:bg-brand-hover disabled:cursor-not-allowed disabled:opacity-50">
                        <span x-text="saving ? 'Menyimpan…' : (modalMode === 'add' ? 'Simpan event' : 'Simpan perubahan')"></span>
                    </button>
                    <button type="button" @click="closeModal()" :disabled="saving"
                        class="flex h-12 w-full cursor-pointer items-center justify-center rounded-xl px-4 py-3 font-button text-label font-semibold text-accent transition-colors hover:bg-surface-subtle disabled:opacity-50">
                        Batal
                    </button>
                </div>
            </form>
        </div>

        {{-- Konfirmasi hapus --}}
        <x-ui.confirm-modal
            show="!!deleteTarget"
            close="deleteTarget = null"
            on-confirm="deleteCurrent()"
            loading="deleting"
            variant="danger"
            icon="trash"
            title="Hapus admin dari event ini?"
            description="Admin hanya kehilangan akses ke event ini. Akun admin dan transaksi yang pernah ia setujui tidak terpengaruh."
            confirm-label="Ya, hapus"
            cancel-label="Batal" />
    </div>
@endsection
