import api from '../lib/api';
import { parseHttpError } from '../lib/http-error';
import { formatDateTime } from '../lib/format';

const dash = '—';

const PER_PAGE = 10;
const SEARCH_DEBOUNCE_MS = 400;

const statusLabels = {
    WAITING_PAYMENT: 'Menunggu pembayaran',
    WAITING_CONFIRMATION: 'Menunggu konfirmasi',
    VERIFIED: 'Verified',
    REJECTED: 'Ditolak',
    EXPIRED: 'Kedaluwarsa',
    CANCELLED: 'Dibatalkan',
};

const statusClasses = {
    VERIFIED: 'bg-success-bg text-on-solid',
    WAITING_PAYMENT: 'bg-warning-bg text-warning-text',
    WAITING_CONFIRMATION: 'bg-warning-bg text-warning-text',
    REJECTED: 'bg-error-bg text-error-text',
    EXPIRED: 'bg-surface-subtle text-ink-soft',
    CANCELLED: 'bg-surface-subtle text-ink-soft',
};

const genderLabels = { male: 'Laki-laki', female: 'Perempuan' };

const orDash = (value) => (value === null || value === undefined || value === '' ? dash : value);

const formatDate = (value) => {
    if (!value) return dash;

    const date = new Date(value);

    return Number.isNaN(date.getTime())
        ? String(value)
        : new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'long', year: 'numeric' }).format(date);
};

