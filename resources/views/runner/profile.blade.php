@extends('layouts.runner')

@section('title', 'Profile')

@section('content')
    <div x-data="runnerProfilePage()">
        <div class="flex flex-col gap-8">
            <p class="text-caption text-ink-soft">Runner / Profile</p>

            <div class="flex flex-col gap-2">
                <h1 class="text-heading font-bold">Profile</h1>
                <p class="text-body text-ink-soft">Pastikan data identitas dan kontak darurat selalu benar.</p>
            </div>

            {{-- Card sukses (Figma 2026:9910). SIMULASI: data belum dikirim ke server. --}}
            <x-runner.action-card open="saved" icon="check-circle" title="Profil berhasil disimpan"
                description="Data profil dan kontak darurat telah diperbarui.">
                <x-slot:actions>
                    <x-runner.button x-on:click="saved = false" class="w-full">Selesai</x-runner.button>
                </x-slot:actions>
            </x-runner.action-card>

            <section class="flex flex-col gap-6 rounded-panel border border-line bg-surface p-6">
                <h2 class="text-section font-bold">Data pribadi</h2>

                <div class="grid gap-6 md:grid-cols-2">
                    <template x-for="f in personal" :key="f.key">
                        <div class="flex flex-col gap-2">
                            <label :for="'pf-' + f.key" class="text-label font-medium" x-text="f.label"></label>
                            <input :id="'pf-' + f.key" type="text" x-model="form[f.key]"
                                class="h-13 w-full rounded-control border border-line bg-surface px-4 text-body-sm text-ink transition-colors hover:border-line-strong focus:border-brand focus:outline-none">
                        </div>
                    </template>

                    <div class="flex flex-col gap-2">
                        <label for="pf-blood" class="text-label font-medium">Golongan darah</label>
                        <div class="relative">
                            <select id="pf-blood" x-model="form.blood_type"
                                class="h-13 w-full cursor-pointer appearance-none rounded-control border border-line bg-surface pl-4 pr-10 text-body-sm text-ink transition-colors hover:border-line-strong focus:border-brand focus:outline-none">
                                <template x-for="b in ['A', 'B', 'AB', 'O']" :key="b">
                                    <option :value="b" x-text="b"></option>
                                </template>
                            </select>
                            <x-runner.icon name="caret-down" class="pointer-events-none absolute right-4 top-1/2 size-4 -translate-y-1/2" />
                        </div>
                    </div>
                </div>

                <div class="h-px bg-line"></div>

                <h2 class="text-section font-bold">Kontak darurat</h2>

                <div class="grid gap-6 md:grid-cols-2">
                    <template x-for="f in emergency" :key="f.key">
                        <div class="flex flex-col gap-2">
                            <label :for="'pf-' + f.key" class="text-label font-medium" x-text="f.label"></label>
                            <input :id="'pf-' + f.key" type="text" x-model="form[f.key]"
                                class="h-13 w-full rounded-control border border-line bg-surface px-4 text-body-sm text-ink transition-colors hover:border-line-strong focus:border-brand focus:outline-none">
                        </div>
                    </template>
                </div>

                <p x-show="error" x-cloak role="alert" class="text-body-sm text-error-text" x-text="error"></p>

                <div class="flex flex-wrap gap-3">
                    <x-runner.button x-on:click="save()" class="w-full sm:w-auto">Simpan perubahan</x-runner.button>
                    <x-runner.button x-on:click="reset()" variant="secondary" class="w-full sm:w-auto">Batal</x-runner.button>
                </div>
            </section>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    function runnerProfilePage() {
        const original = () => ({ ...window.RunnerData.profile });
        return {
            form: original(),
            saved: false,
            error: '',

            personal: [
                { key: 'name', label: 'Nama lengkap' },
                { key: 'email', label: 'Email' },
                { key: 'birth_date', label: 'Tanggal lahir' },
                { key: 'gender', label: 'Gender' },
                { key: 'phone', label: 'Nomor telepon' },
                { key: 'nik', label: 'NIK / Identitas' },
            ],
            emergency: [
                { key: 'emergency_name', label: 'Nama kontak' },
                { key: 'emergency_relation', label: 'Hubungan' },
                { key: 'emergency_phone', label: 'Telepon kontak darurat' },
            ],

            // SIMULASI: belum ada endpoint profil. Ganti dengan axios PUT saat tersedia.
            save() {
                this.saved = false;
                const required = [...this.personal, ...this.emergency].filter((f) => !String(this.form[f.key] ?? '').trim());
                if (required.length) {
                    this.error = 'Lengkapi ' + required[0].label.toLowerCase() + '.';
                    return;
                }
                this.error = '';
                Object.assign(window.RunnerData.profile, this.form);
                this.saved = true;
            },
            reset() {
                this.form = original();
                this.error = '';
                this.saved = false;
            },
        };
    }
</script>
@endpush
