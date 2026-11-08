@extends('layouts.runner')

@section('title', 'Konfirmasi registrasi')

@section('content')
    <div x-data="confirmPage(@js(request()->route('id')))">
        <template x-if="registration">
            <div class="flex flex-col gap-8">
                <p class="text-caption text-ink-soft">Runner / My Events</p>

                <div class="flex flex-col gap-2">
                    <h1 class="text-heading font-bold">Konfirmasi registrasi</h1>
                    <p class="text-body text-ink-soft">Periksa data peserta dan kategori sebelum melanjutkan.</p>
                </div>

                <x-runner.progress :reached="1" />

                <div class="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_400px]">
                    {{-- Data peserta + persetujuan --}}
                    <section class="flex flex-col gap-6 rounded-panel border border-line bg-surface p-6">
                        <h2 class="text-section font-bold">Data peserta</h2>

                        <dl class="grid gap-6 sm:grid-cols-2">
                            <template x-for="f in fields" :key="f.label">
                                <div class="flex flex-col gap-1.5">
                                    <dt class="text-caption text-ink-soft" x-text="f.label"></dt>
                                    <dd class="text-label font-medium" x-text="f.value"></dd>
                                </div>
                            </template>
                        </dl>

                        <x-runner.button :href="url('/runner/profile')" variant="ghost" class="w-full sm:w-40">Edit profil</x-runner.button>

                        <div class="h-px bg-line"></div>

                        <h2 class="text-title font-bold">Persetujuan peserta</h2>

                        <div class="flex flex-col">
                            <x-ui.checkbox name="agree_rules" x-model="agreeRules" label="Saya telah membaca ketentuan dan aturan event." />
                            <x-ui.checkbox name="agree_data" x-model="agreeData" label="Data yang saya isi sudah benar." />
                        </div>


                        <p x-show="error" x-cloak role="alert" class="text-body-sm text-error-text" x-text="error"></p>
                    </section>

                    {{-- Ringkasan order --}}
                    <aside class="flex flex-col gap-6 rounded-panel border border-line bg-surface p-6">
                        <span class="inline-flex h-7 min-w-40 items-center justify-center self-start rounded-full bg-category-trail px-2 text-caption text-on-solid"
                            x-text="'Trail Run · ' + registration.category"></span>
                        <h2 class="text-title font-bold" x-text="registration.event"></h2>

                        <div class="flex flex-col gap-1.5">
                            <p class="text-caption text-ink-soft">Tanggal</p>
                            <p class="text-label font-medium" x-text="registration.date"></p>
                        </div>
                        <div class="flex flex-col gap-1.5">
                            <p class="text-caption text-ink-soft">Biaya registrasi</p>
                            <p class="text-label font-medium" x-text="totalText"></p>
                        </div>

                        <div class="h-px bg-line"></div>

                        <p class="text-section font-bold" x-text="'Total ' + totalText"></p>

                        <x-runner.button x-on:click="submit()" class="w-full">Konfirmasi registrasi</x-runner.button>

                        <p class="text-caption text-ink-soft">Selesaikan pembayaran dalam 1×24 jam setelah registrasi.</p>
                    </aside>
                </div>

                {{-- Card "Ketentuan peserta" (Figma 2026:10077) --}}
                <x-runner.action-card open="terms" icon="shield-check" title="Ketentuan peserta"
                    description="Baca dan setujui syarat event sebelum registrasi. Dokumen syarat serta kebijakan privasi resmi perlu disediakan penyelenggara.">
                    <x-slot:actions>
                        <x-runner.button x-on:click="agreeRules = true; terms = false" class="w-full">Saya mengerti</x-runner.button>
                    </x-slot:actions>
                </x-runner.action-card>
            </div>
        </template>
    </div>
@endsection

@push('scripts')
<script>
    function confirmPage(id) {
        const urls = {
            myEvents: @json(route('runner.events')),
            show: @json(route('runner.events.show', ['id' => '__ID__'])),
            payment: @json(route('runner.events.payment', ['id' => '__ID__'])),
        };

        return {
            id,
            registration: null,
            profile: window.RunnerData.profile,
            agreeRules: false,
            agreeData: false,
            terms: false,
            error: '',

            // Guard sisi frontend: id tidak ada → My Events; sudah Verified → Detail Registrasi.
            init() {
                const r = window.RunnerData.find(this.id);
                if (!r) return window.location.replace(urls.myEvents);
                if (r.status === 'verified') return window.location.replace(urls.show.replace('__ID__', r.id));
                this.registration = r;
            },

            get fields() {
                return [
                    { label: 'Nama lengkap', value: this.profile.name },
                    { label: 'Tanggal lahir', value: this.profile.birth_date },
                    { label: 'Email', value: this.profile.email },
                    { label: 'Gender', value: this.profile.gender },
                ];
            },
            get totalText() {
                return window.RunnerData.total(this.registration);
            },

            // SIMULASI: belum ada endpoint registrasi. Ganti dengan axios POST saat tersedia, lalu redirect ke pembayaran.
            submit() {
                if (!this.agreeRules || !this.agreeData) {
                    this.error = 'Setujui kedua pernyataan di atas untuk melanjutkan.';
                    return;
                }
                this.error = '';
                window.location.href = urls.payment.replace('__ID__', this.registration.id);
            },
        };
    }
</script>
@endpush
