import api from '../lib/api';
import { fetchEvent, formatDateRange, TYPES } from '../lib/events';
import { parseHttpError } from '../lib/http-error';

const DASH = '—';
const num = (value) => (value === null || value === undefined || value === '' ? null : Number(value));
const meters = (value) => (num(value) === null ? DASH : `${num(value).toLocaleString('id-ID')} M`);
const rupiah = (value) => (Number(value) > 0 ? `Rp${Number(value).toLocaleString('id-ID')}` : 'Segera diumumkan');

// Event (GET /api/events/{slug}) + kategori (GET /api/categories/{id}) -> bentuk yang dipakai halaman.
function mapCategory(event, summary, detail) {
    const type = TYPES[event.type] ?? TYPES.trail_run;
    const distance = summary.category_type?.name ?? '-';
    const route = detail.route_profiles?.[0] ?? null;
    const checkpoints = [...(route?.checkpoints ?? [])].sort((a, b) => Number(a.km_location) - Number(b.km_location));
    const finish = checkpoints.find((point) => point.type === 'Finish');
    const km = num(route?.distance_km);
    const gpx = route?.gpx_file ?? null;
    const date = formatDateRange(event.start_date, event.end_date, { long: true });

    return {
        eventName: event.name,
        eventUrl: `/events/${event.slug}`,
        distance,
        eyebrow: event.name.toUpperCase(),
        headline: `${distance}. Lebih jauh dari rutinitas.`,
        summary: 'Pahami rute, batas waktu, dan perlengkapan sebelum berada di garis start.',
        hasRoute: Boolean(route),
        stats: [
            { label: 'Jarak', value: km === null ? DASH : `${km} KM`, note: type.label },
            { label: 'Elevation gain', value: meters(route?.elevation_gain_m), note: `Elevation loss ${meters(route?.elevation_loss_m).toLowerCase()}` },
            { label: 'Cut-off time', value: finish?.cut_off_time ?? DASH, note: 'Batas waktu finish' },
            { label: 'Titik tertinggi', value: meters(route?.highest_point_m), note: 'Di atas permukaan laut' },
        ],
        // Format path gpx_file belum dipastikan; di sini diasumsikan disimpan di storage publik. Periksa saat ada data GPX.
        gpx: { name: gpx ? gpx.split('/').pop() : DASH, url: gpx ? (/^https?:/.test(gpx) ? gpx : `/storage/${gpx}`) : null },
        checkpoints: checkpoints.map((point) => ({
            name: point.name,
            km: point.km_location === null ? DASH : `KM ${Number(point.km_location)}`,
            limit: point.cut_off_time || DASH,
        })),
        gear: (detail.mandatory_gears ?? []).map((gear) => gear.gear_name),
        rules: [
            'Ikuti jalur resmi, patuhi instruksi marshal, dan jaga kebersihan sepanjang rute.',
            'Detail fasilitas, drop bag, serta ketentuan teknis tambahan menunggu pengumuman resmi.',
        ],
        badge: { label: `${distance} · ${type.label}`, tone: type.tone },
        price: rupiah(summary.price),
        facts: [
            { term: 'Tanggal', value: date || 'Segera diumumkan' },
            { term: 'Lokasi', value: event.start_location || 'Segera diumumkan' },
            { term: 'Kapasitas kategori', value: summary.max_participant ? `${summary.max_participant} peserta` : 'Segera diumumkan' },
        ],
    };
}

// Halaman kategori: cari kategori di event berdasarkan nama jarak (mis. "30k"), lalu ambil detailnya.
export default ({ slug, categorySlug }) => ({
    category: null,
    loading: true,
    notFound: false,
    error: '',

    async init() {
        try {
            const event = await fetchEvent(slug);
            const summary = (event?.categories ?? []).find(
                (item) => (item.category_type?.name ?? '').toLowerCase() === categorySlug.toLowerCase(),
            );
            if (!summary) {
                this.notFound = true;
                return;
            }

            const { data } = await api.get(`/api/categories/${summary.id}`);
            this.category = mapCategory(event, summary, data.data);
            document.title = `${this.category.distance} — ${this.category.eventName} — Jatrilrun`;
        } catch (error) {
            if (error.response?.status === 404) this.notFound = true;
            else this.error = parseHttpError(error).message || 'Gagal memuat kategori.';
        } finally {
            this.loading = false;
        }
    },
});