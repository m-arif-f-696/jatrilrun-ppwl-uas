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

            {{-- Card sukses (Figma 2026:9910). Tampil setelah PATCH /api/profiles/me berhasil. --}}
            <x-runner.action-card open="saved" icon="check-circle" title="Profil berhasil disimpan"
                description="Data profil dan kontak darurat telah diperbarui.">
                <x-slot:actions>
                    <x-runner.button x-on:click="saved = false" class="w-full">Selesai</x-runner.button>
                </x-slot:actions>
            </x-runner.action-card>

            <section x-show="!loading" x-cloak class="flex flex-col gap-6 rounded-panel border border-line bg-surface p-6">
                <h2 class="text-section font-bold">Data pribadi</h2>

                <div class="grid gap-6 md:grid-cols-2">
                    <template x-for="f in personal" :key="f.key">
                        <div class="flex flex-col gap-2">
                            <label :for="'pf-' + f.key" class="text-label font-medium" x-text="f.label"></label>

                            {{-- Gender: backend hanya menerima male / female --}}
                            <template x-if="f.key === 'gender'">
                                <div class="relative">
                                    <select :id="'pf-' + f.key" x-model="form.gender"
                                        class="h-13 w-full cursor-pointer appearance-none rounded-control border border-line bg-surface pl-4 pr-10 text-body-sm text-ink transition-colors hover:border-line-strong focus:border-brand focus:outline-none">
                                        <option value="" disabled>Pilih gender</option>
                                        <option value="male">Laki-laki</option>
                                        <option value="female">Perempuan</option>
                                    </select>
                                    <x-runner.icon name="caret-down" class="pointer-events-none absolute right-4 top-1/2 size-4 -translate-y-1/2" />
                                </div>
                            </template>

                                                        {{-- Kolom biasa: bisa diedit --}}
                            <template x-if="f.key !== 'gender' && !f.readonly">
                                <input :id="'pf-' + f.key" :type="f.type || 'text'" x-model="form[f.key]"
                                    class="h-13 w-full rounded-control border border-line bg-surface px-4 text-body-sm text-ink transition-colors hover:border-line-strong focus:border-brand focus:outline-none">
                            </template>

                            {{-- Email: hanya tampil, tidak bisa diubah --}}
                            <template x-if="f.readonly">
                                <input :id="'pf-' + f.key" type="text" x-model="form[f.key]" disabled
                                    class="h-13 w-full cursor-not-allowed rounded-control border border-line bg-surface-subtle px-4 text-body-sm text-ink opacity-50">
                            </template>    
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
        const clean = (v) => String(v ?? '').trim();
        const digits = (v) => clean(v).replace(/[\s-]/g, '');

        return {
            loading: true,
            saving: false,
            saved: false,
            error: '',
            original: null, // data terakhir dari server, dipakai untuk "Batal" dan mencari field yang berubah
            form: {
                name: '', email: '', birth_date: '', gender: '', phone: '', nik: '', blood_type: '',
                emergency_name: '', emergency_relation: '', emergency_phone: '',
            },

            personal: [
                { key: 'name', label: 'Nama lengkap' },
                { key: 'email', label: 'Email', readonly: true }, // backend tidak menerima perubahan email
                { key: 'birth_date', label: 'Tanggal lahir', type: 'date' },
                { key: 'gender', label: 'Gender' },
                { key: 'phone', label: 'Nomor telepon' },
                { key: 'nik', label: 'NIK / Identitas' },
            ],
            emergency: [
                { key: 'emergency_name', label: 'Nama kontak' },
                { key: 'emergency_relation', label: 'Hubungan' },
                { key: 'emergency_phone', label: 'Telepon kontak darurat' },
            ],

            // Ambil profil dari GET /api/profiles/me.
            async init() {
                try {
                    const { data } = await window.axios.get('/api/profiles/me');
                    this.original = this.fromApi(data?.data ?? data);
                    this.form = { ...this.original };
                } catch (e) {
                    const status = e.response?.status;
                    if (status === 401) return window.location.replace('/login');
                    // Profil belum pernah diisi: arahkan ke pengisian profil awal.
                    if (status === 404) return window.location.replace('/complete-profile');
                    this.error = 'Gagal memuat profil. Muat ulang halaman.';
                } finally {
                    this.loading = false;
                }
            },

            // Nama field backend -> nama field form.
            fromApi(p) {
                const c = p?.emergency_contacts?.[0] ?? {};
                return {
                    name: p?.name ?? '',
                    email: p?.email ?? '',
                    birth_date: String(p?.date_of_birth ?? '').slice(0, 10), // YYYY-MM-DD
                    gender: p?.gender ?? '',
                    phone: p?.phone_number ?? '',
                    nik: p?.id_card ?? '',
                    blood_type: p?.blood_type ?? '',
                    emergency_name: c.contact_name ?? '',
                    emergency_relation: c.relationship ?? '',
                    emergency_phone: c.phone_number ?? '',
                };
            },

            // Kirim hanya field yang berubah. Penting: backend menolak nomor telepon yang sama
            // dengan milik sendiri (aturan unique tanpa pengecualian), jadi phone_number
            // hanya dikirim kalau memang diganti.
            changes() {
                const f = this.form;
                const o = this.original;
                const patch = {};

                if (clean(f.name) !== clean(o.name)) patch.name = clean(f.name);
                if (f.birth_date !== o.birth_date) patch.date_of_birth = f.birth_date;
                if (f.gender !== o.gender) patch.gender = f.gender;
                if (digits(f.phone) !== digits(o.phone)) patch.phone_number = digits(f.phone);
                if (clean(f.nik) !== clean(o.nik)) patch.id_card = clean(f.nik);
                if (f.blood_type !== o.blood_type) patch.blood_type = f.blood_type;

                // Backend mengganti SELURUH kontak darurat dengan yang dikirim.
                const emergencyChanged = ['emergency_name', 'emergency_relation', 'emergency_phone']
                    .some((k) => clean(f[k]) !== clean(o[k]));
                if (emergencyChanged) {
                    patch.emergency_contacts = [{
                        contact_name: clean(f.emergency_name),
                        relationship: clean(f.emergency_relation),
                        phone_number: digits(f.emergency_phone),
                    }];
                }

                return patch;
            },

            async save() {
                if (this.saving || !this.original) return;
                this.saved = false;

                const empty = [...this.personal, ...this.emergency]
                    .filter((f) => !f.readonly && !clean(this.form[f.key]));
                if (empty.length) {
                    this.error = 'Lengkapi ' + empty[0].label.toLowerCase() + '.';
                    return;
                }

                const patch = this.changes();
                if (!Object.keys(patch).length) {
                    this.error = 'Belum ada perubahan untuk disimpan.';
                    return;
                }

                this.error = '';
                this.saving = true;

                try {
                    await window.axios.get('/sanctum/csrf-cookie');
                    const { data } = await window.axios.patch('/api/profiles/me', patch);
                    this.original = this.fromApi(data?.data ?? data);
                    this.form = { ...this.original };
                    this.saved = true;
                } catch (e) {
                    const d = e.response?.data;
                    const first = d?.errors ? Object.values(d.errors).flat()[0] : null;
                    this.error = first || (typeof d?.message === 'string' ? d.message : 'Gagal menyimpan. Coba lagi nanti.');
                } finally {
                    this.saving = false;
                }
            },

            reset() {
                if (this.original) this.form = { ...this.original };
                this.error = '';
                this.saved = false;
            },
        };
    }
</script>
@endpush