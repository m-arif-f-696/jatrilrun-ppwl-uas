import api from '../lib/api';
import { formatDateRange } from '../lib/events';
import { parseHttpError } from '../lib/http-error';

const pad = (n) => String(n).padStart(2, '0');
const isoDate = (d) => `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
const monthKey = (d) => `${d.getFullYear()}-${pad(d.getMonth() + 1)}`;
const WEEKDAYS = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];

// Kalender + agenda dari GET /api/events/schedule (hanya event published).
// `month` = 'YYYY-MM'. Navigasi bulan lewat ?month= (muat ulang halaman), sama seperti sebelumnya.
export default ({ month }) => {
    const [year, mon] = month.split('-').map(Number);
    const first = new Date(year, mon - 1, 1);
    const last = new Date(year, mon, 0);

    return {
        weekdays: WEEKDAYS,
        events: [],
        agenda: [],
        loading: true,
        error: '',

        title: new Intl.DateTimeFormat('id-ID', { month: 'long', year: 'numeric' }).format(first),
        prevUrl: `?month=${monthKey(new Date(year, mon - 2, 1))}`,
        nextUrl: `?month=${monthKey(new Date(year, mon, 1))}`,

        // Tanggal (YYYY-MM-DD) -> daftar entri; satu event menempati semua hari dari start sampai end.
        get byDate() {
            const map = {};
            for (const event of this.events) {
                const end = new Date(event.end_date || event.start_date);
                for (let d = new Date(event.start_date); d <= end; d.setDate(d.getDate() + 1)) {
                    (map[isoDate(d)] ??= []).push({ label: event.name, href: `/events/${event.slug}` });
                }
            }
            return map;
        },

        get cells() {
            const offset = (first.getDay() + 6) % 7; // Senin = 0
            const total = Math.ceil((offset + last.getDate()) / 7) * 7;
            return Array.from({ length: total }, (_, i) => {
                const day = i - offset + 1;
                const inMonth = day >= 1 && day <= last.getDate();
                const entries = inMonth ? (this.byDate[isoDate(new Date(year, mon - 1, day))] ?? []) : [];
                return { day, inMonth, entries, highlight: entries.length > 0 };
            });
        },

        async init() {
            try {
                const today = new Date();
                const horizon = new Date(today.getFullYear(), today.getMonth() + 6, today.getDate());
                const [calendar, upcoming] = await Promise.all([
                    api.get('/api/events/schedule', { params: { start_date: isoDate(first), end_date: isoDate(last) } }),
                    api.get('/api/events/schedule', { params: { start_date: isoDate(today), end_date: isoDate(horizon) } }),
                ]);
                this.events = calendar.data?.data ?? [];
                this.agenda = (upcoming.data?.data ?? []).map((event) => ({
                    title: event.name,
                    href: `/events/${event.slug}`,
                    date: formatDateRange(event.start_date, event.end_date, { long: true }),
                }));
            } catch (error) {
                this.error = parseHttpError(error).message || 'Gagal memuat jadwal.';
            } finally {
                this.loading = false;
            }
        },
    };
};
