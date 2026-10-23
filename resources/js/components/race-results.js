// Filter hasil lomba di sisi klien. `index` = [{ category, gender, status, text }] sesuai urutan baris tabel.
export default (index, category = '30K') => ({
    index,
    q: '',
    category,
    gender: 'all',

    matches(i) {
        const row = this.index[i];
        const query = this.q.trim().toLowerCase();

        return (this.category === 'all' || row.category === this.category)
            && (this.gender === 'all' || row.gender === this.gender)
            && (!query || row.text.includes(query));
    },

    get visible() {
        return this.index.filter((_, i) => this.matches(i));
    },

    get count() { return this.visible.length; },
    get finishers() { return this.visible.filter((row) => row.status === 'finisher').length; },
    get dnf() { return this.visible.filter((row) => row.status === 'dnf').length; },
});
