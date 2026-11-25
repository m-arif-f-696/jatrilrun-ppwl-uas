import { gpx } from '@tmcw/togeojson';

// Baca file GPX di browser (@tmcw/togeojson -> GeoJSON) dan hitung profil rute.
const EARTH_RADIUS_KM = 6371.0088;
const ELEVATION_THRESHOLD_M = 0; // jumlahkan semua naik/turun antar titik (sama dengan GPX viewer umum); naikkan nilainya untuk meredam noise GPS
const MAX_PREVIEW_POINTS = 500;

const toRad = (deg) => (deg * Math.PI) / 180;

// Titik GeoJSON = [lon, lat, ele?]
const haversineKm = (a, b) => {
    const dLat = toRad(b[1] - a[1]);
    const dLon = toRad(b[0] - a[0]);
    const h = Math.sin(dLat / 2) ** 2 + Math.cos(toRad(a[1])) * Math.cos(toRad(b[1])) * Math.sin(dLon / 2) ** 2;

    return 2 * EARTH_RADIUS_KM * Math.asin(Math.sqrt(h));
};

const guessType = (name) => {
    if (/start/i.test(name)) return 'start';
    if (/finish|finis/i.test(name)) return 'finish';
    if (/aid|water|pos\s/i.test(name)) return 'aid_station';

    return 'checkpoint';
};

const trackCoordinates = (features) => features
    .filter((feature) => ['LineString', 'MultiLineString'].includes(feature.geometry?.type))
    .flatMap((feature) => (feature.geometry.type === 'LineString' ? feature.geometry.coordinates : feature.geometry.coordinates.flat()));

/**
 * @returns {{ distance: string, gain: string, loss: string, peak: string, waypoints: Array<{ name: string, type: string, km: string, elevation: string, cutoff: string }> }}
 */
export function parseGpx(xml) {
    const doc = new DOMParser().parseFromString(xml, 'application/xml');

    if (doc.querySelector('parsererror')) {
        throw new Error('File GPX tidak valid.');
    }

    const { features } = gpx(doc);
    const track = trackCoordinates(features);

    if (track.length < 2) {
        throw new Error('GPX tidak berisi data rute.');
    }

    // Jarak kumulatif (km) di tiap titik rute.
    const cumulative = [0];
    for (let i = 1; i < track.length; i++) {
        cumulative.push(cumulative[i - 1] + haversineKm(track[i - 1], track[i]));
    }

    let gain = 0;
    let loss = 0;
    let peak = null;
    let reference = null;

    track.forEach(([, , ele]) => {
        if (!Number.isFinite(ele)) return;

        peak = peak === null ? ele : Math.max(peak, ele);

        if (reference === null) {
            reference = ele;
            return;
        }

        const diff = ele - reference;
        if (Math.abs(diff) >= ELEVATION_THRESHOLD_M) {
            if (diff > 0) gain += diff;
            else loss -= diff;
            reference = ele;
        }
    });

    const waypoints = features
        .filter((feature) => feature.geometry?.type === 'Point')
        .map((feature) => {
            const coordinate = feature.geometry.coordinates;

            // Posisi waypoint di rute = titik rute terdekat.
            let nearest = 0;
            let best = Infinity;
            track.forEach((point, i) => {
                const distance = haversineKm(coordinate, point);
                if (distance < best) {
                    best = distance;
                    nearest = i;
                }
            });

            const ele = Number.isFinite(coordinate[2]) ? coordinate[2] : track[nearest][2];

            return {
                name: String(feature.properties?.name ?? '').trim(),
                kmValue: cumulative[nearest],
                lat: coordinate[1],
                lon: coordinate[0],
                elevation: Number.isFinite(ele) ? ele : null,
            };
        })
        .sort((a, b) => a.kmValue - b.kmValue)
        .map((waypoint, i) => {
            const name = waypoint.name || `Checkpoint ${i + 1}`;

            return {
                name,
                type: guessType(name),
                km: waypoint.kmValue.toFixed(1),
                elevation: waypoint.elevation === null ? '' : String(Math.round(waypoint.elevation)),
                cutoff: '',
                lat: waypoint.lat,
                lon: waypoint.lon,
            };
        });

    // Jejak untuk pratinjau peta: [lat, lon], dikurangi agar ringan disimpan.
    const step = Math.max(1, Math.ceil(track.length / MAX_PREVIEW_POINTS));
    const coordinates = track.filter((_, i) => i % step === 0 || i === track.length - 1).map(([lon, lat]) => [lat, lon]);

    return {
        distance: `${cumulative[cumulative.length - 1].toFixed(1)} km`,
        gain: `${Math.round(gain)} m`,
        loss: `${Math.round(loss)} m`,
        peak: peak === null ? '' : `${Math.round(peak)} m`,
        waypoints,
        coordinates,
    };
}
