import { fetchEvents, mapEvent } from '../lib/events';
import { parseHttpError } from '../lib/http-error';

const blank = () => ({ q: '', category: 'all', month: 'all' });

// Daftar event dari GET /api/events (event mendatang), difilter di sisi klien.
export default ({ fallbackImage }) => ({
    events: [],
    loading: true,
    error: '',
    draft: blank(),   // isi form (belum diterapkan)
    applied: blank(), // filter yang sedang dipakai

    async init() {
        try {
            const list = await fetchEvents({ phase: 'upcoming', per_page: 100 });
            this.events = list.map((event) => mapEvent(event, fallbackImage));
        } catch (error) {
            this.error = parseHttpError(error).message || 'Gagal memuat event.';
        } finally {
            this.loading = false;
        }
    },

    get filtered() {
        const { q, category, month } = this.applied;
        const query = q.trim().toLowerCase();

        return this.events.filter((event) =>
            (category === 'all' || event.category === category)
            && (month === 'all' || String(event.month) === String(month))
            && (!query || event.text.includes(query)));
    },

    get count() {
        return this.filtered.length;
    },

    apply() {
        this.applied = { ...this.draft };
    },

    reset() {
        this.draft = blank();
        this.applied = blank();
    },

    setCategory(category) {
        this.draft.category = category;
        this.applied = { ...this.applied, category };
    },
});
