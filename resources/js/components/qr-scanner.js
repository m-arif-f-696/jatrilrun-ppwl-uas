import { Html5Qrcode } from 'html5-qrcode';
import { parseHttpError } from '../lib/http-error';
import {
    fetchCheckIns,
    fetchCheckinEvents,
    formatTime,
    parseTicketQr,
    readStoredEventId,
    storeEventId,
    submitCheckIn,
    todayDate,
} from '../lib/checkin';



// Halaman check-in live: scan QR ("registration_id:token") + cari manual lewat awalan UUID registrasi.
export default () => ({
    scanner: null,
    camera: false,
    error: '',
    events: [],
    eventId: '',
    manualId: '',
    manualMessage: '',
    searching: false,
    processing: false,
    lastScan: { text: '', at: 0 },
    // null | 'found' | 'success' | 'error'
    modal: null,
    participant: null,
    modalMessage: '',
    rows: [],
    listError: '',
    counts: { total: 0, checked_in: 0, pending: 0 },
    loading: false,

    async init() {
        window.addEventListener('pagehide', () => this.stopCamera());

        try {
            this.events = await fetchCheckinEvents();
        } catch (e) {
            this.error = parseHttpError(e).message || 'Gagal memuat daftar event.';
        }

        const stored = readStoredEventId();
        this.eventId = this.events.some((event) => event.id === stored) ? stored : (this.events[0]?.id ?? '');
        this.loadRecent();
    },

    get eventOptions() {
        return this.events.map((event) => ({ value: event.id, label: event.name }));
    },

    get eventName() {
        return this.events.find((event) => event.id === this.eventId)?.name ?? '';
    },

    changeEvent(id) {
        this.eventId = id;
        storeEventId(id);
        this.manualMessage = '';
        this.loadRecent();
    },

    async loadRecent() {
        if (!this.eventId) {
            return;
        }

        this.loading = true;
        this.listError = '';
        try {
            const response = await fetchCheckIns(this.eventId, { status: 'checked_in', date: todayDate(), per_page: 10 });

            this.rows = (response.data ?? []).map((row) => ({
                key: row.id,
                time: formatTime(row.checked_in),
                bib: row.bib_number ?? '-',
                name: row.runner_name ?? '-',
                category: row.category_name ?? '-',
                staff: row.checked_by_name ?? '-',
            }));
            this.counts = response.counts ?? this.counts;
        } catch (e) {
            this.rows = [];
            this.listError = parseHttpError(e).message || 'Gagal memuat data check-in.';
        } finally {
            this.loading = false;
        }
    },

    // ---- Kamera / QR ----
    async toggleCamera() {
        if (this.camera) {
            return this.stopCamera();
        }

        this.error = '';
        if (!this.scanner) {
            this.scanner = new Html5Qrcode('qr-reader');
        }

        try {
            const devices = await Html5Qrcode.getCameras();
            if (!devices || devices.length === 0) {
                this.error = 'Kamera tidak ditemukan pada perangkat ini.';

                return;
            }

            // Utamakan kamera belakang di HP, fallback ke webcam laptop.
            const backCamera = devices.find((d) => /back|rear|environment/i.test(d.label));

            this.camera = true;
            await this.scanner.start(
                backCamera ? backCamera.id : devices[0].id,
                { fps: 10, qrbox: { width: 220, height: 220 } },
                (decodedText) => this.handleScan(decodedText),
                () => {},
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

    pauseScanner() {
        try {
            this.scanner?.pause(true);
        } catch (e) { /* scanner belum berjalan */ }
    },

    resumeScanner() {
        try {
            this.scanner?.resume();
        } catch (e) { /* scanner belum berjalan */ }
    },

    async handleScan(text) {
        const now = Date.now();
        // Abaikan frame berulang dari QR yang sama & scan saat proses/popup masih berjalan.
        if (this.processing || this.modal || (text === this.lastScan.text && now - this.lastScan.at < 3000)) {
            return;
        }
        this.lastScan = { text, at: now };

        const ticket = parseTicketQr(text);
        if (!ticket) {
            this.showError('QR tidak dikenali. Gunakan QR tiket dengan format registration_id:token.');

            return;
        }

        this.processing = true;
        this.pauseScanner();
        try {
            const registration = await submitCheckIn(ticket.registrationId, ticket.token);

            this.showSuccess(registration);
        } catch (e) {
            this.showError(this.errorMessage(e));
        } finally {
            this.processing = false;
        }
    },

    // ---- Cari manual (nomor BIB, unik per event) ----
    async find() {
        const bib = this.manualId.trim();
        this.manualMessage = '';

        if (!this.eventId) {
            this.manualMessage = 'Pilih event terlebih dahulu.';

            return;
        }
        if (!bib) {
            this.manualMessage = 'Masukkan nomor BIB terlebih dahulu.';

            return;
        }

        this.searching = true;
        try {
            const response = await fetchCheckIns(this.eventId, { search: bib, per_page: 10 });
            const matches = response.data ?? [];
            // Pencarian bersifat "mengandung" (BIB 10 cocok dengan 105): utamakan BIB yang persis sama.
            const exact = matches.filter((row) => String(row.bib_number ?? '').toLowerCase() === bib.toLowerCase());
            const rows = exact.length ? exact : matches;

            if (rows.length === 0) {
                this.manualMessage = `Peserta dengan BIB ${bib} tidak ditemukan pada event ini.`;
            } else if (rows.length > 1) {
                this.manualMessage = `Ditemukan ${response.meta?.total ?? rows.length} peserta yang cocok. Tulis nomor BIB lengkap agar unik.`;
            } else if (rows[0].status === 'checked_in') {
                this.manualMessage = `${rows[0].runner_name} · BIB ${rows[0].bib_number} sudah check-in pukul ${formatTime(rows[0].checked_in)}.`;
            } else {
                this.participant = {
                    registrationId: rows[0].registration_id,
                    name: rows[0].runner_name ?? '-',
                    bib: rows[0].bib_number ?? '-',
                    category: rows[0].category_name ?? '-',
                };
                this.pauseScanner();
                this.modal = 'found';
            }
        } catch (e) {
            this.manualMessage = this.errorMessage(e);
        } finally {
            this.searching = false;
        }
    },

    async confirmCheckIn() {
        if (!this.participant || this.processing) {
            return;
        }

        this.processing = true;
        try {
            // Check-in manual tanpa token (petugas memverifikasi peserta & BIB secara langsung).
            const registration = await submitCheckIn(this.participant.registrationId);

            this.showSuccess(registration);
        } catch (e) {
            this.showError(this.errorMessage(e));
        } finally {
            this.processing = false;
        }
    },

    // ---- Popup ----
    showSuccess(registration) {
        this.participant = {
            registrationId: registration.id,
            name: registration.runner?.name ?? '-',
            bib: registration.bib_number ?? '-',
            category: registration.category?.name ?? '',
        };
        this.manualId = '';
        this.manualMessage = '';
        this.modal = 'success';
        this.loadRecent();
    },

    showError(message) {
        this.modalMessage = message;
        this.modal = 'error';
        this.pauseScanner();
    },

    errorMessage(error) {
        const { errors, message } = parseHttpError(error);

        return message || Object.values(errors).join(' ') || 'Check-in gagal. Coba lagi.';
    },

    // "Scan peserta berikutnya" / Batal / Tutup.
    closeModal() {
        this.modal = null;
        this.participant = null;
        this.modalMessage = '';
        // Beri jeda agar QR yang sama tidak langsung terbaca ulang.
        this.lastScan.at = Date.now();
        if (this.camera) {
            this.resumeScanner();
        }
    },
});
