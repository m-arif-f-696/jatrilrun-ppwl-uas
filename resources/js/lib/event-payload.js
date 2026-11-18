// Susun body POST /api/events dari state form event admin (lihat EventCreateRequest di api-docs).
// Ambil angka pertama dari isian bebas ("30.5 km", "1.450 m" = 1450, "22,5").
const toNumber = (value) => {
    const match = String(value ?? '').match(/-?\d+(?:[.,]\d+)*/);

    if (!match) {
        return null;
    }

    const raw = match[0];

    // Titik sebagai pemisah ribuan: 1.450 / 12.345.678
    if (/^-?\d{1,3}(\.\d{3})+$/.test(raw)) {
        return Number(raw.replace(/\./g, ''));
    }

    return Number(raw.replace(',', '.'));
};

// Isian harga bisa berformat "Rp450.000": ambil digitnya saja.
const toPrice = (value) => {
    const digits = String(value ?? '').replace(/\D/g, '');

    return digits === '' ? null : Number(digits);
};

// Koordinat harus tepat 8 angka desimal (aturan `decimal:8` di backend), mis. -7.54070000.
const toCoordinate = (value) => {
    const number = parseFloat(String(value ?? '').trim().replace(',', '.'));

    return Number.isFinite(number) ? number.toFixed(8) : null;
};

const toDateTime = (value) => (value ? `${value}T00:00:00` : null);

// "HH:MM" / "HH:MM:SS" -> "HH:MM:SS". Isian yang bukan durasi valid (kosong, "—", "04") menjadi null (tidak dikirim).
export const toDuration = (value) => {
    const match = String(value ?? '').trim().match(/^(\d{1,3}):([0-5]\d)(?::([0-5]\d))?$/);

    return match ? `${match[1]}:${match[2]}:${match[3] ?? '00'}` : null;
};

// Kebalikan toDuration untuk tampilan form: buang detik jika 00 ("04:00:00" -> "04:00"); tidak valid -> ''.
export const formatDuration = (value) => {
    const duration = toDuration(value);

    return duration ? duration.replace(/:00$/, '') : '';
};

const checkpointTypes = {
    start: 'Start',
    checkpoint: 'Checkpoint',
    aid_station: 'Aid_Station',
    finish: 'Finish',
};

// Kebalikan checkpointTypes: nilai API -> nilai form.
export const formCheckpointType = (type) => Object.entries(checkpointTypes).find(([, apiType]) => apiType === type)?.[0] ?? 'checkpoint';

const toInteger = (value) => {
    const number = toNumber(value);

    return number === null ? null : Math.round(number);
};

// Body POST /api/categories (tambah kategori ke event yang sudah ada).
export const buildCategoryPayload = (category) => compact({
    category_type_id: category.category_type_id,
    price: toPrice(category.price) ?? 0,
    quota: toPrice(category.quota) ?? 0,
});

// Body PUT /api/categories/{id}/route (profil rute + checkpoint; cut-off ikut per checkpoint).
export const buildRouteUpdatePayload = (category) => ({
    ...compact({
        distance_km: toNumber(category.distance),
        elevation_gain_m: toInteger(category.gain),
        elevation_loss_m: toInteger(category.loss),
        highest_point_m: toInteger(category.peak),
        // Hanya dikirim bila GPX baru diunggah (backend memindahkan file temp & menghitung ulang statistik).
        gpx_file: category.gpx_path,
    }),
    checkpoints: category.points
        .filter((point) => point.name.trim() && toNumber(point.km) !== null)
        .map((point) => compact({
            name: point.name.trim(),
            km_location: toNumber(point.km),
            type: checkpointTypes[point.type] ?? 'Checkpoint',
            cut_off_time: toDuration(point.cutoff),
            elevation_m: toInteger(point.elevation),
            lat: toCoordinate(point.lat),
            long: toCoordinate(point.lon),
        })),
});

// Hapus nilai null/'' agar field opsional tidak ikut terkirim.
const compact = (object) => Object.fromEntries(
    Object.entries(object).filter(([, value]) => value !== null && value !== undefined && value !== ''),
);

// Bentuk route sesuai CreateRequest: categories.*.route adalah array berisi satu profil rute;
// cut-off time ikut di tiap checkpoint (HH:MM:SS).
const buildRoute = (category) => {
    const route = compact({
        distance_km: toNumber(category.distance),
        elevation_gain_m: toInteger(category.gain),
        elevation_loss_m: toInteger(category.loss),
        highest_point_m: toInteger(category.peak),
        // Path file temp hasil unggah; backend memindahkan ke folder permanen & menghitung statistik GPX.
        gpx_file: category.gpx_path,
    });

    const checkpoints = category.points
        .filter((point) => point.name.trim() && toNumber(point.km) !== null)
        .map((point) => compact({
            name: point.name.trim(),
            km_location: toNumber(point.km),
            type: checkpointTypes[point.type] ?? 'Checkpoint',
            cut_off_time: toDuration(point.cutoff),
            elevation_m: toInteger(point.elevation),
            lat: toCoordinate(point.lat),
            long: toCoordinate(point.lon),
        }));

    if (checkpoints.length) {
        route.checkpoints = checkpoints;
    }

    return Object.keys(route).length ? [route] : null;
};

// Body POST /api/events (lihat CreateRequest): event + artikel + kategori (+ perlengkapan & rute) dalam satu payload.
export function buildEventPayload(form, categories, bannerPath) {
    const article = compact({
        title: form.name.trim(),
        rules_regulation: (form.rules_regulation ?? '').trim(),
        schedule_description: (form.schedule_description ?? '').trim(),
        accommodation_info: (form.accommodation_info ?? '').trim(),
    });

    return compact({
        organizer_id: form.organizer_id,
        name: form.name.trim(),
        type: form.type,
        status: form.status,
        start_date: toDateTime(form.start_date),
        end_date: toDateTime(form.end_date || form.start_date),
        start_location: form.location.trim(),
        latitude: toCoordinate(form.latitude),
        longitude: toCoordinate(form.longitude),
        description: form.description.trim(),
        banner_image: bannerPath,
        refund_terms: form.refund_deadline.trim(),
        refund_percentage: toNumber(form.refund_percent),
        registration_open_at: toDateTime(form.registration_start),
        registration_close_at: toDateTime(form.registration_end),
        article: [article],
        categories: categories.map((category) => compact({
            category_type_id: category.category_type_id,
            price: toPrice(category.price) ?? 0,
            max_participant: toPrice(category.quota) ?? 0,
            route: buildRoute(category),
            mandatory_gears: category.mandatory_gears.map((gear) => ({
                name: gear.gear_name,
                is_required: gear.is_required,
            })),
        })),
    });
}
