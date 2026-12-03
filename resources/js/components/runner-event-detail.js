import { fetchCategoryPrep, fetchRegistration, resolveTransactionId } from '../lib/runner-api';
import { registrationStatus } from '../lib/registrations';
import { parseHttpError } from '../lib/http-error';

// Halaman /runner/events/{id} ({id} = id REGISTRASI).
// urls: { myEvents, payment, waiting, ticket, events, racepack }; payment/waiting memakai placeholder __ID__ (id transaksi).
export default (id, urls) => ({
    id,
    urls,
    registration: null,
    cancelledRegistration: null,
    prep: { elevationGain: null, gears: [] },
    loading: true,
    error: '',
    cancelledNotice: false, // modal "event dibatalkan"

    async init() {
        try {
            const reg = await fetchRegistration(this.id);

            // Halaman ini hanya untuk registrasi Verified.
            if (reg.backendStatus === 'WAITING_PAYMENT' || reg.backendStatus === 'WAITING_CONFIRMATION') {
                const txId = reg.transactionId ?? (await resolveTransactionId(reg.id));
                if (txId) {
                    const target = reg.backendStatus === 'WAITING_CONFIRMATION' ? this.urls.waiting : this.urls.payment;
                    return window.location.replace(target.replace('__ID__', encodeURIComponent(txId)));
                }
            }
            if (reg.backendStatus === 'REJECTED' || reg.backendStatus === 'EXPIRED') {
                const target = reg.backendStatus === 'REJECTED' ? this.urls.rejected : this.urls.expired;
                return window.location.replace(target.replace('__ID__', encodeURIComponent(reg.id)));
            }
            if (reg.backendStatus === 'CANCELLED') {
                this.cancelledRegistration = reg;
                return;
            }
            if (reg.backendStatus !== 'VERIFIED') {
                this.error = `Registrasi ini berstatus ${registrationStatus(reg.backendStatus).label.toLowerCase()}.`;
                return;
            }

            this.registration = reg;
            this.cancelledNotice = reg.eventCancelled;
            this.loadPrep(reg.categoryId); // tidak menahan halaman
        } catch (e) {
            const status = e.response?.status;
            if (status === 401) return window.location.replace('/login');
            if (status === 404) return window.location.replace(this.urls.myEvents);
            this.error = parseHttpError(e).message || 'Gagal memuat registrasi.';
        } finally {
            this.loading = false;
        }
    },

    goToRefund() { window.location.href = this.urls.refund; },

    // Gagal memuat bahan persiapan bukan error fatal: bagian itu cukup tidak ditampilkan.
    async loadPrep(categoryId) {
        try {
            this.prep = await fetchCategoryPrep(categoryId);
        } catch {
            /* abaikan */
        }
    },

    get fields() {
        const r = this.registration;
        return [
            { label: 'Peserta', value: r.participant },
            { label: 'Nomor BIB', value: r.bib },
            { label: 'Kategori', value: r.distance },
            { label: 'Tanggal', value: r.date },
            { label: 'Lokasi', value: r.location },
            { label: 'Start', value: r.start },
        ].filter((f) => f.value);
    },

    get prepLines() {
        const r = this.registration;
        const parts = [r.distance && `Jarak ${r.distance}`, this.prep.elevationGain != null && `Elevation gain ${this.prep.elevationGain} m`].filter(Boolean);
        const lines = [];
        if (parts.length) lines.push(parts.join(' · '));
        if (this.prep.gears.length) lines.push(`Perlengkapan: ${this.prep.gears.join(', ')}.`);
        return lines;
    },

    get ticketUrl() { return `${this.urls.ticket}?event=${encodeURIComponent(this.registration.id)}`; },
    get categoryUrl() {
        const r = this.registration;
        return r.slug && r.categoryId ? `${this.urls.events}/${encodeURIComponent(r.slug)}/${encodeURIComponent(r.categoryId)}` : '#';
    },
    get googleCalendarUrl() {
        const r = this.registration;
        if (!r?.startDate) return '#';

        // Mengambil YYYYMMDDTHHMMSS langsung dari string ISO agar tidak tergeser konversi UTC browser
        const formatCalDate = (isoString) => {
            const match = String(isoString).match(/^(\d{4})-(\d{2})-(\d{2})T(\d{2}):(\d{2}):(\d{2})/);
            if (!match) return '';
            const [, y, m, d, hh, mm, ss] = match;
            return `${y}${m}${d}T${hh}${mm}${ss}`;
        };

        const start = formatCalDate(r.startDate);
        // Fallback jika end_date kosong: gunakan start_date
        const end = r.endDate ? formatCalDate(r.endDate) : start;
        if (!start) return '#';

        const details = [
            r.description,
            '',
            `Peserta: ${r.participant ?? '-'}`,
            `Kategori: ${r.distance ?? '-'}`,
            `Nomor BIB: ${r.bib ?? '-'}`,
            `Tiket QR: ${new URL(this.ticketUrl, window.location.origin).href}`,
        ].filter((line) => line !== null).join('\n');

        const params = new URLSearchParams({
            action: 'TEMPLATE',
            text: `${r.name}${r.distance ? ` (${r.distance})` : ''}`,
            dates: `${start}/${end}`,
            details,
            location: r.location ?? '',
            ctz: 'Asia/Jakarta',
        });

        return `https://calendar.google.com/calendar/render?${params.toString()}`;
    },
});
