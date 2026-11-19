import { fetchMyRegistrations, resolveTransactionId } from '../lib/runner-api';
import { parseHttpError } from '../lib/http-error';

const BADGE_TEXT = { verified: 'Verified', waiting: 'Waiting', in_progress: 'In progress' };
const ACTION = { verified: 'Lihat registrasi', waiting: 'Lihat status', in_progress: 'Lanjutkan' };

// Halaman /runner. urls: { show, payment, waiting } dengan placeholder __ID__.
// Di payment/waiting {id} = id TRANSAKSI; di show {id} = id registrasi.
export default (urls) => ({
    urls,
    registrations: [], // registrasi aktif: verified, waiting, in_progress
    loading: true,
    error: '',

    async init() {
        try {
            const { items } = await fetchMyRegistrations();
            this.registrations = items.filter((r) => ['verified', 'waiting', 'in_progress'].includes(r.status));
        } catch (e) {
            if (e.response?.status === 401) return window.location.replace('/login');
            this.error = parseHttpError(e).message || 'Gagal memuat registrasi.';
        } finally {
            this.loading = false;
        }
    },

    get verified() { return this.registrations.filter((r) => r.status === 'verified'); },
    // "Perlu tindakan" = belum bayar. Yang sudah kirim bukti (waiting) tidak dihitung.
    get pending() { return this.registrations.filter((r) => r.status === 'in_progress'); },

    badgeText(r) { return BADGE_TEXT[r.status]; },
    badgeClass(r) { return r.status === 'verified' ? 'bg-success-bg text-on-solid' : 'bg-warning-bg text-warning-text'; },
    action(r) { return ACTION[r.status]; },

    meta(r) {
        const tail = r.status === 'verified'
            ? (r.bib ? `BIB ${r.bib}` : '')
            : (r.status === 'waiting' ? 'Menunggu verifikasi' : 'Menunggu pembayaran');
        return [r.distance, r.date, tail].filter(Boolean).join(' · ');
    },

    fill(template, id) { return template.replace('__ID__', encodeURIComponent(id)); },

    // '#' = id transaksi belum diketahui; go() mencarinya saat tombol diklik.
    href(r) {
        if (r.status === 'verified') return this.fill(this.urls.show, r.id);
        if (!r.transactionId) return '#';
        return r.status === 'waiting'
            ? this.fill(this.urls.waiting, r.transactionId)
            : this.fill(this.urls.payment, r.transactionId) + '?resume=1';
    },

    async go(r, event) {
        if (this.href(r) !== '#') return;
        event.preventDefault();
        this.error = '';

        try {
            const id = await resolveTransactionId(r.id);
            if (!id) {
                this.error = 'Data pembayaran untuk registrasi ini belum ditemukan.';
                return;
            }
            r.transactionId = id;
            window.location.href = this.href(r);
        } catch (err) {
            this.error = parseHttpError(err).message || 'Gagal membuka pembayaran.';
        }
    },
});
