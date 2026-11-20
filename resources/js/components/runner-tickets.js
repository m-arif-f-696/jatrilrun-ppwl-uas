import { fetchTicket, fetchVerifiedRegistrations, ticketPayload } from '../lib/runner-api';
import { parseHttpError } from '../lib/http-error';

// Halaman /runner/tickets?event={id registrasi}. urls: { myEvents, tickets, show } (show memakai placeholder __ID__).
export default (urls) => ({
    urls,
    verified: [], // registrasi Verified milik runner
    registration: null, // yang sedang ditampilkan
    selectedId: '', // id registrasi yang dipilih di dropdown
    ticket: null,
    qrSrc: '',
    qrSize: 200, // ukuran tampil (CSS px), dihitung dari jumlah modul QR
    loading: true,
    error: '',

    async init() {
        try {
            this.verified = await fetchVerifiedRegistrations();

            // Hanya event Verified. ?event= tidak valid atau belum Verified → My Events.
            const param = new URLSearchParams(window.location.search).get('event');
            const pick = param === null ? this.verified[0] : this.verified.find((v) => String(v.id) === param);
            if (!pick) return window.location.replace(this.urls.myEvents);

            this.registration = pick;
            this.selectedId = pick.id;
            await this.loadTicket();
        } catch (e) {
            if (e.response?.status === 401) return window.location.replace('/login');
            this.error = parseHttpError(e).message || 'Gagal memuat tiket.';
        } finally {
            this.loading = false;
        }
    },

    async loadTicket() {
        try {
            this.ticket = await fetchTicket(this.registration.id);
        } catch (e) {
            this.error = e.response?.status === 409
                ? 'Tiket belum tersedia untuk registrasi ini.'
                : (parseHttpError(e).message || 'Gagal memuat tiket.');
            return;
        }

        try {
            // Dimuat saat dibutuhkan saja, supaya library QR tidak ikut di halaman lain.
            const { default: QRCode } = await import('qrcode');
            const text = ticketPayload(this.ticket);
            // Level Q (koreksi error 25%): logo 20% lebar QR hanya menutup ±4% area, jadi aman, dan QR tidak serapat level H.
            const options = { errorCorrectionLevel: 'Q', margin: 1 };

            // 4 CSS px per modul + gambar 8px per modul (2x): tepi modul tajam, tidak buram karena diperkecil tidak pas.
            const modules = QRCode.create(text, options).modules.size + options.margin * 2;
            this.qrSize = modules * 4;
            this.qrSrc = await QRCode.toDataURL(text, {
                ...options,
                scale: 8,
                color: { dark: '#171717', light: '#FFFFFF' },
            });
        } catch {
            this.error = 'Gagal membuat QR ticket.';
        }
    },

    get logoSize() { return Math.round(this.qrSize * 0.26); },  // ±26% lebar QR (lingkaran menutup ±5% area): aman untuk level Q, jangan di atas ±30%

    get subtitle() {
        const r = this.registration;
        return [r.date, r.location].filter(Boolean).join(' · ');
    },
    get detailUrl() { return this.urls.show.replace('__ID__', encodeURIComponent(this.registration.id)); },

    go(id) {
        if (String(id) === String(this.registration.id)) return; // event yang sama: tidak perlu muat ulang
        window.location.href = `${this.urls.tickets}?event=${encodeURIComponent(id)}`;
    },
});
