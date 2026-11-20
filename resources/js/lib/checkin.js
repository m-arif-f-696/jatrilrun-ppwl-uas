import api from './api';

const EVENT_KEY = 'checkin-event-id';

const EVENTS_CACHE_KEY = 'checkin-events-cache';
// Event admin jarang berubah: simpan 10 menit per tab agar pindah halaman check-in tanpa request ulang.
const EVENTS_CACHE_TTL = 10 * 60 * 1000;

const readEventsCache = () => {
    try {
        return JSON.parse(sessionStorage.getItem(EVENTS_CACHE_KEY) ?? 'null');
    } catch (e) {
        return null;
    }
};

export const clearCheckinEventsCache = () => {
    try {
        sessionStorage.removeItem(EVENTS_CACHE_KEY);
    } catch (e) {
        /* storage dinonaktifkan: abaikan */
    }
};

// Event yang boleh dikelola petugas (admin: event miliknya, superadmin: semua). Memakai cache sessionStorage.
export async function fetchCheckinEvents({ force = false } = {}) {
    const cached = readEventsCache();

    if (!force && cached && Date.now() - cached.at < EVENTS_CACHE_TTL) {
        return cached.events;
    }

    try {
        const { data } = await api.get('/api/events/my-events', { params: { per_page: 100 } });
        const events = (data.data ?? []).map((event) => ({ id: event.id, name: event.name }));

        try {
            sessionStorage.setItem(EVENTS_CACHE_KEY, JSON.stringify({ at: Date.now(), events }));
        } catch (e) {
            /* storage penuh/dinonaktifkan: abaikan */
        }

        return events;
    } catch (error) {
        // Jaringan bermasalah: pakai cache lama bila ada.
        if (cached) {
            return cached.events;
        }

        throw error;
    }
}

export const readStoredEventId = () => {
    try {
        return localStorage.getItem(EVENT_KEY) ?? '';
    } catch (e) {
        return '';
    }
};

export const storeEventId = (id) => {
    try {
        localStorage.setItem(EVENT_KEY, id);
    } catch (e) {
        /* storage dinonaktifkan: abaikan */
    }
};

// Tanggal lokal hari ini (Y-m-d).
export const todayDate = () => {
    const now = new Date();
    const pad = (n) => String(n).padStart(2, '0');

    return `${now.getFullYear()}-${pad(now.getMonth() + 1)}-${pad(now.getDate())}`;
};

export const formatTime = (iso) => (iso
    ? new Date(iso).toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }).replace(':', '.')
    : '-');

export const formatDateTime = (iso) => (iso
    ? new Date(iso).toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' }) + ' · ' + formatTime(iso)
    : '-');

const UUID_PATTERN = /^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i;

// Isi QR tiket: "registration_id:token".
export function parseTicketQr(text) {
    const value = String(text ?? '').trim();
    const separator = value.indexOf(':');
    const registrationId = separator > 0 ? value.slice(0, separator).trim() : '';
    const token = separator > 0 ? value.slice(separator + 1).trim() : '';

    if (!UUID_PATTERN.test(registrationId) || !token) {
        return null;
    }

    return { registrationId, token };
}

// Daftar check-in satu event (GET /api/events/{id}/check-ins).
export async function fetchCheckIns(eventId, params = {}) {
    const { data } = await api.get(`/api/events/${eventId}/check-ins`, { params });

    return data;
}

export async function submitCheckIn(registrationId, token = null) {
    const { data } = await api.post(`/api/registrations/${registrationId}/check-in`, token ? { token } : {});

    return data.data;
}
