import { fetchCategoryChangeRequests } from '../lib/runner-api';
import { formatDateTime, formatSignedRupiah } from '../lib/format';
import { parseHttpError } from '../lib/http-error';

const STATUS = {
    PENDING: { label: 'Menunggu', cls: 'bg-warning-bg text-warning-text' },
    APPROVED: { label: 'Disetujui', cls: 'bg-success-bg text-on-solid' },
    REJECTED: { label: 'Ditolak', cls: 'bg-error-bg text-error-text' },
};

const TYPE = {
    UPGRADE: 'Upgrade',
    DOWNGRADE: 'Downgrade',
};

export default () => ({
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
            const result = await fetchCategoryChangeRequests({
                page,
                search: this.filters.search,
                status: this.filters.status,
            });
            if (current !== this.requestId) return;
            this.items = result.items;
            this.counts = result.counts;
            this.meta = result.meta;
        } catch (error) {
            if (error.response?.status === 401) return window.location.replace('/login');
            if (current !== this.requestId) return;
            this.error = parseHttpError(error).message || 'Gagal memuat permintaan perubahan kategori.';
        } finally {
            if (current === this.requestId) this.loading = false;
        }
    },

    get tabs() {
        const counts = this.counts;
        const total = ['pending', 'approved', 'rejected'].reduce((sum, key) => sum + (counts[key] ?? 0), 0);

        return [
            { key: '', label: `Semua (${total})` },
            { key: 'PENDING', label: `Menunggu (${counts.pending ?? 0})` },
            { key: 'APPROVED', label: `Disetujui (${counts.approved ?? 0})` },
            { key: 'REJECTED', label: `Ditolak (${counts.rejected ?? 0})` },
        ];
    },

    get isFiltered() {
        return Boolean(this.filters.search || this.filters.status);
    },

    get isEmptyAll() {
        return !this.loading && !this.error && !this.items.length && !this.isFiltered;
    },

    get isEmptyFiltered() {
        return !this.loading && !this.error && !this.items.length && this.isFiltered;
    },

    typeLabel(item) {
        return TYPE[item.type] ?? item.type ?? '—';
    },

    categories(item) {
        return `${item.from_category_name || '—'} → ${item.to_category_name || '—'}`;
    },

    amount(item) {
        return formatSignedRupiah(item.price_difference);
    },

    requestedAt(item) {
        return formatDateTime(item.created_at);
    },

    badge(item) {
        return STATUS[item.status] ?? { label: item.status ?? '—', cls: 'bg-surface-subtle text-ink' };
    },
});
