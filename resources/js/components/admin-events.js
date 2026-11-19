import api from '../lib/api';
import { parseHttpError } from '../lib/http-error';

const defaultFilters = {
    search: '',
    status: '',
    type: '',
    phase: '',
};

const formatDate = (value) => {
    if (!value) {
        return '-';
    }

    return new Intl.DateTimeFormat('id-ID', {
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    }).format(new Date(value));
};

const categoryName = (category) => category?.category_type?.name ?? category?.name ?? null;

// Hak akses admin pada event (dari respons my-events): LEADER | EDIT | VIEW | SUPERADMIN.
const permissionLabels = {
    SUPERADMIN: 'Superadmin',
    LEADER: 'Leader',
    EDIT: 'Edit',
    VIEW: 'View',
};

const editablePermissions = ['SUPERADMIN', 'LEADER', 'EDIT'];

const eventStatus = {
    published: { label: 'Published', className: 'bg-success-bg text-on-solid' },
    draft: { label: 'Draft', className: 'bg-surface-subtle text-ink-soft' },
    cancelled: { label: 'Cancelled', className: 'bg-error-bg text-error-text' },
};

export default (config = {}) => ({
    endpoint: config.endpoint ?? '/api/events/my-events',
    editBase: config.editBase,
    runnersBase: config.runnersBase,
    fallbackImage: config.fallbackImage,
    filters: { ...defaultFilters },
    events: [],
    meta: null,
    loading: false,
    error: null,
    requestId: 0,

    init() {
        this.readFiltersFromQuery();
        this.load(this.currentPage(), false);

        window.addEventListener('popstate', () => {
            this.readFiltersFromQuery();
            this.load(this.currentPage(), false);
        });
    },

    currentPage() {
        return Math.max(Number(new URLSearchParams(window.location.search).get('page')) || 1, 1);
    },

    get hasActiveFilters() {
        return Object.values(this.filters).some((value) => value !== '');
    },

    readFiltersFromQuery() {
        const params = new URLSearchParams(window.location.search);

        Object.keys(this.filters).forEach((key) => {
            this.filters[key] = params.get(key) ?? '';
        });
    },

    updateQuery(page = 1) {
        const url = new URL(window.location.href);

        Object.entries(this.filters).forEach(([key, value]) => {
            if (value) {
                url.searchParams.set(key, value);
            } else {
                url.searchParams.delete(key);
            }
        });

        url.searchParams.set('page', page);
        window.history.pushState({}, '', url);
    },

    async applyFilters() {
        this.updateQuery(1);
        await this.load(1, false);
    },

    async resetFilters() {
        this.filters = { ...defaultFilters };
        this.updateQuery(1);
        await this.load(1, false);
    },

    async load(page = 1, pushUrl = true) {
        const currentRequestId = ++this.requestId;
        this.loading = true;
        this.error = null;

        if (pushUrl) {
            this.updateQuery(page);
        }

        try {
            const response = await api.get(this.endpoint, {
                params: {
                    ...this.filters,
                    page,
                    per_page: 10,
                },
            });

            if (currentRequestId !== this.requestId) {
                return;
            }

            const payload = response.data;
            this.events = (payload.data ?? []).map((event) => this.normalizeEvent(event));
            this.meta = payload.meta ?? null;
        } catch (error) {
            if (currentRequestId === this.requestId) {
                this.error = parseHttpError(error).message;
            }
        } finally {
            if (currentRequestId === this.requestId) {
                this.loading = false;
            }
        }
    },

    normalizeEvent(event) {
        return {
            ...event,
            date: [formatDate(event.start_date), formatDate(event.end_date)].filter((date) => date !== '-').join('–'),
            location: event.start_location ?? 'Lokasi belum ditentukan',
            categories: (event.categories ?? []).map(categoryName).filter(Boolean),
            image: event.banner_image || this.fallbackImage,
            permissionLabel: permissionLabels[event.permission] ?? null,
            // Tombol Edit hanya untuk event yang boleh diedit; View hanya melihat.
            canEdit: editablePermissions.includes(event.permission),
        };
    },

    // Halaman peserta event: {prefix}/events/{slug}/runners
    runnersUrl(event) {
        return `${this.runnersBase}/${event.slug}/runners`;
    },

    statusLabel(status) {
        return eventStatus[status]?.label ?? status ?? 'Unknown';
    },

    statusClass(status) {
        return eventStatus[status]?.className ?? 'bg-surface-subtle text-ink-soft';
    },

    retry() {
        this.load(this.currentPage(), false);
    },
});
