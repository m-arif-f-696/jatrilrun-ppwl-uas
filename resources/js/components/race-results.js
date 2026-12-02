import api from '../lib/api';
import { parseHttpError } from '../lib/http-error';

const statusLabels = { FINISHED: 'Finisher', DNF: 'DNF', DNS: 'DNS', DSQ: 'DSQ' };
const statusTones = {
    FINISHED: 'border border-success-bg bg-success-bg text-on-solid',
    DNF: 'bg-surface-subtle text-ink-soft',
    DNS: 'bg-surface-subtle text-ink-soft',
    DSQ: 'bg-surface-subtle text-ink-soft',
};

const pad = (rank) => String(rank).padStart(2, '0');

// Hasil lomba satu event dari GET /api/events/{slug}/results (publik, hanya event completed).
// Pencarian, kategori, dan gender difilter di sisi klien. Peringkat mengikuti kategori yang dipilih.
export default ({ slug, categoryId = null }) => ({
    slug,
    event: null,
    categories: [],
    items: [],
    loading: true,
    notFound: false,
    error: '',
    q: '',
    category: 'all',
    gender: 'all',

    async init() {
        try {
            const { data } = await api.get(`/api/events/${encodeURIComponent(this.slug)}/results`);

            this.event = data.event;
            this.categories = data.categories ?? [];
            this.items = data.data ?? [];

            if (categoryId && this.categories.some((category) => category.id === categoryId)) {
                this.category = categoryId;
            }
        } catch (error) {
            if (error.response?.status === 404) {
                this.notFound = true;
            } else {
                this.error = parseHttpError(error).message || 'Gagal memuat hasil lomba.';
            }
        } finally {
            this.loading = false;
        }

        // Pilihan kategori ikut ke URL (/results/{slug}/{categoryId}) agar bisa dibagikan.
        this.$watch('category', (value) => {
            window.history.replaceState({}, '', value === 'all' ? `/results/${this.slug}` : `/results/${this.slug}/${value}`);
        });
    },

    get categoryOptions() {
        return [{ value: 'all', label: 'Semua kategori' }, ...this.categories.map((c) => ({ value: c.id, label: c.name }))];
    },

    get categoryName() {
        return this.categories.find((c) => c.id === this.category)?.name ?? 'Semua kategori';
    },

    matches(row) {
        const query = this.q.trim().toLowerCase();

        return (this.category === 'all' || row.category_id === this.category)
            && (this.gender === 'all' || row.gender === this.gender)
            && (!query || `${row.name ?? ''} ${row.bib ?? ''}`.toLowerCase().includes(query));
    },

    // Finisher menurut peringkat (keseluruhan atau per kategori), lalu DNF/DNS/DSQ.
    get rows() {
        const rankKey = this.category === 'all' ? 'overall_rank' : 'category_rank';

        return this.items
            .filter((row) => this.matches(row))
            .map((row) => ({ ...row, rank: row.status === 'FINISHED' && row[rankKey] ? pad(row[rankKey]) : '—' }))
            .sort((a, b) => (a.rank === '—') - (b.rank === '—') || Number(a.rank) - Number(b.rank));
    },

    get count() { return this.rows.length; },
    get finishers() { return this.rows.filter((row) => row.status === 'FINISHED').length; },
    get others() { return this.rows.filter((row) => row.status !== 'FINISHED').length; },

    statusLabel(status) { return statusLabels[status] ?? status; },
    statusClass(status) { return statusTones[status] ?? statusTones.DNF; },
});
