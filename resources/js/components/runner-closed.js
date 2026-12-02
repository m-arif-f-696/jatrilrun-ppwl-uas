import { fetchRegistration } from '../lib/runner-api';
import { parseHttpError } from '../lib/http-error';

// Halaman /runner/events/{id}/rejected dan /expired. {id} = id REGISTRASI.
// Satu request: GET /api/registrations/{id} (status + ringkasan transaksi ada di payload).
// urls: { myEvents, show, payment, waiting, rejected, expired } dengan placeholder __ID__.
// kind: 'rejected' | 'expired'.
const KIND_BY_STATUS = { REJECTED: 'rejected', EXPIRED: 'expired' };

export default (id, urls, kind) => ({
    id,
    urls,
    kind,
    registration: null,
    error: '',
    loading: true,

    async init() {
        try {
            const reg = await fetchRegistration(this.id);
            const actual = KIND_BY_STATUS[reg.backendStatus];

            if (actual === this.kind) {
                this.registration = reg;
                return;
            }
            if (actual) return window.location.replace(this.urls[actual].replace('__ID__', encodeURIComponent(reg.id)));
            if (reg.backendStatus === 'VERIFIED') return window.location.replace(this.urls.show.replace('__ID__', encodeURIComponent(reg.id)));

            const txId = reg.transactionId;
            if (txId && reg.backendStatus === 'WAITING_CONFIRMATION') return window.location.replace(this.urls.waiting.replace('__ID__', encodeURIComponent(txId)));
            if (txId && reg.backendStatus === 'WAITING_PAYMENT') return window.location.replace(this.urls.payment.replace('__ID__', encodeURIComponent(txId)));
            this.error = 'Registrasi ini sudah dibatalkan.';
        } catch (e) {
            const status = e.response?.status;
            if (status === 401) return window.location.replace('/login');
            if (status === 404) return window.location.replace(this.urls.myEvents);
            this.error = parseHttpError(e).message || 'Gagal memuat status registrasi.';
        } finally {
            this.loading = false;
        }
    },
});
