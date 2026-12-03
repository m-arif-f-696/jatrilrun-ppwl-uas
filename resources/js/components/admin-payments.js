import api from '../lib/api';
import { parseHttpError } from '../lib/http-error';

const defaultFilters = {
    search: '',
    payment_status: 'PENDING',
    payment_method: '',
};

const formatRupiah = (value) => {
    if (value === null || value === undefined || value === '') return 'Rp0';
    const num = Number(value);
    if (isNaN(num)) return value;
    return 'Rp' + num.toLocaleString('id-ID');
};

const formatMethod = (method) => {
    if (!method) return '—';
    const m = String(method).toUpperCase();
    if (m === 'TRANSFER_BANK') return 'Transfer';
    if (m === 'QRIS') return 'QRIS';
    return method;
};

const statusLabels = {
    PENDING: 'Menunggu',
    APPROVED: 'Disetujui',
    REJECTED: 'Ditolak',
    EXPIRED: 'Kedaluwarsa',
};

const statusClasses = {
    PENDING: 'bg-[#ECD99F] text-[#665015]',
    APPROVED: 'bg-success-bg/20 text-success-bg',
    REJECTED: 'bg-error-bg text-error-text',
    EXPIRED: 'bg-surface-subtle text-ink-soft',
};

const formatDateTime = (value) => {
    if (!value) return '—';
    try {
        const d = new Date(value);
        if (isNaN(d.getTime())) return value;
        const datePart = new Intl.DateTimeFormat('id-ID', {
            day: 'numeric',
            month: 'long',
            year: 'numeric',
        }).format(d);
        const timePart = new Intl.DateTimeFormat('id-ID', {
            hour: '2-digit',
            minute: '2-digit',
            hour12: false,
        }).format(d).replace(':', '.');
        return `${datePart} · ${timePart}`;
    } catch {
        return value;
    }
};

const transactionTypeLabels = {
    REGISTRATION: 'Pendaftaran',
    CATEGORY_CHANGE: 'Pindah kategori',
    REFUND: 'Refund',
};

const directionLabels = {
    IN: 'Pemasukan',
    OUT: 'Pengeluaran',
};

const registrationStatusLabels = {
    WAITING_PAYMENT: 'Menunggu pembayaran',
    WAITING_CONFIRMATION: 'Menunggu konfirmasi',
    VERIFIED: 'Terverifikasi',
    REJECTED: 'Ditolak',
    EXPIRED: 'Kedaluwarsa',
    CANCELLED: 'Dibatalkan',
};

const labelFrom = (labels, value) => (value ? (labels[String(value).toUpperCase()] ?? value) : '—');

// Ringkas UUID untuk referensi di panel (8 karakter pertama).
const shortId = (value) => (value ? String(value).slice(0, 8).toUpperCase() : '—');

// Data tampilan panel detail dari respons detail transaksi.
const buildPayment = (detail, fallback = {}) => {
    const proofPath = detail.proof_url || detail.proof_path;
    const status = (detail.payment_status || 'PENDING').toUpperCase();
    const expiredAt = detail.expired ? new Date(detail.expired) : null;

    return {
        id: detail.id,
        name: detail.registration?.runner?.name || fallback.runner_name || '—',
        event: detail.registration?.event?.name || fallback.event_name || '—',
        category: detail.registration?.category?.name || fallback.category_name || '—',
        amount: formatRupiah(detail.amount),
        method: formatMethod(detail.payment_method),
        status,
        sent: formatDateTime(detail.created_at),
        proof: proofPath ? (proofPath) : null,
        notes: detail.notes || '',
        type: labelFrom(transactionTypeLabels, detail.transaction_type),
        direction: labelFrom(directionLabels, detail.direction),
        registrationStatusRaw: (detail.registration?.status || fallback.registration_status || '').toUpperCase(),
        registrationStatus: labelFrom(registrationStatusLabels, detail.registration?.status),
        bib: detail.registration?.bib_number || 'Belum ada',
        expiredAt: formatDateTime(detail.expired),
        // Batas bayar hanya relevan (dan ditandai terlewat) selama pembayaran masih menunggu.
        isOverdue: status === 'PENDING' && expiredAt !== null && expiredAt.getTime() < Date.now(),
        verifiedAt: detail.verified_at ? formatDateTime(detail.verified_at) : '',
        reference: shortId(detail.id),
        registrationRef: shortId(detail.registration_id),
        refundRef: detail.refund_request_id ? shortId(detail.refund_request_id) : '',
        categoryChangeRef: detail.category_change_request_id ? shortId(detail.category_change_request_id) : '',
    };
};

