@extends('layouts.admin')

@section('title', 'Check-in')

@section('content')
    {{-- DUMMY: ganti dengan data API check-in saat endpoint siap. --}}
    @php
        $rows = [['08.42', 'A1024', 'Nadia', '50K', 'Raka Admin'], ['08.55', 'A1028', 'Dimas', '30K', 'Raka Admin']];
    @endphp

    <div class="flex flex-col gap-8" x-data="qrScanner()">
        <p class="text-caption text-ink-soft">{{ request()->is('superadmin*') ? 'Superadmin' : 'Admin' }} / Check-in</p>

        <div class="flex flex-col gap-2">
            <h1 class="text-heading font-bold">Check-in</h1>
            <p class="text-body text-ink-soft">Bali Trail Run 2026 · Verifikasi tiket di lokasi event.</p>
        </div>

        @include('admin.partials.checkin-tabs', ['active' => 'live'])

        <div class="grid items-start gap-6 lg:grid-cols-[3fr_2fr]">
            <section class="flex flex-col gap-6 rounded-panel border border-line bg-surface p-6">
                <div class="relative flex h-100 items-center justify-center overflow-hidden bg-inverse text-inverse-ink">
                    <!-- Ganti <video x-ref="video"> lama dengan div ini -->
                    <div 
                        id="qr-reader" 
                        x-cloak 
                        x-show="camera" 
                        class="absolute inset-0 size-full [&>video]:size-full [&>video]:object-cover"
                    ></div>
                    <p x-show="!camera" class="px-4 text-center text-body-sm" x-text="error || 'Kamera belum diaktifkan'"></p>
                </div>
                <x-runner.button class="w-full" @click="toggleCamera()">
                    <span x-text="camera ? 'Matikan kamera' : 'Aktifkan kamera'"></span>
                </x-runner.button>
            </section>

            <section class="flex flex-col gap-4 rounded-panel border border-line bg-surface p-6">
                <h2 class="text-section font-bold">Cari peserta manual</h2>
                <p class="text-body-sm text-ink-soft">Gunakan nomor BIB saat kamera atau QR tidak dapat digunakan.</p>
                <x-ui.input label="Nomor BIB" name="bib" placeholder="A1023" x-model="bib" @keydown.enter.prevent="find()" />
                <x-runner.button variant="secondary" class="w-full" @click="find()">Cari peserta</x-runner.button>
                <p x-cloak x-show="result" class="text-body-sm" :class="result?.found ? 'text-ink' : 'text-error-text'" role="status" x-text="result?.message"></p>
            </section>
        </div>

        <h2 class="text-section font-bold">Check-in terbaru</h2>
        @include('admin.partials.checkin-table', ['rows' => $rows])
    </div>
@endsection

@push('scripts')
<script>
    function adminCheckin() {
        return {
            camera: false,
            error: '',
            stream: null,
            bib: '',
            result: null,
            // DUMMY: ganti dengan pencarian peserta via API.
            participants: { A1023: 'Ahmad Ahsin · 30K', A1024: 'Nadia · 50K', A1025: 'Raka · 30K', A1028: 'Dimas · 30K' },
            async toggleCamera() {
                if (this.camera) return this.stopCamera();
                this.error = '';
                try {
                    this.stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } });
                    this.$refs.video.srcObject = this.stream;
                    this.camera = true;
                    // TODO: decode QR dari video & verifikasi tiket lewat API (belum diimplementasikan).
                } catch (e) {
                    this.error = 'Kamera tidak dapat diakses. Periksa izin kamera di browser.';
                }
            },
            stopCamera() {
                this.stream?.getTracks().forEach((t) => t.stop());
                this.stream = null;
                this.camera = false;
            },
            find() {
                const key = this.bib.trim().toUpperCase();
                if (!key) return void (this.result = { found: false, message: 'Masukkan nomor BIB terlebih dahulu.' });
                const hit = this.participants[key];
                this.result = hit ? { found: true, message: key + ' · ' + hit } : { found: false, message: 'Peserta dengan BIB ' + key + ' tidak ditemukan.' };
            },
            init() { window.addEventListener('pagehide', () => this.stopCamera()); },
        };
    }
</script>
@endpush
