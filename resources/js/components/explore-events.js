const blank = () => ({ q: '', category: 'all', month: 'all' });

// Filter event di sisi klien. `index` = [{ category, month, text }] sesuai urutan kartu di halaman.
export default (index) => ({
    index,
    draft: blank(),   // isi form (belum diterapkan)
    applied: blank(), // filter yang sedang dipakai

    matches(i) {
        const event = this.index[i];
        const filter = this.applied;
        const query = filter.q.trim().toLowerCase();

        return (filter.category === 'all' || event.category === filter.category)
            && (filter.month === 'all' || String(event.month) === String(filter.month))
            && (!query || event.text.includes(query));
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
    },

    setCategory(category) {
        this.draft.category = category;
        this.applied = { ...this.applied, category };
    },
});
