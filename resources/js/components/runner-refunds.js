import { fetchRefundRequests } from '../lib/runner-api';
import { formatRupiah } from '../lib/format';
import { parseHttpError } from '../lib/http-error';

const STATUS = {
    PENDING: { label: 'Menunggu', cls: 'bg-warning-bg text-warning-text' },
    APPROVED: { label: 'Disetujui', cls: 'bg-success-bg text-on-solid' },
    REJECTED: { label: 'Ditolak', cls: 'bg-error-bg text-error-text' },
    REFUNDED: { label: 'Dikembalikan', cls: 'bg-success-bg text-on-solid' },
};

const dateFormat = new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });

// Halaman /runner/refund (daftar refund milik runner). urls: { create, edit } dengan placeholder __ID__.
// Pencarian, filter status, hitungan, dan paginasi dilakukan di server (GET /api/refund-requests).
export default (urls) => ({
    urls,
    items: [],
    counts: {},
    meta: null,
    filters: { search: '', status: '' },
    loading: true,
    error: '',
    requestId: 0,

    init() {
        this.readQuery();
        this.load(this.currentPage());
        window.addEventListener('popstate', () => {
            this.readQuery();
            this.load(this.currentPage());
        });
    },

    currentPage() {
        return Math.max(Number(new URLSearchParams(window.location.search).get('page')) || 1, 1);
    },

    readQuery() {
        const params = new URLSearchParams(window.location.search);
        this.filters.search = params.get('search') ?? '';
        this.filters.status = params.get('status') ?? '';
    },

    writeQuery(page) {
        const url = new URL(window.location.href);
        for (const key of ['search', 'status']) {
            if (this.filters[key]) url.searchParams.set(key, this.filters[key]);
            else url.searchParams.delete(key);
        }
        url.searchParams.set('page', page);
        window.history.pushState({}, '', url);
    },

    async apply() {
        this.writeQuery(1);
        await this.load(1);
    },

    async setStatus(status) {
        if (this.filters.status === status) return;
        this.filters.status = status;
        await this.apply();
    },

    async load(page = 1) {
        const current = ++this.requestId;
        this.loading = true;
        this.error = '';

        try {
            const { items, counts, meta } = await fetchRefundRequests({ page, search: this.filters.search, status: this.filters.status });
            if (current !== this.requestId) return;
            this.items = items;
            this.counts = counts;
            this.meta = meta;
        } catch (e) {
            if (e.response?.status === 401) return window.location.replace('/login');
            if (current !== this.requestId) return;
            this.error = parseHttpError(e).message || 'Gagal memuat refund request.';
        } finally {
            if (current === this.requestId) this.loading = false;
        }
    },

    get tabs() {
        const c = this.counts;
        const total = ['pending', 'approved', 'rejected', 'refunded'].reduce((sum, k) => sum + (c[k] ?? 0), 0);

        return [
            { key: '', label: `Semua (${total})` },
            { key: 'PENDING', label: `Menunggu (${c.pending ?? 0})` },
            { key: 'APPROVED', label: `Disetujui (${c.approved ?? 0})` },
            { key: 'REJECTED', label: `Ditolak (${c.rejected ?? 0})` },
            { key: 'REFUNDED', label: `Dikembalikan (${c.refunded ?? 0})` },
        ];
    },

    get isFiltered() { return Boolean(this.filters.search || this.filters.status); },
    get isEmptyAll() { return !this.loading && !this.error && !this.items.length && !this.isFiltered; },
    get isEmptyFiltered() { return !this.loading && !this.error && !this.items.length && this.isFiltered; },

    badge(r) { return STATUS[r.status] ?? { label: r.status, cls: 'bg-surface-subtle text-ink' }; },
    amount(r) { return formatRupiah(r.refund_amount); },
    requestedAt(r) { return r.requested_at ? dateFormat.format(new Date(r.requested_at)) : '—'; },

    hasAccount(r) { return Boolean(r.provider && r.no_rekening && r.account_holder_name); },
    canEditAccount(r) { return r.status === 'PENDING' || r.status === 'APPROVED'; },
    accountLabel(r) { return this.hasAccount(r) ? 'Ubah rekening' : 'Lengkapi rekening'; },
    editUrl(r) { return this.urls.edit.replace('__ID__', encodeURIComponent(r.id)); },
});
