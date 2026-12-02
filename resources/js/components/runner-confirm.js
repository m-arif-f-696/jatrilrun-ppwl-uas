import { createRegistration, fetchProfileSummary, fetchRegistrationDraft, resolveTransactionId } from '../lib/runner-api';
import { parseHttpError } from '../lib/http-error';

// Halaman /runner/events/{slug}/confirm?category={id kategori}.
// urls: { myEvents, payment } dengan placeholder __ID__ (payment memakai id TRANSAKSI).
export default (slug, categoryId, urls) => ({
    slug,
    categoryId,
    urls,
    registration: null, // ringkasan event + kategori + biaya
    profile: null,
    agreeRules: false,
    agreeData: false,
    terms: false,
    loading: true,
    submitting: false,
    error: '',

    async init() {
        if (!this.categoryId) {
            this.error = 'Kategori belum dipilih. Pilih kategori dari halaman event.';
            this.loading = false;
            return;
        }

        try {
            try {
                this.profile = await fetchProfileSummary();
            } catch (e) {
                // Profil belum diisi: lengkapi dulu sebelum registrasi.
                if (e.response?.status === 404) return window.location.replace('/complete-profile');
                throw e;
            }

            const draft = await fetchRegistrationDraft(this.slug, this.categoryId);
            if (!draft) {
                this.error = 'Kategori tidak ditemukan untuk event ini.';
                return;
            }
            this.registration = draft;
        } catch (e) {
            const status = e.response?.status;
            if (status === 401) return window.location.replace('/login');
            this.error = status === 404 ? 'Event atau kategori tidak ditemukan.' : (parseHttpError(e).message || 'Gagal memuat data registrasi.');
        } finally {
            this.loading = false;
        }
    },

    get fields() {
        const p = this.profile;
        return [
            { label: 'Nama lengkap', value: p.name },
            { label: 'Tanggal lahir', value: p.birthDate },
            { label: 'Email', value: p.email },
            { label: 'Gender', value: p.gender },
        ].filter((f) => f.value);
    },
    get totalText() { return this.registration?.price ?? ''; },

    async submit() {
        if (this.submitting) return;
        if (!this.agreeRules || !this.agreeData) {
            this.error = 'Setujui kedua pernyataan di atas untuk melanjutkan.';
            return;
        }

        this.error = '';
        this.submitting = true;

        try {
            const registration = await createRegistration(this.registration.eventId, this.registration.categoryId);

            // Kategori gratis: langsung VERIFIED, arahkan ke detail registrasi (BIB dan tiket sudah terbit).
            if (registration.id && registration.status === 'VERIFIED') {
                window.location.href = this.urls.show.replace('__ID__', encodeURIComponent(registration.id));
                return;
            }

            // SEMENTARA: id transaksi dicari lewat daftar transaksi. Hapus setelah respons registrasi membawa `transaction`.
            const txId = registration.id ? await resolveTransactionId(registration.id) : null;
            window.location.href = txId ? this.urls.payment.replace('__ID__', encodeURIComponent(txId)) : this.urls.myEvents;
        } catch (e) {
            const { errors, message } = parseHttpError(e);
            this.error = message || Object.values(errors ?? {})[0] || 'Gagal membuat registrasi.';
            this.submitting = false;
        }
    },
});