// Daftar peserta (registrasi) satu event: GET /api/registrations?slug= (sekaligus mengembalikan event); detail di sidebar: GET /api/registrations/{id}.
// Filter, pencarian, hitungan, dan paginasi dilakukan di server.
export default (config = {}) => ({
    slug: config.slug,
    event: null,
    categories: [],
    filters: { search: config.search ?? '', category_id: '', status: '' },
    items: [],
    meta: null,
    counts: null,
    page: 1,
    loading: false,
    error: null,
    requestId: 0,
    searchTimer: null,

    // Sidebar detail peserta
    drawerOpen: false,
    activeId: null,
    detail: null,
    detailLoading: false,
    detailError: null,

    async init() {
        const params = new URLSearchParams(window.location.search);

        this.filters.search = params.get('q') ?? this.filters.search;
        this.filters.category_id = params.get('category_id') ?? '';
        this.filters.status = params.get('status') ?? '';
        this.page = Math.max(Number(params.get('page')) || 1, 1);

        this.$watch('filters.search', () => {
            clearTimeout(this.searchTimer);
            this.searchTimer = setTimeout(() => this.applyFilters(), SEARCH_DEBOUNCE_MS);
        });
        this.$watch('filters.category_id', () => this.applyFilters());
        this.$watch('filters.status', () => this.applyFilters());

        await this.load();
    },

    // Event + kategori ikut dikembalikan oleh GET /api/registrations?slug= (satu request).
    setEvent(event) {
        this.event = event;
        this.categories = (event.categories ?? []).map((category) => ({
            id: category.id,
            name: category.category_type?.name ?? category.name ?? dash,
        }));
    },

    // Data peserta (.xlsx) event ini, mengikuti filter kategori, status, dan pencarian yang sedang aktif.
    // Template race result punya tombol sendiri di halaman Events.
    get exportUrl() {
        if (!this.event?.id) return '#';

        const params = new URLSearchParams();
        if (this.filters.category_id) params.set('category_id', this.filters.category_id);
        if (this.filters.status) params.set('status', this.filters.status);
        if (this.filters.search.trim()) params.set('search', this.filters.search.trim());
        const query = params.toString();

        return `/api/events/${encodeURIComponent(this.event.id)}/participants/export${query ? `?${query}` : ''}`;
    },

    get categoryOptions() {
        return [{ value: '', label: 'Semua kategori' }, ...this.categories.map((c) => ({ value: c.id, label: c.name }))];
    },

    get statusOptions() {
        return [{ value: '', label: 'Semua status' }, ...Object.entries(statusLabels).map(([value, label]) => ({ value, label }))];
    },

    // ---- daftar --------------------------------------------------------------

    syncQuery() {
        const url = new URL(window.location.href);
        const values = {
            q: this.filters.search.trim() || null,
            category_id: this.filters.category_id || null,
            status: this.filters.status || null,
            page: this.page > 1 ? this.page : null,
        };

        Object.entries(values).forEach(([name, value]) => {
            if (value) {
                url.searchParams.set(name, value);
            } else {
                url.searchParams.delete(name);
            }
        });

        window.history.replaceState({}, '', url);
    },

    async applyFilters() {
        this.page = 1;
        this.syncQuery();
        await this.load();
    },

    async setPage(page) {
        this.page = Math.max(Number(page) || 1, 1);
        await this.load();
    },

    async load() {
        const currentRequestId = ++this.requestId;
        this.loading = true;
        this.error = null;

        const params = { slug: this.slug, page: this.page, per_page: PER_PAGE };

        if (this.filters.search.trim()) params.search = this.filters.search.trim();
        if (this.filters.category_id) params.category_id = this.filters.category_id;
        if (this.filters.status) params.status = this.filters.status;

        try {
            const { data } = await api.get('/api/registrations', { params });

            if (currentRequestId !== this.requestId) return;

            if (data.event) this.setEvent(data.event);

            this.items = data.data ?? [];
            this.meta = data.meta ?? null;
            this.counts = data.counts ?? null;

            // Halaman melebihi jumlah halaman: mundur ke halaman terakhir.
            if (!this.items.length && this.meta && this.page > this.meta.last_page && this.meta.last_page >= 1) {
                this.page = this.meta.last_page;
                this.syncQuery();

                return this.load();
            }
        } catch (error) {
            if (currentRequestId === this.requestId) {
                this.error = error.response?.status === 404 && !this.event
                    ? 'Event tidak ditemukan.'
                    : parseHttpError(error).message;
            }
        } finally {
            if (currentRequestId === this.requestId) {
                this.loading = false;
            }
        }
    },

    async retry() {
        await this.load();
    },

    get hasFilters() {
        return Boolean(this.filters.search.trim() || this.filters.category_id || this.filters.status);
    },

    get totalText() {
        if (!this.meta) return '';

        const total = this.counts?.total;

        return this.hasFilters && total !== undefined
            ? `Menampilkan ${this.meta.total} dari ${total} registrasi`
            : `Menampilkan ${this.items.length} dari ${this.meta.total} registrasi`;
    },

    get rows() {
        return this.items.map((item) => ({
            item,
            id: item.id,
            bib: orDash(item.bib_number),
            name: orDash(item.runner_name),
            category: orDash(item.category_name),
            status: String(item.status).toUpperCase(),
            checkedIn: item.checked_in === true,
        }));
    },

    statusLabel(status) {
        return statusLabels[(status || '').toUpperCase()] ?? status ?? dash;
    },

    statusClass(status) {
        return statusClasses[(status || '').toUpperCase()] ?? 'bg-surface-subtle text-ink-soft';
    },

    // ---- sidebar detail -------------------------------------------------------

    async openDetail(item) {
        this.activeId = item.id;
        this.drawerOpen = true;
        this.detail = null;
        this.detailError = null;
        this.detailLoading = true;

        try {
            const { data } = await api.get(`/api/registrations/${item.id}`);

            if (this.activeId === item.id) {
                this.detail = this.buildDetail(data.data, item);
            }
        } catch (error) {
            if (this.activeId === item.id) {
                this.detailError = parseHttpError(error).message;
            }
        } finally {
            if (this.activeId === item.id) {
                this.detailLoading = false;
            }
        }
    },

    closeDetail() {
        this.drawerOpen = false;
        this.activeId = null;
        this.detail = null;
        this.detailError = null;
    },

    // Data sensitif (telepon, identitas) sudah dimasker dari server.
    buildDetail(registration, fallback) {
        const profile = registration.runner_profile ?? {};
        const status = String(registration.status ?? fallback.status).toUpperCase();
        const emergency = profile.emergency_contacts ?? [];
        const checkedIn = registration.ticket?.checked_in ?? fallback.checked_in_at ?? null;

        return {
            name: orDash(profile.name ?? registration.runner?.name ?? fallback.runner_name),
            bib: orDash(registration.bib_number ?? fallback.bib_number),
            event: orDash(registration.event?.name ?? this.event?.name),
            status,
            paid: status === 'VERIFIED',
            checkedIn: Boolean(checkedIn),
            checkedInAt: checkedIn ? formatDateTime(checkedIn) : null,
            personal: [
                { label: 'Nama lengkap', value: orDash(profile.name ?? registration.runner?.name), wide: true },
                { label: 'Tanggal lahir', value: formatDate(profile.date_of_birth) },
                { label: 'Gender', value: genderLabels[profile.gender] ?? orDash(profile.gender) },
                { label: 'Golongan darah', value: orDash(profile.blood_type) },
                { label: 'Kategori', value: orDash(registration.category?.category_type?.name ?? fallback.category_name) },
                { label: 'Email', value: orDash(profile.email ?? registration.runner?.email), wide: true },
                { label: 'Nomor telepon', value: orDash(profile.phone_number) },
                { label: `NIK / ${(profile.type_id_card ?? 'Identitas').toString().toUpperCase()}`, value: orDash(profile.id_card) },
            ],
            emergency: emergency.length
                ? emergency.map((contact) => ({
                    name: [contact.contact_name, contact.relationship].filter(Boolean).join(' · ') || dash,
                    phone: orDash(contact.phone_number),
                }))
                : [{ name: dash, phone: dash }],
            registeredAt: formatDateTime(registration.created_at),
        };
    },
});
