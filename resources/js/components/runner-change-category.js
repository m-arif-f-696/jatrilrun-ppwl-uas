import { createCategoryChange, fetchEventCategories, fetchVerifiedRegistrations } from '../lib/runner-api';
import { formatRupiah } from '../lib/format';
import { parseHttpError } from '../lib/http-error';

// Halaman /runner/change-category/create?event={id registrasi}. Hanya registrasi Verified yang bisa ganti kategori.
export default () => ({
    events: [], // registrasi Verified
    cats: [], // kategori milik event yang dipilih
    regId: '',
    target: '', // id kategori tujuan
    reason: '',
    error: '',
    submitted: false,
    loading: true,
    loadingCats: false,
    submitting: false,

    async init() {
        try {
            this.events = await fetchVerifiedRegistrations();
            const wanted = new URLSearchParams(window.location.search).get('event');
            const pick = this.events.find((r) => String(r.id) === wanted) ?? this.events[0];
            this.regId = pick ? pick.id : '';
            if (pick) await this.loadCats();
        } catch (e) {
            if (e.response?.status === 401) return window.location.replace('/login');
            this.error = parseHttpError(e).message || 'Gagal memuat registrasi.';
        } finally {
            this.loading = false;
        }
    },

    async onEventChange() {
        this.target = '';
        this.error = '';
        await this.loadCats();
    },

    async loadCats() {
        this.loadingCats = true;
        this.cats = [];
        const id = this.regId;
        try {
            const cats = await fetchEventCategories(id);
            if (id === this.regId) this.cats = cats; // abaikan jawaban event yang sudah ditinggalkan
        } catch (e) {
            this.error = parseHttpError(e).message || 'Gagal memuat kategori event.';
        } finally {
            this.loadingCats = false;
        }
    },

    get reg() { return this.events.find((r) => String(r.id) === String(this.regId)) ?? null; },
    get current() { return this.cats.find((c) => c.id === this.reg?.categoryId) ?? null; },
    get categoryOptions() { return this.cats.filter((c) => c.id !== this.reg?.categoryId); },
    // PENTING: jangan menamai data halaman ini `options`, `selected`, `open`, atau `select`.
    // Komponen x-ui.select memakai nama-nama itu untuk data internalnya; nama yang sama membuat
    // dropdown membaca data milik komponen (kosong) sehingga tampak nonaktif.
    // Daftar kategori halaman ini bernama `categoryOptions`; `targetItems` adalah versi untuk dropdown.
    get targetItems() { return this.categoryOptions.map((o) => ({ value: o.id, label: this.optionLabel(o) })); },
    get chosen() { return this.categoryOptions.find((c) => c.id === this.target) ?? null; },

    // Upgrade = jarak lebih jauh (sama seperti perbandingan di backend); jika jarak tidak ada, memakai harga.
    isUpgrade(option) {
        const from = this.current;
        if (from && from.distanceKm != null && option.distanceKm != null) return option.distanceKm > from.distanceKm;
        return option.price > (this.reg?.price ?? 0);
    },
    optionLabel(option) { return `${option.name} · ${this.isUpgrade(option) ? 'Upgrade' : 'Downgrade'}`; },

    get fromText() { return this.reg ? `${this.reg.distance} · ${formatRupiah(this.reg.price)}` : '—'; },
    get toText() { return this.chosen ? `${this.chosen.name} · ${formatRupiah(this.chosen.price)}` : '—'; },
    get diffText() {
        if (!this.chosen || !this.reg) return '—';
        const diff = this.chosen.price - this.reg.price;
        return (diff < 0 ? '−' : '') + formatRupiah(Math.abs(diff));
    },

    async submit() {
        if (this.submitting) return;
        if (!this.chosen) { this.error = 'Pilih kategori tujuan terlebih dahulu.'; return; }
        if (!this.reason.trim()) { this.error = 'Isi alasan perubahan kategori.'; return; }

        this.error = '';
        this.submitting = true;

        try {
            await createCategoryChange(this.reg.id, this.chosen.id, this.reason.trim());
            this.submitted = true;
        } catch (e) {
            const { errors, message } = parseHttpError(e);
            this.error = message || Object.values(errors ?? {})[0] || 'Gagal mengirim permintaan.';
        } finally {
            this.submitting = false;
        }
    },

    closeResult() {
        this.submitted = false;
        this.target = '';
        this.reason = '';
    },
});
