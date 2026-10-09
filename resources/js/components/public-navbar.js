// Navbar publik: transparan di paling atas, lalu solid mengikuti section di bawahnya.
// Section menandai dirinya dengan data-surface="inverse" atau data-surface="light".
export default () => ({
    bg: 'none', // none | light | inverse
    backdrop: 'inverse',

    get tone() {
        return (this.bg === 'none' ? this.backdrop : this.bg) === 'inverse' ? 'dark' : 'light';
    },

    update() {
        const section = document
            .elementsFromPoint(window.innerWidth / 2, 36)
            .map((el) => el.closest('[data-surface]'))
            .find(Boolean);

        this.backdrop = section?.dataset.surface ?? 'light';
        this.bg = window.scrollY <= 8 ? 'none' : this.backdrop;
    },
});
