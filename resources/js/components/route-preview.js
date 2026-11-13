import L from 'leaflet';
import 'leaflet/dist/leaflet.css';

const EARTH_RADIUS_KM = 6371.0088;
const toRad = (deg) => (deg * Math.PI) / 180;

const haversineKm = (a, b) => {
    const dLat = toRad(b[0] - a[0]);
    const dLon = toRad(b[1] - a[1]);
    const h = Math.sin(dLat / 2) ** 2 + Math.cos(toRad(a[0])) * Math.cos(toRad(b[0])) * Math.sin(dLon / 2) ** 2;

    return 2 * EARTH_RADIUS_KM * Math.asin(Math.sqrt(h));
};

const pointStyle = {
    start: '#16a34a',
    finish: '#171717',
    aid_station: '#2563eb',
    checkpoint: '#a82c00',
};

// Ambil angka dari isian jarak titik, mis. "22", "22,5" atau "KM 10".
const parseKm = (value) => {
    const match = String(value ?? '').match(/\d+(?:[.,]\d+)?/);

    return match ? Number(match[0].replace(',', '.')) : null;
};

// Pratinjau rute di peta. `getCategory` = fungsi yang mengembalikan kategori aktif
// ({ key, points, geo: { coordinates } }); titik checkpoint diletakkan di rute sesuai jaraknya (km).
export default (getCategory) => ({
    map: null,
    layer: null,

    init() {
        this.map = L.map(this.$refs.map, { scrollWheelZoom: false }).setView([-2.5, 118], 4);

        L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap',
        }).addTo(this.map);

        this.layer = L.layerGroup().addTo(this.map);

        // Ganti kategori atau GPX baru: gambar ulang dan sesuaikan batas peta.
        this.$watch(() => [getCategory()?.key, getCategory()?.geo], () => this.render(true));
        // Checkpoint ditambah/diubah/dihapus: perbarui penanda saja.
        this.$watch(() => JSON.stringify((getCategory()?.points ?? []).map((p) => [p.name, p.type, p.km])), () => this.render(false));
        this.render(true);
    },

    get hasRoute() {
        return Boolean(getCategory()?.geo?.coordinates?.length);
    },

    // Posisi [lat, lon] di rute pada jarak `km` dari start (dibatasi ke panjang rute).
    positionAt(coordinates, km) {
        let travelled = 0;

        for (let i = 1; i < coordinates.length; i++) {
            const segment = haversineKm(coordinates[i - 1], coordinates[i]);

            if (travelled + segment >= km) {
                const ratio = segment === 0 ? 0 : (km - travelled) / segment;

                return [
                    coordinates[i - 1][0] + (coordinates[i][0] - coordinates[i - 1][0]) * ratio,
                    coordinates[i - 1][1] + (coordinates[i][1] - coordinates[i - 1][1]) * ratio,
                ];
            }

            travelled += segment;
        }

        return coordinates[coordinates.length - 1];
    },

    marker(position, color, label) {
        L.circleMarker(position, { radius: 7, color: '#fff', weight: 2, fillColor: color, fillOpacity: 1 })
            .bindTooltip(label)
            .addTo(this.layer);
    },

    render(fit = true) {
        this.layer.clearLayers();

        const category = getCategory();
        const coordinates = category?.geo?.coordinates;
        if (!coordinates?.length) {
            return;
        }

        const line = L.polyline(coordinates, { color: '#a82c00', weight: 4 }).addTo(this.layer);
        const points = category.points ?? [];

        // Start/finish bawaan rute hanya dipakai jika belum ada titik bertipe tersebut.
        if (!points.some((p) => p.type === 'start')) this.marker(coordinates[0], pointStyle.start, 'Start');
        if (!points.some((p) => p.type === 'finish')) this.marker(coordinates[coordinates.length - 1], pointStyle.finish, 'Finish');

        points.forEach((point) => {
            const km = parseKm(point.km);
            if (km === null) return;

            this.marker(this.positionAt(coordinates, km), pointStyle[point.type] ?? pointStyle.checkpoint, point.name || 'Checkpoint');
        });

        if (fit) {
            // Peta bisa baru tampil/berubah ukuran, hitung ulang sebelum menyesuaikan batas.
            this.$nextTick(() => {
                this.map.invalidateSize();
                this.map.fitBounds(line.getBounds(), { padding: [24, 24] });
            });
        }
    },
});
