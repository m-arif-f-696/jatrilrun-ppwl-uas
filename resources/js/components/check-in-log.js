import { parseHttpError } from '../lib/http-error';
import {
    fetchCheckIns,
    fetchCheckinEvents,
    formatDateTime,
    formatTime,
    readStoredEventId,
    storeEventId,
    todayDate,
} from '../lib/checkin';

// Log check-in: mode 'today' (hanya hari ini) atau 'archive' (semua hari, bisa difilter tanggal).
export default (config = {}) => ({
    mode: config.mode ?? 'today',
    events: [],
    eventId: '',
    search: '',
    date: '',
    rows: [],
    counts: { total: 0, checked_in: 0, pending: 0 },
    page: 1,
    lastPage: 1,
    total: 0,
    loading: false,
    listError: '',
    searchTimer: null,
    requestId: 0,

    async init() {
        try {
            this.events = await fetchCheckinEvents();
        } catch (e) {
            this.listError = parseHttpError(e).message || 'Gagal memuat daftar event.';
        }

        const stored = readStoredEventId();
        this.eventId = this.events.some((event) => event.id === stored) ? stored : (this.events[0]?.id ?? '');
        this.load(1);
    },

    get eventOptions() {
        return this.events.map((event) => ({ value: event.id, label: event.name }));
    },

    get eventName() {
        return this.events.find((event) => event.id === this.eventId)?.name ?? '';
    },

    changeEvent(id) {
        this.eventId = id;
        storeEventId(id);
        this.load(1);
    },

    searchChanged() {
        clearTimeout(this.searchTimer);
        this.searchTimer = setTimeout(() => this.load(1), 400);
    },

    async load(page = 1) {
        if (!this.eventId) {
            this.rows = [];

            return;
        }

        const requestId = ++this.requestId;
        this.loading = true;
        this.listError = '';

        try {
            const params = { status: 'checked_in', page, per_page: 15 };
            const date = this.mode === 'today' ? todayDate() : this.date;

            if (date) {
                params.date = date;
            }
            if (this.search.trim()) {
                params.search = this.search.trim();
            }

            const response = await fetchCheckIns(this.eventId, params);
            if (requestId !== this.requestId) {
                return;
            }

            this.rows = (response.data ?? []).map((row) => ({
                key: row.id,
                time: this.mode === 'today' ? formatTime(row.checked_in) : formatDateTime(row.checked_in),
                bib: row.bib_number ?? '-',
                name: row.runner_name ?? '-',
                category: row.category_name ?? '-',
                staff: row.checked_by_name ?? '-',
            }));
            this.counts = response.counts ?? this.counts;
            this.page = response.meta?.current_page ?? page;
            this.lastPage = response.meta?.last_page ?? 1;
            this.total = response.meta?.total ?? this.rows.length;
        } catch (e) {
            if (requestId === this.requestId) {
                this.rows = [];
                this.listError = parseHttpError(e).message || 'Gagal memuat data check-in.';
            }
        } finally {
            if (requestId === this.requestId) {
                this.loading = false;
            }
        }
    },
});
