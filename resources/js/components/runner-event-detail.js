import { fetchCategoryPrep, fetchRegistration, resolveTransactionId } from '../lib/runner-api';
import { registrationStatus } from '../lib/registrations';
import { parseHttpError } from '../lib/http-error';

// Halaman /runner/events/{id} ({id} = id REGISTRASI).
// urls: { myEvents, payment, waiting, ticket, events, racepack }; payment/waiting memakai placeholder __ID__ (id transaksi).
export default (id, urls) => ({
    id,
    urls,
    registration: null,
    prep: { elevationGain: null, gears: [] },
    loading: true,
    error: '',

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
            if (reg.backendStatus !== 'VERIFIED') {
                this.error = `Registrasi ini berstatus ${registrationStatus(reg.backendStatus).label.toLowerCase()}.`;
                return;
            }

            this.registration = reg;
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
});
