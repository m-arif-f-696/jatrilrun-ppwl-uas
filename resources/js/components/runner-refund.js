import { createRefundRequest, fetchRefundInfo, fetchVerifiedRegistrations } from '../lib/runner-api';
import { formatDateTime, formatRupiah } from '../lib/format';
import { parseHttpError } from '../lib/http-error';

const DEFAULT_POLICY = 'Pengajuan maksimal H-14. Nilai akhir dan persetujuan ditentukan admin berdasarkan kebijakan event.';

// Halaman /runner/refund/create?event={id registrasi}. Hanya registrasi Verified.
export default () => ({
    events: [],
    regId: '',
    info: { percentage: null, terms: '' }, // kebijakan refund event terpilih
    provider: '',
    account: '',
    accountHolder: '',
    reason: '',
    agree: false,
    error: '',
    confirming: false,
    submitted: false,
    loading: true,
    submitting: false,

    async init() {
        try {
            this.events = await fetchVerifiedRegistrations();
            const wanted = new URLSearchParams(window.location.search).get('event');
            const pick = this.events.find((r) => String(r.id) === wanted) ?? this.events[0];
            this.regId = pick ? pick.id : '';
            if (pick) await this.loadInfo();
        } catch (e) {
            if (e.response?.status === 401) return window.location.replace('/login');
            this.error = parseHttpError(e).message || 'Gagal memuat registrasi.';
        } finally {
            this.loading = false;
        }
    },

    async onEventChange() {
        this.error = '';
        await this.loadInfo();
    },

    async loadInfo() {
        const id = this.regId;
        this.info = { percentage: null, terms: '' };
        try {
            const info = await fetchRefundInfo(id);
            if (id === this.regId) this.info = info;
        } catch (e) {
            this.error = parseHttpError(e).message || 'Gagal memuat kebijakan refund.';
        }
    },

    get reg() { return this.events.find((r) => String(r.id) === String(this.regId)) ?? null; },
    get policyText() {
        if (!this.info.terms) return DEFAULT_POLICY;
        const date = new Date(this.info.terms);
        if (Number.isNaN(date.getTime())) return this.info.terms;

        return `Pengajuan maksimal ${formatDateTime(this.info.terms)}. Nilai akhir dan persetujuan ditentukan admin berdasarkan kebijakan event.`;
    },
    get percentText() { return this.info.percentage == null ? '—' : `${this.info.percentage}%`; },
    // Estimasi dari harga kategori saat ini. Nilai final dihitung backend dari total pembayaran yang sudah disetujui.
    get paidText() { return this.reg ? formatRupiah(this.reg.price) : '—'; },
    get estimateText() {
        if (!this.reg || this.info.percentage == null) return 'Belum tersedia';
        return formatRupiah(Math.round((this.reg.price * this.info.percentage) / 100));
    },

    // Validasi dulu, lalu tampilkan card konfirmasi "Ajukan refund?".
    submit() {
        if (!this.agree) { this.error = 'Setujui kebijakan pengembalian dana untuk melanjutkan.'; return; }
        if (!this.provider.trim() || !this.account.trim() || !this.accountHolder.trim()) { this.error = 'Isi nama bank atau e-wallet, nomor rekening, dan nama pemilik rekening.'; return; }
        if (!this.reason.trim()) { this.error = 'Isi alasan refund.'; return; }
        this.error = '';
        this.confirming = true;
    },

    async confirmSubmit() {
        if (this.submitting) return;
        this.submitting = true;

        try {
            await createRefundRequest({
                registrationId: this.reg.id,
                reason: this.reason.trim(),
                noRekening: this.account.trim(),
                provider: this.provider.trim(),
                accountHolderName: this.accountHolder.trim(),
            });
            this.confirming = false;
            this.submitted = true;
        } catch (e) {
            const { errors, message } = parseHttpError(e);
            this.confirming = false;
            this.error = message || Object.values(errors ?? {})[0] || 'Gagal mengajukan refund.';
        } finally {
            this.submitting = false;
        }
    },

    closeResult() {
        this.submitted = false;
        this.reason = '';
        this.provider = '';
        this.account = '';
        this.accountHolder = '';
        this.agree = false;
    },
});
