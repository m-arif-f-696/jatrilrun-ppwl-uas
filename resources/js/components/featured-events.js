import { fetchEvents, mapEvent } from '../lib/events';
import { parseHttpError } from '../lib/http-error';

// Tiga event mendatang terdekat untuk beranda.
export default ({ fallbackImage, limit = 3 }) => ({
    events: [],
    loading: true,
    error: '',

    async init() {
        try {
            const list = await fetchEvents({ phase: 'upcoming', per_page: limit });
            this.events = list.map((event) => mapEvent(event, fallbackImage));
        } catch (error) {
            this.error = parseHttpError(error).message || 'Gagal memuat event.';
        } finally {
            this.loading = false;
        }
    },
});
