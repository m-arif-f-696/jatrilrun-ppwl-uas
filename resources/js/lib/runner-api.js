import api from './api';
import { formatDateRange } from './events';
import { formatRupiah } from './format';
import { registrationStatus } from './registrations';

// Pemanggil API khusus halaman runner.
// Status UI: verified | in_progress | waiting | finished | rejected | expired | cancelled

// GET /api/registrations (runner: hanya miliknya). per_page maksimal 100 di backend.
export async function fetchMyRegistrations() {
    const { data } = await api.get('/api/registrations', { params: { per_page: 100 } });
    return {
        items: (data?.data ?? []).map(mapRegistration),
        counts: data?.counts ?? {},
    };
}

// Bentuk list registrasi backend -> bentuk yang dipakai halaman runner.
// Field yang belum dikirim backend (slug, lokasi, gambar, transaction) dibaca opsional: aktif otomatis saat backend menambahkannya.
export function mapRegistration(r) {
    const event = r.event ?? {};
    // Selesai = backend menandai phase 'completed', atau tanggal akhir event sudah lewat.
    const ended = event.phase === 'completed' || (event.end_date ? new Date(event.end_date) < new Date() : false);
    const base = registrationStatus(r.status);

    return {
        id: r.id,
        eventId: r.event_id,
        categoryId: r.category_id,
        price: Number(r.category?.price) || 0,
        name: event.name ?? '-',
        slug: event.slug ?? null,
        distance: r.category?.category_type?.name ?? '',
        date: formatDateRange(event.start_date, event.end_date, { long: true }),
        location: event.start_location ?? '',
        image: event.banner_image ?? null,
        bib: r.bib_number ?? '',
        backendStatus: r.status,
        eventCancelled: event.status === 'cancelled',
        // Terverifikasi dan eventnya sudah lewat = Selesai. Backend tidak punya status ini.
        status: r.status === 'VERIFIED' && ended ? 'finished' : base.key,
        transactionId: r.transaction?.id ?? null,
    };
}

// SEMENTARA: cari id transaksi milik sebuah registrasi.
// Dipakai selama respons registrasi belum membawa `transaction`. Hapus setelah backend menambahkannya.
export async function resolveTransactionId(registrationId) {
    const { data } = await api.get('/api/transactions');
    for (const row of data?.data ?? []) {
        const { data: detail } = await api.get(`/api/transactions/${encodeURIComponent(row.id)}`);
        if ((detail?.data ?? detail)?.registration_id === registrationId) return row.id;
    }
    return null;
}

// "T06:00:00+07:00" -> "06.00 WIB". Kosong jika jamnya 00:00 (anggap hanya tanggal) atau tidak ada.
function startTime(iso) {
    const m = /T(\d{2}):(\d{2})/.exec(iso ?? '');
    if (!m || (m[1] === '00' && m[2] === '00')) return '';
    return `${m[1]}.${m[2]}${/\+07:00$/.test(iso) ? ' WIB' : ''}`;
}

// GET /api/registrations/{id}. Runner hanya boleh melihat miliknya (selain itu 404).
export async function fetchRegistration(id) {
    const { data } = await api.get(`/api/registrations/${encodeURIComponent(id)}`);
    const r = data?.data ?? data;
    const base = mapRegistration(r);

    return {
        ...base,
        isFree: base.price <= 0,
        participant: r.runner?.name ?? '',
        categoryId: r.category_id,
        start: startTime(r.event?.start_date),
        startDate: r.event?.start_date ?? null,
        endDate: r.event?.end_date ?? null,
        description: r.event?.description ?? '',
        location: base.location || r.event?.start_location || '',
        total: formatRupiah(r.transaction?.amount ?? r.category?.price ?? 0),
        notes: r.transaction?.notes ?? '',
    };
}

// GET /api/categories/{id}: bahan "Persiapan race" (elevasi dan perlengkapan wajib).
export async function fetchCategoryPrep(categoryId) {
    const { data } = await api.get(`/api/categories/${encodeURIComponent(categoryId)}`);
    const c = data?.data ?? data;
    const route = Array.isArray(c.route_profiles) ? c.route_profiles[0] : c.route_profiles;

    return {
        elevationGain: route?.elevation_gain_m ?? null,
        gears: (c.mandatory_gears ?? []).map((g) => g.gear_name).filter(Boolean),
    };
}

// ---- Alur registrasi (halaman Confirm) ----

// GET /api/profiles/me -> ringkasan data peserta. 404 = profil belum diisi (dilempar apa adanya).
export async function fetchProfileSummary() {
    const { data } = await api.get('/api/profiles/me');
    const p = data?.data ?? data;
    const gender = { male: 'Laki-laki', female: 'Perempuan' }[p?.gender] ?? '';

    return {
        name: p?.name ?? '',
        email: p?.email ?? '',
        birthDate: p?.date_of_birth ? formatDateRange(String(p.date_of_birth).slice(0, 10), null, { long: true }) : '',
        gender,
    };
}

// GET /api/events/{slug} + GET /api/categories/{id}. Kategori harus milik event itu.
export async function fetchRegistrationDraft(slug, categoryId) {
    const [eventRes, categoryRes] = await Promise.all([
        api.get(`/api/events/${encodeURIComponent(slug)}`),
        api.get(`/api/categories/${encodeURIComponent(categoryId)}`),
    ]);
    const event = eventRes.data?.data ?? eventRes.data;
    const category = categoryRes.data?.data ?? categoryRes.data;

    if (!event?.id || !category?.id || category.event_id !== event.id) return null;

    return {
        eventId: event.id,
        categoryId: category.id,
        event: event.name,
        category: category.category_type?.name ?? '',
        date: formatDateRange(event.start_date, event.end_date, { long: true }),
        price: formatRupiah(category.price),
        isFree: (Number(category.price) || 0) <= 0,
    };
}

