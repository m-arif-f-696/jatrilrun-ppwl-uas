import { fetchEvents, mapEvent } from '../lib/events';
import { parseHttpError } from '../lib/http-error';

const blank = () => ({ q: '', from: '', to: '' });
const day = (value) => String(value ?? '').slice(0, 10); // ISO -> YYYY-MM-DD

// Arsip hasil: event berstatus completed (race result sudah diunggah) dari GET /api/events?status=completed.
// Filter, urutan, dan halaman dikerjakan di sisi klien (sama seperti daftar event).
export default ({ fallbackImage, perPage = 9 }) => ({
    events: [],
    loading: true,
    error: '',
    draft: blank(),   // isi form (belum diterapkan)
    applied: blank(), // filter yang sedang dipakai
    sort: 'newest',
    page: 1,

    async init() {
        this.$watch('sort', () => { this.page = 1; });

        try {
            const list = await fetchEvents({ status: 'completed', per_page: 100 });
            this.events = list.map((event) => ({
                ...mapEvent(event, fallbackImage),
                href: `/results/${event.slug}`,
                start: day(event.start_date),
                end: day(event.end_date || event.start_date),
                text: `${event.name} ${event.start_location ?? ''}`.toLowerCase(),
            }));
        } catch (error) {
            this.error = parseHttpError(error).message || 'Gagal memuat hasil event.';
        } finally {
            this.loading = false;
        }
    },

    get filtered() {
        const { q, from, to } = this.applied;
        const query = q.trim().toLowerCase();

        const rows = this.events.filter((event) =>
            (!query || event.text.includes(query))
            && (!from || event.start >= from)
            && (!to || event.end <= to));

        rows.sort((a, b) => a.start.localeCompare(b.start));
        return this.sort === 'newest' ? rows.reverse() : rows;
    },

    get count() {
        return this.filtered.length;
    },

    get pages() {
        return Math.max(1, Math.ceil(this.count / perPage));
    },

    get paged() {
        const current = Math.min(this.page, this.pages);
        return this.filtered.slice((current - 1) * perPage, current * perPage);
    },

    go(page) {
        this.page = Math.min(this.pages, Math.max(1, page));
    },

    apply() {
        this.applied = { ...this.draft };
        this.page = 1;
    },

    reset() {
        this.draft = blank();
        this.applied = blank();
        this.sort = 'newest';
        this.page = 1;
    },
});
