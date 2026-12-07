import api from './api';

// Metode bayar di UI -> nilai PaymentMethod backend.
export const PAYMENT_METHOD = { qris: 'QRIS', bank: 'TRANSFER_BANK' };

const rupiah = (value) => `Rp${(Number(value) || 0).toLocaleString('id-ID')}`;

// GET /api/transactions/{id} -> bentuk yang dipakai halaman Payment & Waiting.
export function mapTransaction(t) {
    const reg = t?.registration ?? {};
    return {
        id: t.id,
        registrationId: t.registration_id,
        total: rupiah(t.amount),
        paymentStatus: t.payment_status, // PENDING | APPROVED | REJECTED | EXPIRED
        registrationStatus: reg.status ?? '', // WAITING_PAYMENT | WAITING_CONFIRMATION | VERIFIED | REJECTED | EXPIRED | CANCELLED
        expiresAt: t.expired ?? null,
        notes: t.notes ?? '',
        event: reg.event?.name ?? '-',
        participant: reg.runner?.name ?? '-',
        category: reg.category?.name ?? '-',
    };
}

export async function fetchTransaction(id) {
    const { data } = await api.get(`/api/transactions/${encodeURIComponent(id)}`);
    return mapTransaction(data?.data ?? data);
}

// Tahap halaman yang sesuai status saat ini:
// pay = form pembayaran, waiting = menunggu verifikasi, verified = sudah disetujui,
// closed = ditolak / kedaluwarsa / dibatalkan.
export function stageOf(tx) {
    if (tx.registrationStatus === 'VERIFIED') return 'verified';
    if (tx.registrationStatus === 'WAITING_CONFIRMATION') return 'waiting';
    if (tx.registrationStatus === 'WAITING_PAYMENT' && tx.paymentStatus === 'PENDING') return 'pay';
    return 'closed';
}

// Halaman khusus untuk transaksi closed: 'rejected' | 'expired' (dibatalkan: null).
export function closedPageOf(tx) {
    if (tx.registrationStatus === 'REJECTED') return 'rejected';
    if (tx.registrationStatus === 'EXPIRED') return 'expired';
    return null;
}

export function closedMessage(tx) {
    if (tx.registrationStatus === 'REJECTED') {
        return tx.notes ? `Pembayaran ditolak: ${tx.notes}` : 'Pembayaran ditolak oleh admin.';
    }
    if (tx.registrationStatus === 'EXPIRED') return 'Batas waktu pembayaran telah berakhir.';
    if (tx.registrationStatus === 'CANCELLED') return 'Registrasi ini sudah dibatalkan.';
    return 'Transaksi ini tidak dapat diproses.';
}

// Upload sementara ke POST /api/media/upload. Mengembalikan relative_path (diawali "temp/").
export async function uploadProof(file) {
    const body = new FormData();
    body.append('file', file);
    body.append('type', 'photo');
    const { data } = await api.post('/api/media/upload', body);
    return data?.data?.relative_path;
}

export async function payTransaction(id, method, proofPath) {
    await api.get('/sanctum/csrf-cookie');
    await api.post(`/api/transactions/${encodeURIComponent(id)}/pay`, {
        payment_method: PAYMENT_METHOD[method],
        proof_path: proofPath,
    });
}
