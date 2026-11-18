import api from '../lib/api';
import { parseHttpError } from '../lib/http-error';

export default () => ({
    endpoint: '/api/organizers',
    organizers: [],
    meta: null,
    loading: false,
    error: null,
    requestId: 0,
    filters: { search: '' },

    init() {
        const query = new URLSearchParams(location.search);
        this.filters.search = query.get('search') ?? '';
        this.load(Number(query.get('page')) || 1, false);

        window.addEventListener('popstate', () => {
            const params = new URLSearchParams(location.search);
            this.filters.search = params.get('search') ?? '';
            this.load(Number(params.get('page')) || 1, false);
        });
    },

    applyFilters() {
        this.load(1);
    },

    updateQuery(page) {
        const url = new URL(location.href);
        url.searchParams.set('page', page);
        if (this.filters.search) {
            url.searchParams.set('search', this.filters.search);
        } else {
            url.searchParams.delete('search');
        }
        history.replaceState({}, '', url);
    },

    async load(page = 1, pushUrl = true) {
        const currentRequestId = ++this.requestId;
        this.loading = true;
        this.error = null;

        if (pushUrl) {
            this.updateQuery(page);
        }

        const params = { page, per_page: 10 };
        if (this.filters.search) params.search = this.filters.search;

        try {
            const response = await api.get(this.endpoint, { params });
            if (currentRequestId !== this.requestId) return;

            this.organizers = response.data.data ?? [];
            this.meta = response.data.meta ?? null;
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
});
