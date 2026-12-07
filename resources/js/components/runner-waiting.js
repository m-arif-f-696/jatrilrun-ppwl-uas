import { closedMessage, closedPageOf, fetchTransaction, stageOf } from '../lib/transactions';
import { parseHttpError } from '../lib/http-error';

// Halaman /runner/events/{id}/waiting. {id} = id TRANSAKSI.
// urls: { myEvents, show, payment } dengan placeholder __ID__.
export default (id, urls) => ({
    id,
    urls,
    registration: null,
    error: '',
    loading: true,

    async init() {
        try {
            const tx = await fetchTransaction(this.id);
            const stage = stageOf(tx);

            if (stage === 'verified') return window.location.replace(this.urls.show.replace('__ID__', tx.registrationId));
            if (stage === 'pay') return window.location.replace(this.urls.payment.replace('__ID__', tx.id));
            if (stage === 'closed') {
                const page = closedPageOf(tx);
                if (page) return window.location.replace(this.urls[page].replace('__ID__', encodeURIComponent(tx.registrationId)));
                this.error = closedMessage(tx);
                return;
            }
            this.registration = tx;
        } catch (e) {
            const status = e.response?.status;
            if (status === 401) return window.location.replace('/login');
            if (status === 404) return window.location.replace(this.urls.myEvents);
            this.error = parseHttpError(e).message || 'Gagal memuat status pembayaran.';
        } finally {
            this.loading = false;
        }
    },

    get totalText() { return this.registration?.total ?? ''; },
});
