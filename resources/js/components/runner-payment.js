import { closedMessage, closedPageOf, fetchTransaction, payTransaction, stageOf, uploadProof } from '../lib/transactions';
import { cancelUnpaidRegistration } from '../lib/runner-api';
import { parseHttpError } from '../lib/http-error';

// Halaman /runner/events/{id}/payment. {id} = id TRANSAKSI (GET /api/transactions/{id}).
// urls: { myEvents, show, waiting } dengan placeholder __ID__ (diisi dari Blade lewat route()).
export default (id, urls) => ({
    id,
    urls,
    registration: null, // ringkasan: event, peserta, kategori, total
    method: 'qris',
    file: null,
    error: '',
    loading: true,
    submitting: false,
    cancelling: false,
    dragging: false,
    // ?resume=1 dari My Events/Overview → judul "Lanjutkan registrasi" (Figma 90:6784).
    resume: new URLSearchParams(window.location.search).get('resume') === '1',

    async init() {
        try {
            const tx = await fetchTransaction(this.id);
            const stage = stageOf(tx);

            if (stage === 'verified') return window.location.replace(this.urls.show.replace('__ID__', tx.registrationId));
            if (stage === 'waiting') return window.location.replace(this.urls.waiting.replace('__ID__', tx.id));
            if (stage === 'closed') {
                const page = closedPageOf(tx);
                if (page) return window.location.replace(this.urls[page].replace('__ID__', encodeURIComponent(tx.registrationId)));
                this.error = closedMessage(tx);
                return;
            }
            if (tx.expiresAt && new Date(tx.expiresAt) < new Date()) {
                this.error = 'Batas waktu pembayaran telah berakhir.';
                return;
            }
            this.registration = tx;
        } catch (e) {
            const status = e.response?.status;
            if (status === 401) return window.location.replace('/login');
            if (status === 404) return window.location.replace(this.urls.myEvents);
            this.error = parseHttpError(e).message || 'Gagal memuat pembayaran.';
        } finally {
            this.loading = false;
        }
    },

    get totalText() { return this.registration?.total ?? ''; },
    get title() {
        if (this.method === 'bank') return 'Pembayaran via transfer';
        return this.resume ? 'Lanjutkan registrasi' : 'Pembayaran registrasi';
    },
    get subtitle() {
        return this.method === 'qris'
            ? 'Selesaikan pembayaran, lalu unggah bukti untuk ditinjau admin.'
            : 'Periksa tujuan dan nominal pembayaran sebelum mengirim dana.';
    },

    formatSize(bytes) {
        return bytes >= 1048576 ? (bytes / 1048576).toFixed(1) + ' MB' : Math.max(1, Math.round(bytes / 1024)) + ' KB';
    },

    // Validasi tampilan (JPG/PNG, maks 5 MB). Backend menerima sampai 10 MB.
    pick(f) {
        this.error = '';
        if (!f) return;
        if (!['image/jpeg', 'image/png'].includes(f.type)) {
            this.file = null;
            this.error = 'Format file harus JPG atau PNG.';
            return;
        }
        if (f.size > 5 * 1024 * 1024) {
            this.file = null;
            this.error = 'Ukuran file maksimal 5 MB.';
            return;
        }
        this.file = f;
    },

    // Batalkan registrasi yang belum dibayar: slot langsung dilepas, tanpa refund.
    async cancelRegistration() {
        if (this.cancelling || !this.registration?.registrationId) return;
        if (!window.confirm('Batalkan registrasi ini? Slot akan dilepas dan tidak ada pengembalian dana.')) return;

        this.error = '';
        this.cancelling = true;

        try {
            await cancelUnpaidRegistration(this.registration.registrationId);
            window.location.href = this.urls.myEvents;
        } catch (e) {
            this.error = parseHttpError(e).message || 'Gagal membatalkan registrasi.';
        } finally {
            this.cancelling = false;
        }
    },

    async submit() {
        if (this.submitting) return;
        if (!this.file) {
            this.error = 'Pilih file bukti pembayaran terlebih dahulu.';
            return;
        }

        this.error = '';
        this.submitting = true;

        try {
            const proofPath = await uploadProof(this.file);
            if (!proofPath) throw new Error('Upload gagal');
            await payTransaction(this.id, this.method, proofPath);
            window.location.href = this.urls.waiting.replace('__ID__', this.id);
        } catch (e) {
            const { errors, message } = parseHttpError(e);
            this.error = errors.file || errors.proof_path || errors.payment_method || message || 'Gagal mengirim bukti pembayaran.';
        } finally {
            this.submitting = false;
        }
    },
});
