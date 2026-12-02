import { fetchMyRegistrations, resolveTransactionId } from '../lib/runner-api';
import { registrationStatus } from '../lib/registrations';
import { parseHttpError } from '../lib/http-error';

const BADGE_CLASS = {
    success: 'bg-success-bg text-on-solid',
    warning: 'bg-warning-bg text-warning-text',
    error: 'bg-error-bg text-error-text',
    neutral: 'bg-surface-subtle text-ink',
};

const BADGE_TEXT = {
    verified: 'Verified',
    in_progress: 'In progress',
    waiting: 'Waiting',
    finished: 'Selesai',
};

const ACTION = {
    verified: 'Lihat registrasi',
    in_progress: 'Lanjutkan pembayaran',
    waiting: 'Lihat status',
};

// Halaman /runner/events. urls: { show, payment, waiting, rejected, expired } dengan placeholder __ID__.
// Di halaman payment/waiting, {id} = id TRANSAKSI; di show, {id} = id registrasi.
export default (urls) => ({
    urls,
    tab: 'aktif',
    events: [],
    loading: true,
    error: '',

    async init() {
        try {
            const { items } = await fetchMyRegistrations();
            this.events = items;
        } catch (e) {
            if (e.response?.status === 401) return window.location.replace('/login');
            this.error = parseHttpError(e).message || 'Gagal memuat registrasi.';
        } finally {
            this.loading = false;
        }
    },

    // Aktif = sedang berjalan. Selesai = event lewat, ditolak, kedaluwarsa, atau dibatalkan.
    get active() { return this.events.filter((e) => ['verified', 'in_progress', 'waiting'].includes(e.status)); },
    get finished() { return this.events.filter((e) => !['verified', 'in_progress', 'waiting'].includes(e.status)); },
    get list() { return this.tab === 'aktif' ? this.active : this.finished; },

    // Teks badge mengikuti Figma. Ditolak/kedaluwarsa/dibatalkan belum ada di Figma, memakai label dari registrations.js.
    badge(e) {
        const s = registrationStatus(e.backendStatus);
        const text = BADGE_TEXT[e.status] ?? s.label;
        const tone = e.status === 'finished' ? 'neutral' : s.tone;
        return { text, cls: BADGE_CLASS[tone] };
    },
    action(e) { return ACTION[e.status] ?? 'Lihat registrasi'; },
    meta(e) { return [e.distance, e.date, e.location].filter(Boolean).join(' · '); },

    fill(template, id) { return template.replace('__ID__', encodeURIComponent(id)); },
    needsTransaction(e) { return e.status === 'in_progress' || e.status === 'waiting'; },

    // '#' = id transaksi belum diketahui; go() yang mencarinya saat tombol diklik.
    href(e) {
        // Ditolak/kedaluwarsa: status sudah ada di payload, langsung ke halamannya (id registrasi).
        if (e.status === 'rejected' || e.status === 'expired') return this.fill(this.urls[e.status], e.id);
        if (!this.needsTransaction(e)) return this.fill(this.urls.show, e.id);
        if (!e.transactionId) return '#';
        return e.status === 'waiting'
            ? this.fill(this.urls.waiting, e.transactionId)
            : this.fill(this.urls.payment, e.transactionId) + '?resume=1';
    },

    async go(e, event) {
        if (this.href(e) !== '#') return;
        event.preventDefault();
        this.error = '';

        try {
            const id = await resolveTransactionId(e.id);
            if (!id) {
                this.error = 'Data pembayaran untuk registrasi ini belum ditemukan.';
                return;
            }
            e.transactionId = id;
            window.location.href = this.href(e);
        } catch (err) {
            this.error = parseHttpError(err).message || 'Gagal membuka pembayaran.';
        }
    },
});
