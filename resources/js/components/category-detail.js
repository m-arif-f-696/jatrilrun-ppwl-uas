import L from 'leaflet';
import 'leaflet/dist/leaflet.css';
import api from '../lib/api';
import { formatDateRange, registrationState, TYPES } from '../lib/events';
import { parseHttpError } from '../lib/http-error';

const DASH = '—';
const num = (value) => (value === null || value === undefined || value === '' ? null : Number(value));
const meters = (value) => (num(value) === null ? DASH : `${num(value).toLocaleString('id-ID')} M`);
const rupiah = (value) => (Number(value) >= 0 ? `Rp${Number(value).toLocaleString('id-ID')}` : 'Segera diumumkan');

const DEFAULT_RULES = [
    'Ikuti jalur resmi, patuhi instruksi marshal, dan jaga kebersihan sepanjang rute.',
    'Detail fasilitas, drop bag, serta ketentuan teknis tambahan menunggu pengumuman resmi.',
];

// Warna penanda checkpoint di peta berdasarkan tipe (tanpa membedakan huruf besar/kecil).
const POINT_COLORS = { start: '#16a34a', finish: '#171717', 'aid station': '#2563eb', aid_station: '#2563eb' };
const POINT_FALLBACK = '#a82c00';

// Kategori dari GET /api/categories/{id} (sudah berisi ringkasan event, rute, checkpoint, dan gear)
// -> bentuk yang dipakai halaman. Satu request cukup karena id kategori diambil dari URL.
function mapCategory(category) {
    const event = category.event;
    const type = TYPES[event.type] ?? TYPES.trail_run;
    const distance = category.category_type?.name ?? '-';
    const route = category.route_profiles?.[0] ?? null;
    const checkpoints = [...(route?.checkpoints ?? [])].sort((a, b) => Number(a.km_location) - Number(b.km_location));
    const finish = checkpoints.find((point) => String(point.type).toLowerCase() === 'finish');
    const km = num(route?.distance_km) ?? num(String(distance).replace(/\D/g, ''));
    const date = formatDateRange(event.start_date, event.end_date, { long: true });
    const capacity = category.max_participant || category.quota;
    const gpxBase = `/api/categories/${encodeURIComponent(category.id)}/gpx`;

    return {
        id: category.id,
        eventSlug: event.slug,
        eventName: event.name,
        eventUrl: `/events/${event.slug}`,
        distance,
        eyebrow: event.name.toUpperCase(),
        headline: `${distance}. Lebih jauh dari rutinitas.`,
        summary: 'Pahami rute, batas waktu, dan perlengkapan sebelum berada di garis start.',
        registration: registrationState(event),
        stats: [
            { label: 'Jarak', value: km === null ? DASH : `${km} KM`, note: type.label },
            { label: 'Elevation gain', value: meters(route?.elevation_gain_m), note: `Elevation loss ${meters(route?.elevation_loss_m).toLowerCase()}` },
            { label: 'Cut-off time', value: finish?.cut_off_time ?? DASH, note: 'Batas waktu finish' },
            { label: 'Titik tertinggi', value: meters(route?.highest_point_m), note: 'Di atas permukaan laut' },
        ],
        // geojsonUrl: dipakai peta (Leaflet). GPX hasil konversi selalu memuat checkpoint terbaru; GPX asli hanya jika admin mengunggahnya.
        route: {
            geojsonUrl: route?.geojson_url ?? null,
            gpxUrl: route ? gpxBase : null,
            originalGpxUrl: route?.gpx_file ? `${gpxBase}?source=original` : null,
        },
        checkpoints: checkpoints.map((point) => ({
            name: point.name,
            km: point.km_location === null ? DASH : `KM ${Number(point.km_location)}`,
            limit: point.cut_off_time || DASH,
        })),
        gear: (category.mandatory_gears ?? []).filter((gear) => gear.is_required !== false).map((gear) => gear.gear_name),
        rules: DEFAULT_RULES,
        badge: { label: `${distance} · ${type.label}`, tone: type.tone },
        price: rupiah(category.price),
        facts: [
            { term: 'Tanggal', value: date || 'Segera diumumkan' },
            { term: 'Lokasi', value: event.start_location || 'Segera diumumkan' },
            { term: 'Kapasitas kategori', value: capacity ? `${capacity} peserta` : 'Segera diumumkan' },
        ],
    };
}

