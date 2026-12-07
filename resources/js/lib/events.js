import api from './api';

// Nilai `type` dari backend -> badge & tab kategori di UI.
export const TYPES = {
    trail_run: { tone: 'trail', label: 'Trail Run', category: 'trail' },
    run: { tone: 'run', label: 'Run', category: 'road' },
    virtual_challenge: { tone: 'neutral', label: 'Virtual Challenge', category: 'challenge' },
};

const MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
const MONTHS_LONG = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

// "12–15 Okt 2026", "30 Okt – 2 Nov 2026", atau satu tanggal kalau start = end.
// { long: true } memakai nama bulan lengkap ("12–15 Oktober 2026").
export function formatDateRange(start, end, { long = false } = {}) {
    if (!start) return '';
    const names = long ? MONTHS_LONG : MONTHS;
    const a = new Date(start);
    const b = end ? new Date(end) : a;
    const sameDay = a.toDateString() === b.toDateString();
    const sameMonth = a.getMonth() === b.getMonth() && a.getFullYear() === b.getFullYear();

    if (sameDay) return `${a.getDate()} ${names[a.getMonth()]} ${a.getFullYear()}`;
    if (sameMonth) return `${a.getDate()}–${b.getDate()} ${names[b.getMonth()]} ${b.getFullYear()}`;
    if (a.getFullYear() === b.getFullYear()) {
        return `${a.getDate()} ${names[a.getMonth()]} – ${b.getDate()} ${names[b.getMonth()]} ${b.getFullYear()}`;
    }
    return `${a.getDate()} ${names[a.getMonth()]} ${a.getFullYear()} – ${b.getDate()} ${names[b.getMonth()]} ${b.getFullYear()}`;
}

// Event dari GET /api/events -> bentuk yang dipakai kartu event.
export function mapEvent(event, fallbackImage) {
    const type = TYPES[event.type] ?? TYPES.trail_run;
    // id dipakai untuk tautan ke halaman kategori (/events/{slug}/{id}); name untuk label.
    const categories = (event.categories ?? [])
        .filter((c) => c.category_type?.name)
        .map((c) => ({ id: c.id, name: c.category_type.name }));

    return {
        id: event.id,
        slug: event.slug,
        title: event.name,
        date: formatDateRange(event.start_date, event.end_date),
        month: event.start_date ? new Date(event.start_date).getMonth() + 1 : null,
        tone: type.tone,
        typeLabel: type.label,
        category: type.category,
        categories,
        image: event.banner_image || fallbackImage,
        href: `/events/${event.slug}`,
        text: event.name.toLowerCase(),
    };
}

// Status pendaftaran sebuah event: 'open' | 'soon' | 'closed'.
// Dipakai halaman kategori untuk menentukan tombol "Daftar".
export function registrationState(event) {
    if (event.status === 'cancelled' || event.phase === 'completed' || event.phase === 'ongoing') return 'closed';

    const now = new Date();
    const open = event.registration_open_at ? new Date(event.registration_open_at) : null;
    const close = event.registration_close_at ? new Date(event.registration_close_at) : null;

    if (close && now > close) return 'closed';
    if (!open || now < open) return 'soon';
    return 'open';
}

export async function fetchEvents(params = {}) {
    const { data } = await api.get('/api/events', { params });
    return data?.data ?? [];
}

// Satu halaman event beserta meta paginasi server ({ current_page, last_page, total, ... }).
export async function fetchEventPage(params = {}) {
    const { data } = await api.get('/api/events', { params });
    return { items: data?.data ?? [], meta: data?.meta ?? null };
}

export async function fetchEvent(slug) {
    const { data } = await api.get(`/api/events/${encodeURIComponent(slug)}`);
    return data?.data;
}

const formatRupiah = (value) => {
    const amount = Number(value);
    return amount > 0 ? `Rp${amount.toLocaleString('id-ID')}` : 'Segera diumumkan';
};

// Label status di hero. tone: available | live | closed.
function eventStatus(event) {
    const now = new Date();
    const open = event.registration_open_at ? new Date(event.registration_open_at) : null;
    const close = event.registration_close_at ? new Date(event.registration_close_at) : null;

    if (event.status === 'cancelled') return { tone: 'closed', label: 'Event dibatalkan' };
    if (event.phase === 'completed') return { tone: 'closed', label: 'Event selesai' };
    if (event.phase === 'ongoing') return { tone: 'live', label: 'Sedang berlangsung' };
    if (close && now > close) return { tone: 'closed', label: 'Pendaftaran ditutup' };
    if (!open || now < open) return { tone: 'available', label: 'Pendaftaran segera dibuka' };
    return { tone: 'available', label: 'Pendaftaran tersedia' };
}

// Detail event dari GET /api/events/{slug} -> bentuk yang dipakai halaman detail.
export function mapEventDetail(event, fallbackImage) {
    const location = event.start_location || '';
    const registration = event.registration_open_at && event.registration_close_at
        ? formatDateRange(event.registration_open_at, event.registration_close_at, { long: true })
        : 'Mengikuti pengumuman resmi';

    return {
        title: event.name,
        status: eventStatus(event),
        meta: [formatDateRange(event.start_date, event.end_date, { long: true }), location].filter(Boolean).join(' · '),
        image: event.banner_image || fallbackImage,
        description: event.description || 'Informasi event akan segera diumumkan.',
        facts: [
            { term: 'Tanggal', value: formatDateRange(event.start_date, event.end_date, { long: true }) || 'Segera diumumkan' },
            { term: 'Lokasi', value: location || 'Segera diumumkan' },
            { term: 'Jadwal Pendaftaran', value: registration },
        ],
        categories: (event.categories ?? []).map((category) => {
            const distance = category.category_type?.name ?? '-';
            const maxQuota = category.max_participant ?? category.quota;
            return {
                id: category.id,
                distance,
                price: formatRupiah(category.price),
                info: maxQuota ? `Kuota ${maxQuota} peserta` : 'Informasi kategori sedang disiapkan',
                href: `/events/${event.slug}/${category.id}`,
            };
        }),
    };
}
