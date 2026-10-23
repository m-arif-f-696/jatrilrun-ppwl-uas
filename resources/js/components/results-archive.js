const blank = () => ({ q: '', from: '', to: '' });

// Filter arsip hasil di sisi klien. `index` = [{ start, end, text }] sesuai urutan kartu (tanggal ISO YYYY-MM-DD).
export default (index) => ({
    index,
    draft: blank(),   // isi form (belum diterapkan)
    applied: blank(), // filter yang sedang dipakai
    sort: 'newest',

    matches(i) {
        const event = this.index[i];
        const { q, from, to } = this.applied;
        const query = q.trim().toLowerCase();

        return (!query || event.text.includes(query))
            && (!from || event.start >= from)
            && (!to || event.end <= to);
    },

    // Urutan tampil (dipakai sebagai CSS `order`).
    order(i) {
        const ids = [...this.index.keys()].sort((a, b) => this.index[a].start.localeCompare(this.index[b].start));
        if (this.sort === 'newest') ids.reverse();
        return ids.indexOf(i);
    },

    get count() {
        return this.index.filter((_, i) => this.matches(i)).length;
    },

    apply() {
        this.applied = { ...this.draft };
    },

    reset() {
        this.draft = blank();
        this.applied = blank();
        this.sort = 'newest';
    },
});