// POST /api/registrations -> { id, status } registrasi baru.
// Kategori berbayar mulai WAITING_PAYMENT; kategori gratis (Rp0) langsung VERIFIED dengan BIB dan tiket.
export async function createRegistration(eventId, categoryId) {
    await api.get('/sanctum/csrf-cookie');
    const { data } = await api.post('/api/registrations', { event_id: eventId, category_id: categoryId });
    const registration = data?.data ?? data;
    return { id: registration?.id ?? null, status: registration?.status ?? null };
}

// POST /api/registrations/{id}/cancel: batalkan registrasi WAITING_PAYMENT yang belum upload bukti bayar.
export async function cancelUnpaidRegistration(registrationId) {
    await api.get('/sanctum/csrf-cookie');
    await api.post(`/api/registrations/${encodeURIComponent(registrationId)}/cancel`);
}

// ---- Change Category & Refund ----

// Registrasi Verified (belum lewat) milik runner: syarat backend untuk ganti kategori dan refund.
export async function fetchVerifiedRegistrations() {
    const { items } = await fetchMyRegistrations();
    return items.filter((r) => r.status === 'verified');
}

// Kategori milik event dari sebuah registrasi. Slug event tidak ada di daftar registrasi,
// jadi diambil dari detail registrasi lalu GET /api/events/{slug}.
export async function fetchEventCategories(registrationId) {
    const { data } = await api.get(`/api/registrations/${encodeURIComponent(registrationId)}`);
    const slug = (data?.data ?? data)?.event?.slug;
    if (!slug) return [];

    const { data: eventRes } = await api.get(`/api/events/${encodeURIComponent(slug)}`);
    const event = eventRes?.data ?? eventRes;

    return (event?.categories ?? []).map((c) => ({
        id: c.id,
        name: c.category_type?.name ?? '-',
        distanceKm: c.category_type?.distance_km != null ? Number(c.category_type.distance_km) : null,
        price: Number(c.price) || 0,
    }));
}

// POST /api/registrations/{id}/change-requests
export async function createCategoryChange(registrationId, toCategoryId, reason) {
    await api.get('/sanctum/csrf-cookie');
    await api.post(`/api/registrations/${encodeURIComponent(registrationId)}/change-requests`, {
        to_category_id: toCategoryId,
        reason,
    });
}

// Kebijakan refund event (persentase dan ketentuan) dari detail registrasi.
export async function fetchRefundInfo(registrationId) {
    const { data } = await api.get(`/api/registrations/${encodeURIComponent(registrationId)}`);
    const event = (data?.data ?? data)?.event ?? {};

    return {
        percentage: event.refund_percentage != null ? Number(event.refund_percentage) : null,
        terms: event.refund_terms ?? '',
    };
}

// GET /api/refund-requests (runner: hanya miliknya). `counts` mengikuti pencarian, bukan filter status.
export async function fetchRefundRequests({ page = 1, search = '', status = '', perPage = 10 } = {}) {
    const params = { page, per_page: perPage };
    if (search) params.search = search;
    if (status) params.status = status;

    const { data } = await api.get('/api/refund-requests', { params });

    return { items: data?.data ?? [], counts: data?.counts ?? {}, meta: data?.meta ?? null };
}

// GET /api/change-requests (runner: hanya permintaan miliknya).
export async function fetchCategoryChangeRequests({ page = 1, search = '', status = '', perPage = 10 } = {}) {
    const params = { page, per_page: perPage };
    if (search) params.search = search;
    if (status) params.status = status;

    const { data } = await api.get('/api/change-requests', { params });

    return { items: data?.data ?? [], counts: data?.counts ?? {}, meta: data?.meta ?? null };
}

// GET /api/refund-requests/{id}
export async function fetchRefundRequest(id) {
    const { data } = await api.get(`/api/refund-requests/${encodeURIComponent(id)}`);

    return data?.data ?? data;
}

// PATCH /api/refund-requests/{id}/account: lengkapi rekening tujuan refund.
export async function saveRefundAccount(refundId, { noRekening, provider, accountHolderName }) {
    await api.get('/sanctum/csrf-cookie');
    await api.patch(`/api/refund-requests/${encodeURIComponent(refundId)}/account`, {
        no_rekening: noRekening,
        provider,
        account_holder_name: accountHolderName,
    });
}

// POST /api/refund-requests
export async function createRefundRequest({ registrationId, reason, noRekening, provider, accountHolderName }) {
    await api.get('/sanctum/csrf-cookie');
    await api.post('/api/refund-requests', {
        registration_id: registrationId,
        reason,
        no_rekening: noRekening,
        provider,
        account_holder_name: accountHolderName,
    });
}

// ---- Tickets ----

// GET /api/registrations/{id}/ticket. Hanya registrasi Verified yang punya tiket (selain itu 409).
export async function fetchTicket(registrationId) {
    const { data } = await api.get(`/api/registrations/${encodeURIComponent(registrationId)}/ticket`);
    const t = data?.data ?? data;

    return {
        registrationId: t.registration_id,
        token: t.token,
        bib: t.bib_number ?? '',
        participant: t.runner_name ?? '',
        category: t.category_name ?? '',
        event: t.event_name ?? '',
    };
}

// Isi QR: "registration_id:token". Format ini yang dibaca scanner check-in (POST /api/registrations/{id}/check-in).
export const ticketPayload = (ticket) => `${ticket.registrationId}:${ticket.token}`;
