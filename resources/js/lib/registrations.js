import api from './api';

// Pemanggil API untuk alur runner (registrasi, pembayaran, tiket, ganti kategori, refund).
// Hanya endpoint yang sudah ada di backend. POST /api/registrations dan GET /api/registrations
// BELUM ada, jadi sengaja tidak dibuat di sini.

export const PAYMENT_METHODS = { qris: 'QRIS', bank: 'TRANSFER_BANK' };

// Status backend -> key yang sama dengan dummy RunnerData (verified | in_progress | waiting) agar halaman mudah dipindah.
export const REGISTRATION_STATUS = {
    WAITING_PAYMENT: { key: 'in_progress', label: 'Menunggu pembayaran', tone: 'warning' },
    WAITING_CONFIRMATION: { key: 'waiting', label: 'Menunggu verifikasi', tone: 'warning' },
    VERIFIED: { key: 'verified', label: 'Terverifikasi', tone: 'success' },
    REJECTED: { key: 'rejected', label: 'Ditolak', tone: 'error' },
    EXPIRED: { key: 'expired', label: 'Kedaluwarsa', tone: 'neutral' },
    CANCELLED: { key: 'cancelled', label: 'Dibatalkan', tone: 'neutral' },
};

export const PAYMENT_STATUS = {
    PENDING: { label: 'Menunggu', tone: 'warning' },
    APPROVED: { label: 'Disetujui', tone: 'success' },
    REJECTED: { label: 'Ditolak', tone: 'error' },
    EXPIRED: { label: 'Kedaluwarsa', tone: 'neutral' },
};

export const REFUND_STATUS = {
    PENDING: { label: 'Menunggu persetujuan', tone: 'warning' },
    APPROVED: { label: 'Disetujui', tone: 'success' },
    REJECTED: { label: 'Ditolak', tone: 'error' },
    REFUNDED: { label: 'Dana dikembalikan', tone: 'success' },
};

const FALLBACK = { key: 'unknown', label: '-', tone: 'neutral' };
export const registrationStatus = (value) => REGISTRATION_STATUS[value] ?? FALLBACK;
export const paymentStatus = (value) => PAYMENT_STATUS[value] ?? FALLBACK;
export const refundStatus = (value) => REFUND_STATUS[value] ?? FALLBACK;

export const rupiah = (value) => `Rp${Number(value ?? 0).toLocaleString('id-ID')}`;

const csrf = () => api.get('/sanctum/csrf-cookie');
const unwrap = (response) => response.data?.data ?? response.data;

// GET /api/registrations/{id}
export async function fetchRegistration(id) {
    return unwrap(await api.get(`/api/registrations/${encodeURIComponent(id)}`));
}

// GET /api/registrations/{id}/ticket -> { bib_number, token, runner_name, category_name, event_name }
// 409 = tiket belum tersedia (registrasi belum VERIFIED).
export async function fetchTicket(id) {
    return unwrap(await api.get(`/api/registrations/${encodeURIComponent(id)}/ticket`));
}

// GET /api/transactions. `counts` hanya ada di versi backend terbaru (origin/dev).
export async function fetchTransactions(params = {}) {
    const { data } = await api.get('/api/transactions', { params });
    return { items: data?.data ?? [], counts: data?.counts ?? null, meta: data?.meta ?? null };
}

// POST /api/media/upload (file gambar). Hasilnya dipakai sebagai `proofPath` di payTransaction.
// Periksa isi `data` di Network tab: yang dibutuhkan adalah path berawalan "temp/".
export async function uploadPaymentProof(file) {
    await csrf();
    const form = new FormData();
    form.append('file', file);
    form.append('type', 'photo');
    return unwrap(await api.post('/api/media/upload', form));
}

// POST /api/transactions/{id}/pay -> method: PAYMENT_METHODS.qris | PAYMENT_METHODS.bank
export async function payTransaction(id, { method, proofPath }) {
    await csrf();
    return unwrap(await api.post(`/api/transactions/${encodeURIComponent(id)}/pay`, {
        payment_method: method,
        proof_path: proofPath,
    }));
}

// POST /api/registrations/{id}/change-requests
export async function requestCategoryChange(registrationId, {
    toCategoryId,
    reason = null,
}) {
    await csrf();
    return unwrap(await api.post(`/api/registrations/${encodeURIComponent(registrationId)}/change-requests`, {
        to_category_id: toCategoryId,
        reason,
    }));
}

// POST /api/refund-requests
export async function requestRefund({ registrationId, reason = null, accountNumber, provider, accountHolderName }) {
    await csrf();
    return unwrap(await api.post('/api/refund-requests', {
        registration_id: registrationId,
        reason,
        no_rekening: accountNumber,
        provider,
        account_holder_name: accountHolderName,
    }));
}
