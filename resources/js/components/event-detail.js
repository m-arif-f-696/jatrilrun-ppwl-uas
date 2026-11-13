import { fetchEvent, mapEventDetail } from '../lib/events';
import { parseHttpError } from '../lib/http-error';

// Halaman detail event dari GET /api/events/{slug}.
export default ({ slug, fallbackImage }) => ({
    event: null,
    loading: true,
    notFound: false,
    error: '',

    async init() {
        try {
            this.event = mapEventDetail(await fetchEvent(slug), fallbackImage);
            document.title = `${this.event.title} — Jatrilrun`;
        } catch (error) {
            if (error.response?.status === 404) this.notFound = true;
            else this.error = parseHttpError(error).message || 'Gagal memuat event.';
        } finally {
            this.loading = false;
        }
    },
});