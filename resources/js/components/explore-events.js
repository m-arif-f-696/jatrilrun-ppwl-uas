import { fetchEventPage, mapEvent } from '../lib/events';
import { parseHttpError } from '../lib/http-error';

const PER_PAGE = 9;
const blank = () => ({ q: '', category: 'all', month: 'all' });

// Tab/jenis di UI -> nilai `type` di backend.
const TYPE_BY_CATEGORY = { trail: 'trail_run', road: 'run', challenge: 'virtual_challenge' };

// Daftar event mendatang dari GET /api/events. Pencarian, jenis, bulan, dan halaman dikerjakan server;
// halaman aktif ikut ke URL (?page=) lewat komponen x-ui.pagination.
export default ({ fallbackImage }) => ({
    events: [],
    meta: null,
    page: 1,
    loading: true,
    error: '',
    requestId: 0,
    draft: blank(),   // isi form (belum diterapkan)
    applied: blank(), // filter yang sedang dipakai

    async init() {
        this.page = Math.max(Number(new URLSearchParams(window.location.search).get('page')) || 1, 1);
        await this.load(this.page);
    },

    async load(page = 1) {
        const currentRequestId = ++this.requestId;
        this.page = Math.max(Number(page) || 1, 1);
        this.loading = true;
        this.error = '';

        const { q, category, month } = this.applied;
        const params = { phase: 'upcoming', per_page: PER_PAGE, page: this.page };

        if (q.trim()) params.search = q.trim();
        if (category !== 'all') params.type = TYPE_BY_CATEGORY[category];
        if (month !== 'all') params.month = month;

        try {
            const { items, meta } = await fetchEventPage(params);

            if (currentRequestId !== this.requestId) return;

            this.events = items.map((event) => mapEvent(event, fallbackImage));
            this.meta = meta;

            // Halaman melebihi jumlah halaman (mis. dari URL lama): mundur ke halaman terakhir.
            if (!items.length && meta && this.page > meta.last_page && meta.last_page >= 1) {
                this.syncPage(meta.last_page);

                return this.load(meta.last_page);
            }
        } catch (error) {
            if (currentRequestId === this.requestId) {
                this.error = parseHttpError(error).message || 'Gagal memuat event.';
            }
        } finally {
            if (currentRequestId === this.requestId) {
                this.loading = false;
            }
        }
    },

    syncPage(page) {
        const url = new URL(window.location.href);

        if (page > 1) url.searchParams.set('page', page);
        else url.searchParams.delete('page');

        window.history.replaceState({}, '', url);
    },

    get count() {
        return this.meta?.total ?? this.events.length;
    },

    apply() {
        this.applied = { ...this.draft };
        this.syncPage(1);

        return this.load(1);
    },

    reset() {
        this.draft = blank();

        return this.apply();
    },

    setCategory(category) {
        this.draft.category = category;
        this.applied = { ...this.applied, category };
        this.syncPage(1);

        return this.load(1);
    },
});