export default (config = {}) => ({
    endpoint: config.endpoint ?? '/api/transactions',
    filters: { ...defaultFilters },
    transactions: [],
    counts: { pending: 0, approved: 0, rejected: 0 },
    meta: null,
    loading: false,
    error: null,
    requestId: 0,

    // Detail Drawer state
    drawerOpen: false,
    activeTransactionId: null,
    selectedPayment: null,
    adminNote: '',
    detailLoading: false,
    actionLoading: false, // false | 'approve' | 'reject'
    confirmAction: null, // null | 'approve' | 'reject' (modal konfirmasi)
    rejectReason: '',
    actionError: '',

    init() {
        this.readFiltersFromQuery();
        this.load(this.currentPage(), false);

        window.addEventListener('popstate', () => {
            this.readFiltersFromQuery();
            this.load(this.currentPage(), false);
        });
    },

    currentPage() {
        return Math.max(Number(new URLSearchParams(window.location.search).get('page')) || 1, 1);
    },

    get tabs() {
        return [
            { key: 'PENDING', label: `Antrean tinjauan (${this.counts.pending ?? 0})` },
            { key: 'APPROVED', label: `Disetujui (${this.counts.approved ?? 0})` },
            { key: 'REJECTED', label: `Ditolak (${this.counts.rejected ?? 0})` },
        ];
    },

    readFiltersFromQuery() {
        const params = new URLSearchParams(window.location.search);
        this.filters.search = params.get('search') ?? '';
        this.filters.payment_status = params.get('payment_status') ?? 'PENDING';
        this.filters.payment_method = params.get('payment_method') ?? '';
    },

    updateQuery(page = 1) {
        const url = new URL(window.location.href);

        if (this.filters.search) {
            url.searchParams.set('search', this.filters.search);
        } else {
            url.searchParams.delete('search');
        }

        if (this.filters.payment_status) {
            url.searchParams.set('payment_status', this.filters.payment_status);
        } else {
            url.searchParams.delete('payment_status');
        }

        if (this.filters.payment_method) {
            url.searchParams.set('payment_method', this.filters.payment_method);
        } else {
            url.searchParams.delete('payment_method');
        }

        url.searchParams.set('page', page);
        window.history.pushState({}, '', url);
    },

    async applyFilters() {
        this.updateQuery(1);
        await this.load(1, false);
    },

    async setTab(status) {
        if (this.filters.payment_status === status) return;
        this.filters.payment_status = status;
        this.updateQuery(1);
        await this.load(1, false);
    },

    async resetFilters() {
        this.filters = { ...defaultFilters };
        this.updateQuery(1);
        await this.load(1, false);
    },

    async load(page = 1, pushUrl = true) {
        const currentRequestId = ++this.requestId;
        this.loading = true;
        this.error = null;

        if (pushUrl) {
            this.updateQuery(page);
        }

        const params = {
            page,
            per_page: 10,
        };

        if (this.filters.search) params.search = this.filters.search;
        if (this.filters.payment_status) params.payment_status = this.filters.payment_status;
        if (this.filters.payment_method) params.payment_method = this.filters.payment_method;

        try {
            const response = await api.get(this.endpoint, { params });

            if (currentRequestId !== this.requestId) return;

            const payload = response.data;
            this.transactions = payload.data ?? [];
            this.counts = payload.counts ?? { pending: 0, approved: 0, rejected: 0 };
            this.meta = payload.meta ?? null;

            // Jika item yang sedang dibuka ada di list baru, sinkronkan statusnya
            if (this.activeTransactionId && this.selectedPayment) {
                const matched = this.transactions.find((t) => t.id === this.activeTransactionId);
                if (matched) {
                    this.selectedPayment.status = (matched.payment_status || '').toUpperCase();
                }
            }
        } catch (error) {
            if (currentRequestId === this.requestId) {
                this.error = parseHttpError(error).message;
            }
        } finally {
            if (currentRequestId === this.requestId) {
                this.loading = false;
            }
        }
    },

    async openReview(transaction) {
        this.activeTransactionId = transaction.id;
        this.drawerOpen = true;
        this.detailLoading = true;
        this.adminNote = '';

        // Tampilan sementara sembari memuat data detail
        this.selectedPayment = buildPayment({
            id: transaction.id,
            amount: transaction.amount,
            payment_method: transaction.payment_method,
            payment_status: transaction.payment_status,
            transaction_type: transaction.transaction_type,
            direction: transaction.direction,
        }, transaction);

        try {
            const response = await api.get(`${this.endpoint}/${transaction.id}`);
            const detail = response.data.data;

            this.selectedPayment = buildPayment(detail, transaction);
            this.adminNote = detail.notes || '';
        } catch (error) {
            console.error('Gagal memuat detail transaksi:', error);
        } finally {
            this.detailLoading = false;
        }
    },

    closeReview() {
        this.drawerOpen = false;
        this.activeTransactionId = null;
        this.selectedPayment = null;
        this.adminNote = '';
        this.confirmAction = null;
        this.rejectReason = '';
        this.actionError = '';
    },

    // Buka modal konfirmasi sebelum menyetujui / menolak ('approve' | 'reject').
    openConfirm(action) {
        if (!this.selectedPayment || this.actionLoading) return;
        // Alasan penolakan diawali dari catatan admin yang sudah diketik.
        this.actionError = '';
        this.rejectReason = action === 'reject' ? this.adminNote : '';
        this.confirmAction = action;
    },

    async approveCurrent() {
        if (!this.selectedPayment || this.actionLoading) return;
        this.actionLoading = 'approve';

        const currentId = this.selectedPayment.id;
        try {
            await api.patch(`${this.endpoint}/${currentId}/approve`, {
                notes: this.adminNote || null,
            });

            this.confirmAction = null;
            await this.load(this.currentPage(), false);
            this.moveToNextPending(currentId);
        } catch (error) {
            this.confirmAction = null;
            this.actionError = parseHttpError(error).message || 'Gagal menyetujui transaksi.';
        } finally {
            this.actionLoading = false;
        }
    },

    async rejectCurrent() {
        if (!this.selectedPayment || this.actionLoading) return;
        this.actionLoading = 'reject';

        const currentId = this.selectedPayment.id;
        try {
            await api.patch(`${this.endpoint}/${currentId}/reject`, {
                notes: this.rejectReason.trim() || null,
            });

            this.confirmAction = null;
            this.rejectReason = '';
            await this.load(this.currentPage(), false);
            this.moveToNextPending(currentId);
        } catch (error) {
            this.confirmAction = null;
            this.actionError = parseHttpError(error).message || 'Gagal menolak transaksi.';
        } finally {
            this.actionLoading = false;
        }
    },

    moveToNextPending(finishedId) {
        // Cari transaksi berikutnya yang statusnya PENDING
        const next = this.transactions.find(
            (t) => (t.payment_status || '').toUpperCase() === 'PENDING' && t.id !== finishedId,
        );
        if (next) {
            this.openReview(next);
        } else {
            this.closeReview();
        }
    },

    formatRupiah,
    formatMethod,
    formatDateTime,

    statusLabel(status, registrationStatus = null) {
        const key = (status || '').toUpperCase();
        if (key === 'PENDING') {
            const regKey = (registrationStatus || '').toUpperCase();
            if (regKey === 'WAITING_PAYMENT') return 'Menunggu pembayaran';
            if (regKey === 'WAITING_CONFIRMATION') return 'Menunggu konfirmasi';
            return 'Menunggu tinjauan';
        }
        return statusLabels[key] ?? status ?? '—';
    },

    statusClass(status, registrationStatus = null) {
        const key = (status || '').toUpperCase();
        if (key === 'PENDING' && (registrationStatus || '').toUpperCase() === 'WAITING_PAYMENT') {
            return 'bg-surface-subtle text-ink-soft';
        }
        return statusClasses[key] ?? 'bg-surface-subtle text-ink-soft';
    },
});

