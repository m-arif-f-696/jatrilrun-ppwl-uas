@extends('layouts.admin')

@section('title', 'Tambah Organizer')

@section('content')
    <div class="flex flex-col gap-8">
        <p class="text-caption text-ink-soft">Superadmin / Organizer</p>
        <div class="flex flex-col gap-2">
            <h1 class="text-heading font-bold">Tambah Organizer</h1>
            <p class="text-body text-ink-soft">Buat penyelenggara baru. Admin dan event bisa ditambahkan setelah organizer dibuat.</p>
        </div>

        <form class="flex w-full flex-col gap-6 rounded-panel border border-line bg-surface p-6 lg:w-170"
            x-data="organizerCreate(@js(url('/superadmin/organizers')))" @submit.prevent="submit()" novalidate>
            <x-ui.input label="Nama organizer" name="name" placeholder="Jatrilrun" x-model="form.name" error="errors.name" />
            <div class="grid gap-6 md:grid-cols-2">
                <x-ui.input label="Email" name="email" type="email" placeholder="info@jatrilrun.com" x-model="form.email" error="errors.email" />
                <x-ui.input label="Telepon" name="phone_number" placeholder="08123456789" x-model="form.phone_number" error="errors.phone_number" />
            </div>

            <div class="flex flex-col gap-2">
                <label for="description" class="text-label font-medium text-ink">Deskripsi</label>
                <textarea id="description" name="description" rows="4" x-model="form.description" placeholder="Penyelenggara event lari trail di Indonesia."
                    class="min-h-28 w-full resize-y rounded-control border border-line bg-surface p-4 text-body-sm placeholder:text-ink-soft hover:border-line-strong focus:border-brand focus:outline-none"></textarea>
                <p x-cloak x-show="errors.description" x-text="errors.description" class="text-caption text-error-text"></p>
            </div>

            <div class="flex flex-col gap-3">
                <p class="text-label font-medium text-ink">Logo (opsional)</p>
                <img x-cloak x-show="logoPreview" :src="logoPreview" alt="Pratinjau logo" class="size-24 rounded-control border border-line object-cover">
                <input type="file" id="organizer-logo" accept="image/jpeg,image/png,image/svg+xml" class="sr-only" @change="pickLogo($event.target.files[0]); $event.target.value = ''">
                <div>
                    <x-runner.button variant="secondary" class="w-full sm:w-46" @click="document.getElementById('organizer-logo').click()">
                        <span x-text="logoPreview ? 'Ganti logo' : 'Pilih logo'">Pilih logo</span>
                    </x-runner.button>
                </div>
                <p class="text-caption" :class="errors.logo ? 'text-error-text' : 'text-ink-soft'" x-text="errors.logo || 'JPG, PNG, atau SVG · Maksimal 2 MB'"></p>
            </div>

            <p x-cloak x-show="errors.form" x-text="errors.form" role="alert" class="rounded-control bg-error-bg px-4 py-3 text-body-sm text-error-text"></p>

            <div class="flex flex-wrap gap-4">
                <x-runner.button type="submit" class="w-full sm:w-58" x-bind:disabled="isSubmitting">
                    <span x-text="isSubmitting ? 'Menyimpan…' : 'Simpan organizer'">Simpan organizer</span>
                </x-runner.button>
                <x-runner.button :href="url('/superadmin/organizers')" variant="secondary" class="w-full sm:w-40">Batal</x-runner.button>
            </div>
        </form>
    </div>
@endsection
