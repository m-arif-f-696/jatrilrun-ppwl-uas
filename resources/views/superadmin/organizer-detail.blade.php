@extends('layouts.admin')

@section('title', 'Detail Organizer')

@section('content')
    <div class="flex flex-col gap-8" x-data="organizerDetail(@js($id))">
        <p class="text-caption text-ink-soft">Superadmin / Organizer</p>

        <div class="flex flex-col gap-2">
            <h1 class="text-heading font-bold" x-text="organizer?.name ?? 'Detail Organizer'"></h1>
            <p class="text-body text-ink-soft">Profil penyelenggara dan cakupan operasional.</p>
        </div>

        <p x-cloak x-show="error" class="text-body-sm text-error-text" x-text="error"></p>

        {{-- Data organizer --}}
        <form class="flex flex-col gap-6 rounded-panel border border-line bg-surface p-6 transition-opacity duration-200"
            :class="loading ? 'opacity-60' : 'opacity-100'" @submit.prevent="saveProfile()" novalidate>
            <h2 class="text-xl font-bold text-ink">Data organizer</h2>
            <div class="grid gap-6 md:grid-cols-2">
                <div class="md:col-span-2">
                    <x-ui.input label="Nama organizer" name="name" placeholder="Jatrilrun" x-model="profileForm.name" error="profileErrors.name" />
                </div>
                <x-ui.input label="Email" name="email" type="email" placeholder="info@jatrilrun.com" x-model="profileForm.email" error="profileErrors.email" />
                <x-ui.input label="Telepon" name="phone_number" placeholder="08123456789" x-model="profileForm.phone_number" error="profileErrors.phone_number" />
            </div>

            <div class="flex flex-col gap-2">
                <label for="description" class="text-label font-medium text-ink">Deskripsi</label>
                <textarea id="description" name="description" rows="4" x-model="profileForm.description" placeholder="Penyelenggara event lari trail di Indonesia."
                    class="min-h-28 w-full resize-y rounded-control border border-line bg-surface p-4 text-body-sm placeholder:text-ink-soft hover:border-line-strong focus:border-brand focus:outline-none"></textarea>
                <p x-cloak x-show="profileErrors.description" x-text="profileErrors.description" class="text-caption text-error-text"></p>
            </div>

            <div class="flex flex-col gap-3">
                <p class="text-label font-medium text-ink">Logo</p>
                <img x-cloak x-show="logoPreview || organizer?.logo" :src="logoPreview || organizer?.logo" alt="Logo organizer" class="size-24 rounded-control border border-line object-cover">
                <input type="file" id="organizer-logo" accept="image/jpeg,image/png,image/svg+xml" class="sr-only" @change="pickLogo($event.target.files[0]); $event.target.value = ''">
                <div>
                    <x-runner.button variant="secondary" class="w-full sm:w-46" @click="document.getElementById('organizer-logo').click()">
                        <span x-text="(logoPreview || organizer?.logo) ? 'Ganti logo' : 'Pilih logo'">Pilih logo</span>
                    </x-runner.button>
                </div>
                <p class="text-caption" :class="profileErrors.logo ? 'text-error-text' : 'text-ink-soft'" x-text="profileErrors.logo || 'JPG, PNG, atau SVG · Maksimal 2 MB'"></p>
            </div>

            <p x-cloak x-show="profileErrors.form" x-text="profileErrors.form" role="alert" class="rounded-control bg-error-bg px-4 py-3 text-body-sm text-error-text"></p>
            <p x-cloak x-show="profileSaved" role="status" class="text-body-sm text-success-bg">Data organizer berhasil disimpan.</p>
            <div>
                <x-runner.button type="submit" class="w-full sm:w-58" x-bind:disabled="profileSaving || !profileLoaded">
                    <span x-text="profileSaving ? 'Menyimpan…' : 'Simpan perubahan'">Simpan perubahan</span>
                </x-runner.button>
            </div>
        </form>

        <h2 class="text-section font-bold">Admin penyelenggara</h2>
        <div class="overflow-hidden rounded-control border border-line bg-surface">
            <div class="grid grid-cols-[1fr_1.3fr_0.7fr] bg-surface-subtle text-caption text-ink-soft">
                <p class="px-4 py-3.5">Nama</p>
                <p class="px-4 py-3.5">Email</p>
                <p class="px-4 py-3.5">Peran operasional</p>
            </div>
            <template x-for="a in admins" :key="a.id">
                <div class="grid min-h-16 grid-cols-[1fr_1.3fr_0.7fr] items-center border-t border-line text-body-sm first:border-t-0">
                    <p class="px-4 py-3" x-text="a.name ?? '—'"></p>
                    <p class="px-4 py-3" x-text="a.email ?? '—'"></p>
                    <p class="px-4 py-3 capitalize" x-text="a.position ?? '—'"></p>
                </div>
            </template>
            <p x-cloak x-show="!loading && !admins.length" class="px-4 py-6 text-center text-body-sm text-ink-soft">Belum ada admin di organizer ini.</p>
        </div>

        <h2 class="text-section font-bold">Event yang dikelola</h2>
        <div class="grid gap-6 md:grid-cols-2">
            <template x-for="e in events" :key="e.id">
                <div class="flex flex-col items-start gap-4 rounded-card border border-line bg-surface p-6">
                    <p class="text-title font-bold" x-text="e.name"></p>
                    <p class="text-body-sm text-ink-soft" x-text="eventMeta(e)"></p>
                    <a :href="'{{ url('/superadmin/events') }}/' + e.slug + '/edit'"
                        class="inline-flex h-12 w-full items-center justify-center rounded-control border border-line bg-surface px-4 font-button text-label font-semibold text-ink transition-colors hover:border-inverse hover:bg-inverse hover:text-on-solid sm:w-50">Lihat event</a>
                </div>
            </template>
            <p x-cloak x-show="!loading && !events.length" class="text-body-sm text-ink-soft md:col-span-2">Organizer ini belum memiliki event.</p>
        </div>

        <div><x-runner.button :href="url('/superadmin/organizers')" class="w-full sm:w-64">Kembali ke organizer</x-runner.button></div>
    </div>
@endsection
