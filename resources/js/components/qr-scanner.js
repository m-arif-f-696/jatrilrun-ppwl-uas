import { Html5Qrcode } from 'html5-qrcode';

export default () => ({
    scanner: null,
    camera: false,
    error: '',
    rawQr: '',
    bib: '',
    result: null,
    // DUMMY: ganti dengan pencarian peserta via API.
    participants: {
        A1023: 'Ahmad Ahsin · 30K',
        A1024: 'Nadia · 50K',
        A1025: 'Raka · 30K',
        A1028: 'Dimas · 30K',
    },

    init() {
        window.addEventListener('pagehide', () => this.stopCamera());
    },

    async toggleCamera() {
        if (this.camera) return await this.stopCamera();

        this.error = '';
        this.rawQr = '';
        if (!this.scanner) {
            this.scanner = new Html5Qrcode('qr-reader');
        }

        try {
            const devices = await Html5Qrcode.getCameras();
            if (!devices || devices.length === 0) {
                this.error = 'Kamera tidak ditemukan pada perangkat ini.';
                return;
            }

            // Utamakan kamera belakang di HP, fallback ke webcam laptop
            const backCamera = devices.find((d) =>
                /back|rear|environment/i.test(d.label)
            );
            const cameraId = backCamera ? backCamera.id : devices[0].id;

            this.camera = true;

            await this.scanner.start(
                cameraId,
                {
                    fps: 10,
                    qrbox: { width: 220, height: 220 },
                },
                (decodedText) => {
                    // 1. Tampilkan di Console browser (F12)
                    console.log('Isi QR:', decodedText);
                    console.log('Detail hasil:', decodedResult);

                    // 2. Simpan ke state agar muncul di layar
                    this.rawQr = decodedText;
                    this.bib = decodedText;
                    this.find();
                    this.stopCamera(); // Hapus baris ini jika ingin scan terus-menerus
                },
                () => {}
            );
        } catch (e) {
            this.camera = false;
            this.error = 'Kamera tidak dapat diakses. Periksa izin kamera di browser.';
            console.error(e);
        }
    },

    async stopCamera() {
        if (this.scanner && this.camera) {
            try {
                await this.scanner.stop();
                this.scanner.clear();
            } catch (e) {
                console.error(e);
            }
        }
        this.camera = false;
    },

    find() {
        const key = this.bib.trim().toUpperCase();
        if (!key) {
            this.result = { found: false, message: 'Masukkan nomor BIB terlebih dahulu.' };
            return;
        }
        const hit = this.participants[key];
        this.result = hit
            ? { found: true, message: `${key} · ${hit}` }
            : { found: false, message: `Peserta dengan BIB ${key} tidak ditemukan.` };
    },
});