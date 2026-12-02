import { fetchRefundRequest, saveRefundAccount } from '../lib/runner-api';
import { formatRupiah } from '../lib/format';
import { parseHttpError } from '../lib/http-error';

// Halaman /runner/refund/{id}/edit. {id} = id REFUND REQUEST. Melengkapi/mengubah rekening tujuan refund.
// urls: { index } .
export default (id, urls) => ({
    id,
    urls,
    refund: null,
    provider: '',
    account: '',
    holder: '',
    loading: true,
    saving: false,
    saved: false,
    error: '',

    async init() {
        try {
            const r = await fetchRefundRequest(this.id);

            if (r.status !== 'PENDING' && r.status !== 'APPROVED') {
                this.error = 'Rekening tidak dapat diubah pada status refund saat ini.';
                return;
            }
            this.refund = r;
            this.provider = r.provider ?? '';
            this.account = r.no_rekening ?? '';
            this.holder = r.account_holder_name ?? '';
        } catch (e) {
            const status = e.response?.status;
            if (status === 401) return window.location.replace('/login');
            if (status === 404) return window.location.replace(this.urls.index);
            this.error = parseHttpError(e).message || 'Gagal memuat refund request.';
        } finally {
            this.loading = false;
        }
    },

    get summary() {
        return this.refund ? `${formatRupiah(this.refund.refund_amount)}` : '';
    },

    async save() {
        if (this.saving) return;
        if (!this.provider.trim() || !this.account.trim() || !this.holder.trim()) {
            this.error = 'Isi bank atau e-wallet, nomor rekening, dan nama pemilik rekening.';
            return;
        }

        this.saving = true;
        this.error = '';

        try {
            await saveRefundAccount(this.id, {
                noRekening: this.account.trim(),
                provider: this.provider.trim(),
                accountHolderName: this.holder.trim(),
            });
            this.saved = true;
        } catch (e) {
            const { errors, message } = parseHttpError(e);
            this.error = message || Object.values(errors ?? {})[0] || 'Gagal menyimpan rekening.';
        } finally {
            this.saving = false;
        }
    },
});