// Halaman kategori: satu request ke GET /api/categories/{categoryId}; `slug` hanya dipakai memastikan URL sesuai event.
// `role` = role user yang sedang login dari Blade (null kalau guest).
export default ({ slug, categoryId, role = null }) => ({
    category: null,
    loading: true,
    notFound: false,
    error: '',
    map: null,
    mapMessage: '',

    // Tombol daftar: guest -> login, runner -> halaman konfirmasi, role lain / pendaftaran belum buka -> nonaktif.
    get cta() {
        const c = this.category;
        if (!c) return { label: '', href: null };
        if (c.registration === 'soon') return { label: 'Pendaftaran segera dibuka', href: null };
        if (c.registration === 'closed') return { label: 'Pendaftaran ditutup', href: null };
        if (!role) return { label: 'Masuk untuk mendaftar', href: '/login' };
        if (role === 'runner') {
            return {
                label: `Daftar kategori ${c.distance}`,
                href: `/runner/events/${encodeURIComponent(c.eventSlug)}/confirm?category=${encodeURIComponent(c.id)}`,
            };
        }
        return { label: 'Pendaftaran khusus akun runner', href: null };
    },

    async init() {
        try {
            const { data } = await api.get(`/api/categories/${encodeURIComponent(categoryId)}`);

            // URL /events/{slug}/{id} harus cocok dengan event pemilik kategori.
            if (!data.data?.event || data.data.event.slug !== slug) {
                this.notFound = true;
                return;
            }

            this.category = mapCategory(data.data);
            document.title = `${this.category.distance} — ${this.category.eventName} — Jatrilrun`;
        } catch (error) {
            if (error.response?.status === 404) this.notFound = true;
            else this.error = parseHttpError(error).message || 'Gagal memuat kategori.';
        } finally {
            this.loading = false;
        }

        if (this.category?.route.geojsonUrl) {
            await this.$nextTick();
            await this.renderMap();
        }
    },

    // Peta rute dari GeoJSON (garis rute + titik checkpoint) memakai Leaflet.
    async renderMap() {
        const container = this.$refs.map;
        if (!container) return;

        try {
            const response = await fetch(this.category.route.geojsonUrl);
            if (!response.ok) throw new Error('GeoJSON tidak dapat dimuat');
            const geojson = await response.json();

            this.map = L.map(container, { scrollWheelZoom: false });
            L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; OpenStreetMap',
            }).addTo(this.map);

            const layer = L.geoJSON(geojson, {
                filter: (feature) => ['LineString', 'Point'].includes(feature.geometry?.type),
                style: () => ({ color: '#a82c00', weight: 4 }),
                pointToLayer: (feature, latlng) => L.circleMarker(latlng, {
                    radius: 7,
                    color: '#fff',
                    weight: 2,
                    fillColor: POINT_COLORS[String(feature.properties?.type ?? '').toLowerCase()] ?? POINT_FALLBACK,
                    fillOpacity: 1,
                }),
                onEachFeature: (feature, item) => {
                    if (feature.properties?.kind !== 'checkpoint') return;

                    const { name, km_location: km, cut_off_time: limit } = feature.properties;
                    item.bindTooltip([name, km !== null && km !== undefined ? `KM ${km}` : null, limit ? `Batas ${limit}` : null].filter(Boolean).join(' · '));
                },
            }).addTo(this.map);

            this.map.fitBounds(layer.getBounds(), { padding: [24, 24] });
            this.$nextTick(() => this.map?.invalidateSize());
        } catch {
            this.mapMessage = 'Peta rute belum dapat ditampilkan.';
        }
    },
});
