{{-- Form admin (Tambah & Edit). Props: $mode (create|edit), $id (edit), $listUrl. Data sementara lewat window.adminStore (lihat admin/partials/store). --}}
@php
    $isEdit = $mode === 'edit';
    $roles = ['view' => 'View', 'view_edit' => 'View + Edit', 'lead' => 'Lead'];
@endphp

<form class="flex flex-col gap-6 {{ $isEdit ? '' : 'lg:flex-row lg:items-start' }}" x-data="adminForm(@js(['mode' => $mode, 'id' => $id ?? null, 'listUrl' => $listUrl]))" @submit.prevent="submit()" novalidate>
    <div class="flex flex-col gap-6 rounded-panel border border-line bg-surface p-6 {{ $isEdit ? 'w-full' : 'w-full lg:w-170' }}">
        <div class="grid gap-6 {{ $isEdit ? 'md:grid-cols-2' : '' }}">
            <x-ui.input label="Nama lengkap" name="name" placeholder="Nama admin" x-model="form.name" error="errors.name" />
            <x-ui.input label="Email" name="email" type="email" placeholder="nama@jatrilrun.com" x-model="form.email" error="errors.email" />
        </div>

        <fieldset class="flex flex-col">
            <legend class="mb-2 text-label font-medium text-ink">{{ $isEdit ? 'Event ditugaskan' : 'Event yang ditugaskan' }}</legend>
            <template x-for="ev in eventNames" :key="ev">
                <label class="flex h-11 cursor-pointer items-center gap-2 text-body-sm text-ink">
                    <span class="relative flex size-5 shrink-0 items-center justify-center">
                        <input type="checkbox" name="events[]" :value="ev" x-model="form.events"
                            class="peer size-5 cursor-pointer appearance-none rounded-checkbox border border-solid border-line-strong bg-surface transition-colors hover:bg-surface-subtle active:bg-brand-soft checked:border-brand checked:bg-brand checked:hover:bg-brand-hover checked:active:bg-brand-pressed">
                        <x-ui.icon name="check" class="pointer-events-none absolute size-3.5 text-on-solid opacity-0 peer-checked:opacity-100" />
                    </span>
                    <span x-text="ev"></span>
                </label>
            </template>
            <p x-cloak x-show="errors.events" x-text="errors.events" class="text-caption text-error-text"></p>
        </fieldset>

        <div class="grid gap-6 {{ $isEdit ? 'md:grid-cols-2' : '' }}">
            <x-ui.select label="Hak akses" name="role" :options="$roles" x-model="form.role" />
            <x-ui.select label="{{ $isEdit ? 'Status' : 'Status akun' }}" name="status" :options="['active' => 'Active', 'inactive' => 'Inactive']" x-model="form.status" />
        </div>

        <div class="flex flex-wrap gap-4">
            <x-runner.button type="submit" class="w-full sm:w-58">{{ $isEdit ? 'Simpan perubahan' : 'Simpan admin' }}</x-runner.button>
            <x-runner.button :href="$listUrl" variant="secondary" class="w-full sm:w-40">Batal</x-runner.button>
            @if ($isEdit)
                <x-runner.button variant="danger" class="w-full sm:w-44" @click="confirmDelete = true">Hapus admin</x-runner.button>
            @endif
        </div>
    </div>

    @unless ($isEdit)
        <aside class="flex w-full flex-col gap-6 rounded-panel border border-line bg-surface p-6 lg:w-100">
            <x-runner.icon name="shield-check" class="size-8" />
            <h2 class="text-section font-bold">Akses yang terarah</h2>
            <p class="text-body-sm text-ink-soft">View dan View + Edit menangani event yang ditugaskan. Lead dapat menambah dan menghapus event.</p>
            @foreach ([['View', 'Melihat data event dan peserta.'], ['View + Edit', 'Melihat serta memperbarui data event.'], ['Lead', 'Seluruh akses, termasuk tambah dan hapus event.']] as [$t, $d])
                <div class="flex flex-col gap-1.5">
                    <p class="text-caption text-ink-soft">{{ $t }}</p>
                    <p class="text-label font-medium">{{ $d }}</p>
                </div>
            @endforeach
        </aside>
    @endunless

    @if ($isEdit)
        <div x-cloak x-show="confirmDelete" class="fixed inset-0 z-60 flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="delete-admin-title" @keydown.escape.window="confirmDelete = false">
            <div class="absolute inset-0 bg-inverse/50" @click="confirmDelete = false"></div>
            <div class="relative flex w-full max-w-md flex-col gap-4 rounded-panel border border-line bg-surface p-6">
                <h2 id="delete-admin-title" class="text-title font-bold">Hapus admin?</h2>
                <p class="text-body-sm text-ink-soft">Akun <span class="font-medium text-ink" x-text="form.name"></span> akan dihapus dan tidak bisa dikembalikan.</p>
                <div class="flex flex-wrap gap-3">
                    <x-runner.button variant="danger" class="flex-1" @click="remove()">Hapus admin</x-runner.button>
                    <x-runner.button variant="secondary" class="flex-1" @click="confirmDelete = false">Batal</x-runner.button>
                </div>
            </div>
        </div>
    @endif
</form>

@push('scripts')
<script>
    function adminForm(cfg) {
        const id = cfg.id == null ? null : Number(cfg.id); // param route berupa string
        return {
            form: { name: '', email: '', events: [], role: 'view_edit', status: 'active' },
            errors: {},
            confirmDelete: false,
            eventNames: window.adminStore.eventNames(),
            init() {
                if (cfg.mode !== 'edit') return;
                const a = window.adminStore.findAdmin(id);
                if (!a) return void (window.location.href = cfg.listUrl);
                this.form = { name: a.name, email: a.email, events: [...a.events], role: a.role, status: a.active ? 'active' : 'inactive' };
            },
            submit() {
                const f = this.form, e = {};
                if (!f.name.trim()) e.name = 'Nama wajib diisi.';
                if (!f.email.trim()) e.email = 'Email wajib diisi.';
                else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(f.email.trim())) e.email = 'Format email tidak valid.';
                else if (window.adminStore.admins().some((a) => a.email.toLowerCase() === f.email.trim().toLowerCase() && a.id !== id)) e.email = 'Email sudah terdaftar.';
                if (!f.events.length) e.events = 'Pilih minimal satu event.';
                this.errors = e;
                if (Object.keys(e).length) return;
                // TODO: POST/PUT ke API admin (belum ada endpoint); sementara disimpan di browser.
                window.adminStore.saveAdmin({ id, name: f.name.trim(), email: f.email.trim(), events: f.events, role: f.role, active: f.status === 'active' });
                window.location.href = cfg.listUrl;
            },
            remove() {
                // TODO: DELETE ke API admin (belum ada endpoint).
                window.adminStore.removeAdmin(id);
                window.location.href = cfg.listUrl;
            },
        };
    }
</script>
@endpush
